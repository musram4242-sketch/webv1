-- ================================================================
-- HAVUZLAR ve GRUPLAR (yeni-grup.html)
-- Calistirma: once kurulum_tum.sql veya antrenorler tablosu olmali
-- ================================================================

-- HAVUZLAR
CREATE TABLE IF NOT EXISTS havuzlar (
  id          INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  ad          VARCHAR(120)  NOT NULL,
  uzunluk     VARCHAR(20)   NOT NULL DEFAULT '25',
  kulvar      VARCHAR(20)   DEFAULT NULL,
  konum       VARCHAR(200)  DEFAULT NULL,
  renk        VARCHAR(20)   DEFAULT '#1d4ed8',
  olusturma   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  guncelleme  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- GRUPLAR (antrenorler FK)
CREATE TABLE IF NOT EXISTS gruplar (
  id            INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  ad            VARCHAR(120)   NOT NULL,
  antrenor_id   INT UNSIGNED   DEFAULT NULL,
  gunler        VARCHAR(100)   DEFAULT NULL COMMENT 'Pzt,Sal,Car...',
  saatler       TEXT           DEFAULT NULL COMMENT 'JSON veya metin',
  renk          VARCHAR(20)    DEFAULT '#D01C2A',
  olusturma     DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  guncelleme    DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_gr_antrenor (antrenor_id),
  CONSTRAINT fk_gr_antrenor FOREIGN KEY (antrenor_id)
    REFERENCES antrenorler(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- GRUP-HAVUZ (bir grup birden fazla havuz kullanabilir)
CREATE TABLE IF NOT EXISTS grup_havuz (
  grup_id   INT UNSIGNED NOT NULL,
  havuz_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (grup_id, havuz_id),
  KEY idx_gh_havuz (havuz_id),
  CONSTRAINT fk_gh_grup FOREIGN KEY (grup_id) REFERENCES gruplar(id) ON DELETE CASCADE,
  CONSTRAINT fk_gh_havuz FOREIGN KEY (havuz_id) REFERENCES havuzlar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- GRUP-SPORCU (bir grupta birden fazla sporcu)
CREATE TABLE IF NOT EXISTS grup_sporcular (
  grup_id   INT UNSIGNED NOT NULL,
  sporcu_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (grup_id, sporcu_id),
  KEY idx_gs_sporcu (sporcu_id),
  CONSTRAINT fk_gs_grup FOREIGN KEY (grup_id) REFERENCES gruplar(id) ON DELETE CASCADE,
  CONSTRAINT fk_gs_sporcu FOREIGN KEY (sporcu_id) REFERENCES sporcular(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
