<?php
// ================================================================
//  api/csrf.php
//  JS tarafindan POST isteklerinde kullanilmak uzere CSRF token dondurur.
//  GET → { "token": "..." }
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

jsonYanit(['token' => csrfToken()]);
