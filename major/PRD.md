# 🚀 Startup Pitch Showcase Platform

> A Shark Tank–style full-stack web application where students and innovators can submit, browse, and engage with startup ideas.

![PHP](https://img.shields.io/badge/PHP-7.4+-777BB4?style=flat&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-phpMyAdmin-4479A1?style=flat&logo=mysql&logoColor=white)
![MDBootstrap](https://img.shields.io/badge/UI-MDBootstrap-FF6F00?style=flat)
![XAMPP](https://img.shields.io/badge/Local-XAMPP-FB7A24?style=flat&logo=apache&logoColor=white)
![cPanel](https://img.shields.io/badge/Deploy-cPanel-FF6C2C?style=flat)

---

## 📋 Table of Contents

- [Overview](#-overview)
- [Core Architecture Principles](#-core-architecture-principles)
- [Configuration File](#-central-configuration-file-configphp)
- [Reusable Components](#-reusable-component-system-partials)
- [File Structure](#-complete-project-file-structure)
- [Page Specifications](#-page-by-page-specification)
- [Database Schema](#-database-schema)
- [Development & Deployment](#-development--deployment-workflow)
- [Security](#-security-requirements)
- [Optional Features](#-optional-advanced-features)
- [UI / UX Guidelines](#-ui--ux-guidelines)

---

## 📖 Overview

The Startup Pitch Showcase Platform is a full-stack web application that enables students and innovators to submit, browse, and engage with startup ideas in a Shark Tank–style environment. The platform is engineered as a collection of **single-file PHP pages** — each page combines backend logic (session management, database queries, form handling) with frontend rendering (HTML structure, inline CSS overrides, and JavaScript interactions) in one cohesive file, eliminating the need for a separate routing framework or MVC scaffold.

A single central configuration file (`config.php`) sits at the root of the project and stores all database credentials, site-wide settings, and global content constants — every page requires this one file so that the entire project is reconfigured for any environment (XAMPP on localhost or a cPanel shared host) by editing **this single file alone**.

Reusable UI elements such as the navigation bar, page header, footer, and alert components are extracted into small include templates (partials), pulled into each page via PHP's `require_once`, ensuring any design change propagates across the whole site instantly. The frontend is built exclusively with **MDBootstrap**, making the UI fully responsive without writing custom grid CSS. Security is enforced through `password_hash()`, PDO prepared statements, server-side MIME validation, and PHP session tokens — all implemented inline within each page file.

---

## 🏗 Core Architecture Principles

| Principle | Description |
|---|---|
| **Architecture Pattern** | Single-file pages — each `.php` file owns its own backend (queries, auth checks, form handling) and frontend (HTML, inline CSS, JS) with no MVC separation |
| **Environment Portability** | Zero code changes required between XAMPP (localhost) and cPanel (production). Only `config.php` is edited |
| **Configuration Strategy** | One root-level `config.php` declares all DB credentials, site name, storage paths, and feature toggles — required by every page |
| **Reusable Components** | Shared UI blocks (navbar, footer, head includes, alert components) live as PHP partial files in `/includes/` and are pulled in via `require_once` |
| **Storage Strategy** | Uploaded images saved to `/storage/screenshots/` on the server; relative path stored in the database — same code works on both localhost and live host |
| **Deployment Workflow** | Develop on XAMPP → zip project → upload to cPanel File Manager → import `db/schema.sql` via phpMyAdmin → update `config.php` → site is live |
| **Frontend Framework** | MDBootstrap (Material Design Bootstrap) loaded via CDN — provides responsive grid, cards, carousels, modals, and form components |
| **Security Baseline** | `password_hash()` / `password_verify()`, PDO prepared statements, server-side upload MIME validation, session-based authentication with CSRF awareness |

---

## ⚙️ Central Configuration File (config.php)

`config.php` is the **single source of truth** for all environment-specific values. Every page begins with `require_once('config.php')`. The file is never committed with live credentials — a `config.sample.php` template is kept in the repository instead.

### Configuration Sections

| Section | Constants |
|---|---|
| **Database** | `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_CHARSET` |
| **Site Settings** | `SITE_NAME`, `SITE_URL`, `SITE_TAGLINE`, `ADMIN_EMAIL` |
| **Storage Paths** | `STORAGE_PATH` (absolute), `STORAGE_URL` (relative), `MAX_UPLOAD_MB`, `ALLOWED_MIME_TYPES` |
| **Session** | `SESSION_LIFETIME`, `SESSION_NAME` |
| **Feature Flags** | Boolean constants to enable/disable Trending, Bookmarks, Leaderboard |
| **Global UI** | Default meta description, footer copyright text, category list array |

> **Deployment tip:** When uploading to cPanel, only edit `DB_NAME`, `DB_USER`, `DB_PASS`, and `SITE_URL` — all pages read these constants at runtime, so the switch from localhost to production is instantaneous.

---

## 🧩 Reusable Component System (Partials)

All UI elements that appear on more than one page are extracted into PHP partial files in the `/includes/` directory. PHP's native include mechanism serves as the template system — no templating engine required.

| File | Purpose |
|---|---|
| `includes/head.php` | HTML `<head>` block: charset, viewport, MDBootstrap CSS CDN, Google Fonts, shared CSS variables |
| `includes/navbar.php` | Top navigation bar: site logo, nav links, login/logout toggle based on `$_SESSION`, search bar |
| `includes/footer.php` | Site footer: copyright from `SITE_NAME`, social links, closing script tags, MDBootstrap JS CDN |
| `includes/alerts.php` | Flash message renderer: reads `$_SESSION['flash']`, displays MDBootstrap alerts, then unsets the key |
| `includes/auth_guard.php` | Auth check: redirects unauthenticated users to `login.php` — included at the top of every protected page |
| `includes/admin_guard.php` | Admin role check: verifies `$_SESSION['role'] === 'admin'`, redirects otherwise |
| `includes/db.php` | PDO connection factory: reads `DB_*` constants from `config.php`, returns a `$pdo` instance |

---

## 📁 Complete Project File Structure

The entire project lives in a single root folder placed inside XAMPP's `htdocs/` for local development or cPanel's `public_html/` for production. **No build step, no npm install, no Composer** — runs as-is on any PHP 7.4+ server with MySQL.

```
startup-platform/
│
├── config.php                  # ⚙️  Central config — edit this for each environment
├── config.sample.php           # 📄 Safe template for version control
│
├── index.php                   # 🏠 Home — latest, most liked, trending startups
├── register.php                # 📝 User registration
├── login.php                   # 🔐 User login
├── logout.php                  # 🚪 Session destroy + redirect
├── dashboard.php               # 📊 User dashboard
├── submit.php                  # ➕ Startup submission form
├── startups.php                # 🗂  Startup listing with search & filter
├── startup.php                 # 📄 Startup detail — carousel, like, comments
├── profile.php                 # 👤 Public user profile
│
├── admin/
│   ├── index.php               # 🛡  Admin dashboard — stats & activity
│   ├── users.php               # 👥 Manage users
│   ├── startups.php            # 🗃  Manage startups
│   └── categories.php          # 🏷  Manage categories
│
├── includes/
│   ├── head.php                # Shared HTML <head>
│   ├── navbar.php              # Shared navigation bar
│   ├── footer.php              # Shared footer + scripts
│   ├── alerts.php              # Flash message renderer
│   ├── auth_guard.php          # Auth redirect guard
│   ├── admin_guard.php         # Admin role redirect guard
│   └── db.php                  # PDO connection factory
│
├── storage/
│   └── screenshots/            # 🖼  Runtime image uploads (logos + pitch screenshots)
│
├── db/
│   └── schema.sql              # 🗄  Full DB schema — import once into phpMyAdmin
│
└── assets/
    ├── css/custom.css          # Minor CSS overrides only
    ├── js/app.js               # Like-button AJAX, image preview, filter handlers
    └── images/                 # Static assets — default avatar, favicon, placeholders
```

---

## 📄 Page-by-Page Specification

### 🏠 Home Page — `index.php`
- **Backend:** Queries 6 most recent startups, 6 most liked, and calculates trending score (`likes × 0.4 + views × 0.3 + recency_factor × 0.3`) for top 6
- **Frontend:** Hero banner + three MDBootstrap card-grid sections (Latest, Most Liked, Trending), search bar linking to `startups.php`
- **Auth:** None — public page

### 📝 Register Page — `register.php`
- **Backend (POST):** Sanitise inputs, check email uniqueness, hash password with `password_hash(PASSWORD_BCRYPT)`, INSERT into users, redirect to login with flash message
- **Frontend:** MDBootstrap form card with name, email, password, confirm password fields and inline validation errors

### 🔐 Login Page — `login.php`
- **Backend (POST):** Fetch user by email, verify with `password_verify()`, set `$_SESSION['user_id']` and `$_SESSION['role']`, redirect to dashboard
- **Frontend:** Centered login card, email + password fields, link to register

### 📊 User Dashboard — `dashboard.php`
- **Auth guard:** Requires active session
- **Backend:** Fetch user's startups with like counts, sum total likes received, fetch recent comments on user's startups
- **Frontend:** Stats summary row (startup count, total likes), card grid of own startups with edit/delete actions, recent comments panel

### ➕ Submit Startup — `submit.php`
- **Auth guard:** Requires active session
- **Backend (POST):** Validate all fields, validate uploaded files (MIME type, size ≤ `MAX_UPLOAD_MB`), move logo and each screenshot to `storage/screenshots/`, INSERT into `startups` then INSERT each path into `startup_screenshots`
- **Frontend:** Multi-section MDBootstrap form (Startup Info, Problem & Solution, Media Upload) with live image preview via JS `FileReader`

### 🗂 Startup Listing — `startups.php`
- **Backend:** Accepts `?search=` and `?category=` GET params, builds parameterised PDO query, fetches matching startups with like count
- **Frontend:** Filter bar (search input + category dropdown), responsive card grid — each card shows logo, name, category badge, description excerpt, like count, View Details button

### 📄 Startup Detail — `startup.php`
- **Backend:** Accepts `?id=` GET param, fetches startup record + founder info, increments `views` counter, fetches all screenshots, fetches like status for current user, fetches comments with usernames
- **Like toggle:** POST or AJAX — if liked: DELETE from likes; else INSERT — returns updated count as JSON for live JS update without page reload
- **Comment POST:** Validate, INSERT into comments, redirect with flash
- **Frontend:** Two-column layout — left: logo + MDBootstrap gallery carousel; right: full startup details. Below: like button, comment form, comment list

### 👤 User Profile — `profile.php`
- **Backend:** Accepts `?id=` GET param (defaults to logged-in user), fetches user record, user's startups with like counts, and total likes sum
- **Frontend:** Profile card (avatar, name, bio, member since), stats badges, startup card grid

### 🛡 Admin Panel — `admin/`

> All admin pages include `admin_guard.php` as the first include.

| Page | Description |
|---|---|
| `admin/index.php` | Aggregate stats (users, startups, likes, comments) + recent activity feed |
| `admin/users.php` | Paginated user table with delete action |
| `admin/startups.php` | Paginated startup table with thumbnail preview and delete action |
| `admin/categories.php` | Add / remove categories stored in the `categories` table |

---

## 🗄 Database Schema

All tables are created by importing `db/schema.sql` into phpMyAdmin once. The schema uses `utf8mb4` charset and `InnoDB` engine for foreign key support.

### `users`
| Column | Type | Notes |
|---|---|---|
| `id` | INT PK AUTO_INCREMENT | Primary key |
| `name` | VARCHAR(120) | Display name |
| `email` | VARCHAR(180) UNIQUE | Login email |
| `password` | VARCHAR(255) | Bcrypt hash |
| `profile_image` | VARCHAR(300) NULL | Relative path in `storage/` |
| `bio` | TEXT NULL | User biography |
| `role` | ENUM('user','admin') | Access role, default `'user'` |
| `created_at` | TIMESTAMP DEFAULT NOW() | Registration timestamp |

### `startups`
| Column | Type | Notes |
|---|---|---|
| `id` | INT PK AUTO_INCREMENT | Primary key |
| `user_id` | INT FK → users.id | Owning user |
| `startup_name` | VARCHAR(160) | Name of the startup |
| `category` | VARCHAR(80) | Selected category |
| `problem` | TEXT | Problem statement |
| `solution` | TEXT | Solution description |
| `target_audience` | VARCHAR(255) | Intended user segment |
| `funding_required` | VARCHAR(100) | Funding ask (text/range) |
| `founder_name` | VARCHAR(120) | Public founder name |
| `logo` | VARCHAR(300) | Relative path to logo image |
| `views` | INT DEFAULT 0 | View counter |
| `created_at` | TIMESTAMP DEFAULT NOW() | Submission timestamp |

### `startup_screenshots`
| Column | Type | Notes |
|---|---|---|
| `id` | INT PK AUTO_INCREMENT | Primary key |
| `startup_id` | INT FK → startups.id | Owning startup |
| `image_path` | VARCHAR(300) | Relative path to screenshot |
| `sort_order` | TINYINT DEFAULT 0 | Display order in carousel |

### `likes`
| Column | Type | Notes |
|---|---|---|
| `id` | INT PK AUTO_INCREMENT | Primary key |
| `user_id` | INT FK → users.id | Liking user |
| `startup_id` | INT FK → startups.id | Liked startup |
| `created_at` | TIMESTAMP DEFAULT NOW() | Like timestamp |
| UNIQUE KEY | (user_id, startup_id) | Prevents duplicate likes |

### `comments`
| Column | Type | Notes |
|---|---|---|
| `id` | INT PK AUTO_INCREMENT | Primary key |
| `user_id` | INT FK → users.id | Commenting user |
| `startup_id` | INT FK → startups.id | Target startup |
| `comment` | TEXT | Comment body |
| `created_at` | TIMESTAMP DEFAULT NOW() | Comment timestamp |

### `categories`
| Column | Type | Notes |
|---|---|---|
| `id` | INT PK AUTO_INCREMENT | Primary key |
| `name` | VARCHAR(80) UNIQUE | Category label |
| `sort_order` | TINYINT DEFAULT 0 | Display order in filters |

---

## 🚀 Development & Deployment Workflow

### Local Development on XAMPP

```bash
# 1. Start Apache + MySQL in XAMPP Control Panel

# 2. Place the project in htdocs
C:/xampp/htdocs/startup-platform/

# 3. Import the schema
# Open http://localhost/phpmyadmin → create database → import db/schema.sql

# 4. Configure the project
cp config.sample.php config.php
# Edit config.php:
#   DB_NAME  = 'your_db_name'
#   DB_USER  = 'root'
#   DB_PASS  = ''
#   SITE_URL = 'http://localhost/startup-platform/'

# 5. Open in browser
http://localhost/startup-platform/
```

### Deployment to cPanel

```bash
# 1. cPanel → MySQL Databases → create database + user → grant all privileges

# 2. cPanel → phpMyAdmin → select database → import db/schema.sql

# 3. cPanel → File Manager → public_html/ → upload project zip → extract

# 4. Edit config.php (File Manager editor or FTP):
#   DB_NAME  = 'cpanel_db_name'
#   DB_USER  = 'cpanel_db_user'
#   DB_PASS  = 'cpanel_db_password'
#   SITE_URL = 'https://yourdomain.com/'

# 5. Set storage permissions
chmod 755 storage/screenshots/

# 6. Visit your domain — no code was changed ✅
```

> `STORAGE_PATH` is defined as an absolute server path in `config.php`, so `move_uploaded_file()` works correctly in both environments without touching any upload logic.

---

## 🔒 Security Requirements

| Requirement | Implementation |
|---|---|
| **Password Storage** | `password_hash(PASSWORD_BCRYPT)` — plaintext passwords are never stored |
| **SQL Injection** | PDO with prepared statements and bound parameters throughout — no raw string interpolation |
| **Upload Validation** | Server-side MIME type check via `finfo_file()` (not just extension) + file size capped at `MAX_UPLOAD_MB` |
| **Session Security** | `session_start()` on every protected page, session ID regenerated on login, session destroyed on logout |
| **XSS Prevention** | All user-supplied output passed through `htmlspecialchars()` before echoing into HTML |
| **CSRF Protection** | POST forms include a hidden CSRF token generated from session — validated before processing |
| **Admin Protection** | `admin_guard.php` is the first include on every admin page — non-admin sessions are immediately redirected |
| **Error Handling** | PHP errors suppressed from browser in production via config flag — errors written to server log only |

---

## ✨ Optional Advanced Features

The following features are scaffolded in the architecture but **disabled by default** via feature flags in `config.php`. They can be enabled without any structural changes:

| Feature | Description |
|---|---|
| 🏆 **Startup Leaderboard** | `leaderboard.php` — ranks startups by weighted popularity score (likes, views, comment count, recency) |
| 🔖 **Bookmarks System** | `bookmarks` table (user_id, startup_id) with toggle endpoint; bookmarked startups shown in dashboard |
| 👁 **View Counter** | Already included in `startups` table (`views INT`); increment logic in `startup.php`; surfaced in admin panel |
| 🥇 **Founder Ranking** | Aggregates total likes per user across all their startups; displayed on `founders.php` leaderboard |
| 📈 **Popularity Score** | Pre-computed score column updated on each visit to `startup.php` or via a cPanel cron job |

---

## 🎨 UI / UX Guidelines

- **MDBootstrap first** — use MDB cards, modals, carousels, toasts, and responsive grid; avoid custom layout CSS
- **Consistent page structure** — every page follows: `head.php` → `navbar.php` → `<main>` content → `footer.php`
- **Card grid layout** — 3 columns on desktop, 2 on tablet, 1 on mobile via MDBootstrap grid classes
- **Image carousel** — MDBootstrap carousel with auto-play and thumbnail strip on startup detail page
- **Hover effects** — `.card-hover` or custom `box-shadow` transition defined in `custom.css`
- **Flash messages** — rendered via `alerts.php` using `.alert-success` / `.alert-danger`, auto-dismissed after 4 seconds via `app.js`
- **Responsive navigation** — MDBootstrap navbar with hamburger toggle on mobile, includes search input
- **Forms** — `.form-outline` inputs with floating labels; `.is-invalid` validation classes set by PHP after POST failure

---

## 📌 Tech Stack Summary

| Layer | Technology |
|---|---|
| **Frontend** | HTML5, CSS3, JavaScript (ES6), MDBootstrap CDN |
| **Backend** | PHP 7.4+ (single-file pages) |
| **Database** | MySQL via phpMyAdmin |
| **Local Server** | XAMPP (Apache + MySQL) |
| **Production** | cPanel shared hosting |
| **Image Storage** | `/storage/screenshots/` (server filesystem) |
| **Auth** | PHP Sessions + `password_hash()` |
| **DB Access** | PDO with prepared statements |

---

*This README serves as the Product Requirements Document (PRD) for the Startup Pitch Showcase Platform. It describes architecture, workflow, and file structure — it does not contain full source code.*