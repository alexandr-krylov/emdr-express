ALTER TABLE promo_codes RENAME TO old_promo_codes;

CREATE TABLE promo_codes (
    code TEXT PRIMARY KEY COLLATE NOCASE NOT NULL CHECK (length(trim(code)) > 0),
    multiplier REAL NOT NULL CHECK (typeof(multiplier) = 'real' AND multiplier > 0 AND multiplier <= 1)
);

INSERT INTO promo_codes (code, multiplier)
SELECT code, (100 - discount_percent) / 100.0
FROM old_promo_codes
WHERE is_active = 1 AND (expires_at IS NULL OR datetime(expires_at) > CURRENT_TIMESTAMP);

DROP TABLE old_promo_codes;
