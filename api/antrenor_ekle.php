<?php
// ================================================================
//  api/antrenor_ekle.php
//  Yonetici yeni antrenor ekler (antrenorler + giris hesabi).
//  POST JSON: ad, soyad, kullanici_adi, sifre, email?, telefon?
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

if (!yoneticiMi()) {
    jsonHata('Bu işlem için yönetici yetkisi gerekir', 403);
}

csrfKontrol();

$body = json_decode(file_get_contents('php://input'), true);
if (!$body) {
    jsonHata('Geçersiz JSON', 400);
}

$ad = isset($body['ad']) ? trim((string)$body['ad']) : '';
$soyad = isset($body['soyad']) ? trim((string)$body['soyad']) : '';
$kullanici_adi = isset($body['kullanici_adi']) ? trim((string)$body['kullanici_adi']) : '';
$sifre = isset($body['sifre']) ? (string)$body['sifre'] : '';

if ($ad === '' || $soyad === '') {
    jsonHata('Ad ve soyad zorunludur', 400);
}
if ($kullanici_adi === '') {
    jsonHata('Kullanıcı adı zorunludur', 400);
}
if (strlen($sifre) < 6) {
    jsonHata('Şifre en az 6 karakter olmalıdır', 400);
}

$email = isset($body['email']) ? trim((string)$body['email']) : null;
$telefon = isset($body['telefon']) ? trim((string)$body['telefon']) : null;

try {
    $db = db();

    // antrenorler tablosu yoksa once olustur
    try {
        $db->exec("
            CREATE TABLE IF NOT EXISTS antrenorler (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                ad VARCHAR(80) NOT NULL,
                soyad VARCHAR(80) NOT NULL,
                email VARCHAR(120) DEFAULT NULL,
                telefon VARCHAR(20) DEFAULT NULL,
                aktif TINYINT(1) NOT NULL DEFAULT 1,
                olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                guncelleme DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci
        ");
    } catch (PDOException $e) {
        // zaten var
    }

    // Kullanici adi benzersiz mi?
    $stmt = $db->prepare('SELECT id FROM kullanicilar WHERE kullanici_adi = ?');
    $stmt->execute([$kullanici_adi]);
    if ($stmt->fetch()) {
        jsonHata('Bu kullanıcı adı zaten kullanılıyor', 400);
    }

    $db->beginTransaction();

    $ins = $db->prepare('INSERT INTO antrenorler (ad, soyad, email, telefon, aktif) VALUES (?, ?, ?, ?, 1)');
    $ins->execute([$ad, $soyad, $email ?: null, $telefon ?: null]);
    $antrenor_id = (int)$db->lastInsertId();

    $sifre_hash = password_hash($sifre, PASSWORD_DEFAULT);
    $ins2 = $db->prepare('
        INSERT INTO kullanicilar (ad, soyad, kullanici_adi, sifre_hash, rol, antrenor_id, aktif)
        VALUES (?, ?, ?, ?, \'antrenor\', ?, 1)
    ');
    $ins2->execute([$ad, $soyad, $kullanici_adi, $sifre_hash, $antrenor_id]);

    $db->commit();

    jsonBasari([
        'antrenor_id' => $antrenor_id,
        'kullanici_adi' => $kullanici_adi,
        'ad' => $ad . ' ' . $soyad,
    ], 'Antrenör eklendi; siteye bu kullanıcı adı ve şifre ile giriş yapabilir.');

} catch (PDOException $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    jsonHata('Veritabanı hatası: ' . $e->getMessage(), 500);
}
