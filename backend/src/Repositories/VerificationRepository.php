<?php
/** VERİ KATMANI - Öğrenci doğrulama kodları (student_verifications) ve kullanıcının doğrulama bilgileri (Hafta 11). */
class VerificationRepository extends BaseRepository
{
    /** Yeni kod kaydı ekler. Kodun kendisi değil özeti (code_hash) gelir. */
    public function create(int $userId, string $schoolEmail, string $codeHash, string $expiresAt, string $now): int
    {
        return $this->insert('student_verifications', [
            'user_id' => $userId, 'school_email' => $schoolEmail, 'code_hash' => $codeHash,
            'expires_at' => $expiresAt, 'created_at' => $now,
        ]);
    }

    /** Kullanıcının hâlâ bekleyen (kullanılmamış, iptal edilmemiş) en son kodu. Süresi dolmuş olabilir, servis kontrol eder. */
    public function latestPending(int $userId): ?array
    {
        return $this->fetchOne(
            "SELECT * FROM student_verifications WHERE user_id = ? AND status = 'bekliyor' ORDER BY id DESC LIMIT 1", [$userId]);
    }

    /** Kullanıcının en son istediği kod (durumu ne olursa olsun): "tekrar gönder" bekleme süresi için */
    public function latest(int $userId): ?array
    {
        return $this->fetchOne('SELECT * FROM student_verifications WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$userId]);
    }

    /** Verilen zamandan sonra bu kullanıcı için kaç kod üretildi (V4: günlük sınır) */
    public function countForUserSince(int $userId, string $since): int
    {
        return (int) $this->fetchOne('SELECT COUNT(*) AS n FROM student_verifications WHERE user_id = ? AND created_at > ?',
            [$userId, $since])['n'];
    }

    /** Verilen zamandan sonra bu okul e-postasına kaç kod gönderildi (V4: başkasının posta kutusunu doldurmayı önler) */
    public function countForEmailSince(string $schoolEmail, string $since): int
    {
        return (int) $this->fetchOne('SELECT COUNT(*) AS n FROM student_verifications WHERE school_email = ? AND created_at > ?',
            [$schoolEmail, $since])['n'];
    }

    /** Kullanıcının bekleyen bütün kodlarını iptal eder (yeni kod istenince eskisi geçersiz olur) */
    public function cancelPending(int $userId): int
    {
        return $this->execute("UPDATE student_verifications SET status = 'iptal' WHERE user_id = ? AND status = 'bekliyor'", [$userId]);
    }

    /** Yanlış denemeyi bir artırır; sınıra ulaşıldıysa kodu iptal eder (V3) */
    public function recordFailedAttempt(int $id, int $attempts, bool $cancel): void
    {
        $this->execute('UPDATE student_verifications SET attempts = ?, status = ? WHERE id = ?',
            [$attempts, $cancel ? 'iptal' : 'bekliyor', $id]);
    }

    /** Tek bir kodun durumunu değiştirir (ör. e-posta gönderilemediyse iptal) */
    public function setStatus(int $id, string $status, ?string $usedAt = null): void
    {
        $this->execute('UPDATE student_verifications SET status = ?, used_at = ? WHERE id = ?', [$status, $usedAt, $id]);
    }

    /** Bu okul e-postası BAŞKA bir hesapta kullanılıyor mu? (hesap e-postası veya doğrulanmış okul e-postası olarak, V5) */
    public function schoolEmailTaken(string $schoolEmail, int $exceptUserId): bool
    {
        return (bool) $this->fetchOne('SELECT 1 AS x FROM users WHERE (school_email = ? OR email = ?) AND id <> ?',
            [$schoolEmail, $schoolEmail, $exceptUserId]);
    }

    /** Kullanıcıyı doğrulanmış yapar: okul e-postası, zaman, geçerlilik sonu ve yöntem yazılır */
    public function markUserVerified(int $userId, ?string $schoolEmail, string $now, string $until, string $method): void
    {
        if ($schoolEmail === null) {
            // Yönetici doğrulamasında okul e-postası değişmez
            $this->execute('UPDATE users SET is_verified = 1, verified_at = ?, verified_until = ?, verify_method = ? WHERE id = ?',
                [$now, $until, $method, $userId]);
        } else {
            $this->execute('UPDATE users SET is_verified = 1, school_email = ?, verified_at = ?, verified_until = ?, verify_method = ? WHERE id = ?',
                [$schoolEmail, $now, $until, $method, $userId]);
        }
    }

    /** Doğrulamayı kaldırır (yönetici kararı veya süre dolması). Okul e-postası silinmez: aynı adres başka hesapta kullanılamasın. */
    public function markUserUnverified(int $userId): void
    {
        $this->execute('UPDATE users SET is_verified = 0, verified_until = NULL WHERE id = ?', [$userId]);
    }

    /** Kullanıcının doğrulama bilgileri */
    public function userInfo(int $userId): ?array
    {
        return $this->fetchOne('SELECT id, email, full_name, role, is_verified, school_email, verified_at, verified_until, verify_method
            FROM users WHERE id = ?', [$userId]);
    }

    /** Yönetim paneli: son 7 günün doğrulama özeti */
    public function summary(string $since): array
    {
        $r = $this->fetchOne("SELECT COUNT(*) AS codes,
                SUM(CASE WHEN status = 'dogrulandi' THEN 1 ELSE 0 END) AS verified,
                SUM(CASE WHEN status = 'iptal' AND attempts >= 5 THEN 1 ELSE 0 END) AS locked,
                SUM(attempts) AS wrong_attempts
             FROM student_verifications WHERE created_at > ?", [$since]);
        return ['codes' => (int) $r['codes'], 'verified' => (int) $r['verified'],
                'locked' => (int) $r['locked'], 'wrong_attempts' => (int) $r['wrong_attempts']];
    }
}
