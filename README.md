# ERCM — Education Records and Coursework Management

PHP + MySQL web app for teachers and admins to manage daily teaching records, classes, subjects, chapters, and PDF exports.

**Languages:** English · 中文 · Bahasa Melayu  
**Roles:** Teacher · Admin

---

## Features

- Daily teaching / lesson records (create, filter, view, delete)
- Class, subject, and chapter management (admin)
- User management (admin)
- Profile & password management
- PDF export of teaching records
- Light / dark theme
- Responsive UI

---

## Quick start (XAMPP)

### 1. Requirements

- PHP 7.4+ (8.x recommended) with `mysqli`
- MySQL 5.7+ / MariaDB
- Apache (XAMPP)

### 2. Install

```bash
# Copy project into XAMPP
# c:\xampp\htdocs\erph\

# Create database & seed data
mysql -u root < schema.sql
```

### 3. Configure

```bash
copy config.example.php config.php
```

Edit `config.php` for your environment (local defaults work with XAMPP).

### 4. Open

```
http://localhost/erph/login.php
```

### Demo accounts (local seed)

| Username   | Password  | Role    |
|------------|-----------|---------|
| `admin`    | `admin123`| Admin   |
| `teacher1` | `admin123`| Teacher |

> Change these passwords after first login on any shared or production server.

---

## Project structure

```
erph/
├── assets/css/          # app.css, auth.css, pages.css
├── assets/js/app.js
├── config.example.php   # Template (copy → config.php)
├── schema.sql           # Database schema + seed
├── login.php            # Login
├── dashboard.php        # Dashboard
├── teaching_records.php # List / filter records
├── reports.php          # Add teaching record
├── view_teaching_record.php
├── manage_users.php     # Admin
├── manage_class.php     # Admin
├── manage_subject.php   # Admin
├── manage_chapter.php   # Admin
├── profile.php
├── lang.php             # EN / ZH / MS
└── docs/USER_MANUAL.md  # Full user guide
```

---

## User guide (short)

### Teacher

1. **Login** → Dashboard  
2. **Add Teaching Record** → fill class, subject, textbook, chapter, topic, date & time  
3. **View Teaching Records** → filter, view details, export PDF  
4. **Profile** → update username / password  

### Admin

Everything teachers can do, plus:

- **Manage Users** — create / edit / delete accounts  
- **Manage Class** — Lower Form / Upper Form  
- **Manage Subject**  
- **Manage Chapter** — link chapters to subjects & textbooks  

Full guide: **[docs/USER_MANUAL.md](docs/USER_MANUAL.md)**

---

## Production notes

1. Copy `config.example.php` → `config.php` and set hosting DB credentials.  
2. Import `schema.sql` into your hosting database (change `USE ercm;` to your DB name if needed).  
3. Remove demo autofill credentials from `login.php` if present.  
4. Do **not** commit `config.php` (it is gitignored).  
5. Delete any temporary files like `db_check.php` after debugging.

---

## Tech stack

| Layer    | Technology                          |
|----------|-------------------------------------|
| Frontend | HTML, CSS, JavaScript               |
| Backend  | PHP (mysqli, sessions)              |
| Database | MySQL / MariaDB                     |
| Export   | HTML/PDF (TCPDF optional)           |

---

## License

Educational / school project use. Adapt as needed for your institution.

---

## Support

See [docs/USER_MANUAL.md](docs/USER_MANUAL.md) for screens, roles, and troubleshooting.
