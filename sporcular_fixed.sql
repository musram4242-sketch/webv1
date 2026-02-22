-- ================================================================
-- 4. SPORCULAR
--    Sayfa : yeni-kayit.html, aktif-sporcular.html, sporcu-bilgi.html
--    JS key: orca_kayitli_sporcular, orca_sporcular_finans
--    Alanlar: id, ad, soyad, dogumTarihi, cinsiyet, tc, kan, okul,
--             adres, saglik, anneAd, anneTel, anneEmail,
--             babaAd, babaTel, babaEmail, acilAd, acilTel,
--             birincilVeli, antrenorId, grupId, aidat,
--             kayitTarihi, aktif, foto
--    ONCE: antrenorler tablosu olmali (sql/kullanicilar_antrenorler.sql)
-- ================================================================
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
  grup_id        INT UNSIGNED   DEFAULT NULL COMMENT 'JS: grupId',
  aidat          DECIMAL(8,2)   NOT NULL DEFAULT 0.00,
  kayit_tarihi   DATE           NOT NULL,
  aktif          TINYINT(1)     NOT NULL DEFAULT 1,
  foto_yol       VARCHAR(500)   DEFAULT NULL COMMENT 'Profil fotografi yolu: uploads/fotograflar/{id}/profil.jpg',
  notlar         TEXT           DEFAULT NULL,
  olusturma      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  guncelleme     DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_sp_antrenor FOREIGN KEY (antrenor_id)
    REFERENCES antrenorler(id) ON DELETE SET NULL,
  KEY idx_sp_aktif    (aktif),
  KEY idx_sp_antrenor (antrenor_id),
  KEY idx_sp_grup     (grup_id),
  KEY idx_sp_ad       (ad, soyad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
