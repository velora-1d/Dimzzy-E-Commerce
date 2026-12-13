<p align="center">
  <img src="docs/assets/velora-logo.jpg" alt="Velora ID" width="180" />
</p>

# Velora E-Commerce

**Commercial Release v1.0.0** - Distributed by **Velora ID** (*Your Digital Solution Partner*)

E-Commerce platform with gamification-based coupon system and QRIS payment integration.

## Preview aplikasi dan stack

Tampilan `/admin/login` diambil dari aplikasi lokal pada 13 Desember 2026, tanpa login atau data operasional. Integrasi eksternal dan alur setelah login belum diuji pada preview ini.

![Preview Velora E-Commerce](docs/assets/ui-preview.png)

### Stack diagram

![Stack Velora E-Commerce](docs/assets/stack-diagram.png)

Diagram menunjukkan dependensi yang dideklarasikan di `package.json` dan `composer.json`. Garis putus-putus menunjukkan hubungan dependensi, bukan bukti panggilan runtime atau deployment.

| Komponen | Versi/rentang pada manifest |
|---|---|
| PHP / Blade | `^8.2` |
| Laravel | `^12.0` |
| Eloquent | `^12.0` |
| Tailwind CSS | `^4.0.0` |
| Vite | `^7.0.7` |

Lihat [hasil verifikasi preview](docs/VERIFICATION.md) dan [sumber aset diagram](docs/ASSET-SOURCES.md). Folder paket ini bernama `Velora-E-Commerce`; nama remote GitHub pada panduan clone mengikuti repositori asal.

## Overview

Dimzzy is a Laravel-based e-commerce application that rewards customers with discount coupons for playing mini-games. The platform integrates with YoGateway for QRIS payment processing.

## Key Features

### E-Commerce
- Product catalog and management
- Shopping cart system
- Checkout process with coupon support
- Order tracking and management

### Gamification System
- Mini-games (Ping Pong, Snake)
- Score-based reward mechanism
- Automatic coupon generation
- Daily earning limits (3 coupons per day)
- 7-day coupon validity period

### Payment Integration
- YoGateway QRIS payment gateway
- Real-time payment status verification
- Automatic order confirmation
- Mobile-optimized payment interface

### Coupon Management
- Dynamic discount calculation (5-45% based on score)
- Unique coupon code generation (GAME-XXXXX format)
- Expiration and usage tracking
- Minimum purchase requirements

## Technical Stack

- **Framework:** Laravel 12
- **PHP Version:** 8.2+
- **Database:** MySQL 8.0+
- **Frontend:** Blade Templates, Bootstrap 5, jQuery
- **Payment Gateway:** YoGateway API
- **Web Server:** Nginx with PHP-FPM

## System Requirements

- PHP >= 8.2
- Composer
- MySQL >= 8.0 or MariaDB >= 10.5
- Node.js and NPM
- Git

## Installation

### Local Development Setup

```bash
git clone --branch commercial https://github.com/velora-1d/Dimzzy-E-Commerce.git
cd Dimzzy-E-Commerce

composer install
npm install

cp .env.example .env
php artisan key:generate

# Configure database credentials in .env
php artisan migrate

php artisan serve
npm run dev
```

### Production Deployment

1. **Server & PHP Extensions:** Provision Nginx, MySQL 8.0+ (or MariaDB 10.5+), Composer, Node.js, and PHP 8.2+ with `fpm`, `mysql`, `mbstring`, `xml`, `bcmath`, `curl`, `zip`, and `gd`.
2. **Install & Build:**
   ```bash
   composer install --optimize-autoloader --no-dev
   npm ci && npm run build
   ```
3. **Environment & Permissions:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   # Set APP_ENV=production, APP_DEBUG=false, APP_URL, DB_*, and YOGATEWAY_API_KEY in .env
   chmod -R 775 storage bootstrap/cache
   ```
4. **Migrate & Optimize:**
   ```bash
   php artisan migrate --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan storage:link
   ```
5. **Web Server, SSL & Scheduler:** Point the Nginx `root` to `public/` with `try_files $uri $uri/ /index.php?$query_string;` forwarding `.php` requests to PHP-FPM, enable HTTPS (e.g., via Certbot), and optionally add `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1` to cron.

## Configuration

### Environment Variables

```env
APP_NAME=Dimzzy
APP_ENV=production
APP_URL=https://your-domain.com

