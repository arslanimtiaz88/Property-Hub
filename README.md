# PropertyHub — Property Management System

A full-stack property management platform built with **Core PHP 8, PDO, MySQL, Bootstrap 5, and jQuery** — no frameworks. Visitors can browse and search properties; registered users can save favorites and send inquiries; agents can list and manage properties; admins approve listings and manage the whole platform.

---

## Requirements

- XAMPP (Apache + MySQL + PHP 8+)
- A modern web browser
- No Composer / Node.js packages required — Bootstrap, jQuery and Bootstrap Icons are loaded from CDN

---

## Installation

1. **Install XAMPP** (if not already installed) from https://www.apachefriends.org
2. **Start Apache and MySQL** from the XAMPP Control Panel.
3. **Copy this project folder** into your XAMPP `htdocs` directory so that it lives at:
   ```
   htdocs/propertyhub/
   ```
4. **Open phpMyAdmin** at `http://localhost/phpmyadmin`.
5. **Create the database**: click *Import*, choose `database/propertyhub.sql`, and click *Go*.
   This single file creates the `propertyhub` database, all tables, relationships, indexes, and seed/demo data — no manual table creation needed.
6. **Configure the database connection** (only needed if your MySQL username/password differ from the XAMPP defaults):
   open `config/database.php` and adjust:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'propertyhub');
   define('DB_USER', 'root');
   define('DB_PASS', ''); // default XAMPP MySQL password is empty
   ```
   The site's base URL is detected automatically from the request, so it works whatever host or subfolder you install it under — no manual editing needed.
7. **Open the project in your browser**:
   ```
   http://localhost/propertyhub/
   ```

---

## Demo Accounts

All demo passwords are documented below (also shown on the login page). **Change or remove these before any production deployment.**

| Role  | Email                              | Password    |
|-------|-------------------------------------|-------------|
| Admin | admin@propertyhub.test              | Admin@123   |
| Agent | ahmed.raza@propertyhub.test         | Pass@123    |
| Agent | sara.khan@propertyhub.test          | Pass@123    |
| Agent | bilal.hussain@propertyhub.test      | Pass@123    |
| User  | ali.hassan@example.com              | Pass@123    |
| User  | fatima.noor@example.com … (10 total)| Pass@123    |

Admin panel is at `http://localhost/propertyhub/admin/login.php`.

---

## Folder Structure

```
propertyhub/
├── index.php, properties.php, property-details.php, about.php, contact.php
├── login.php, register.php, logout.php, forgot-password.php
├── profile.php, favorites.php, my-inquiries.php, agents.php, agent-details.php, 404.php
├── config/database.php          → PDO connection + site constants
├── includes/                    → reusable header, navbar, footer, auth, functions,
│                                   shared search/filter logic, property card & results partials
├── assets/css/style.css, assets/js/script.js
├── uploads/properties/, uploads/profiles/  → uploaded images (writable by Apache)
├── ajax/                        → favorite.php, search-properties.php, inquiry.php, property-status.php
├── user/dashboard.php
├── agent/                       → dashboard, properties, add/edit property, inquiries, profile
├── admin/                       → login, dashboard, users, agents, properties, property-types,
│                                   locations, inquiries, messages, settings, logout
└── database/propertyhub.sql     → full schema + seed data, importable via phpMyAdmin
```

---

## Key Features

- **Auth**: `password_hash()`/`password_verify()`, PHP sessions, CSRF tokens on every form, role-based authorization (`user`, `agent`, `admin`). New registrations are always created as `user` — the role field is never trusted from client input.
- **Search & Filters**: keyword, location, type, purpose, price range, bedrooms, bathrooms, sorting, and pagination — powered by AJAX (jQuery) hitting `ajax/search-properties.php`, with a working non-JS fallback on first page load.
- **Favorites**: AJAX heart-toggle button backed by a unique `(user_id, property_id)` constraint to prevent duplicates.
- **Inquiries**: AJAX-submitted inquiry form on every property page, tied to the property/agent/user, with a status workflow (Pending → Contacted → Closed) manageable from the agent and admin dashboards.
- **Property Approval Workflow**: agents submit properties as `pending`; only `approved` properties are publicly visible; admins can approve/reject/mark sold/rented/deactivate/delete.
- **Image Uploads**: multiple images per property, validated by real MIME type (not just extension), size-limited, renamed to unique server-generated filenames (the original filename is never trusted or reused).
- **Security**: PDO prepared statements everywhere (no string-concatenated SQL), output escaping via `e()`, CSRF verification on all state-changing POST requests, secure session cookies, and generic error pages (no raw PHP/DB errors shown to visitors).

---

## Notes for Local Development

- The `uploads/` folders need to be writable by the web server (`chmod 755` or `775` on Linux/macOS; usually fine by default on Windows XAMPP).
- Demo property photos in the seed data are loaded from a placeholder image service (`picsum.photos`) so the site looks populated immediately — replace with real uploads through the Agent → Add Property form.
- The password reset flow is a self-contained demo (it displays the reset link on screen instead of emailing it) since this project intentionally has no external mail server dependency. Swap in PHPMailer/SMTP for production use.

---

## Testing Checklist

- [ ] Register a new user, log in, log out
- [ ] Browse/search/filter/sort/paginate properties as a visitor
- [ ] Save and remove favorites (requires login)
- [ ] Submit an inquiry from a property page
- [ ] Log in as an agent → add a property with images → confirm it shows as "Pending"
- [ ] Log in as admin → approve the property → confirm it now appears publicly
- [ ] Log in as admin → manage users, agents, property types, locations, messages, settings
- [ ] Resize the browser / test on mobile widths — no horizontal scrolling anywhere

Enjoy building on PropertyHub!
