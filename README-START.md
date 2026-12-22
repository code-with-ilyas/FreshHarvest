# FreshHarvest — Local Setup Guide

**Roman Urdu short version:** Ye guide batati hai ke project ko apne Laragon par
kaise chalana hai. Neeche commands copy-paste kar ke chalayen, phir browser me
site kholen aur Super Admin se login karen.

This is the **Phase 1 foundation** of FreshHarvest (Laravel 12): sign-in,
roles/permissions, shop settings, staff accounts, KPI dashboard and the
full database schema. Fruit modules are added in the next phases.

---

## Requirements

- PHP 8.4 (Laragon PHP 8.4.2 works)
- MySQL (Laragon)
- Composer
- Node.js + npm

## Steps

```bash
git pull
composer install
copy .env.example .env
php artisan key:generate
```

`.env` mein ye set karen:

```
APP_URL=http://freshharvest.test
DB_DATABASE=freshharvest
SUPER_ADMIN_NAME="Super Admin"
SUPER_ADMIN_EMAIL=superowner@freshharvest.local
SUPER_ADMIN_PASSWORD=<apna mazboot password>
SEED_DEMO=true
```

phpMyAdmin mein `freshharvest` database bana kar:

```bash
php artisan migrate --seed
npm install
npm run build
php artisan test
```

Browser mein `http://freshharvest.test` kholen (ya `php artisan serve`).

## Logins (demo, SEED_DEMO=true par)

| Role | Email | Password |
|---|---|---|
| Super Admin | `.env` wala email | `.env` wala password |
| Admin | owner@freshharvest.local | password |
| Manager | manager@freshharvest.local | password |
| Cashier | cashier@freshharvest.local | password |
| Stock Manager | stock@freshharvest.local | password |

Production par `SEED_DEMO=false` rakhen — sirf ek Super Admin bane ga.
