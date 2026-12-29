# Bella Tavola

A complete, bilingual (English / Italian) restaurant website with an online reservation system and a secure admin panel. Built from scratch with plain PHP, MySQL, HTML5, CSS3 and JavaScript, with no frameworks.

![Home page](docs/screenshots/01-home.png)

## Features

### Public website
- Responsive, mobile-first design with a sticky header, scroll animations and a mobile slide-in menu
- English and Italian versions of every page, remembered between visits
- Dynamic menu loaded from the database, with instant category filtering and dietary tags
- Online reservations with live time-slot availability, opening-hours logic, capacity limits and duplicate protection
- Contact form saved to the database
- Testimonials slider, gallery with lightbox, About page with timeline
- Custom 404 page, SEO meta tags, Open Graph tags, XML sitemap and schema.org structured data

### Admin panel
- Secure login with brute-force lockout and automatic session timeout
- Dashboard with today's reservations, pending requests and unread messages
- Confirm, cancel, restore and delete reservations, with search, filters and pagination
- Read and manage contact messages
- Full menu management: add, edit and delete dishes, bilingual text, photo upload, show or hide, featured dishes
- Category manager with ordering
- Change-password page
- Email notifications to the restaurant and to guests (confirmed and cancelled), in the guest's language

## Security
- PDO prepared statements everywhere (SQL injection)
- Output escaping on all dynamic content (XSS)
- CSRF tokens on every form
- `password_hash()` / `password_verify()`, session ID regeneration on login, idle timeout
- Login lockout stored in the database (5 attempts per 15 minutes per IP)
- Image uploads validated by content (not by file name), re-named randomly, and stored in a folder where scripts cannot run
- Honeypot field, rate limiting on public forms, and email header-injection protection
- Server-side validation for everything, with client-side validation for convenience only
- `.htaccess` rules block direct access to code, SQL and storage folders

## Tech stack
HTML5, CSS3 (custom properties, grid, flexbox), vanilla JavaScript, PHP 8.1+, MySQL / MariaDB, PHPMailer (optional, for SMTP).

## Run it locally (XAMPP on Windows)

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Copy this project to `C:\xampp\htdocs\bella-tavola\`.
3. Open `http://localhost/phpmyadmin`, go to **Import**, and import these files **in this order**:
   1. `database/schema.sql` (creates the database and tables)
   2. `database/seed.sql` (sample menu, reviews, gallery and the demo admin)
4. Visit `http://localhost/bella-tavola/`.
5. Admin panel: `http://localhost/bella-tavola/admin/`

**Demo admin login** (from `seed.sql`, for local use only): username `admin`, password `BellaAdmin2026!`. Change it immediately in **Admin → Change password**, and never deploy with it.

Emails are saved as HTML files in `storage/mail/` by default, so no mail server is needed while developing.

### Photos
Photos are not included. Add your own images using the file names listed in `docs/images.md`, or the site shows a neutral placeholder.

## Deploying to a real host

1. Copy `includes/config.local.example.php` to `includes/config.local.php` and fill in the live database, domain and SMTP details.
2. Set `APP_ENV` to `production`.
3. Import the database, upload the files, and switch to the production `.htaccess` (HTTPS redirect).
4. Install PHPMailer into `includes/vendor/PHPMailer/` and set `MAIL_DRIVER` to `smtp`.

## Project structure

```
index.php, menu.php, about.php, gallery.php, reservations.php, contact.php, 404.php
includes/     configuration, database, helpers, translations, mail
actions/      form handlers (reservations, contact)
admin/        protected admin panel
assets/       CSS, JavaScript, images
database/     schema.sql, seed.sql
uploads/      admin-uploaded dish photos
storage/      development email output
```

## Customising for a client
Restaurant name, contact details and opening hours are set in `includes/config.php` (or `config.local.php`). Colours and fonts live in `assets/css/variables.css`. Interface text is in `includes/lang/en.php` and `includes/lang/it.php`. Menu, categories and photos are managed from the admin panel.

## Author
Built by *Your Name*. [Portfolio](https://your-portfolio-link) · [LinkedIn](https://your-linkedin-link)