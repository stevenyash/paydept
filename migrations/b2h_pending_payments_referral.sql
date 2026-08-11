-- Add B2H referral code column to pending_payments for reliable async callback tracking
ALTER TABLE pending_payments ADD COLUMN IF NOT EXISTS b2h_referral_code VARCHAR(255) NULL AFTER referral_code;

CREATE INDEX IF NOT EXISTS idx_pending_b2h_referral ON pending_payments(b2h_referral_code);
