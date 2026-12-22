# FreshHarvest

**Freshness Meets Technology** — Premium Fruit Shop Management System
(POS + Inventory + Accounting), Laravel 12, Blade + Tailwind, MySQL,
Spatie Permission, Chart.js, Lucide icons.

## Status

Complete (Phases 1-11): home + login design, dashboard KPIs/charts,
categories/products, suppliers/purchases with FIFO landed-cost batches,
inventory/wastage, POS (decimal KG, split payments, thermal receipt),
customers/ledger/WhatsApp statement, expenses/daily cashbook,
employees/attendance/advances/salaries, 16 reports (print + CSV),
settings (tax, payment methods, printer, backup/restore), activity log.

## Local setup (Laragon)

See [README-START.md](README-START.md) for copy-paste steps.

## Conventions

- English UI, live search (no Filter/Apply buttons), 5 entries per page
- Asia/Karachi, PKR (Rs), DD-MM-YYYY
- Money `decimal(12,2)`, quantities `decimal(12,3)` (fractional KG exact)
- Production seed creates exactly one Super Admin from `.env`;
  demo staff only with `SEED_DEMO=true` outside production
