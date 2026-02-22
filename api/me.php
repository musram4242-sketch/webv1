<?php
// ================================================================
//  api/me.php  |  Oturum acik kullanicinin bilgilerini dondurur
//  GET → { "id", "ad", "soyad", "rol", "antrenor_id" }
// ================================================================
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: same-origin');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonHata('Yalnızca GET desteklenir', 405);
}

sessionBaslat();

$k = mevcutKullanici();
if (!$k) {
    jsonYanit(['giris' => false], 200);
    exit;
}

$antrenor_id = isset($k['antrenor_id']) ? (int)$k['antrenor_id'] : null;

jsonYanit([
    'giris'        => true,
    'id'           => (int)$k['id'],
    'ad'           => $k['ad'],
    'soyad'        => $k['soyad'],
    'rol'          => $k['rol'],
    'antrenor_id'  => $antrenor_id,
]);
