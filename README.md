# FreshHarvest

**Freshness Meets Technology** — Premium Fruit Shop Management System
(POS + Inventory + Accounting), Laravel 12, Blade + Tailwind, MySQL,
Spatie Permission, Chart.js, Lucide icons.

## Status

Phase 1 foundation: authentication (registration closed), roles &
granular permissions, emerald design shell, shop settings, staff users,
honest KPI dashboard, and the full database schema (products, purchases,
FIFO batches, sales, wastage, stock movements, payments, employees,
activity log). Fruit modules are built phase by phase per the project
prompt: products → purchases/batches → inventory/FIFO/wastage → POS →
customers → accounting → employees → reports/settings.

## Local setup (Laragon)

See [README-START.md](README-START.md) for copy-paste steps.

## Conventions

- English UI, live search (no Filter/Apply buttons), 5 entries per page
- Asia/Karachi, PKR (Rs), DD-MM-YYYY
- Money `decimal(12,2)`, quantities `decimal(12,3)` (fractional KG exact)
- Production seed creates exactly one Super Admin from `.env`;
  demo staff only with `SEED_DEMO=true` outside production
