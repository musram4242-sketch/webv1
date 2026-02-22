<?php
// ================================================================
//  ORCA SWIM CLUB  |  Merkezi Konfigürasyon
//  Dosya: config.php
//  Konum: Site köküne koyun (index.php ile ayni dizin)
// ================================================================
//  KULLANIM:
//    Her PHP dosyasinin en ustune ekleyin:
//    require_once __DIR__ . '/config.php';
// ================================================================

// ----------------------------------------------------------------
//  ORTAM  (production | development)
//  Canli sunucuda 'production' yapın — hata mesajlari gizlenir
// ----------------------------------------------------------------
define('ENV', 'development');

if (ENV === 'development') {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

// ----------------------------------------------------------------
//  VERİTABANI
// ----------------------------------------------------------------
define('DB_HOST',    'localhost');
define('DB_NAME',    'rkursun_orcaweb');           // WAMP: phpMyAdmin'den orcaweb veritabani olusturun
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');           // DSN icin karakter seti (collation ayri: utf8mb4_turkish_ci)
define('DB_PORT',    3306);

// ----------------------------------------------------------------
//  UYGULAMA
// ----------------------------------------------------------------
define('APP_NAME',    'Orca Swim Club');
define('APP_VERSION', '1.0.0');
define('APP_URL',     'https://orcaswim.com');   // Canli URL (sondaki / olmadan)
define('APP_LANG',    'tr');
define('TIMEZONE',    'Europe/Istanbul');

date_default_timezone_set(TIMEZONE);
setlocale(LC_ALL, 'tr_TR.UTF-8', 'tr_TR', 'Turkish');

// ----------------------------------------------------------------
//  SESSION
// ----------------------------------------------------------------
define('SESSION_NAME',     'orca_session');
define('SESSION_LIFETIME', 28800);   // 8 saat (saniye)
// Cookie path: tum sitenin koku (alt dizinde calisiyorsa /OrcaWeb/ gibi) - cookie her istekte gonderilsin
$script = $_SERVER['SCRIPT_NAME'] ?? '';
if (preg_match('#^(.+)/api/.#', $script, $m)) {
    define('SESSION_PATH', $m[1] . '/');  // api'den cagrildi: /OrcaWeb/
} elseif (preg_match('#^(.+)/[^/]+\.php$#', $script, $m)) {
    define('SESSION_PATH', $m[1] . '/');  // giris.php vb: /OrcaWeb/
} else {
    define('SESSION_PATH', '/');
}

// ----------------------------------------------------------------
//  DOSYA YÜKLEME
// ----------------------------------------------------------------
define('UPLOAD_BASE',           __DIR__ . '/uploads');
define('UPLOAD_FOTOGRAFLAR',    UPLOAD_BASE . '/fotograflar');       // Sporcu profil fotograflari
define('UPLOAD_KAYIT_FORMLARI', UPLOAD_BASE . '/kayit-formlari');    // Kayit formlari (PDF/gorsel)
define('UPLOAD_SAGLIK',         UPLOAD_BASE . '/saglik-raporlari');  // Saglik raporlari
define('UPLOAD_ANTRENMAN',      UPLOAD_BASE . '/antrenman-programlari'); // Antrenman plan dosyalari
define('UPLOAD_DIGER',          UPLOAD_BASE . '/diger');             // Diger belgeler
define('UPLOAD_MAX_SIZE',       10 * 1024 * 1024);                   // 10 MB

// Kategori → klasor eslestirmesi (PHP'de kolayca kullanmak icin)
define('UPLOAD_KLASORLER', serialize([
    'fotograf'      => UPLOAD_FOTOGRAFLAR,
    'kayit_formu'   => UPLOAD_KAYIT_FORMLARI,
    'saglik'        => UPLOAD_SAGLIK,
    'antrenman'     => UPLOAD_ANTRENMAN,
    'diger'         => UPLOAD_DIGER,
]));

// İzin verilen dosya türleri
define('UPLOAD_ALLOWED_MIME', serialize([
    'image/jpeg', 'image/png', 'image/gif', 'image/webp',
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
]));

// ----------------------------------------------------------------
//  GÜVENLİK
// ----------------------------------------------------------------
define('CSRF_TOKEN_NAME', 'orca_csrf');
define('BCRYPT_COST',     12);         // password_hash() maliyet parametresi
define('LOGIN_MAX_RETRY', 5);          // Basarisiz giris deneme limiti
define('LOGIN_LOCKOUT',   900);        // Kilitleme suresi: 15 dakika (saniye)

// ----------------------------------------------------------------
//  VERİTABANI BAĞLANTISI  (PDO)
// ----------------------------------------------------------------
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            DB_HOST, DB_PORT, DB_NAME
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_turkish_ci",
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            if (ENV === 'development') {
                die('<pre style="color:red">Veritabani baglanti hatasi: ' . $e->getMessage() . '</pre>');
            } else {
                http_response_code(503);
                die('Sistem gecici olarak kullanim disi. Lutfen daha sonra tekrar deneyin.');
            }
        }
    }

    return $pdo;
}

