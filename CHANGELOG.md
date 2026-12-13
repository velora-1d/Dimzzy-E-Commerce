## 2026-12-14 — Bilingual documentation and feature previews

- Added matching Indonesian/English README files with language links and the owner logo.
- Added three browser captures of actual feature screens with route, revision and SHA-256 evidence.
- Updated verification notes; production integrations and prior QA/legal status remain unverified.

# Changelog

## Unreleased - 2026-12-13

- Add a local UI preview, a manifest-based stack diagram, asset sources, and verification evidence to the commercial README.
- Keep deployment, ZIP packaging, remote push, and final commercial terms pending.

All notable changes to **Dimzzy E-Commerce** for commercial release readiness are documented in this file.

## [1.0.0] - 2026-12-13

### Security & Hardening
- Removed hardcoded YoGateway API key fallback from `app/Services/YoGatewayService.php`; moved configuration to `config/services.php` (`services.yogateway`) backed by `.env`.
- Removed hardcoded database and root passwords from `deploy.sh` and sanitized server IP in `DEPLOYMENT.md`.
- Updated `database/migrations/2026_01_07_052532_create_admins_table.php` so default admin credentials are only seeded in `local`/`testing` environments or when `ADMIN_DEFAULT_PASSWORD` is explicitly configured.
- Added `YOGATEWAY_API_KEY` and `YOGATEWAY_BASE_URL` placeholders to `.env.example`.
- Hardened `PaymentController`:
  - Reconciles cart item prices from the `Products` database table at checkout to prevent stale or tampered session prices.
  - Enforces minimum positive payment amount (`>= 1`) and clamps discount totals.
  - Adds session-based idempotency guard to prevent duplicate pending orders/QRIS transactions on repeated submissions.
  - Enforces session ownership (`owned_orders`) on `checkStatus` and `success` endpoints to prevent IDOR.
  - Wraps payment confirmation and coupon `markAsUsed()` in `DB::transaction` with `lockForUpdate()` to prevent race conditions during polling.
  - Adds early return when an order is already `paid`.
- Hardened `CouponController`, `CartController`, and `ScoreMinigameController`:
  - Normalized coupon codes (`strtoupper(trim(...))`) and capped minigame score bounds.
  - Restricted `CouponController::apply` to coupons owned by the current session.
  - Redirected legacy `CartController::checkout` to `checkout.show` so payment cannot be bypassed.
  - Removed internal exception file/line details from `ScoreMinigameController` JSON error responses.
- Hardened Admin area:
  - Added session regeneration on `AdminAuthController::login` and session invalidation on `logout`.
  - Replaced `$request->all()` with `$request->only(['nama_produk', 'harga'])` in `AdminProductController`.
  - Fixed `AdminOrderController::update` status validation to match the database enum (`pending,paid,failed,expired`).
- Added route rate limiting (`throttle`) on score saving, coupon endpoints, and admin login.

### Documentation & Licensing
- Added `VERSION` (`1.0.0`), `COMMERCIAL-LICENSE.md`, `THIRD-PARTY-NOTICES.md`, and `CHANGELOG.md`.
- Updated `README.md` with Velora ID commercial distribution info, accurate setup, environment configuration, and testing instructions.

### Quality Assurance
- Added automated Pest feature tests covering payment, checkout, coupon validation/idempotency, and admin auth.
