<?php
// ================================================================
//  api/sporcu_durum.php
//  Sporcunun aktif/pasif durumunu günceller
//  POST JSON: { "sporcu_id": 12, "aktif": 1 }
// ================================================================
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: same-origin');
header('Access-Control-Allow-Methods: POST');

// Yalnızca POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonHata('Yalnızca POST desteklenir', 405);
}

// Oturum kontrolü
sessionBaslat();
if (!girisYapilmis()) {
    jsonHata('Oturum açmanız gerekiyor', 401);
}

// Yetki: yönetici veya antrenör
if (!antrenorMu()) {
    jsonHata('Bu işlem için yetkiniz yok', 403);
}

// CSRF
csrfKontrol();

// JSON body oku
$body = json_decode(file_get_contents('php://input'), true);
if (!$body) {
    jsonHata('Geçersiz JSON', 400);
}

$sporcuId = isset($body['sporcu_id']) ? (int)$body['sporcu_id'] : 0;
$aktif    = isset($body['aktif'])     ? ($body['aktif'] ? 1 : 0) : null;

if ($sporcuId <= 0 || $aktif === null) {
    jsonHata('sporcu_id ve aktif alanları zorunludur', 400);
}

try {
    $db = db();

    // Sporcunun var olduğunu kontrol et
    $stmt = $db->prepare('SELECT id, ad, soyad FROM sporcular WHERE id = ?');
    $stmt->execute([$sporcuId]);
    $sporcu = $stmt->fetch();

    if (!$sporcu) {
        jsonHata('Sporcu bulunamadı', 404);
    }

    // Güncelle
    $upd = $db->prepare('UPDATE sporcular SET aktif = ?, guncelleme = NOW() WHERE id = ?');
    $upd->execute([$aktif, $sporcuId]);

    jsonBasari([
        'sporcu_id' => $sporcuId,
        'ad'        => $sporcu['ad'] . ' ' . $sporcu['soyad'],
        'aktif'     => $aktif,
    ], ($aktif ? 'Sporcu aktif yapıldı' : 'Sporcu pasif yapıldı'));

} catch (PDOException $e) {
    jsonHata('Veritabanı hatası: ' . $e->getMessage(), 500);
}
