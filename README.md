# Northstar Bank System (XAMPP demo)

Core PHP 8 + PDO + MySQL demonstration application. This is not a real bank or suitable for production financial services.

## Files

```text
bank_system/
├── action.php
├── confirm-transfer.php
├── dashboard.php
├── index.php
├── login.php
├── logout.php
├── register.php
├── transactions.php
├── verify.php
├── admin/{action.php,index.php,login.php,logout.php,transactions.php,users.php}
├── assets/css/app.css
├── config/{db.php,limits.php,mail.php}
├── database.sql (also copied to database/database.sql)
├── includes/{bootstrap.php,footer.php,functions.php,header.php}
└── vendor/ (PHPMailer; bundled if present, otherwise install with Composer)
```

## Run in XAMPP

1. Put this folder under `C:\xampp\htdocs` (for example, `C:\xampp\htdocs\banking-system`).
2. Start Apache and MySQL in XAMPP Control Panel. Wait until MySQL shows **Running**.
3. Visit `http://localhost/phpmyadmin`, select Import, and choose `database.sql`. The script creates and selects `bank_system` itself.
4. The defaults are host `127.0.0.1`, port `3406`, database `bank_system`, user `root`, and a blank password. This XAMPP setup uses port `3406` because Windows denied MySQL's bind on `3306`. Override these settings with `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` in the PHP/Apache environment when needed.
5. Copy `config/mail.example.php` to `config/mail.local.php` and edit the local copy for Gmail. Enable 2-Step Verification on the Google account, create an App Password, then put the Gmail address and the 16-character App Password in the two constants. Do not use your normal Google password. `config/mail.local.php` is ignored by Git so credentials do not get published.
6. PHPMailer is included here under `vendor/phpmailer/src/`. For a fresh copy without `vendor/`, either run `composer require phpmailer/phpmailer` from the project folder, or download PHPMailer's source and place `PHPMailer.php`, `SMTP.php`, and `Exception.php` in `vendor/phpmailer/src/`.
7. Open `http://localhost/bank_system/`. Admin: `http://localhost/bank_system/admin/login.php`, `admin@bank.local` / `password`. Change the seeded admin password before any non-local use.
8. Register a user, verify the emailed OTP, then approve the user from the Admin panel. Transfer amounts of ৳10,000 or more require a second OTP.

Gmail SMTP uses `smtp.gmail.com`, STARTTLS, port `587`. To create an App Password, first enable 2-Step Verification in your Google Account, then open Google Account → Security → App passwords and create one. Google only offers App Passwords on eligible accounts; use the generated 16-character password, not your normal Gmail password. PHP's `pdo_mysql` extension must be enabled in XAMPP. Set the transfer OTP threshold in `config/limits.php`.

### If the site says “Database unavailable”

- Open XAMPP Control Panel and start **MySQL**. The error `SQLSTATE[HY000] [2002] ... actively refused it` usually means no MySQL server is listening at the configured host and port.
- If MySQL will not start, check XAMPP's MySQL logs and resolve the port conflict, or configure the app to use the port MySQL is actually listening on with `DB_PORT`.
- Confirm the `bank_system` database has been imported and that the DB settings above match your MySQL account.
- Reload the page. The app now returns a readable service error instead of exposing a PDO stack trace when the database is unavailable.

Bootstrap CSS/JS load from jsDelivr, so the browser needs internet access for styling. For fully offline use, download Bootstrap 5 and serve it from `assets/`.
