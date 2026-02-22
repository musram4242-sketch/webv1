<?php
// ================================================================
//  api/sporcular.php
//  Tüm sporcu listesini döner (aktif-sporcular.html için)
//  GET  → tüm sporcular
//  GET  ?aktif=1  → sadece aktifler
//  GET  ?aktif=0  → sadece pasifler
// ================================================================
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: same-origin');
header('Access-Control-Allow-Methods: GET');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonHata('Yalnızca GET desteklenir', 405);
}

sessionBaslat();
if (!girisYapilmis()) {
    jsonHata('Oturum açmanız gerekiyor', 401);
}

try {
    $db = db();
    $rows = [];

    try {
        $where  = '';
        $params = [];
        if (isset($_GET['aktif']) && $_GET['aktif'] !== '') {
            $where    = 'WHERE s.aktif = ?';
            $params[] = (int)$_GET['aktif'];
        }
        $sql = "
            SELECT s.id, s.ad, s.soyad,
                CONCAT(s.ad, ' ', s.soyad) AS tam_ad,
                YEAR(s.dogum_tarihi) AS dogum, s.dogum_tarihi,
                TIMESTAMPDIFF(YEAR, s.dogum_tarihi, CURDATE()) AS yas,
                s.cinsiyet, s.kan_grubu, s.aidat, s.aktif, s.foto_yol, s.kayit_tarihi,
                s.antrenor_id AS antrenorId,
                CONCAT(a.ad, ' ', a.soyad) AS antrenorAd,
                g.id AS grupId, g.ad AS grupAd, g.renk AS grupRenk, g.havuz_ad
            FROM sporcular s
            LEFT JOIN antrenorler a ON s.antrenor_id = a.id
            LEFT JOIN grup_sporcular gs ON gs.sporcu_id = s.id
            LEFT JOIN gruplar g ON gs.grup_id = g.id
            $where
            ORDER BY s.ad, s.soyad
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
    } catch (PDOException $e) {
        // Tablo yoksa bos liste don
    }

    $toplam = count($rows);
    $aktif  = count(array_filter($rows, function($r){ return (int)($r['aktif'] ?? 0) === 1; }));
    $pasif  = $toplam - $aktif;

    jsonBasari([
        'sporcular' => $rows,
        'sayim'     => ['toplam' => $toplam, 'aktif' => $aktif, 'pasif' => $pasif],
    ]);

} catch (PDOException $e) {
    jsonHata('Veritabanı hatası: ' . $e->getMessage(), 500);
}
