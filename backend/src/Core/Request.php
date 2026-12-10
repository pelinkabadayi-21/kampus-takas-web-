<?php
class Request
{
    /** İstek gövdesindeki JSON'u diziye çevirir. */
    public static function json(): array
    {
        // İsteğin gövdesindeki JSON metnini PHP dizisine çevir
        $data = json_decode(file_get_contents('php://input') ?: '[]', true);
        // Geçerli JSON değilse 400 hatası
        if (!is_array($data)) throw new ValidationException('Geçersiz JSON gövdesi', [], 400);
        return self::assertScalars($data);
    }

    /**
     * Adres çubuğundaki parametreler (?q=kitap&range=30). $allowed verilirse sadece o adlar alınır.
     * Hafta 13 – Hata B2: "?q[]=a" gibi liste gönderilirse eskiden PHP uyarısı çıkıyor ve yanlış sonuç dönüyordu.
     */
    public static function query(?array $allowed = null): array
    {
        $q = $allowed === null ? $_GET : array_intersect_key($_GET, array_flip($allowed));
        return self::assertScalars($q);
    }

    /**
     * Hafta 13 – Hata B2: Her alan tek bir değer (metin, sayı, true/false, null) olmalı.
     * Eskiden {"body": ["merhaba"]} gönderilince PHP listeyi "Array" yazısına çeviriyor ve
     * veritabanına "Array" kaydediliyordu. Artık hangi alanın hatalı olduğu söylenip 422 dönülür.
     */
    public static function assertScalars(array $d): array
    {
        $bad = [];
        foreach ($d as $k => $v) {
            if (is_array($v)) $bad[$k] = 'Bu alan tek bir değer olmalı, liste gönderilemez';
        }
        if ($bad) throw new ValidationException('Geçersiz alan biçimi', $bad, 422);
        return $d;
    }
}
