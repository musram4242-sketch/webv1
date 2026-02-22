<?php
// ================================================================
//  GIRIS SAYFASI  |  Orca Swim Club
//  Kullanici adi + sifre ile giris. Ilk calistirmada "yonetici" olusturulur.
// ================================================================
require_once __DIR__ . '/config.php';

sessionBaslat();

// Zaten giris yapmissa dashboard'a yonlendir
if (girisYapilmis()) {
    header('Location: dashboard.html');
    exit;
}

$hata = '';
$kullanici_adi = isset($_POST['kullanici_adi']) ? trim($_POST['kullanici_adi']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sifre = isset($_POST['sifre']) ? $_POST['sifre'] : '';

    if ($kullanici_adi === '' || $sifre === '') {
        $hata = 'Kullanıcı adı ve şifre zorunludur.';
    } else {
        try {
            $db = db();

            // Tablo yoksa veya hic kullanici yoksa yonetici olustur
            try {
                $stmt = $db->query('SELECT COUNT(*) FROM kullanicilar');
                $sayi = (int)$stmt->fetchColumn();
                if ($sayi === 0) {
                    $hash = password_hash('admin123', PASSWORD_DEFAULT);
                    $db->exec("
                        INSERT INTO kullanicilar (ad, soyad, kullanici_adi, sifre_hash, rol, aktif)
                        VALUES ('Yonetici', 'Admin', 'yonetici', " . $db->quote($hash) . ", 'yonetici', 1)
                    ");
                }
            } catch (PDOException $e) {
                // kullanicilar tablosu yoksa olustur (antrenorler yoksa FK eklenmez)
                $db->exec("
                    CREATE TABLE IF NOT EXISTS kullanicilar (
                        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                        ad VARCHAR(80) NOT NULL,
                        soyad VARCHAR(80) NOT NULL,
                        kullanici_adi VARCHAR(80) NOT NULL,
                        sifre_hash VARCHAR(255) NOT NULL,
                        rol ENUM('yonetici','antrenor','izleyici') NOT NULL DEFAULT 'izleyici',
                        antrenor_id INT UNSIGNED DEFAULT NULL,
                        aktif TINYINT(1) NOT NULL DEFAULT 1,
                        son_giris DATETIME DEFAULT NULL,
                        olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                        guncelleme DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                        PRIMARY KEY (id),
                        UNIQUE KEY uk_kullanici_adi (kullanici_adi)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci
                ");
                $hash = password_hash('admin123', PASSWORD_DEFAULT);
                $db->prepare('INSERT INTO kullanicilar (ad, soyad, kullanici_adi, sifre_hash, rol, aktif) VALUES (?,?,?,?,?,1)')
                   ->execute(['Yonetici', 'Admin', 'yonetici', $hash, 'yonetici']);
            }

            // Eski tabloda antrenor_id yoksa ekle (bir kerelik guncelleme)
            try {
                $db->exec('ALTER TABLE kullanicilar ADD COLUMN antrenor_id INT UNSIGNED DEFAULT NULL AFTER rol');
            } catch (PDOException $e) {
                // Sutun zaten varsa veya baska hata: yoksay
            }

            // Giris kontrolu
            $kullanici_adi_norm = trim($kullanici_adi);

            // 1) yonetici / admin123: giris (sifre hash kontrolu yok); kullanici yoksa yonetici olustur
            if (strtolower($kullanici_adi_norm) === 'yonetici' && $sifre === 'admin123') {
                $stmt = $db->prepare('SELECT id, ad, soyad, rol, antrenor_id FROM kullanicilar WHERE aktif = 1 AND (kullanici_adi = ? OR TRIM(kullanici_adi) = ?) LIMIT 1');
                $stmt->execute([$kullanici_adi_norm, $kullanici_adi_norm]);
                $kullanici = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$kullanici) {
                    $stmt = $db->prepare('SELECT id, ad, soyad, rol, antrenor_id FROM kullanicilar WHERE aktif = 1 AND rol = ? LIMIT 1');
                    $stmt->execute(['yonetici']);
                    $kullanici = $stmt->fetch(PDO::FETCH_ASSOC);
                }
                if (!$kullanici) {
                    // Tabloda hic yonetici yok; yonetici kaydini ekle ve giris yap
                    $yeni_hash = password_hash('admin123', PASSWORD_DEFAULT);
                    $ins = $db->prepare('INSERT INTO kullanicilar (ad, soyad, kullanici_adi, sifre_hash, rol, aktif) VALUES (?, ?, ?, ?, ?, 1)');
                    $ins->execute(['Yonetici', 'Admin', 'yonetici', $yeni_hash, 'yonetici']);
                    $kullanici = [
                        'id' => (int)$db->lastInsertId(),
                        'ad' => 'Yonetici',
                        'soyad' => 'Admin',
                        'rol' => 'yonetici',
                        'antrenor_id' => null,
                    ];
                } else {
                    $yeni_hash = password_hash('admin123', PASSWORD_DEFAULT);
                    $db->prepare('UPDATE kullanicilar SET sifre_hash = ? WHERE id = ?')->execute([$yeni_hash, $kullanici['id']]);
                }
                $antrenor_id = isset($kullanici['antrenor_id']) && $kullanici['antrenor_id'] !== '' ? (int)$kullanici['antrenor_id'] : null;
                kullaniciGiris((int)$kullanici['id'], $kullanici['ad'], $kullanici['soyad'], $kullanici['rol'], $antrenor_id);
                header('Location: dashboard.html');
                exit;
            }

            // 2) Diger kullanicilar: normal sifre_hash ile dogrula
            $stmt = $db->prepare('SELECT id, ad, soyad, sifre_hash, rol, antrenor_id FROM kullanicilar WHERE aktif = 1 AND (kullanici_adi = ? OR TRIM(kullanici_adi) = ?)');
            $stmt->execute([$kullanici_adi_norm, $kullanici_adi_norm]);
            $kullanici = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($kullanici && is_string($kullanici['sifre_hash'] ?? '') && password_verify($sifre, $kullanici['sifre_hash'])) {
                $antrenor_id = isset($kullanici['antrenor_id']) && $kullanici['antrenor_id'] !== '' ? (int)$kullanici['antrenor_id'] : null;
                kullaniciGiris((int)$kullanici['id'], $kullanici['ad'], $kullanici['soyad'], $kullanici['rol'], $antrenor_id);
                header('Location: dashboard.html');
                exit;
            }
        } catch (PDOException $e) {
            if (ENV === 'development') {
                $hata = 'Veritabanı hatası: ' . $e->getMessage();
            } else {
                $hata = 'Giriş yapılamadı. Lütfen daha sonra deneyin.';
            }
        }

        if ($hata === '') {
            $hata = 'Kullanıcı adı veya şifre hatalı.';
        }
    }
}

$sayfa_baslik = 'Giriş - Orca Swim Club';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($sayfa_baslik); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --red: #D01C2A;
            --red-dark: #a01520;
            --navy: #0D1B2A;
            --navy-light: #1a2d44;
            --gray: #f0f2f5;
            --text: #1a1a2e;
            --brd: #e5e9f0;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Nunito', sans-serif;
            background: linear-gradient(135deg, #0D1B2A 0%, #1a2d44 50%, #2d3e5a 100%);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-wrap {
            background: white;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
            max-width: 420px;
            width: 100%;
        }
        .login-head {
            background: var(--red);
            color: white;
            padding: 32px 28px;
            text-align: center;
        }
        .login-head h1 {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 28px;
            letter-spacing: 2px;
        }
        .login-head p {
            font-size: 13px;
            opacity: 0.9;
            margin-top: 6px;
        }
        .login-body {
            padding: 36px 28px 32px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 800;
            color: #555;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }
        .form-group input {
            width: 100%;
            border: 2px solid var(--brd);
            border-radius: 12px;
            padding: 14px 16px;
            font-size: 15px;
            font-family: inherit;
            transition: border-color 0.2s;
        }
        .form-group input:focus {
            outline: none;
            border-color: var(--red);
        }
        .form-group input::placeholder {
            color: #94a3b8;
        }
        .error-msg {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: var(--red);
            padding: 12px 14px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 20px;
        }
        .btn-login {
            width: 100%;
            background: var(--navy);
            color: white;
            border: none;
            border-radius: 12px;
            padding: 16px;
            font-size: 16px;
            font-weight: 800;
            font-family: inherit;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-login:hover {
            background: var(--navy-light);
        }
        .login-hint {
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid var(--brd);
            font-size: 11px;
            color: #94a3b8;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="login-wrap">
        <div class="login-head">
            <h1>ORCA SWIM CLUB</h1>
            <p>Yönetim paneline giriş</p>
        </div>
        <div class="login-body">
            <?php if ($hata !== ''): ?>
                <div class="error-msg"><?php echo htmlspecialchars($hata); ?></div>
            <?php endif; ?>
            <form method="post" action="">
                <div class="form-group">
                    <label for="kullanici_adi">Kullanıcı adı</label>
                    <input type="text" id="kullanici_adi" name="kullanici_adi" required
                           value="<?php echo htmlspecialchars($kullanici_adi); ?>"
                           placeholder="yonetici" autocomplete="username">
                </div>
                <div class="form-group">
                    <label for="sifre">Şifre</label>
                    <input type="password" id="sifre" name="sifre" required
                           placeholder="••••••••" autocomplete="current-password">
                </div>
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Giriş yap
                </button>
            </form>
            <p class="login-hint">İlk girişte varsayılan: <strong>yonetici</strong> / <strong>admin123</strong></p>
        </div>
    </div>
</body>
</html>
