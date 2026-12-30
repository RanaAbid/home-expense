# Home Expenses

Simple home/family expense manager. PHP 8.2+, MySQL/MariaDB, Bootstrap 5. Runs on XAMPP/WAMP and shared cPanel hosting.

## XAMPP / WAMP (local)

1. Copy this folder to `htdocs` or `www` (example: `D:\wamp64\www\home-expense`).
2. Start Apache and MySQL.
3. Open `http://localhost/home-expense/install.php`.
4. Enter DB details (WAMP default: host `127.0.0.1`, user `root`, empty password, database `home_expenses`).
5. Create your admin name, email and password.
6. Login, then **delete `install.php`**.
7. Make sure `uploads/bills` is writable.

## cPanel shared hosting

1. Create a MySQL database and user. Give the user all privileges on that database.
2. Upload all files to `public_html` or a subfolder.
3. Ensure `uploads/bills` and `logs` are writable (755 or 775).
4. Visit `https://yourdomain.com/install.php`.
5. Enter the cPanel DB host (usually `localhost`), database name, user and password.
6. Create the admin account, then delete `install.php`.
7. Optional: copy `config/config.example.php` to `config/config.php` yourself if installer cannot write files.

## Monthly use

1. Add income.
2. Generate fixed bills and fill gas/electricity amounts.
3. Add daily expenses.
4. Mark bills paid.
5. Check dashboard balance, reports, and download a backup.

## Notes

- Currency display: PKR (`Rs 1,08,000`). Timezone: Asia/Karachi.
- Start month default: January 2027. No fake transactions are seeded.
- Optional demo file: `database/demo-data.sql` (never auto-imported).
- Libraries via CDN: Bootstrap 5.3, Bootstrap Icons, Chart.js, GSAP.
- Family role is view + add expense. Admin has full access.

## Optional Phase 2 (not built)

WhatsApp monthly reminder, separate family logins with permissions, wallet balances, recurring random expenses, bill due emails, PWA install.
