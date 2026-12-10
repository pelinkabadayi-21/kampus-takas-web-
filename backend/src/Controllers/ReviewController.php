<?php
/** SUNUM KATMANI - Değerlendirme uçları */
class ReviewController
{
    /** Değerlendirme kurallarını yapan servis alınır. */
    public function __construct(private ReviewService $service) {}

    // POST /api/reviews   {trade_offer_id, rating, comment?}   (giriş gerekli)
    public function store(): void
    {
        $u = Auth::requireUser();
        $d = Request::json();
        // Hangi takas, kaç yıldız, yorum: kurallar serviste kontrol edilir
        $id = $this->service->create((int) ($d['trade_offer_id'] ?? 0), (int) $u['id'], self::intOrZero($d['rating'] ?? null), $d['comment'] ?? null);
        Response::json(['success' => true, 'id' => $id], 201);
    }

    // GET /api/users/{id}/reviews   (herkese açık)
    public function forUser(int $userId): void
    {
        // Bir kullanıcının aldığı puanlar ve yorumlar
        Response::json(['success' => true, 'data' => $this->service->forUser($userId)]);
    }

    /**
     * Hafta 13 – Hata B3: Puan tam sayı olmalı. Eskiden (int) dönüşümü 4.5'i sessizce 4'e, "5 yıldız"ı 5'e çeviriyordu.
     * Tam sayı değilse 0 döner; servis 0'ı "Puan 1-5 arası olmalı" diye reddeder (R3).
     */
    private static function intOrZero(mixed $v): int
    {
        $i = filter_var($v, FILTER_VALIDATE_INT);
        return $i === false || is_bool($v) ? 0 : $i;
    }
}
