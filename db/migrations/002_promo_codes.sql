CREATE TABLE promo_codes (
    code TEXT PRIMARY KEY COLLATE NOCASE NOT NULL CHECK (length(trim(code)) > 0),
    discount_percent INTEGER NOT NULL CHECK (typeof(discount_percent) = 'integer' AND discount_percent BETWEEN 1 AND 100),
    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    expires_at TEXT
);

ALTER TABLE orders ADD COLUMN original_amount INTEGER;
ALTER TABLE orders ADD COLUMN promo_code TEXT;
ALTER TABLE orders ADD COLUMN discount_amount INTEGER NOT NULL DEFAULT 0 CHECK (discount_amount >= 0);

UPDATE orders SET original_amount = amount;
