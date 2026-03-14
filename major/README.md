# 🚀 Startup Pitch Showcase Platform

<div align="center">

![PHP](https://img.shields.io/badge/PHP-7.4+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-phpMyAdmin-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![MDBootstrap](https://img.shields.io/badge/UI-MDBootstrap_5-FF6F00?style=for-the-badge)
![XAMPP](https://img.shields.io/badge/Server-XAMPP-FB7A24?style=for-the-badge&logo=apache&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)

**A Shark Tank–style web platform where students and innovators submit, browse, and engage with startup ideas.**

[🌐 Live Demo](#) · [🐛 Report Bug](https://github.com/Shlok-Vertex/Pitch-Deck/issues) · [✨ Request Feature](https://github.com/Shlok-Vertex/Pitch-Deck/issues)

</div>

---

## 📖 Description

The **Startup Pitch Showcase Platform** is a full-stack web application that enables students and innovators to submit their startup ideas with images and descriptions. The community can explore, like, comment on, and discover trending startup concepts — functioning like a simplified **Shark Tank** for the student ecosystem.

Built with a single-file PHP page architecture — no frameworks, no npm installs, no Composer. Just drop it into XAMPP and go.

---

## 📸 Screenshots

| Home Page | Startup Detail | Admin Panel |
|---|---|---|
| Hero + trending cards | Image carousel + AJAX like | Stats + management |

> 📂 Screenshots available in `/assets/images/`

---

## ✨ Features

- 🔐 **User Authentication** — Register & login with bcrypt-hashed passwords and secure PHP sessions
- 👤 **User Profiles** — Public profile pages with stats (ideas, likes, views)
- 🚀 **Startup Submission** — Submit ideas with logo, screenshots, problem & solution details
- 🖼 **Image Gallery** — MDBootstrap carousel on each startup detail page
- ❤️ **Like System** — AJAX-powered like toggle (no page reload)
- 💬 **Comments** — Thread-style commenting on startup pages
- 🔍 **Search & Filter** — Search by keyword, filter by category, sort by latest/popular/trending
- 📈 **Trending Algorithm** — Score = `likes×0.4 + views×0.3 + recency×0.3`
- 🏆 **Leaderboard** — Top startups and founders ranked by engagement score
- 🛡 **Admin Panel** — Manage users, startups, and categories

---

## 🛠 Technology Stack

| Layer | Technology |
|---|---|
| **Frontend** | HTML5, CSS3, JavaScript (ES6) |
| **UI Library** | MDBootstrap 5 (CDN) |
| **Backend** | PHP 7.4+ (single-file pages) |
| **Database** | MySQL via phpMyAdmin |
| **Local Server** | XAMPP (Apache + MySQL) |
| **Image Storage** | `/storage/screenshots/` (server filesystem) |
| **Authentication** | PHP Sessions + `password_hash()` (bcrypt) |
| **DB Access** | PDO with prepared statements |

---

## ⚙️ Installation Guide

### Prerequisites
- [XAMPP](https://www.apachefriends.org/) with **Apache** and **MySQL** running
- PHP **7.4+**
- A modern browser

### Steps

**1. Clone or download the project**
```bash
git clone https://github.com/Shlok-Vertex/Pitch-Deck.git
```

**2. Place in XAMPP htdocs**
```
C:/xampp/htdocs/major/
```

**3. Start XAMPP services**
- Open XAMPP Control Panel
- Click **Start** on Apache
- Click **Start** on MySQL

**4. Create the database**
```
Open: http://localhost/phpmyadmin
→ Click "New" → Name it: startup_platform → Create
→ Select the database → Import tab
→ Choose file: db/schema.sql → Click Go
```

**5. Configure the project**

Open `config.php` and verify these values:
```php
define('DB_HOST',  'localhost');
define('DB_NAME',  'startup_platform');
define('DB_USER',  'root');
define('DB_PASS',  '');          // empty for default XAMPP
define('SITE_URL', 'http://localhost/major/');
```

**6. Launch the app**
```
http://localhost/major/
```

---

## 📁 Project Folder Structure

```
major/
│
├── config.php                  # ⚙️  Central config — edit for each environment
├── config.sample.php           # 📄 Safe template for version control
│
├── index.php                   # 🏠 Home — latest, most liked, trending
├── register.php                # 📝 User registration
├── login.php                   # 🔐 User login
├── logout.php                  # 🚪 Session destroy + redirect
├── dashboard.php               # 📊 User dashboard
├── submit.php                  # ➕ Startup submission form
├── startups.php                # 🗂  Listing with search & filter
├── startup.php                 # 📄 Detail page — carousel, like, comments
├── profile.php                 # 👤 Public user profile
├── leaderboard.php             # 🏆 Leaderboard (feature-flagged)
├── reset_admin.php             # 🔧 One-time admin password reset (delete after use)
│
├── admin/
│   ├── index.php               # 🛡  Admin dashboard — stats & activity
│   ├── users.php               # 👥 Manage users
│   ├── startups.php            # 🗃  Manage startups
│   └── categories.php          # 🏷  Manage categories
│
├── includes/
│   ├── head.php                # Shared HTML <head>
│   ├── navbar.php              # Navigation bar
│   ├── footer.php              # Footer + scripts
│   ├── alerts.php              # Flash message renderer
│   ├── auth_guard.php          # Auth redirect guard
│   ├── admin_guard.php         # Admin role guard
│   ├── db.php                  # PDO connection factory
│   ├── _startup_card.php       # Reusable startup card partial
│   └── _admin_sidebar.php      # Admin sidebar nav
│
├── assets/
│   ├── css/custom.css          # Custom CSS overrides + design tokens
│   └── js/app.js               # AJAX like, image preview, animations
│
├── storage/
│   └── screenshots/            # 🖼  Runtime image uploads
│
└── db/
    └── schema.sql              # 🗄  Full DB schema — import once
```

---

## 🗄 Database Setup

Import `db/schema.sql` once into phpMyAdmin. The schema creates:

| Table | Purpose |
|---|---|
| `users` | Accounts with bcrypt password, role (user/admin) |
| `startups` | Pitch submissions with category, problem, solution, funding ask |
| `startup_screenshots` | Multiple images per startup with sort order |
| `likes` | Unique user ↔ startup like pairs |
| `comments` | Text comments linked to users and startups |
| `categories` | Seeded category list (FinTech, EdTech, AI/ML, etc.) |

**Default Admin Credentials** (seeded by schema):
```
Email:    admin@pitchdeck.local
Password: password
```
> ⚠️ Change the password immediately after first login via `http://localhost/major/reset_admin.php`

---

## 🚀 Usage

| Action | URL |
|---|---|
| Browse startups | `/startups.php` |
| Submit a pitch | `/submit.php` (login required) |
| View leaderboard | `/leaderboard.php` |
| User dashboard | `/dashboard.php` |
| Admin panel | `/admin/` |

---

## 🔮 Future Improvements

- 📧 Email notifications for likes and comments
- 💼 Investor connection module — direct funding interest requests
- 🤖 AI-powered idea evaluation and scoring
- 👥 Co-founder matching and team formation
- 📱 Progressive Web App (PWA) support
- 📊 Analytics dashboard for founders
- 🌍 Multi-language support

---

## 🚀 Deployment to cPanel

When deploying to production, only update 4 lines in `config.php`:

```php
define('DB_NAME',  'your_cpanel_db');
define('DB_USER',  'your_cpanel_user');
define('DB_PASS',  'your_cpanel_password');
define('SITE_URL', 'https://yourdomain.com/');
```

Then import `db/schema.sql` via cPanel phpMyAdmin and set:
```bash
chmod 755 storage/screenshots/
```

---

## 👨‍💻 Developer

<div align="center">

**Shlok Srivastava**

[![LinkedIn](https://img.shields.io/badge/LinkedIn-Shlok_Sri-0A66C2?style=for-the-badge&logo=linkedin)](https://www.linkedin.com/in/shlok-sri/)
[![GitHub](https://img.shields.io/badge/GitHub-Pitch--Deck-181717?style=for-the-badge&logo=github)](https://github.com/Shlok-Vertex/Pitch-Deck)
[![Instagram](https://img.shields.io/badge/Instagram-shlok__23__sri-E4405F?style=for-the-badge&logo=instagram)](https://www.instagram.com/shlok__23_sri/)
[![Email](https://img.shields.io/badge/Email-shloksri11@gmail.com-D14836?style=for-the-badge&logo=gmail)](mailto:shloksri11@gmail.com)

</div>

---

## 📄 License

This project is licensed under the **MIT License** — feel free to use, modify, and distribute.

```
MIT License © 2026 Shlok Srivastava
```

---

<div align="center">

⭐ **Star this repo if you found it useful!** ⭐

*Built with ❤️ using PHP + MDBootstrap*

</div>
