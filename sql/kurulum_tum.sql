-- ================================================================
-- ORCAWEB - TUM TABLOLAR (calistirma sirasi onemli)
-- 1) sql/kullanicilar_antrenorler.sql  -> antrenorler, kullanicilar
-- 2) sporcular_fixed.sql (veya asagidaki sporcular) -> sporcular
-- phpMyAdmin'de bu dosyayi secip "Git" ile calistirin;
-- veya once kullanicilar_antrenorler.sql sonra sporcular_fixed.sql
-- ================================================================

-- 1. ANTRENORLER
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

-- 2. KULLANICILAR
CREATE TABLE IF NOT EXISTS kullanicilar (
  id             INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  ad             VARCHAR(80)    NOT NULL,
  soyad          VARCHAR(80)    NOT NULL,
  kullanici_adi  VARCHAR(80)    NOT NULL,
  sifre_hash     VARCHAR(255)   NOT NULL,
  rol            ENUM('yonetici','antrenor','izleyici') NOT NULL DEFAULT 'izleyici',
  antrenor_id    INT UNSIGNED   DEFAULT NULL,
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

-- 3. SPORCULAR (antrenorler'e bagli)
CREATE TABLE IF NOT EXISTS sporcular (
  id             INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  ad             VARCHAR(80)    NOT NULL,
  soyad          VARCHAR(80)    NOT NULL,
  dogum_tarihi   DATE           NOT NULL,
  cinsiyet       ENUM('erkek','kadin','belirtilmemis') NOT NULL DEFAULT 'belirtilmemis',
  tc_kimlik      CHAR(11)       DEFAULT NULL,
  kan_grubu      ENUM('A+','A-','B+','B-','AB+','AB-','0+','0-','bilinmiyor') DEFAULT 'bilinmiyor',
  okul           VARCHAR(150)   DEFAULT NULL,
  adres          TEXT           DEFAULT NULL,
  saglik_notu    TEXT           DEFAULT NULL,
  anne_ad        VARCHAR(100)   DEFAULT NULL,
  anne_tel       VARCHAR(20)    DEFAULT NULL,
  anne_email     VARCHAR(120)   DEFAULT NULL,
  baba_ad        VARCHAR(100)   DEFAULT NULL,
  baba_tel       VARCHAR(20)    DEFAULT NULL,
  baba_email     VARCHAR(120)   DEFAULT NULL,
  acil_ad        VARCHAR(100)   DEFAULT NULL,
  acil_tel       VARCHAR(20)    DEFAULT NULL,
  birincil_veli  ENUM('anne','baba','acil') NOT NULL DEFAULT 'anne',
  antrenor_id    INT UNSIGNED   DEFAULT NULL,
  grup_id        INT UNSIGNED   DEFAULT NULL,
  aidat          DECIMAL(8,2)   NOT NULL DEFAULT 0.00,
  kayit_tarihi   DATE           NOT NULL,
  aktif          TINYINT(1)     NOT NULL DEFAULT 1,
  foto_yol       VARCHAR(500)   DEFAULT NULL,
  notlar         TEXT           DEFAULT NULL,
  olusturma      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  guncelleme     DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_sp_antrenor FOREIGN KEY (antrenor_id)
    REFERENCES antrenorler(id) ON DELETE SET NULL,
  KEY idx_sp_aktif (aktif),
  KEY idx_sp_antrenor (antrenor_id),
  KEY idx_sp_grup (grup_id),
  KEY idx_sp_ad (ad, soyad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
