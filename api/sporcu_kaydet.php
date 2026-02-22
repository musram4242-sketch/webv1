<?php
// ================================================================
//  api/sporcu_kaydet.php
//  Yeni sporcu kaydı (yeni-kayit.html formu → veritabanı)
//  POST JSON: ad, soyad, dogumTarihi, cinsiyet, tc, kan, okul, adres, saglik_notu,
//             anneAd, anneTel, anneEmail, babaAd, babaTel, babaEmail, acilAd, acilTel,
//             birincilVeli, antrenorId, grupId, aidat, kayitTarihi
// ================================================================
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: same-origin');
header('Access-Control-Allow-Methods: POST');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonHata('Yalnızca POST desteklenir', 405);
}

sessionBaslat();
if (!girisYapilmis()) {
    jsonHata('Oturum açmanız gerekiyor', 401);
}

if (!antrenorMu()) {
    jsonHata('Bu işlem için yetkiniz yok (yonetici veya antrenor olarak giris yapin)', 403);
}

// CSRF: token yoksa veya hataliysa 403 doner
csrfKontrol();

$body = json_decode(file_get_contents('php://input'), true);
if (!$body) {
    jsonHata('Geçersiz JSON', 400);
}

// Ad soyad: form bazen "ad" ile tam ad gönderir
$ad    = isset($body['ad'])   ? trim((string)$body['ad'])   : '';
$soyad = isset($body['soyad'])? trim((string)$body['soyad']): '';
if (!$ad && isset($body['ad'])) {
    $parts = preg_split('/\s+/', trim($body['ad']), 2);
    $ad    = $parts[0] ?? '';
    $soyad = $parts[1] ?? '';
}
if ($ad === '' || $soyad === '') {
    jsonHata('Ad ve soyad zorunludur', 400);
}

$dogumTarihi = isset($body['dogumTarihi']) ? trim((string)$body['dogumTarihi']) : '';
if ($dogumTarihi === '') {
    jsonHata('Doğum tarihi zorunludur', 400);
}

$cinsiyet = isset($body['cinsiyet']) ? trim((string)$body['cinsiyet']) : 'belirtilmemis';
if (!in_array($cinsiyet, ['erkek', 'kadin', 'belirtilmemis'], true)) {
    $cinsiyet = 'belirtilmemis';
}

$kan = isset($body['kan']) ? trim((string)$body['kan']) : 'bilinmiyor';
$kanlar = ['A+','A-','B+','B-','AB+','AB-','0+','0-','bilinmiyor'];
if (!in_array($kan, $kanlar, true)) {
    $kan = 'bilinmiyor';
}

$birincilVeli = isset($body['birincilVeli']) ? trim((string)$body['birincilVeli']) : 'anne';
if (!in_array($birincilVeli, ['anne', 'baba', 'acil'], true)) {
    $birincilVeli = 'anne';
}

$antrenorId = isset($body['antrenorId']) ? (int)$body['antrenorId'] : null;
if ($antrenorId <= 0) {
    $antrenorId = null;
}
$grupId = isset($body['grupId']) ? (int)$body['grupId'] : null;
if ($grupId <= 0) {
    $grupId = null;
}

// antrenor_id veritabaninda yoksa null yap (FK hatasi onleme)
if ($antrenorId !== null) {
    try {
        $db = db();
        $chk = $db->prepare('SELECT id FROM antrenorler WHERE id = ?');
        $chk->execute([$antrenorId]);
        if (!$chk->fetch()) {
            $antrenorId = null;
        }
    } catch (PDOException $e) {
        $antrenorId = null;
    }
}

$aidat = isset($body['aidat']) ? (float)$body['aidat'] : 0;
if ($aidat < 0) {
    $aidat = 0;
}

$kayitTarihi = isset($body['kayitTarihi']) ? trim((string)$body['kayitTarihi']) : date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $kayitTarihi)) {
    $kayitTarihi = date('Y-m-d');
}

try {
    $db = db();

    $sql = "
        INSERT INTO sporcular (
            ad, soyad, dogum_tarihi, cinsiyet, tc_kimlik, kan_grubu, okul, adres, saglik_notu,
            anne_ad, anne_tel, anne_email, baba_ad, baba_tel, baba_email, acil_ad, acil_tel,
            birincil_veli, antrenor_id, grup_id, aidat, kayit_tarihi, aktif
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, 1
        )
    ";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        $ad,
        $soyad,
        $dogumTarihi,
        $cinsiyet,
        isset($body['tc']) ? preg_replace('/\D/', '', (string)$body['tc']) : null,
        $kan,
        isset($body['okul']) ? trim((string)$body['okul']) : null,
        isset($body['adres']) ? trim((string)$body['adres']) : null,
        isset($body['saglik']) ? trim((string)$body['saglik']) : null,
        isset($body['anneAd']) ? trim((string)$body['anneAd']) : null,
        isset($body['anneTel']) ? trim((string)$body['anneTel']) : null,
        isset($body['anneEmail']) ? trim((string)$body['anneEmail']) : null,
        isset($body['babaAd']) ? trim((string)$body['babaAd']) : null,
        isset($body['babaTel']) ? trim((string)$body['babaTel']) : null,
        isset($body['babaEmail']) ? trim((string)$body['babaEmail']) : null,
        isset($body['acilAd']) ? trim((string)$body['acilAd']) : null,
        isset($body['acilTel']) ? trim((string)$body['acilTel']) : null,
        $birincilVeli,
        $antrenorId,
        $grupId,
        $aidat,
        $kayitTarihi,
    ]);

    $yeniId = (int)$db->lastInsertId();

    // grup_sporcular varsa sporcuyu gruba ekle
    if ($yeniId && $grupId) {
        try {
            $gs = $db->prepare('INSERT INTO grup_sporcular (grup_id, sporcu_id) VALUES (?, ?)');
            $gs->execute([$grupId, $yeniId]);
        } catch (PDOException $e) {
            // Tablo yoksa veya hata varsa sessizce devam et
        }
    }

    jsonBasari([
        'id'       => $yeniId,
        'ad'       => $ad . ' ' . $soyad,
        'soyad'    => $soyad,
        'kayit_no' => $yeniId,
    ], 'Sporcu veritabanına kaydedildi.');

} catch (PDOException $e) {
    $msg = $e->getMessage();
    if (strpos($msg, 'Base table or view not found') !== false || strpos($msg, 'doesn\'t exist') !== false) {
        $msg = 'sporcular tablosu bulunamadi. phpMyAdmin\'de sql/kurulum_tum.sql dosyasini calistirin.';
    }
    if (strpos($msg, 'Foreign key constraint') !== false) {
        $msg = 'Antrenor veya grup tablosu eksik. sql/kurulum_tum.sql calistirin.';
    }
    jsonHata('Veritabanı hatası: ' . $msg, 500);
}
