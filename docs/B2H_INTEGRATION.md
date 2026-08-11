# BitsHustleHubs (B2H) Integration

This directory contains the PayDebt Technologies integration with BitsHustleHubs (B2H) for cross-platform ambassador referral tracking.

## What Was Implemented

- **B2H API Client** (`src/B2H/B2HClient.php`) — Authenticated client for B2H management endpoints.
- **Webhook Signature Utilities** (`src/B2H/B2HSignature.php`) — HMAC-SHA256 signing/verification.
- **Conversion Tracker** (`src/B2H/B2HConversionTracker.php`) — Sends conversion webhooks to B2H and logs them locally.
- **Integration Helpers** (`src/B2H/helpers.php`) — Drop-in `trackB2HConversion()` function for existing payment flows.
- **Inbound Webhook Receiver** (`webhooks/b2h.php`) — Receives and verifies B2H outbound events.
- **Setup Script** (`scripts/b2h_setup.php`) — Registers PayDebt actions and configures referral rates.
- **Database Migration** (`migrations/b2h_integration.sql`) — Creates tables for conversions and inbound webhooks.

## Configuration

B2H credentials are in `.env`:

```env
B2H_BASE_URL=https://api.bitshustlehubs.co.ke
B2H_API_KEY=b2h_ca4baf52-b2f9-4dbb-b8f3-6dd445ef1e19
B2H_WEBHOOK_SECRET=whsec_test_paydebt_qwe123rty456asd789fgh012jkl345zxc678vbn901mnb234vcx567
B2H_PLATFORM_ID=ad06c2af-a7a0-4026-bbe6-c26fae29941c
B2H_WEBHOOK_URL=https://paydebttechsystems.co.ke/webhooks/b2h.php
```

## Setup Steps

1. **Run the database migration** to create B2H tracking tables and add the `b2h_referral_code` column to `pending_payments`:

   ```bash
   mysql -u zukbitso_paydebt -p zukbitso_paydebtdb < migrations/b2h_integration.sql
   ```

2. **Run the setup script** to register actions and configure rates:

   ```bash
   php scripts/b2h_setup.php
   ```

   This registers:
   - `DEBT_PAYMENT` — 10% commission
   - `CLAIM_SUBMISSION` — KES 50 fixed commission
   - `SUBSCRIPTION_SIGNUP` — KES 100 fixed commission

3. **Ensure the webhook endpoint is reachable** at `https://paydebttechsystems.co.ke/webhooks/b2h.php`.

## How It Works

- When a visitor lands with a B2H referral code (e.g., `?ref=AMB123_REF`), the code is stored in the `b2h_ref_track` cookie separately from local PayDebt referrals.
- When a payment is recorded in `pay.php`, `process_payment.php`, or `copayunsub.php`, the system sends a signed `DEBT_PAYMENT` conversion webhook to B2H.
- B2H credits the ambassador wallet based on the configured rate.
- B2H can send events (e.g., `action.approved`, `commission.paid`) back to `webhooks/b2h.php`.

## Files Modified

- `.env` — Added B2H credentials.
- `config/config.php` — Added `getB2HConfig()`.
- `index.php` — Routes B2H referral codes to the separate cookie.
- `track_referral.php` — Routes B2H referral codes to the separate cookie.
- `pay.php` — Sends B2H conversion after payment record.
- `process_payment.php` — Sends B2H conversion after successful callback.
- `copayunsub.php` — Sends B2H conversion after payment record.

## Logs

- `logs/b2h.log` — Outbound conversion webhook attempts.
- `logs/b2h_webhooks.log` — Inbound B2H webhook events.
- `logs/b2h_setup.log` — Setup script output.

## Testing

Test the inbound webhook signature verification:

```bash
curl -X POST https://paydebttechsystems.co.ke/webhooks/b2h.php \
  -H "Content-Type: application/json" \
  -H "X-B2H-Signature: test-signature" \
  -d '{"event_type":"commission.paid","platform_id":"ad06c2af-a7a0-4026-bbe6-c26fae29941c","timestamp":"2026-08-04T10:00:00Z","data":{"referral_id":"uuid","amount":100,"currency":"KES"}}'
```

Expected: `401` with `{"success": false, "message": "invalid signature"}`.

## Notes

- B2H actions require admin approval before rates become active.
- The integration stores B2H referral codes in the `pending_payments.b2h_referral_code` column so async M-Pesa callbacks can reliably send conversions even when the browser cookie is not present.
- For `pay.php` and `copayunsub.php`, conversions are sent when the payment record is created, consistent with existing local referral tracking.
