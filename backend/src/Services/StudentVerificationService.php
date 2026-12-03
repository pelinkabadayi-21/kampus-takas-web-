<?php
/**
 * İŞ KATMANI - ÖĞRENCİ DOĞRULAMA MODÜLÜ (Hafta 11)
 *
 * Doğrulama yöntemi: Kullanıcı okul e-postasını yazar → o adrese 6 haneli kod gider → kodu siteye girer.
 * Kodu girebilen kişi o okul posta kutusunun sahibidir, yani gerçekten o okulun öğrencisidir.
 *
 * Kurallar:
 *  V1  Sadece okulun alan adları kabul edilir (ör. @bingol.edu.tr). Gmail, Hotmail vb. reddedilir.
 *  V2  Kod 6 haneli ve rastgeledir (random_int). Veritabanına kodun kendisi değil SHA-256 özeti yazılır.
 *      Kod 15 dakika geçerlidir ve tek kullanımlıktır. Yeni kod istenince eski kod geçersiz olur.
 *  V3  Bir koda en fazla 5 yanlış deneme yapılabilir, sonra kod iptal olur (tahminle bulmayı engeller).
 *  V4  Yeni kod için 60 saniye beklenir. Bir hesap günde en fazla 5 kod, bir okul e-postası saatte en
 *      fazla 5 kod alabilir (başkasının posta kutusunu kodla doldurmayı engeller).
 *  V5  Bir okul e-postası yalnızca BİR hesabı doğrulayabilir (users.school_email UNIQUE).
 *  V6  Erişim kısıtı: Doğrulanmamış hesap siteyi gezebilir ama ilan veremez, teklif veremez,
 *      mesaj başlatamaz, yapay zekâ önerisi alamaz (Auth::requireVerified). Yöneticiler muaf.
 *  V7  Kayıt sırasında okul alan adıyla kayıt olmak artık OTOMATİK doğrulama değildir: adresin
 *      sahibi olduğunu kodla kanıtlamak gerekir (önceki haftalarda yazmak yetiyordu).
 *  V8  ÖĞRENCİ BÖLÜMÜ: Doğrulama 365 gün (bir öğretim yılı) geçerlidir. Süresi dolan hesap otomatik
 *      olarak doğrulanmamış sayılır ve yeniden kod ister. Böylece mezun olan veya okuldan ayrılan
 *      kişiler süresiz "öğrenci" olarak kalmaz. Bitmesine 30 gün kala kullanıcı uyarılır.
 */
class StudentVerificationService
{
    public const CODE_TTL_MIN    = 15;    // V2
    public const MAX_ATTEMPTS    = 5;     // V3
    public const RESEND_SECONDS  = 60;    // V4
    public const DAILY_LIMIT     = 5;     // V4: hesap başına 24 saatte
    public const EMAIL_HOURLY    = 5;     // V4: okul e-postası başına saatte
    public const VALID_DAYS      = 365;   // V8
    public const WARN_DAYS       = 30;    // V8: bitişe bu kadar gün kala uyarı

    /**
     * @param Mailer|null $mailer  E-posta servisi (Brevo). Yoksa: geliştirme modunda kod ekranda gösterilir, canlıda kod gönderilemez.
     * @param array $cfg  student_email_domains (okul alan adları), debug (geliştirme modu mu)
     */
    public function __construct(
        private VerificationRepository $repo,
        private ?Mailer $mailer,
        private array $cfg = []
    ) {}

    /** Şu anki zaman; testte sabit bir zaman verilebilsin diye ayrı fonksiyonda */
    protected function now(): int { return time(); }
    private function fmt(int $t): string { return date('Y-m-d H:i:s', $t); }

