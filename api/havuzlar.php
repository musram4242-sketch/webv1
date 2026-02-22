<?php
// ================================================================
//  api/havuzlar.php
//  GET  → havuz listesi
//  POST → yeni havuz ekle (JSON: ad, uzunluk, kulvar, konum, renk)
// ================================================================
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: same-origin');

sessionBaslat();
if (!girisYapilmis()) {
    jsonHata('Oturum açmanız gerekiyor', 401);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $db = db();
        try {
            $stmt = $db->query('SELECT id, ad, uzunluk, kulvar, konum, renk FROM havuzlar ORDER BY ad');
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $rows = [];
        }
        $list = array_map(function ($r) {
            return [
                'id'     => (int)$r['id'],
                'ad'     => $r['ad'],
                'uzunluk'=> $r['uzunluk'] ?? '25',
                'kulvar' => $r['kulvar'] ?? '',
                'konum'  => $r['konum'] ?? '',
                'renk'   => $r['renk'] ?? '#1d4ed8',
            ];
        }, $rows);
        jsonYanit(['havuzlar' => $list]);
    } catch (PDOException $e) {
        jsonHata('Veritabanı hatası: ' . $e->getMessage(), 500);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!antrenorMu()) {
        jsonHata('Bu işlem için yetkiniz yok', 403);
    }
    csrfKontrol();

    $body = json_decode(file_get_contents('php://input'), true);
    $ad = isset($body['ad']) ? trim((string)$body['ad']) : '';
    if ($ad === '') {
        jsonHata('Havuz adı zorunludur', 400);
    }

    $uzunluk = isset($body['uzunluk']) ? (string)$body['uzunluk'] : '25';
    $kulvar  = isset($body['kulvar']) ? (string)$body['kulvar'] : null;
    $konum   = isset($body['konum']) ? trim((string)$body['konum']) : null;
    $renk    = isset($body['renk']) ? trim((string)$body['renk']) : '#1d4ed8';

    try {
        $db = db();
        try {
            $db->exec("
                CREATE TABLE IF NOT EXISTS havuzlar (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    ad VARCHAR(120) NOT NULL,
                    uzunluk VARCHAR(20) NOT NULL DEFAULT '25',
                    kulvar VARCHAR(20) DEFAULT NULL,
                    konum VARCHAR(200) DEFAULT NULL,
                    renk VARCHAR(20) DEFAULT '#1d4ed8',
                    olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    guncelleme DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci
            ");
        } catch (PDOException $e) {}
        $stmt = $db->prepare('INSERT INTO havuzlar (ad, uzunluk, kulvar, konum, renk) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$ad, $uzunluk, $kulvar ?: null, $konum ?: null, $renk]);
        $id = (int)$db->lastInsertId();
        jsonBasari(['id' => $id, 'ad' => $ad], 'Havuz kaydedildi.');
    } catch (PDOException $e) {
        jsonHata('Veritabanı hatası: ' . $e->getMessage(), 500);
    }
}

jsonHata('Yöntem desteklenmiyor', 405);
