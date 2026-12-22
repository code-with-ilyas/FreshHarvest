# FreshHarvest — Final Test Sheet (Laragon / MySQL)

Run after pulling Phases 9-11:
```
git pull
php artisan migrate
php artisan view:clear
npm install
npm run build
php artisan test
```
Expected: **113 passed**.

## Checks
- F1 Login as Super Admin, dashboard loads with real numbers.
- F2 Employees: add employee with photo, mark today's attendance, monthly summary shows counts.
- F3 Give advance Rs 5,000, pay salary — advance auto-deducted, net correct; same month again = blocked.
- F4 Reports: open each report, change dates (page reloads, no Apply button), Print auto-closes, Export CSV downloads.
- F5 Profit & Loss: net = gross - expenses - wastage (wastage once).
- F6 Settings: tax %, payment method toggles, printer width save correctly.
- F7 Backup: Download Backup (Super Admin), restore with wrong password = blocked; type RESTORE + correct password = restored, safety backup saved.
- F8 Activity Log: settings/salary/backup actions appear; Cashier cannot open it.
- F9 POS quick sale 0.500 KG, receipt prints, back on POS.
- F10 Mobile: sidebar drawer, employees/reports tables scroll, buttons one line.

Deploy only after this sheet passes on Laragon/MySQL, at owner's word.
