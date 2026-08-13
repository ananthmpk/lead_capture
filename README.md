# Lead Capture Application

A simple lead management system built with PHP and MySQL. It has a public form where visitors can submit their details, and a private dashboard where admins can view, filter, and manage those leads.

---

## Requirements

- PHP 8.1 or higher
- MySQL 5.7 or higher
- Apache with `mod_rewrite` enabled (XAMPP works out of the box)

---

## How to Run

### 1. Clone or copy the project

Place the project folder inside your web server root:

```
C:\xampp\htdocs\lead_capture_application\
```

### 2. Create the database

Open phpMyAdmin (or any MySQL client) and run the `schema.sql` file included in the project root. This will create the database, all tables, and a default admin user.

```
http://localhost/phpmyadmin
```

Import → select `schema.sql` → Go

### 3. Configure the app

Open `config.php` and check these settings:

```php
define('APP_BASE_URL', 'http://localhost/lead_capture_application');

define('DB_HOST', 'localhost');
define('DB_NAME', 'lead_capture_db');
define('DB_USER', 'root');
define('DB_PASS', '');
```

If your database has a password, update `DB_PASS`.

### 4. Enable mod_rewrite (XAMPP)

Open `C:\xampp\apache\conf\httpd.conf` and make sure this line is not commented out:

```
LoadModule rewrite_module modules/mod_rewrite.so
```

Also find the `<Directory "C:/xampp/htdocs">` block and set:

```
AllowOverride All
```

Restart Apache after any changes.

### 5. Open the app

| Page | URL |
|---|---|
| Lead Form (public) | `http://localhost/lead_capture_application/` |
| Login | `http://localhost/lead_capture_application/login` |
| Dashboard | `http://localhost/lead_capture_application/dashboard` |

---

## Default Login

```
Email:    admin@example.com
Password: admin123
```

Change this after first login by updating the password hash in the `users` table. Use a bcrypt generator to create a new hash.

---

## Project Structure

```
lead_capture_application/
├── api/
│   ├── leads.php       — GET / POST / PATCH lead endpoints
│   └── report.php      — GET /leads/report (by source, last 30 days)
├── public/
│   ├── index.php       — Public lead submission form
│   ├── login.php       — Admin login page
│   ├── logout.php      — Clears session, redirects to login
│   ├── dashboard.php   — Lead management dashboard
│   ├── css/style.css   — All styles
│   └── js/dashboard.js — Filter, pagination, status update (AJAX)
├── logs/               — webhook.log and php error log
├── config.php          — DB config, constants, helper functions
├── schema.sql          — Database setup script
├── update.md           — Webhook feature notes
├── .htaccess           — URL routing rules
└── README.md           — This file
```

---

## API Endpoints

| Method | Route | Auth | Description |
|---|---|---|---|
| POST | `/leads` | No | Submit a new lead |
| GET | `/leads` | Yes | List leads with filter and pagination |
| PATCH | `/leads/{id}` | Yes | Update lead status |
| GET | `/leads/report` | Yes | Lead count grouped by source (last 30 days) |

---

## Webhook

When a lead's status is updated, the app sends a POST request to the configured webhook URL. Set up in `config.php`:

```php
define('WEBHOOK_ENABLED', true);
define('WEBHOOK_URL', 'https://your-endpoint.com/hook');
```

See `update.md` for full details.




## Rate Limiting & Duplicate Submission Protection

I added rate limiting to the public lead submission endpoint to protect the application from bot spam and repeated form submissions.

-The system tracks requests based on the user's IP address.
-A maximum of 5 requests is allowed within a 60-second window.
-If the limit is exceeded, the request is blocked with a 429 Too Many Requests response.
-The lead is not inserted into the database when the request is blocked.
-A Retry-After header is returned to indicate when the user can try again.
-This helps prevent bots from continuously submitting fake leads.
-It also reduces accidental multiple submissions from users clicking the submit button repeatedly.
-The rate limit is applied only to the public lead submission endpoint, so normal dashboard and login operations are not affected.
-The limit and time window are configurable from the application configuration.
-Old rate-limit records are periodically cleaned up to avoid unnecessary database growth.
-The rate limiting is handled on the server side, so it cannot be bypassed simply by disabling JavaScript.

**Use:** Blocks bots and duplicate spam submissions on the public form.

**Result:** This provides a simple layer of protection against automated spam, rapid repeated submissions, and unnecessary duplicate/junk lead entries while keeping the application lightweight.


## Flow

```
Form Submit (POST /leads)
        │
        ▼
Get IP address  →  $_SERVER['REMOTE_ADDR']
        │
        ▼
Check rate_limits table
  — Did this IP submit more than 5 times in the last 60 seconds?
        │
     YES │                    NO
        ▼                     ▼
  Block (429 error)     Save lead 
  "Try again later"
```