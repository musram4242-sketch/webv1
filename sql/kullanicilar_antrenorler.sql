-- ================================================================
-- KULLANICILAR ve ANTRENORLER tablolari
-- OrcaWeb giris ve rol yonetimi
-- Calistirma: phpMyAdmin veya mysql < sql/kullanicilar_antrenorler.sql
-- ================================================================

-- 1. ANTRENORLER (sporcular tablosu bu tabloya FK ile bagli)
CREATE TABLE IF NOT EXISTS antrenorler (
  id          INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  ad          VARCHAR(80)    NOT NULL,
  soyad       VARCHAR(80)    NOT NULL,
  email       VARCHAR(120)   DEFAULT NULL,
  telefon     VARCHAR(20)    DEFAULT NULL,
  aktif       TINYINT(1)     NOT NULL DEFAULT 1,
  olusturma   DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  guncelleme  DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ant_aktif (aktif)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 2. KULLANICILAR (giris + rol: yonetici, antrenor, izleyici)
CREATE TABLE IF NOT EXISTS kullanicilar (
  id             INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  ad             VARCHAR(80)    NOT NULL,
  soyad          VARCHAR(80)    NOT NULL,
  kullanici_adi  VARCHAR(80)    NOT NULL,
  sifre_hash     VARCHAR(255)   NOT NULL,
  rol            ENUM('yonetici','antrenor','izleyici') NOT NULL DEFAULT 'izleyici',
  antrenor_id    INT UNSIGNED   DEFAULT NULL COMMENT 'Rol=antrenor ise bu antrenorler.id',
  aktif          TINYINT(1)     NOT NULL DEFAULT 1,
  son_giris      DATETIME       DEFAULT NULL,
  olusturma      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  guncelleme     DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_kullanici_adi (kullanici_adi),
  KEY idx_rol (rol),
  KEY idx_antrenor (antrenor_id),
  CONSTRAINT fk_ku_antrenor FOREIGN KEY (antrenor_id)
    REFERENCES antrenorler(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Not: "yonetici" kullanici ilk giris denemesinde giris.php tarafindan
-- (sifre: admin123) otomatik olusturulur; bu SQL'i calistirdiktan sonra
-- giris.php sayfasina gidip yonetici / admin123 ile giris yapin.
