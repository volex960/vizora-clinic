# VIZORA Clinic — appointment booking for clinics

A complete Arabic-first (RTL) booking system in plain PHP with no external libraries: a public booking page and an admin panel, mobile-first, running on SQLite or MySQL.

![Booking page](docs/screens/home.png)

## Features

**Public booking page**
- Three-step booking (service, day, time), no account required.
- Available slots generated from the clinic's weekly hours, service duration and per-slot capacity.
- Double-booking protection: availability is re-checked inside a database transaction on save.
- Auto booking reference (`CL-2026-0001`), printable confirmation page, WhatsApp handoff with a pre-filled message.
- Arabic RTL design, Tajawal font, built for phones first.

**Admin panel**
- Secure login (bcrypt hashes, CSRF protection on every form).
- Dashboard: today's appointments, next 7 days, pending count, expected revenue.
- Appointments: filter by date or status, search by name, phone or reference, confirm, complete, cancel, delete, Arabic-safe CSV export.
- Services CRUD with duration, price, order and visibility.
- Weekly working hours.
- Settings: clinic details, slot length, capacity, booking window, password change.

## Requirements

PHP 8.0+, `pdo_sqlite` or `pdo_mysql`. No Composer, no Node.

## Install

```bash
php -S 127.0.0.1:8000 -t .      # or upload to any PHP host
```

Open `install.php` to check requirements, then open `admin/login.php`. The SQLite database is created automatically and the app shows a **first-run setup screen**: choose a username and a password of 8+ characters and you are signed in. No default user or password ships with the package, the setup screen disappears once an account exists, and there is no public sign-up route.

For MySQL, import `db/schema.mysql.sql` and set `db_driver => 'mysql'` in `inc/config.php`.

Delete `install.php` after installing.

## Security

Prepared statements everywhere, CSRF tokens, escaped output, bcrypt passwords, and `.htaccess` rules that block `inc/`, `db/` and database files on Apache.

## License

Commercial single-site license, see [LICENSE](LICENSE). Reselling or redistributing the code is not allowed.

## Screenshots

| | |
|---|---|
| ![Booking](docs/screens/booking.png) | ![Confirmation](docs/screens/confirmation.png) |
| ![Dashboard](docs/screens/admin-dashboard.png) | ![Appointments](docs/screens/admin-appointments.png) |