DB_DATABASE=your_database
DB_USERNAME=your_username
DB_PASSWORD=your_password

YOGATEWAY_API_KEY=your_api_key
YOGATEWAY_BASE_URL=https://yogateway.web.id/api.php
```

## Application Flow

### Coupon Generation

1. User plays mini-game and achieves score >= 1000
2. System calculates discount: Score / 200 (maximum 45%)
3. Unique coupon code generated automatically
4. Coupon stored with 7-day expiration
5. User can view and manage coupons in dashboard

### Payment Process

1. Customer adds products to cart
2. Optional coupon application for discount
3. Checkout with customer information
4. QRIS code generation via YoGateway
5. Real-time payment status monitoring (3-second intervals)
6. Automatic order confirmation upon successful payment
7. Cart clearance and coupon usage marking

## Project Structure

```
app/
├── Http/Controllers/
│   ├── CartController.php
│   ├── CouponController.php
│   ├── PaymentController.php
│   └── ScoreMinigameController.php
├── Models/
│   ├── Coupon.php
│   ├── Order.php
│   ├── Payment.php
│   └── Products.php
├── Services/
│   └── YoGatewayService.php
└── Helpers/
    └── CartHelper.php

database/migrations/
├── create_coupons_table.php
├── create_orders_table.php
└── create_payments_table.php

resources/
├── views/
│   ├── cart.blade.php
│   ├── checkout.blade.php
│   ├── coupons/
│   ├── payment/
│   └── games/
└── js/
    └── pingpong.js
```

## Database Schema

### Coupons
Stores generated discount coupons with player information, game type, score, discount percentage, usage status, and expiration date.

### Orders
Contains customer details, purchased items (JSON), payment status, applied coupon, and YoGateway transaction reference.

### Payments
Tracks payment transactions with YoGateway response data, transaction IDs, amounts, and status updates.

## API Integration

### YoGateway Endpoints

**Create Payment**
```
GET https://yogateway.web.id/api.php?action=createpayment&apikey={key}&amount={amount}
```

**Check Status**
```
GET https://yogateway.web.id/api.php?action=checkstatus&apikey={key}&trxid={trxid}
```

## Testing

### Automated Test Suite

Run the Laravel/Pest test suite (uses in-memory SQLite by default via `phpunit.xml`):

```bash
php artisan test
```

### Manual Flow Verification

#### Coupon System Test
```bash
# Access game interface
http://localhost:8000/pingpong

# Play until score reaches 1000+
# Verify coupon generation
http://localhost:8000/my-coupons
```

#### Payment Flow Test
```bash
# Add products to cart
# Apply test coupon
# Complete checkout process
# Scan generated QRIS code
# Verify payment confirmation
```

## Security Considerations

- Environment variables for sensitive data
- CSRF protection on all forms
- SQL injection prevention via Eloquent ORM
- XSS protection through Blade templating
- Secure payment verification

## Contributing

1. Fork the repository
2. Create feature branch
3. Commit changes with clear messages
4. Push to branch
5. Submit pull request

## License

Commercial release notice: see [COMMERCIAL-LICENSE.md](COMMERCIAL-LICENSE.md) (final commercial terms `PENDING OWNER APPROVAL`).
Third-party open-source attributions: see [THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md).

## Original Author & Commercial Support

- **Original Author:** Mahinu Tsmann Awawi
- **Commercial Distributor:** Velora ID - *Your Digital Solution Partner*
  - **Website:** https://ve-lora.my.id
  - **GitHub:** https://github.com/velora-1d
  - **WhatsApp:** 085117776596
  - **Email:** velora648@gmail.com
  - **Location:** Bandung, Indonesia

## Acknowledgments

- Laravel Framework
- YoGateway Payment Gateway
- Bootstrap CSS Framework
- Font Awesome Icons

## Deployment guide

Build frontend assets with `npm run build`, point the PHP web server at `public/`, and configure a dedicated database, HTTPS, application key, and `APP_DEBUG=false`. Apply reviewed migrations through the release procedure after a backup. Configure YoGateway credentials through environment variables and verify checkout/webhooks in a sandbox before accepting payments.

## Troubleshooting

- Missing assets: verify `public/build/manifest.json` after the build and serve from `public/`.
- Database errors: check the configured PDO driver, database connection, and migration status.
- QRIS failures: check sandbox gateway configuration and callback handling. The documentation preview does not exercise payments.
