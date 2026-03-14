# 📘 project.md — Startup Pitch Showcase Platform

> **Developer:** Shlok Srivastava
> **Last Updated:** 2026
> **Status:** 🟡 In Progress

---

## Table of Contents

1. [Project Overview](#1-project-overview)
2. [Project Goals](#2-project-goals)
3. [Technology Stack](#3-technology-stack)
4. [System Architecture](#4-system-architecture)
5. [Navigation Structure](#5-navigation-structure)
6. [Feature Breakdown](#6-feature-breakdown)
7. [Database Design Overview](#7-database-design-overview)
8. [Module Descriptions](#8-module-descriptions)
9. [Development Roadmap](#9-development-roadmap)
10. [Feature Implementation Checklist](#10-feature-implementation-checklist)
11. [Folder Structure](#11-folder-structure)
12. [Security Considerations](#12-security-considerations)
13. [Future Improvements](#13-future-improvements)
14. [Developer Information](#14-developer-information)

---

## 1. Project Overview

**Startup Pitch Showcase Platform** is a full-stack web application designed to give students, young entrepreneurs, and innovators a space to present their startup ideas to the world. Inspired by the concept of Shark Tank, the platform allows users to submit startup pitches with images, descriptions, and business details — while other users can explore, like, comment on, and collaborate with founders.

The platform goes beyond a simple idea board. It includes a leaderboard to surface top-performing startups and founders, a collaboration/partnership request system that connects innovators with potential partners, an advanced profile system for personal branding, and a company creation module that lets founders establish formal company profiles directly on the platform.

The project is built as a **single-file PHP architecture** — each page manages its own backend logic and frontend rendering — making it lightweight, portable, and deployable on any standard PHP + MySQL shared hosting environment (XAMPP locally, cPanel in production) with zero build steps.

---

## 2. Project Goals

- ✅ Provide a structured platform for showcasing startup ideas with rich media (images, descriptions, categories)
- ✅ Enable social engagement through likes and comments on startup listings
- ✅ Surface the best ideas through a transparent leaderboard system
- ✅ Allow users to search and filter startups by name and category
- ⬜ Enable collaboration between users through a formal partnership request workflow
- ⬜ Give every user a comprehensive, customisable profile with social links and statistics
- ⬜ Allow founders to create official company profiles with business and employee information
- ✅ Keep the codebase simple, portable, and deployable on standard shared hosting with no frameworks or build tools

---

## 3. Technology Stack

| Layer | Technology | Purpose |
|---|---|---|
| **Frontend** | HTML5, CSS3, JavaScript (ES6) | Page structure, styling, interactivity |
| **UI Library** | MDBootstrap (Material Design Bootstrap) via CDN | Responsive components, grid, cards, modals, carousels |
| **Backend** | PHP 7.4+ | Server-side logic, form handling, session management |
| **Database** | MySQL (managed via phpMyAdmin) | Persistent data storage |
| **Local Server** | XAMPP (Apache + MySQL) | Local development environment |
| **Production** | cPanel shared hosting | Live deployment |
| **Image Storage** | `/storage/screenshots/` (server filesystem) | Storing uploaded logos and pitch screenshots |
| **Authentication** | PHP Sessions + `password_hash()` | Secure user auth |
| **DB Access Layer** | PDO with prepared statements | Safe, injection-proof database queries |

---

## 4. System Architecture

The platform follows a **single-file page architecture** — no MVC framework, no routing engine. Each `.php` file is fully self-contained, handling both its backend logic (DB queries, session checks, form processing) and frontend output (HTML, inline CSS, JS) in one place.

```
Browser Request
      │
      ▼
  PHP Page (e.g. startup.php)
      │
      ├── require_once config.php       ← environment config
      ├── require_once includes/db.php  ← PDO connection
      ├── require_once includes/auth_guard.php  ← session check (if protected)
      │
      ├── [Backend Logic]
      │     ├── Read GET / POST params
      │     ├── Run PDO prepared queries
      │     └── Set $_SESSION flash messages
      │
      └── [Frontend Output]
            ├── require_once includes/head.php
            ├── require_once includes/navbar.php
            ├── [Page HTML + MDBootstrap Components]
            ├── require_once includes/alerts.php
            └── require_once includes/footer.php
```

### Key Architectural Decisions

- **Central config** — `config.php` holds all DB credentials and site constants. Changing environments (XAMPP → cPanel) requires editing only this file.
- **Partials system** — shared UI blocks (navbar, footer, head, alerts) live in `/includes/` and are reused across all pages via `require_once`.
- **Storage** — uploaded files are saved to `/storage/screenshots/` with relative paths persisted in the database, ensuring portability across environments.
- **No build step** — no npm, no Composer, no compilation. Upload the folder and it runs.

---

## 5. Navigation Structure

The top navigation bar is present on every page and adapts based on login state.

```
[ Logo / Site Name ]  Home  Startups  Leaderboard  Submit  [ Search Box ]  Dashboard  Profile
```

| Nav Item | Route | Auth Required | Description |
|---|---|---|---|
| **Home** | `index.php` | No | Landing page with latest, popular, and trending startups |
| **Startups** | `startups.php` | No | Full startup listing with search and category filter |
| **Leaderboard** | `leaderboard.php` | No | Top startups and top founders rankings |
| **Submit** | `submit.php` | ✅ Yes | Startup idea submission form |
| **Search Box** | Inline → `startups.php?search=` | No | Live search input in navbar |
| **Dashboard** | `dashboard.php` | ✅ Yes | Personal overview — user's startups, likes, requests |
| **Profile** | `profile.php` | ✅ Yes | Full profile page with stats, social links, company info |

---

## 6. Feature Breakdown

### 6.1 User Authentication System

Handles all user identity and session management.

- **Register** — new user signup with name, email, and password
- **Login** — credential verification with session creation
- **Logout** — session destruction and redirect

### 6.2 Startup Submission

Registered users can pitch their startup ideas through a structured form.

**Form Fields:**
- Startup Name
- Category (Technology, Education, Health, AI, Finance, Environment, etc.)
- Problem Statement
- Solution Description
- Target Audience
- Funding Required
- Startup Logo (single image upload)
- Pitch Screenshots (2–5 images)

All images are stored in `/storage/screenshots/` with their relative paths saved in the database.

### 6.3 Startup Showcase

The core browsing experience of the platform.

- **Startup Listing Page** — card grid of all submitted startups with search and category filtering
- **Startup Detail Page** — full pitch view with logo, description, gallery carousel, like button, and comment section
- **Image Gallery** — MDBootstrap carousel displaying all pitch screenshots
- **Like System** — authenticated users can like/unlike startups; count updates via AJAX without page reload
- **Comment System** — authenticated users can post feedback; comments display username and timestamp

### 6.4 Leaderboard

Surfaces the best-performing content on the platform.

- **Top Startups** — ranked by weighted popularity score (likes + views + comment count + recency factor)
- **Top Founders** — ranked by total likes received across all of their submitted startups

### 6.5 Search System

Helps users discover relevant startups quickly.

- **Search by Name** — text input searches across startup names and descriptions
- **Filter by Category** — dropdown filter to narrow results by startup category
- Both search and filter work together and are applied via parameterised PDO queries

### 6.6 Collaboration / Partnership Requests *(New Feature)*

Allows users to express interest in collaborating with a startup founder.

**Request Workflow:**
1. A user visits a startup detail page and clicks **"Send Collaboration Request"**
2. An optional message is attached to the request
3. The founder receives the request in their Dashboard under **"Collaboration Requests"**
4. The founder can **Accept** or **Reject** the request
5. The requester sees the updated status on their own Dashboard

**Status Types:**

| Status | Description |
|---|---|
| `pending` | Request sent, awaiting founder response |
| `accepted` | Founder approved the collaboration |
| `rejected` | Founder declined the request |

### 6.7 Advanced Profile System *(New Feature)*

A comprehensive, editable profile for every registered user.

**Basic Info**
- Full Name
- Bio / About
- Profile Photo (upload)

**Contact Info**
- Email Address
- Phone Number

**Social Links**
- GitHub Profile URL
- LinkedIn Profile URL
- Portfolio Website URL

**User Statistics (auto-calculated, read-only)**
- Total Startups Uploaded
- Total Likes Received
- Collaboration Requests Sent / Received

### 6.8 Company Creation System *(New Feature)*

Users can create and manage an official company profile linked to their account.

**Company Basic Details**
- Company Name
- Company Type (Private Ltd / LLP / Partnership / Sole Proprietorship / Startup)
- Business Category / Industry
- Company Description
- Date of Establishment

**Founder Details**
- Owner / Founder Name
- Co-Founder Name *(optional)*
- Gender
- Date of Birth

**Contact Details**
- Email Address
- Phone Number
- Profile / Company Logo Upload

**Employee Statistics**
- Total Number of Employees
- Departments
- Hiring Status (Hiring / Not Hiring)

---

## 7. Database Design Overview

All tables are initialised by importing `db/schema.sql` into phpMyAdmin. The schema uses `utf8mb4` charset and `InnoDB` engine.

### Entity Relationship Summary

```
users ──────────── startups ──────────── startup_screenshots
  │                   │
  │                   ├──── likes
  │                   ├──── comments
  │                   └──── collaboration_requests ──── users
  │
  ├──── companies
  └──── user_profiles (extended info, social links)
```

### Table Definitions

#### `users`
```sql
CREATE TABLE users (
    id              INT PRIMARY KEY AUTO_INCREMENT,
    name            VARCHAR(120)    NOT NULL,
    email           VARCHAR(180)    NOT NULL UNIQUE,
    password        VARCHAR(255)    NOT NULL,         -- bcrypt hash
    profile_image   VARCHAR(300)    DEFAULT NULL,
    bio             TEXT            DEFAULT NULL,
    role            ENUM('user','admin') DEFAULT 'user',
    created_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP
);
```

#### `user_profiles`
```sql
CREATE TABLE user_profiles (
    id              INT PRIMARY KEY AUTO_INCREMENT,
    user_id         INT             NOT NULL UNIQUE,
    phone           VARCHAR(20)     DEFAULT NULL,
    github_url      VARCHAR(300)    DEFAULT NULL,
    linkedin_url    VARCHAR(300)    DEFAULT NULL,
    portfolio_url   VARCHAR(300)    DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

#### `startups`
```sql
CREATE TABLE startups (
    id                  INT PRIMARY KEY AUTO_INCREMENT,
    user_id             INT             NOT NULL,
    startup_name        VARCHAR(160)    NOT NULL,
    category            VARCHAR(80)     NOT NULL,
    problem             TEXT            NOT NULL,
    solution            TEXT            NOT NULL,
    target_audience     VARCHAR(255)    DEFAULT NULL,
    funding_required    VARCHAR(100)    DEFAULT NULL,
    founder_name        VARCHAR(120)    DEFAULT NULL,
    logo                VARCHAR(300)    DEFAULT NULL,
    views               INT             DEFAULT 0,
    popularity_score    DECIMAL(10,4)   DEFAULT 0.0000,
    created_at          TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

#### `startup_screenshots`
```sql
CREATE TABLE startup_screenshots (
    id          INT PRIMARY KEY AUTO_INCREMENT,
    startup_id  INT             NOT NULL,
    image_path  VARCHAR(300)    NOT NULL,
    sort_order  TINYINT         DEFAULT 0,
    FOREIGN KEY (startup_id) REFERENCES startups(id) ON DELETE CASCADE
);
```

#### `likes`
```sql
CREATE TABLE likes (
    id          INT PRIMARY KEY AUTO_INCREMENT,
    user_id     INT     NOT NULL,
    startup_id  INT     NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_like (user_id, startup_id),
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (startup_id) REFERENCES startups(id) ON DELETE CASCADE
);
```

#### `comments`
```sql
CREATE TABLE comments (
    id          INT PRIMARY KEY AUTO_INCREMENT,
    user_id     INT     NOT NULL,
    startup_id  INT     NOT NULL,
    comment     TEXT    NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (startup_id) REFERENCES startups(id) ON DELETE CASCADE
);
```

#### `collaboration_requests`
```sql
CREATE TABLE collaboration_requests (
    id              INT PRIMARY KEY AUTO_INCREMENT,
    sender_id       INT             NOT NULL,          -- user sending the request
    startup_id      INT             NOT NULL,          -- target startup
    founder_id      INT             NOT NULL,          -- startup owner
    message         TEXT            DEFAULT NULL,      -- optional message
    status          ENUM('pending','accepted','rejected') DEFAULT 'pending',
    created_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_request (sender_id, startup_id),
    FOREIGN KEY (sender_id)  REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (startup_id) REFERENCES startups(id) ON DELETE CASCADE,
    FOREIGN KEY (founder_id) REFERENCES users(id)    ON DELETE CASCADE
);
```

#### `companies`
```sql
CREATE TABLE companies (
    id                  INT PRIMARY KEY AUTO_INCREMENT,
    user_id             INT             NOT NULL UNIQUE,
    company_name        VARCHAR(200)    NOT NULL,
    company_type        ENUM('Private Ltd','LLP','Partnership','Sole Proprietorship','Startup') NOT NULL,
    industry            VARCHAR(120)    DEFAULT NULL,
    description         TEXT            DEFAULT NULL,
    established_date    DATE            DEFAULT NULL,
    owner_name          VARCHAR(120)    NOT NULL,
    cofounder_name      VARCHAR(120)    DEFAULT NULL,
    gender              ENUM('Male','Female','Other','Prefer not to say') DEFAULT NULL,
    dob                 DATE            DEFAULT NULL,
    email               VARCHAR(180)    DEFAULT NULL,
    phone               VARCHAR(20)     DEFAULT NULL,
    logo                VARCHAR(300)    DEFAULT NULL,
    total_employees     INT             DEFAULT 0,
    departments         VARCHAR(500)    DEFAULT NULL,
    hiring_status       ENUM('Hiring','Not Hiring') DEFAULT 'Not Hiring',
    created_at          TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

#### `categories`
```sql
CREATE TABLE categories (
    id          INT PRIMARY KEY AUTO_INCREMENT,
    name        VARCHAR(80)  NOT NULL UNIQUE,
    sort_order  TINYINT      DEFAULT 0
);
```

---

## 8. Module Descriptions

### Module 1 — Authentication (`register.php`, `login.php`, `logout.php`)
Manages the complete user identity lifecycle. Registration hashes passwords with `PASSWORD_BCRYPT` before storage. Login verifies credentials and creates a PHP session. Logout destroys the session and redirects to the login page. All protected pages include `auth_guard.php` as their first include to enforce login requirements.

### Module 2 — Startup Submission (`submit.php`)
Handles the multi-step form for submitting a new startup pitch. Validates all text fields server-side, validates uploaded files by MIME type using `finfo_file()`, moves files to `/storage/screenshots/`, inserts the startup record into `startups`, then loops through screenshot files and inserts each path into `startup_screenshots`. On success, redirects to the new startup's detail page with a flash message.

### Module 3 — Startup Showcase (`startups.php`, `startup.php`)
`startups.php` renders the browsable card grid, accepting `?search=` and `?category=` GET params to filter results via parameterised PDO queries. `startup.php` renders the full detail view: increments the view counter, fetches all screenshots for the carousel, checks the current user's like status, and loads all comments with usernames and timestamps. The like toggle is handled via a POST request returning JSON, updated live by `app.js` without a page reload.

### Module 4 — Leaderboard (`leaderboard.php`)
Queries the database for two ranked lists: (1) startups ordered by `popularity_score` (a weighted formula: `likes × 0.4 + views × 0.3 + comments × 0.2 + recency × 0.1`), and (2) founders ranked by the sum of all likes received across their submitted startups. The popularity score is recalculated and stored on each visit to a startup detail page.

### Module 5 — Search System (`startups.php`)
Integrated into the startup listing page. The navbar search box submits a GET request to `startups.php?search=`. The page accepts both `search` and `category` params simultaneously, building a dynamic PDO query with optional WHERE clauses using bound parameters.

### Module 6 — Collaboration Requests (`collab_request.php`, `dashboard.php`) *(New)*
`collab_request.php` handles the POST request to send a collaboration request, inserting into `collaboration_requests` with `status = 'pending'`. The founder's dashboard queries all incoming requests for their startups. Accept/Reject actions are handled via POST requests that UPDATE the status field. The requester sees their outgoing request statuses in their own dashboard view.

### Module 7 — Advanced Profile (`profile.php`, `edit_profile.php`) *(New)*
`profile.php` serves as the public-facing profile page — readable by any visitor, showing bio, photo, social links, submitted startups, and statistics. `edit_profile.php` is a protected page that lets the logged-in user update all profile fields including phone, GitHub, LinkedIn, and portfolio URL (stored in `user_profiles`) as well as name, bio, and profile photo (stored in `users`).

### Module 8 — Company Profiles (`company.php`, `create_company.php`, `edit_company.php`) *(New)*
`create_company.php` is a protected multi-section form for creating a company profile linked to the logged-in user (`user_id` is unique in `companies`, so one user = one company). `edit_company.php` allows updating all company fields. `company.php` renders the public-facing company profile page. Company profiles are linked from the user's profile page.

### Module 9 — Admin Panel (`admin/`)
Protected by `admin_guard.php`. Provides platform management tools including user management (view/delete), startup moderation (view/delete), category management, and aggregate statistics dashboard.

### Module 10 — Partials & Config (`includes/`, `config.php`)
The backbone of the reuse system. `config.php` defines all environment constants. Partial files (`head.php`, `navbar.php`, `footer.php`, `alerts.php`, `auth_guard.php`, `admin_guard.php`, `db.php`) are included by every page, ensuring consistent UI and centralised logic.

---

## 9. Development Roadmap

### Phase 1 — Core Platform *(Foundation)*
Build user auth, startup submission, and the showcase browsing experience.

- [x] Project setup — XAMPP, folder structure, config, schema
- [x] User registration and login
- [x] Session management and logout
- [x] Startup submission form with image upload
- [x] Startup listing page (card grid)
- [x] Startup detail page (full view + carousel)
- [x] Like system (AJAX toggle)
- [x] Comment system

### Phase 2 — Discovery & Engagement *(Growth)*
Add leaderboard, search, and filtering to improve content discovery.

- [x] Search by startup name
- [x] Filter by category
- [x] Leaderboard — top startups
- [x] Leaderboard — top founders
- [x] Popularity score calculation

### Phase 3 — Collaboration & Profiles *(New Features)*
Introduce the social and professional layer of the platform.

- [ ] Collaboration request — send request from startup detail page
- [ ] Collaboration request — founder accept / reject in dashboard
- [ ] Collaboration request — status tracking for requester
- [ ] Advanced profile — edit basic info, photo, bio
- [ ] Advanced profile — contact info (phone)
- [ ] Advanced profile — social links (GitHub, LinkedIn, Portfolio)
- [ ] Advanced profile — user statistics display

### Phase 4 — Company Profiles *(New Features)*
Allow founders to establish formal company presence on the platform.

- [ ] Company creation form (basic details)
- [ ] Company creation form (founder details)
- [ ] Company creation form (contact details + logo upload)
- [ ] Company creation form (employee statistics)
- [ ] Company profile public view page
- [ ] Company profile edit page
- [ ] Link company profile from user profile

### Phase 5 — Admin & Polish *(Finalisation)*
Complete admin tools, security hardening, and UI polish.

- [ ] Admin dashboard — aggregate stats
- [ ] Admin — user management (view / delete)
- [ ] Admin — startup moderation (view / delete)
- [ ] Admin — category management
- [ ] Full CSRF protection across all POST forms
- [ ] Mobile UI audit and responsive fixes
- [ ] Final security review

---

## 10. Feature Implementation Checklist

### Authentication
- [x] User registration with email + password
- [x] Password hashing with `password_hash(PASSWORD_BCRYPT)`
- [x] Login with `password_verify()`
- [x] Session creation on login (`$_SESSION['user_id']`, `$_SESSION['role']`)
- [x] Session destruction on logout
- [x] Auth guard partial (`includes/auth_guard.php`)
- [x] Admin guard partial (`includes/admin_guard.php`)

### Startup Submission
- [x] Startup name, category, problem, solution fields
- [x] Target audience and funding required fields
- [x] Logo upload (single image)
- [x] Pitch screenshots upload (2–5 images)
- [x] Server-side MIME type validation
- [x] File size validation against `MAX_UPLOAD_MB`
- [x] Files saved to `/storage/screenshots/`
- [x] Paths saved to `startups` and `startup_screenshots` tables

### Startup Showcase
- [x] Startup listing page with card grid
- [x] Startup detail page
- [x] Image gallery carousel (MDBootstrap)
- [x] View counter increment
- [x] Like button with AJAX toggle
- [x] Like count display
- [x] Comment form
- [x] Comment list with username and timestamp

### Leaderboard
- [x] Top startups by popularity score
- [x] Top founders by total likes received
- [x] Popularity score formula implemented

### Search & Filter
- [x] Search by startup name
- [x] Filter by category
- [x] Combined search + filter query

### Collaboration Requests *(New)*
- [ ] "Send Collaboration Request" button on startup detail page
- [ ] Optional message field on request form
- [ ] `collaboration_requests` table created in schema
- [ ] POST handler to INSERT new request
- [ ] Prevent duplicate requests (UNIQUE KEY enforced)
- [ ] Incoming requests panel in founder's dashboard
- [ ] Accept action — UPDATE status to `accepted`
- [ ] Reject action — UPDATE status to `rejected`
- [ ] Outgoing requests panel in requester's dashboard
- [ ] Status badge display (Pending / Accepted / Rejected)

### Advanced Profile System *(New)*
- [ ] `user_profiles` table created in schema
- [ ] Edit profile page — basic info (name, bio, photo)
- [ ] Edit profile page — contact info (phone)
- [ ] Edit profile page — social links (GitHub, LinkedIn, Portfolio)
- [ ] Profile photo upload and storage
- [ ] Public profile page display
- [ ] User statistics (startups uploaded, likes received, collab requests)
- [ ] Social link icons on public profile

### Company Creation System *(New)*
- [ ] `companies` table created in schema
- [ ] Company creation form — basic details section
- [ ] Company creation form — founder details section
- [ ] Company creation form — contact details + logo upload
- [ ] Company creation form — employee statistics section
- [ ] Company profile saved to database
- [ ] Public company profile view page
- [ ] Company profile edit page
- [ ] Company profile linked from user profile page

### Admin Panel
- [ ] Admin dashboard with aggregate stats
- [ ] User list with delete action
- [ ] Startup list with delete action
- [ ] Category management (add / remove)

---

## 11. Folder Structure

```
startup-platform/
│
├── config.php                      # ⚙️  Central config — DB credentials, site constants, feature flags
├── config.sample.php               # 📄 Safe template for version control (no real credentials)
│
│── index.php                       # 🏠 Home — latest, popular, and trending startups
├── register.php                    # 📝 User registration
├── login.php                       # 🔐 User login
├── logout.php                      # 🚪 Session destroy + redirect
├── dashboard.php                   # 📊 Personal dashboard — startups, likes, collab requests
├── submit.php                      # ➕ Startup idea submission form
├── startups.php                    # 🗂  Startup listing with search & category filter
├── startup.php                     # 📄 Startup detail — carousel, like, comments, collab button
├── leaderboard.php                 # 🏆 Top startups and top founders
├── profile.php                     # 👤 Public user profile page
├── edit_profile.php                # ✏️  Edit profile — bio, photo, contact, social links
├── company.php                     # 🏢 Public company profile view
├── create_company.php              # ➕ Company creation form
├── edit_company.php                # ✏️  Company profile edit form
├── collab_request.php              # 🤝 Handle collaboration request POST
│
├── admin/
│   ├── index.php                   # 🛡  Admin dashboard
│   ├── users.php                   # 👥 Manage users
│   ├── startups.php                # 🗃  Manage startups
│   └── categories.php             # 🏷  Manage categories
│
├── includes/
│   ├── head.php                    # Shared HTML <head> — MDBootstrap CSS CDN, meta, base styles
│   ├── navbar.php                  # Shared navbar — logo, nav links, search box, session-aware
│   ├── footer.php                  # Shared footer — copyright, social links, MDBootstrap JS CDN
│   ├── alerts.php                  # Flash message renderer — reads & unsets $_SESSION['flash']
│   ├── auth_guard.php              # Redirects unauthenticated users to login.php
│   ├── admin_guard.php             # Redirects non-admin users away from admin pages
│   └── db.php                      # PDO connection factory — reads DB_* from config.php
│
├── storage/
│   └── screenshots/                # 🖼  Runtime uploads — startup logos + pitch screenshots
│
├── db/
│   └── schema.sql                  # 🗄  Full DB schema — import once into phpMyAdmin
│
└── assets/
    ├── css/
    │   └── custom.css              # Minor CSS overrides — MDBootstrap handles all layout
    ├── js/
    │   └── app.js                  # Like AJAX, image preview, filter handlers, alert dismiss
    └── images/
        ├── default-avatar.png      # Fallback avatar for users without profile photo
        ├── logo-placeholder.png    # Fallback for startups without a logo
        └── favicon.ico             # Site favicon
```

---

## 12. Security Considerations

| Area | Implementation |
|---|---|
| **Password Storage** | `password_hash(PASSWORD_BCRYPT)` on registration; `password_verify()` on login. Plaintext passwords are never stored or logged. |
| **SQL Injection** | All database interactions use PDO with prepared statements and `bindParam()` / `bindValue()`. No raw string interpolation in any query. |
| **XSS Prevention** | All user-supplied data is passed through `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')` before being echoed into HTML output. |
| **CSRF Protection** | All POST forms include a hidden `csrf_token` field generated from the session. The handling page validates the token before processing any state-changing action. |
| **File Upload Security** | File type validated using `finfo_file()` against `ALLOWED_MIME_TYPES` (not trusting the client-supplied extension). File size enforced server-side. Files stored with sanitised names. |
| **Session Security** | `session_start()` called on every page. `session_regenerate_id(true)` called immediately after login to prevent session fixation. `session_destroy()` on logout. |
| **Auth Guards** | Every protected page includes `auth_guard.php` as its first line. Every admin page includes `admin_guard.php`. No protected logic executes before the guard check. |
| **Error Handling** | In production (set via config flag), `display_errors = Off` and `log_errors = On`. PHP errors write to the server log only — never exposed to the browser. |
| **Admin Access** | Role is stored in `$_SESSION['role']` and checked by `admin_guard.php` on every admin page request. The role is set from the database on login and never modified by user input. |
| **Duplicate Request Prevention** | `collaboration_requests` table enforces a `UNIQUE KEY (sender_id, startup_id)` at the database level, preventing duplicate collaboration requests regardless of client behaviour. |

---

## 13. Future Improvements

The following enhancements are outside the current development scope but are worth considering for future versions:

- **Email Notifications** — send email alerts when a collaboration request is accepted or rejected, using PHP `mail()` or a library like PHPMailer
- **Real-Time Messaging** — allow accepted collaborators to message each other directly within the platform
- **Startup Edit & Delete** — let founders edit their submitted startup details or delete their pitch
- **Report / Flag System** — allow users to report inappropriate startups or comments for admin review
- **Pagination** — add pagination to the startup listing page and all admin tables for performance at scale
- **Startup Bookmarks** — let users save startups to a personal reading list
- **Category Pages** — dedicated pages per category with sorted and filtered startup listings
- **API Endpoints** — expose a read-only JSON API for startup listings, enabling future mobile app integration
- **Image Optimisation** — auto-resize and compress uploaded images on the server before storage to reduce load times
- **Dark Mode** — MDBootstrap dark mode toggle stored in `localStorage` user preference

---

## 14. Developer Information

| Field | Detail |
|---|---|
| **Developer** | Shlok Srivastava |
| **Project Type** | Full-Stack Web Application (Academic / Portfolio) |
| **Architecture** | Single-file PHP pages, no framework |
| **Local Environment** | XAMPP (Apache + MySQL on localhost) |
| **Production Target** | cPanel shared hosting |
| **Database Tool** | phpMyAdmin |
| **Version Control** | Git (recommended — commit `config.sample.php`, not `config.php`) |

### Setup Instructions

```bash
# 1. Clone or download the project into XAMPP htdocs
C:/xampp/htdocs/startup-platform/

# 2. Start Apache and MySQL from the XAMPP Control Panel

# 3. Open phpMyAdmin
http://localhost/phpmyadmin

# 4. Create a new database (e.g. startup_platform)
# Then import:  db/schema.sql

# 5. Configure the project
cp config.sample.php config.php
# Open config.php and set:
#   DB_NAME  = 'startup_platform'
#   DB_USER  = 'root'
#   DB_PASS  = ''
#   SITE_URL = 'http://localhost/startup-platform/'

# 6. Ensure the storage directory is writable
chmod 755 storage/screenshots/   # Linux/macOS
# On Windows (XAMPP): folder is writable by default

# 7. Open the project in your browser
http://localhost/startup-platform/
```

### Deployment Checklist (XAMPP → cPanel)

- [ ] Create MySQL database and user in cPanel → MySQL Databases
- [ ] Import `db/schema.sql` via cPanel → phpMyAdmin
- [ ] Upload project folder to `public_html/` via cPanel File Manager or FTP
- [ ] Edit `config.php` with live DB credentials and `SITE_URL`
- [ ] Verify `storage/screenshots/` exists and is writable (`chmod 755` or `775`)
- [ ] Set production error config flag in `config.php` (`DISPLAY_ERRORS = false`)
- [ ] Test registration, login, startup submission, and image upload on live site

---

*This document is the living technical reference for the Startup Pitch Showcase Platform. Update it as features are completed, modified, or added during development.*