// ----------------------------------------------------------------
//  SESSION YARDIMCILARI
// ----------------------------------------------------------------
function sessionBaslat(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => SESSION_PATH,
            'secure'   => (ENV === 'production'),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }
}

function girisYapilmis(): bool
{
    sessionBaslat();
    return isset($_SESSION['kullanici_id']) && !empty($_SESSION['kullanici_id']);
}

function girisGerektir(string $yonlendirme = '/giris.php'): void
{
    if (!girisYapilmis()) {
        header('Location: ' . $yonlendirme);
        exit;
    }
}

function mevcutKullanici(): ?array
{
    sessionBaslat();
    if (!isset($_SESSION['kullanici_id'])) {
        return null;
    }
    return [
        'id'           => $_SESSION['kullanici_id'],
        'ad'           => $_SESSION['kullanici_ad']    ?? '',
        'soyad'        => $_SESSION['kullanici_soyad'] ?? '',
        'rol'          => $_SESSION['kullanici_rol']   ?? 'izleyici',
        'antrenor_id'  => isset($_SESSION['antrenor_id']) ? (int)$_SESSION['antrenor_id'] : null,
    ];
}

function yoneticiMi(): bool
{
    $k = mevcutKullanici();
    return $k && $k['rol'] === 'yonetici';
}

function antrenorMu(): bool
{
    $k = mevcutKullanici();
    return $k && in_array($k['rol'], ['yonetici', 'antrenor'], true);
}

