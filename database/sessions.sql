-- Complemento para sesiones compartidas en despliegues serverless.
CREATE TABLE IF NOT EXISTS web_sessions (
 id VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 payload LONGBLOB NOT NULL,
 expires_at BIGINT NOT NULL,
 INDEX(expires_at)
) ENGINE=InnoDB;
