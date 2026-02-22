<?php
// ================================================================
//  CIKIS  |  Oturumu kapatir, giris sayfasina yonlendirir
// ================================================================
require_once __DIR__ . '/config.php';

kullaniciCikis();
header('Location: giris.php');
exit;