// ----------------------------------------------------------------
//  CSRF KORUMASI
// ----------------------------------------------------------------
function csrfToken(): string
{
    sessionBaslat();
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function csrfKontrol(): void
{
    $gelen = $_POST[CSRF_TOKEN_NAME]
          ?? $_SERVER['HTTP_X_CSRF_TOKEN']
          ?? '';

    if (!hash_equals(csrfToken(), $gelen)) {
        http_response_code(403);
        die(json_encode(['hata' => 'Gecersiz istek (CSRF).']));
    }
}

// ----------------------------------------------------------------
//  JSON YARDIMCILARI  (API endpoint'leri icin)
// ----------------------------------------------------------------
function jsonYanit(array $veri, int $kod = 200): void
{
    http_response_code($kod);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($veri, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function jsonHata(string $mesaj, int $kod = 400): void
{
    jsonYanit(['basari' => false, 'hata' => $mesaj], $kod);
}

function jsonBasari(array $veri = [], string $mesaj = 'Islem basarili'): void
{
    jsonYanit(array_merge(['basari' => true, 'mesaj' => $mesaj], $veri));
}

// ----------------------------------------------------------------
//  GİRİŞ / ÇIKIŞ  (api/giris.php ve api/cikis.php icin)
// ----------------------------------------------------------------
function kullaniciGiris(int $id, string $ad, string $soyad, string $rol, ?int $antrenor_id = null): void
{
    sessionBaslat();
    session_regenerate_id(true);
    $_SESSION['kullanici_id']    = $id;
    $_SESSION['kullanici_ad']    = $ad;
    $_SESSION['kullanici_soyad'] = $soyad;
    $_SESSION['kullanici_rol']   = $rol;
    $_SESSION['antrenor_id']     = $antrenor_id;
    $_SESSION['giris_zamani']    = time();

    // Son giris zamanini guncelle
    db()->prepare('UPDATE kullanicilar SET son_giris = NOW() WHERE id = ?')
         ->execute([$id]);
}

function kullaniciCikis(): void
{
    sessionBaslat();
    $_SESSION = [];
    session_destroy();
    setcookie(SESSION_NAME, '', time() - 3600, SESSION_PATH);
}

// ----------------------------------------------------------------
//  DOSYA YÜKLEME YARDIMCISI
//  Kullanim: dosyaYukle($_FILES['dosya'], 'saglik', $sporcu_id)
// ----------------------------------------------------------------
function dosyaYukle(array $dosya, string $kategori, int $altId): array
{
    if ($dosya['error'] !== UPLOAD_ERR_OK) {
        return ['basari' => false, 'hata' => 'Dosya yuklenemedi (hata kodu: ' . $dosya['error'] . ')'];
    }

    if ($dosya['size'] > UPLOAD_MAX_SIZE) {
        return ['basari' => false, 'hata' => 'Dosya boyutu 10 MB sinirini asiyor'];
    }

    $izinliMime = unserialize(UPLOAD_ALLOWED_MIME);
    $gercekMime = mime_content_type($dosya['tmp_name']);
    if (!in_array($gercekMime, $izinliMime, true)) {
        return ['basari' => false, 'hata' => 'Izin verilmeyen dosya turu: ' . $gercekMime];
    }

    // Kategori → klasor
    $klasorler  = unserialize(UPLOAD_KLASORLER);
    $anaKlasor  = $klasorler[$kategori] ?? UPLOAD_DIGER;
    $hedefDir   = $anaKlasor . '/' . $altId;

    if (!is_dir($hedefDir)) {
        mkdir($hedefDir, 0755, true);
    }

    $uzanti          = strtolower(pathinfo($dosya['name'], PATHINFO_EXTENSION));
    $dosyaAdiSunucu  = bin2hex(random_bytes(12)) . '_' . time() . '.' . $uzanti;
    $hedef           = $hedefDir . '/' . $dosyaAdiSunucu;

    if (!move_uploaded_file($dosya['tmp_name'], $hedef)) {
        return ['basari' => false, 'hata' => 'Dosya kaydedilemedi'];
    }

    // Site kokune gore goreceli yol (veritabanina kaydedilecek)
    $goreciYol = str_replace(__DIR__ . '/', '', $hedef);

    return [
        'basari'          => true,
        'dosya_adi'       => basename($dosya['name']),
        'dosya_adi_sunucu'=> $dosyaAdiSunucu,
        'dosya_yol'       => $goreciYol,
        'dosya_tur'       => $gercekMime,
        'boyut'           => $dosya['size'],
    ];
}

// ----------------------------------------------------------------
//  GENEL YARDIMCILAR
// ----------------------------------------------------------------

// XSS temizleme
function temizle(string $str): string
{
    return htmlspecialchars(strip_tags(trim($str)), ENT_QUOTES, 'UTF-8');
}

// Para formati: 1234.5 → ₺1.234,50
function paraFormat(float $tutar): string
{
    return '₺' . number_format($tutar, 2, ',', '.');
}

// Tarih formati: 2025-01-15 → 15.01.2025
function tarihFormat(string $tarih): string
{
    return date('d.m.Y', strtotime($tarih));
}

// Turkce ay adi
function ayAdi(int $ay): string
{
    $aylar = ['','Ocak','Subat','Mart','Nisan','Mayis','Haziran',
              'Temmuz','Agustos','Eylul','Ekim','Kasim','Aralik'];
    return $aylar[$ay] ?? '';
}
