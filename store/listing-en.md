# VIZORA Clinic - Arabic Appointment Booking (PHP)

**Live demo:** https://volex960.github.io/vizora-clinic/demo/
**Source:** https://github.com/volex960/vizora-clinic

## Description
VIZORA Clinic is a booking system in plain PHP for a clinic, lab, dental practice or small medical center. The patient picks a service, a day and an available time, and gets a booking number with a printable confirmation. The admin panel shows today's appointments, the next appointments, expected revenue and the busiest services. Opening hours, service durations and the number of bookings per slot control what the public page offers, so double bookings cannot happen. The interface is Arabic RTL and works on a phone. No framework, no Composer, no database server: data lives in one SQLite file that creates itself on the first run.

On the first run the app asks you to create your own admin account (name, email, password of 8 characters or more) and signs you in. No default password is shipped and there is no public sign-up route.

## Highlights
1. Public booking page: service, day and free slot in three steps, with a booking number and a printable confirmation page.
2. Double bookings are blocked: slot length, capacity per slot and opening hours are enforced on the server.
3. Admin dashboard: appointments today, next appointments, pending confirmations, expected revenue.
4. Appointment list with filters by date and status, and CSV export.
5. Services manager: name, duration, price and sort order.
6. Weekly opening hours per day, including closed days.
7. Settings for clinic name, phone, address, tax number and booking window.
8. Arabic RTL interface with no libraries, works on mobile.
9. Security: CSRF token on every form, hashed passwords, HttpOnly session cookie, protected database folder, first-run admin setup with no shipped password.

## Requirements
PHP 8.0+ with PDO SQLite (MySQL schema included for manual setup). Works on ordinary shared hosting.

## Not included
Patient medical records, prescriptions, invoicing or payments, SMS or WhatsApp sending, multiple staff accounts, updates and support.

## Install
Upload the files, make `db/` writable, open `index.php`. On the first run open `admin/login.php`: the app asks you to create your own admin account (name, email, password of 8+ characters) and signs you in. No default password is shipped. Full steps in the README.

## Files in the package
index.php, confirm.php, admin/, inc/, assets/, db/, install.php, README.md, README.en.md, CHANGELOG.md, LICENSE, VERSION, docs/screens/.