    // ------------------------------------------------------------------ DURUM
    /** Hesabım sayfasındaki doğrulama kartı için kullanıcının durumu */
    public function status(array $user): array
    {
        $u = $this->repo->userInfo((int) $user['id']) ?? throw new ValidationException('Kullanıcı bulunamadı', [], 404);
        $now = $this->now();
        $p = $this->repo->latestPending((int) $u['id']);
        // Süresi dolmuş bekleyen kod "bekleyen" sayılmaz
        if ($p && strtotime($p['expires_at']) <= $now) $p = null;
        $last = $this->repo->latest((int) $u['id']);
        $daysLeft = $u['verified_until'] ? (int) floor((strtotime($u['verified_until']) - $now) / 86400) : null;

        return [
            'is_verified'    => (int) $u['is_verified'] === 1,
            'method'         => $u['verify_method'],
            'school_email'   => $u['school_email'] ? self::mask($u['school_email']) : null,
            'verified_at'    => $u['verified_at'],
            'verified_until' => (int) $u['is_verified'] === 1 ? $u['verified_until'] : null,
            'days_left'      => (int) $u['is_verified'] === 1 ? $daysLeft : null,
            // V8: süresi bitmek üzere (30 gün kala) veya bitmiş
            'renew_soon'     => (int) $u['is_verified'] === 1 && $daysLeft !== null && $daysLeft <= self::WARN_DAYS,
            'expired'        => (int) $u['is_verified'] === 0 && $u['verified_at'] !== null && $u['verify_method'] !== null,
            'pending'        => $p ? [
                'school_email'  => self::mask($p['school_email']),
                'expires_at'    => $p['expires_at'],
                'attempts_left' => self::MAX_ATTEMPTS - (int) $p['attempts'],
            ] : null,
            'resend_in'      => $this->resendIn($last, $now),
            'domains'        => array_values($this->cfg['student_email_domains'] ?? []),
            // Hesap e-postası okul adresiyse formda hazır yazılsın
            'suggested_email'=> $this->isSchoolEmail($u['email']) ? $u['email'] : null,
            'email_enabled'  => $this->mailer !== null,
        ];
    }

    // ------------------------------------------------------------------ KOD GÖNDER
    /**
     * Okul e-postasına doğrulama kodu gönderir.
     * Geliştirme modunda ve e-posta servisi kapalıyken kod cevapta "dev_code" olarak döner (XAMPP'te deneyebilmek için).
     */
    public function requestCode(array $user, string $schoolEmail): array
    {
        $userId = (int) $user['id'];
        $email  = mb_strtolower(trim($schoolEmail));
        $now    = $this->now();

        // Biçim ve V1: e-posta geçerli mi, okulun alan adıyla mı bitiyor
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ValidationException('Geçerli bir e-posta adresi girin', ['school_email' => 'Geçerli bir e-posta adresi girin']);
        }
        if (!$this->isSchoolEmail($email)) {
            $list = implode(', ', array_map(fn($d) => '@' . $d, $this->cfg['student_email_domains'] ?? []));
            throw new ValidationException('Sadece okul e-postası kabul edilir', ['school_email' => "Okul e-postanızı yazın ($list)"]);
        }
        // Zaten doğrulanmış ve süresi bitmek üzere değilse yeni koda gerek yok
        $info = $this->repo->userInfo($userId);
        if ((int) ($info['is_verified'] ?? 0) === 1 && $info['verified_until']
            && strtotime($info['verified_until']) - $now > self::WARN_DAYS * 86400) {
            throw new ValidationException('Hesabınız zaten doğrulanmış', [], 409);
        }
        // V5: Bu okul e-postası başka bir hesaba ait mi
        if ($this->repo->schoolEmailTaken($email, $userId)) {
            throw new ValidationException('Bu okul e-postası başka bir hesapta kullanılıyor',
                ['school_email' => 'Bu okul e-postası başka bir hesapta kullanılıyor. Bir öğrenci yalnızca bir hesap doğrulayabilir.'], 409);
        }
        // V4: 60 saniye bekleme
        if (($wait = $this->resendIn($this->repo->latest($userId), $now)) > 0) {
            throw new ValidationException("Yeni kod için $wait saniye bekleyin", [], 429);
        }
        // V4: günlük ve saatlik sınırlar
        if ($this->repo->countForUserSince($userId, $this->fmt($now - 86400)) >= self::DAILY_LIMIT) {
            throw new ValidationException('Bugün çok fazla kod istediniz. 24 saat sonra tekrar deneyin veya yöneticiye başvurun.', [], 429);
        }
        if ($this->repo->countForEmailSince($email, $this->fmt($now - 3600)) >= self::EMAIL_HOURLY) {
            throw new ValidationException('Bu adrese son bir saatte çok fazla kod gönderildi. Biraz sonra tekrar deneyin.', [], 429);
        }
        // E-posta servisi yoksa ve canlı sunucudaysak kod üretmenin anlamı yok
        $debug = !empty($this->cfg['debug']);
        if (!$this->mailer && !$debug) {
            throw new ValidationException('E-posta servisi şu an kapalı. Doğrulama için yöneticiye başvurun.', [], 503);
        }

