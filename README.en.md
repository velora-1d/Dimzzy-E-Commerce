<p align="center">
  <img src="docs/assets/velora-logo.jpg" alt="Velora ID" width="180" />
</p>

[Bahasa Indonesia](README.md) | [English](README.en.md)

# Velora E-Commerce

## Overview

An online store with a catalog, cart, coupons, and QRIS payment integration.

Velora ID, Your Digital Solution Partner. Bandung, Indonesia.

## Features

- Catalog, product details, cart, and checkout

- Ping Pong/Snake mini-games and score-based coupons

- Coupon management, expiry, and usage limits

- Orders, administration panel, and YoGateway integration

## Application previews

These screenshots show the running application with local demo data or sample content bundled in the repository. They do not verify live payment, messaging, AI, or production integrations.

### Dashboard / homepage

![Velora E-Commerce: Dashboard / homepage](docs/assets/overview.png)

### Main feature

![Velora E-Commerce: Main feature](docs/assets/feature-main.png)

### Results / data management

![Velora E-Commerce: Results / data management](docs/assets/feature-result.png)

[Verification notes](docs/VERIFICATION.md) · [Asset sources](docs/ASSET-SOURCES.md)

## Tech stack

![Velora E-Commerce: stack](docs/assets/stack-diagram.png)

| Component | Manifest version/range |
|---|---|
| `tailwindcss` | `^4.0.0` |
| `vite` | `^7.0.7` |
| `php` | `^8.2` |
| `laravel/framework` | `^12.0` |

## System requirements

Use Node.js and a package manager compatible with package.json and the lockfile. The local preview environment used Node.js 26.15.0; dependency failures remain documented rather than treated as compatibility guarantees.

- PHP ^8.2; Composer 2; PDO driver matching the configured database. Enable the extensions required by composer.lock. The preview host used PHP 8.5.13.

- A separate development/test database and local storage; configure external services only for the features you use.

## Installation

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate
```

## Environment

Review the complete .env.example before starting. Keep credentials out of Git and use a dedicated test database. Key settings include:

- `APP_KEY`

- `APP_URL`

- `DB_CONNECTION`

- `DB_HOST`

- `DB_PORT`

- `DB_DATABASE`

- `DB_USERNAME`

- `DB_PASSWORD`

- `YOGATEWAY_API_KEY`

- `YOGATEWAY_BASE_URL`

Optional storage, messaging, payment, and AI settings are described in the template. Enable only the integrations needed for your deployment.

## Database setup

Prepare a separate empty database. Review migrations, schemas, and seeders before running them; keep a baseline/backup so demo changes can be restored.

```bash
php artisan migrate
```

Create demo users through the supported signup/seeder/provisioning flow and verify their roles. Never use production records for screenshots or run a reset/fresh seeder against a populated production database.

## Running the application

```bash
php artisan serve
# In another terminal
npm run dev
```

Use the local address printed by the development server. Sign in with an account created in your test environment to view protected screens.

## Testing and verification

```bash
php artisan test
npm run build
```

The commands above are available checks, not a claim that every check passed. Use an isolated test database. Actual preview results, runtime blockers, and checks performed in this session are recorded in the verification notes.

## Deployment

Build frontend assets, serve the application from public/, and configure HTTPS, APP_ENV=production, APP_DEBUG=false, a unique application key, database access, storage, and workers where required. Apply reviewed migrations through a backed-up release procedure.

## Troubleshooting

- Database driver missing: match the installed extension/driver to the connection configuration and test environment.

- Missing table/column: check migration consistency with the current schema on an empty demo database.

- Login loads but the dashboard fails: check the account, roles, session, tenant configuration, and database access.

- Images or CSS fail to load: check the build, public/storage, asset sources, and CDN connectivity.

## License and attribution

[COMMERCIAL-LICENSE.md](COMMERCIAL-LICENSE.md) contains draft commercial terms with status PENDING OWNER APPROVAL. Preserve applicable open-source licenses and the notices in [THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md).

Original author/contributor credits retained from the previous README: Mahinu Tsmann Awawi.

Third-party product names and logos remain the property of their owners. Commercial pricing and marketing approval remain pending; documentation is not a legal or security certification.

## Support

Velora ID, Bandung, Indonesia.

- Website: https://ve-lora.my.id

- GitHub: https://github.com/velora-1d

- WhatsApp: https://wa.me/6285117776596

- Email: velora648@gmail.com
