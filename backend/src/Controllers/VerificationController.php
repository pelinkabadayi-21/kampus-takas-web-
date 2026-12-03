<?php
/** SUNUM KATMANI - Öğrenci doğrulama uçları (Hafta 11). Kurallar StudentVerificationService içinde. */
class VerificationController
{
    public function __construct(private StudentVerificationService $service, private ?VerificationRepository $repo = null) {}

    // GET /api/verification   (giriş gerekli) — doğrulama durumu, bekleyen kod, kalan süre
    public function status(): void
    {
        Response::json(['success' => true, 'data' => $this->service->status(Auth::requireUser())]);
    }

    // POST /api/verification/request   {"school_email": "ad.soyad@bingol.edu.tr"}
    public function request(): void
    {
        $u = Auth::requireUser();
        $data = $this->service->requestCode($u, (string) (Request::json()['school_email'] ?? ''));
        Response::json(['success' => true, 'message' => 'Doğrulama kodu ' . $data['sent_to'] . ' adresine gönderildi', 'data' => $data]);
    }

    // POST /api/verification/confirm   {"code": "123456"}
    public function confirm(): void
    {
        $u = Auth::requireUser();
        $data = $this->service->confirm($u, (string) (Request::json()['code'] ?? ''));
        Response::json(['success' => true, 'message' => 'Öğrenci doğrulamanız tamamlandı', 'data' => $data]);
    }

    // GET /api/admin/verifications   (yönetici) — son 7 günün özeti: kaç kod, kaç doğrulama, kaç kilitlenen kod
    public function adminSummary(): void
    {
        Auth::requireRole('yonetici');
        Response::json(['success' => true, 'data' => $this->repo?->summary(date('Y-m-d H:i:s', time() - 7 * 86400))]);
    }
}
