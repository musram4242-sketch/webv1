<?php
// ================================================================
//  api/antrenorler.php
//  Antrenor listesi (veritabanindan). GET → tum antrenorler (aktif).
//  Oturum gerekir.
// ================================================================
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: same-origin');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonHata('Yalnızca GET desteklenir', 405);
}

sessionBaslat();
if (!girisYapilmis()) {
    jsonHata('Oturum açmanız gerekiyor', 401);
}

try {
    $db = db();

    // antrenorler tablosu yoksa bos dizi don
    try {
        $stmt = $db->query("
            SELECT id, ad, soyad, email, telefon, aktif
            FROM antrenorler
            WHERE aktif = 1
            ORDER BY ad, soyad
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $rows = [];
    }

    // Frontend'in bekledigi formatta (id, ad, soyad; bazen tam ad)
    $list = array_map(function ($r) {
        return [
            'id'     => (int)$r['id'],
            'ad'     => $r['ad'],
            'soyad'  => $r['soyad'],
            'email'  => $r['email'] ?? null,
            'telefon'=> $r['telefon'] ?? null,
        ];
    }, $rows);

    jsonYanit(['antrenorler' => $list]);

} catch (PDOException $e) {
    jsonHata('Veritabanı hatası: ' . $e->getMessage(), 500);
}
