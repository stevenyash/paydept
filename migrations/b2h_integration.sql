-- BitsHustleHubs (B2H) Integration Tables for PayDebt Technologies
-- Run this against the zukbitso_paydebtdb database.

CREATE TABLE IF NOT EXISTS b2h_conversions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    referral_code VARCHAR(255) NOT NULL,
    action VARCHAR(128) NOT NULL DEFAULT 'CONVERSION',
    platform_id CHAR(36) NOT NULL,
    conversion_status ENUM('PENDING', 'CONVERTED') NOT NULL,
    amount DECIMAL(12, 2) NULL,
    external_user_id VARCHAR(255) NULL,
    email VARCHAR(255) NULL,
    phone VARCHAR(50) NULL,
    payload JSON NOT NULL,
    response JSON NULL,
    http_code INT NULL,
    error_message TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS b2h_webhook_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(128) NOT NULL,
    platform_id CHAR(36) NULL,
    raw_payload TEXT NOT NULL,
    signature VARCHAR(255) NULL,
    signature_verified BOOLEAN DEFAULT FALSE,
    processed BOOLEAN DEFAULT FALSE,
    processing_notes TEXT NULL,
    received_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS b2h_action_registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(128) NOT NULL UNIQUE,
    display_name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    b2h_action_id CHAR(36) NULL,
    is_approved BOOLEAN DEFAULT FALSE,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_b2h_conversions_referral ON b2h_conversions(referral_code);
CREATE INDEX idx_b2h_conversions_external_user ON b2h_conversions(external_user_id);
CREATE INDEX idx_b2h_conversions_created ON b2h_conversions(created_at);
CREATE INDEX idx_b2h_webhook_events_type ON b2h_webhook_events(event_type);
CREATE INDEX idx_b2h_webhook_events_received ON b2h_webhook_events(received_at);
CREATE INDEX idx_b2h_action_registrations_name ON b2h_action_registrations(name);

-- Store B2H referral codes on pending payments for reliable async callback tracking
ALTER TABLE pending_payments ADD COLUMN IF NOT EXISTS b2h_referral_code VARCHAR(255) NULL AFTER referral_code;
CREATE INDEX IF NOT EXISTS idx_pending_b2h_referral ON pending_payments(b2h_referral_code);