        // V2: Eski kodları geçersiz yap, yeni rastgele kod üret ve sadece özetini sakla
        $this->repo->cancelPending($userId);
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $id = $this->repo->create($userId, $email, self::hashCode($userId, $email, $code),
            $this->fmt($now + self::CODE_TTL_MIN * 60), $this->fmt($now));

        $result = ['sent_to' => self::mask($email), 'expires_in' => self::CODE_TTL_MIN * 60, 'resend_in' => self::RESEND_SECONDS];
        if ($this->mailer) {
            try {
                $this->mailer->send($email, (string) ($user['full_name'] ?? ''), 'Kampüs Takas doğrulama kodunuz: ' . $code,
                    $this->emailHtml((string) ($user['full_name'] ?? ''), $code), $userId);
            } catch (Throwable $e) {
                // Gönderilemeyen kod kullanılamasın; kullanıcı biraz sonra yeniden istesin
                $this->repo->setStatus($id, 'iptal');
                error_log('Doğrulama kodu gönderilemedi: ' . $e->getMessage());
                throw new ValidationException('Kod gönderilemedi. Lütfen biraz sonra tekrar deneyin.', [], 502);
            }
        } else {
            // Sadece geliştirme modu (XAMPP, e-posta anahtarı yok): kod ekranda gösterilir
            $result['dev_code'] = $code;
        }
        return $result;
    }

    // ------------------------------------------------------------------ KODU DOĞRULA
    /** Kullanıcının girdiği kodu kontrol eder; doğruysa hesabı doğrulanmış yapar. */
    public function confirm(array $user, string $code): array
    {
        $userId = (int) $user['id'];
        $code   = preg_replace('/\s+/', '', $code);
        $now    = $this->now();

        if (!preg_match('/^\d{6}$/', $code)) {
            throw new ValidationException('Kod 6 rakamdan oluşur', ['code' => 'Kod 6 rakamdan oluşur']);
        }
        $p = $this->repo->latestPending($userId);
        // Bekleyen kod yok veya süresi dolmuş (V2)
        if (!$p || strtotime($p['expires_at']) <= $now) {
            if ($p) $this->repo->setStatus((int) $p['id'], 'iptal');
            throw new ValidationException('Geçerli bir kodunuz yok veya kodun süresi doldu. Yeni kod isteyin.', ['code' => 'Yeni kod isteyin'], 410);
        }

        // hash_equals: karşılaştırma süresi kodun kaçıncı hanede yanlış olduğunu ele vermez
        if (!hash_equals($p['code_hash'], self::hashCode($userId, $p['school_email'], $code))) {
            // V3: yanlış denemeyi say; 5. yanlışta kod iptal
            $attempts = (int) $p['attempts'] + 1;
            $left = self::MAX_ATTEMPTS - $attempts;
            $this->repo->recordFailedAttempt((int) $p['id'], $attempts, $left <= 0);
            if ($left <= 0) {
                throw new ValidationException('Çok fazla yanlış deneme. Bu kod iptal edildi, yeni kod isteyin.', ['code' => 'Kod iptal edildi'], 429);
            }
            throw new ValidationException("Kod hatalı. Kalan deneme hakkı: $left", ['code' => "Kod hatalı (kalan hak: $left)"]);
        }

        // V5 için son kontrol: kod beklerken aynı adres başka bir hesapta doğrulanmış olabilir
        if ($this->repo->schoolEmailTaken($p['school_email'], $userId)) {
            $this->repo->setStatus((int) $p['id'], 'iptal');
            throw new ValidationException('Bu okul e-postası başka bir hesapta kullanılıyor', [], 409);
        }

        // Kod doğru: kodu kullanıldı yap ve hesabı doğrula. İkisi birlikte olsun diye tek toplu işlem (transaction).
        $until = $this->fmt($now + self::VALID_DAYS * 86400);
        $this->repo->transaction(function () use ($p, $userId, $now, $until) {
            $this->repo->setStatus((int) $p['id'], 'dogrulandi', $this->fmt($now));
            $this->repo->markUserVerified($userId, $p['school_email'], $this->fmt($now), $until, 'eposta');
        });
        Events::emit('student.verified', ['user_id' => $userId, 'until' => $until]);
        return $this->status($user);
    }

    // ------------------------------------------------------------------ YÖNETİCİ
    /** Yönetici elle doğrular (ör. öğrenci belgesine bakarak) veya doğrulamayı kaldırır. */
    public function setByAdmin(int $userId, bool $verified): void
    {
        if ($verified) {
            $now = $this->now();
            $this->repo->markUserVerified($userId, null, $this->fmt($now), $this->fmt($now + self::VALID_DAYS * 86400), 'yonetici');
        } else {
            $this->repo->markUserUnverified($userId);
        }
    }

    // ------------------------------------------------------------------ V8: SÜRE DOLMASI
    /**
     * Her istekte oturumdaki kullanıcıya uygulanır: doğrulamanın süresi dolduysa hesabı doğrulanmamış yapar.
     * Değişen kullanıcı dizisini döndürür.
     */
    public static function applyExpiry(array $u, VerificationRepository $repo, ?int $now = null): array
    {
        $now ??= time();
        if ((int) ($u['is_verified'] ?? 0) === 1 && !empty($u['verified_until']) && strtotime($u['verified_until']) <= $now) {
            $repo->markUserUnverified((int) $u['id']);
            $u['is_verified'] = 0;
            $u['verified_until'] = null;
        }
        return $u;
    }

    // ------------------------------------------------------------------ YARDIMCILAR
    /** V1: e-posta, listedeki okul alan adlarından biriyle (veya alt alan adıyla) mi bitiyor */
    public function isSchoolEmail(string $email): bool
    {
        $domain = mb_strtolower((string) substr((string) strrchr($email, '@'), 1));
        foreach ($this->cfg['student_email_domains'] ?? [] as $d) {
            if ($domain === $d || str_ends_with($domain, '.' . $d)) return true;
        }
        return false;
    }

    /** Kodun özeti: kullanıcı ve adresle birlikte özetlenir, böylece aynı kodun özeti her kullanıcıda farklıdır */
    private static function hashCode(int $userId, string $email, string $code): string
    {
        return hash('sha256', $userId . '|' . $email . '|' . $code);
    }

    /** "Yeni kod" için kaç saniye daha beklenmeli (V4) */
    private function resendIn(?array $last, int $now): int
    {
        if (!$last) return 0;
        return max(0, self::RESEND_SECONDS - ($now - strtotime($last['created_at'])));
    }

    /** E-postayı ekranda kısmen gizler: pelin.kabadayi@bingol.edu.tr → pe***@bingol.edu.tr */
    public static function mask(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');
        return mb_substr($name, 0, 2) . '***@' . $domain;
    }

    /** Doğrulama e-postasının içeriği */
    private function emailHtml(string $name, string $code): string
    {
        $h = fn($s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        return '<div style="font-family:Arial,sans-serif;max-width:520px;color:#222">'
            . '<h2 style="color:#5b3fd1">📚 Kampüs Takas</h2>'
            . '<p>Merhaba ' . $h($name) . ',</p>'
            . '<p>Öğrenci doğrulama kodunuz:</p>'
            . '<p style="font-size:30px;font-weight:bold;letter-spacing:8px;background:#f1effa;padding:12px 18px;display:inline-block;border-radius:8px">' . $h($code) . '</p>'
            . '<p>Kod <b>' . self::CODE_TTL_MIN . ' dakika</b> geçerlidir ve tek kullanımlıktır.</p>'
            . '<p style="color:#888;font-size:12px">Bu kodu siz istemediyseniz bu e-postayı silebilirsiniz. Kodu kimseyle paylaşmayın; '
            . 'Kampüs Takas çalışanları kodunuzu asla sormaz.</p></div>';
    }
}
