<?php
// ================================================================
//  api/gruplar.php
//  GET  → grup listesi (havuzlar, sporcular dahil)
//  POST → yeni grup ekle (JSON: ad, havuzIds[], antrenorId, gunler[], saatler[], sporcuIds[], renk)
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
        $gruplar = [];
        try {
            $stmt = $db->query('SELECT id, ad, antrenor_id, gunler, saatler, renk FROM gruplar ORDER BY ad');
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $gid = (int)$row['id'];
                $havuzObje = [];
                $havuzAd = '';
                try {
                    $h = $db->prepare('SELECT h.id, h.ad, h.uzunluk, h.kulvar, h.konum, h.renk FROM grup_havuz gh JOIN havuzlar h ON h.id = gh.havuz_id WHERE gh.grup_id = ?');
                    $h->execute([$gid]);
                    while ($hr = $h->fetch(PDO::FETCH_ASSOC)) {
                        $havuzObje[] = ['id' => (int)$hr['id'], 'ad' => $hr['ad'], 'uzunluk' => $hr['uzunluk'] ?? '25', 'kulvar' => $hr['kulvar'] ?? '', 'konum' => $hr['konum'] ?? '', 'renk' => $hr['renk'] ?? '#1d4ed8'];
                        $havuzAd .= ($havuzAd ? ' + ' : '') . $hr['ad'] . ' (' . ($hr['uzunluk'] ?? '25') . 'm)';
                    }
                } catch (PDOException $e) {}
                $sporcular = [];
                try {
                    $s = $db->prepare('SELECT s.id, CONCAT(s.ad,\' \',s.soyad) AS ad, YEAR(s.dogum_tarihi) AS dogum FROM grup_sporcular gs JOIN sporcular s ON s.id = gs.sporcu_id WHERE gs.grup_id = ?');
                    $s->execute([$gid]);
                    while ($sr = $s->fetch(PDO::FETCH_ASSOC)) {
                        $sporcular[] = ['id' => (int)$sr['id'], 'ad' => $sr['ad'], 'dogum' => $sr['dogum']];
                    }
                } catch (PDOException $e) {}
                $antrenorAd = '';
                if (!empty($row['antrenor_id'])) {
                    $a = $db->prepare('SELECT ad, soyad FROM antrenorler WHERE id = ?');
                    $a->execute([$row['antrenor_id']]);
                    $ar = $a->fetch(PDO::FETCH_ASSOC);
                    if ($ar) $antrenorAd = $ar['ad'] . ' ' . $ar['soyad'];
                }
                $gunler = $row['gunler'] ? preg_split('/[\s,]+/', trim($row['gunler']), -1, PREG_SPLIT_NO_EMPTY) : [];
                $saatler = $row['saatler'] ? (json_decode($row['saatler'], true) ?: []) : [];
                if (is_string($row['saatler']) && strpos($row['saatler'], ' - ') !== false) {
                    $saatler = array_map('trim', explode('|', $row['saatler']));
                }
                $gruplar[] = [
                    'id' => $gid,
                    'ad' => $row['ad'],
                    'havuzlar' => $havuzObje,
                    'havuzAd' => $havuzAd ?: '-',
                    'antrenorAd' => $antrenorAd,
                    'gunler' => $gunler,
                    'saatler' => is_array($saatler) ? $saatler : [$saatler],
                    'sporcular' => $sporcular,
                    'renk' => $row['renk'] ?? '#D01C2A',
                ];
            }
        } catch (PDOException $e) {}
        jsonYanit(['gruplar' => $gruplar]);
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
        jsonHata('Grup adı zorunludur', 400);
    }

    $havuzIds = isset($body['havuzIds']) && is_array($body['havuzIds']) ? array_map('intval', $body['havuzIds']) : [];
    $antrenorId = isset($body['antrenorId']) ? (int)$body['antrenorId'] : null;
    if ($antrenorId <= 0) $antrenorId = null;
    $gunler = isset($body['gunler']) && is_array($body['gunler']) ? $body['gunler'] : [];
    $saatler = isset($body['saatler']) && is_array($body['saatler']) ? $body['saatler'] : [];
    $sporcuIds = isset($body['sporcuIds']) && is_array($body['sporcuIds']) ? array_map('intval', $body['sporcuIds']) : [];
    $renk = isset($body['renk']) ? trim((string)$body['renk']) : '#D01C2A';

    try {
        $db = db();
        $db->exec("CREATE TABLE IF NOT EXISTS gruplar (id INT UNSIGNED NOT NULL AUTO_INCREMENT, ad VARCHAR(120) NOT NULL, antrenor_id INT UNSIGNED DEFAULT NULL, gunler VARCHAR(100) DEFAULT NULL, saatler TEXT DEFAULT NULL, renk VARCHAR(20) DEFAULT '#D01C2A', olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, guncelleme DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->exec("CREATE TABLE IF NOT EXISTS grup_havuz (grup_id INT UNSIGNED NOT NULL, havuz_id INT UNSIGNED NOT NULL, PRIMARY KEY (grup_id, havuz_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->exec("CREATE TABLE IF NOT EXISTS grup_sporcular (grup_id INT UNSIGNED NOT NULL, sporcu_id INT UNSIGNED NOT NULL, PRIMARY KEY (grup_id, sporcu_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $stmt = $db->prepare('INSERT INTO gruplar (ad, antrenor_id, gunler, saatler, renk) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$ad, $antrenorId, implode(',', $gunler), json_encode($saatler), $renk]);
        $grupId = (int)$db->lastInsertId();

        foreach ($havuzIds as $hid) {
            if ($hid > 0) try { $db->prepare('INSERT INTO grup_havuz (grup_id, havuz_id) VALUES (?,?)')->execute([$grupId, $hid]); } catch (PDOException $e) {}
        }
        foreach ($sporcuIds as $sid) {
            if ($sid > 0) try { $db->prepare('INSERT INTO grup_sporcular (grup_id, sporcu_id) VALUES (?,?)')->execute([$grupId, $sid]); } catch (PDOException $e) {}
        }

        jsonBasari(['id' => $grupId, 'ad' => $ad], 'Grup kaydedildi.');
    } catch (PDOException $e) {
        jsonHata('Veritabanı hatası: ' . $e->getMessage(), 500);
    }
}

jsonHata('Yöntem desteklenmiyor', 405);
