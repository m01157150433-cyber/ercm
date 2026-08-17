# ERCM User Manual

**Education Records and Coursework Management**

This guide explains how to install, log in, and use ERCM as a teacher or administrator.

---

## Table of contents

1. [Introduction](#1-introduction)
2. [System requirements](#2-system-requirements)
3. [Installation](#3-installation)
4. [Login](#4-login)
5. [Dashboard](#5-dashboard)
6. [Teaching records](#6-teaching-records)
7. [Admin modules](#7-admin-modules)
8. [Profile](#8-profile)
9. [Language & theme](#9-language--theme)
10. [Troubleshooting](#10-troubleshooting)

---

## 1. Introduction

ERCM helps schools manage:

- Daily teaching / lesson records
- Classes, subjects, and textbook chapters
- Teacher and admin accounts
- PDF reports of teaching records

Supported interface languages: **English**, **Chinese (中文)**, **Malay (Bahasa Melayu)**.

### Roles

| Role    | Access |
|---------|--------|
| Teacher | Dashboard, add/view teaching records, profile |
| Admin   | All teacher features + users, classes, subjects, chapters |

---

## 2. System requirements

- PHP 7.4 or newer (8.x recommended)
- MySQL 5.7+ or MariaDB
- Apache (e.g. XAMPP) with `mysqli` enabled
- Modern browser (Chrome, Edge, Firefox)

---

## 3. Installation

### Local (XAMPP)

1. Place the project folder under `htdocs` (e.g. `c:\xampp\htdocs\erph\`).
2. Import the database:

   ```bash
   mysql -u root < schema.sql
   ```

   This creates database `ercm` and demo data.

3. Copy config template:

   ```bash
   copy config.example.php config.php
   ```

4. Open: `http://localhost/erph/login.php`

### Hosting / production

1. Upload project files via FTP / cPanel.
2. Create a MySQL database and user in the hosting panel.
3. Import `schema.sql` (change `CREATE DATABASE` / `USE` to your hosting DB name if required).
4. Set credentials in `config.php` (never commit this file).
5. Visit `https://your-domain/erph/login.php`

---

## 4. Login

1. Open the login page.
2. Enter username and password.
3. Click **Sign in**.

### Demo accounts (seed data)

| Username  | Password  | Role    |
|-----------|-----------|---------|
| admin     | admin123  | Admin   |
| teacher1  | admin123  | Teacher |

**Security:** Change passwords immediately on shared or live servers. Remove any login autofill before going live.

### Top bar on login

- Language selector (EN / 中文 / BM)
- Theme toggle (light / dark)

---

## 5. Dashboard

After login you see:

- Welcome message
- Summary stats (users, teaching records, teachers)
- Recent teaching records with quick **View details**

Use the **sidebar** to navigate modules.

---

## 6. Teaching records

### Add a record (`reports.php`)

1. Sidebar → **Add Teaching Record**
2. Complete the steps:
   1. Class & subject  
   2. Textbook & chapter  
   3. Topic, date, start/end time  
   4. Optional notes  
3. Submit  

Publisher name/role are taken from the logged-in user.

### View & filter (`teaching_records.php`)

1. Sidebar → **View Teaching Records**
2. Filter by class, subject, chapter, topic, or time
3. Actions:
   - **View** — full detail page
   - **Delete** — remove a record (confirm first)
   - **Export selected PDF** — tick rows, then export

### Record details (`view_teaching_record.php`)

Shows class, subject, chapter, topic, schedule, week, notes, and publisher info.

---

## 7. Admin modules

Visible only when role = **admin**.

### Manage Users

- Create user (username, password, role Teacher/Admin)
- Edit username, password, role
- Delete user (cannot delete yourself)
- Search users by username

### Manage Class

- Add class name + form type (**Lower Form** / **Upper Form**)
- Edit or delete classes

### Manage Subject

- Add / edit / delete subjects

### Manage Chapter

- Link a chapter to a subject
- Set textbook name, textbook number, chapter title

---

## 8. Profile

All users can:

- See account info (role, registration date, last login)
- Update username
- Change password (current + new + confirm)

---

## 9. Language & theme

| Control | Where | Effect |
|---------|--------|--------|
| Language | Top bar | Reloads page with `?lang=en\|zh\|ms` |
| Theme | Top bar (🌓) | Light / dark (saved in browser) |
| Sidebar | Collapse button | Narrow / full sidebar |

---

## 10. Troubleshooting

| Problem | What to try |
|---------|-------------|
| HTTP 500 on login | Check `config.php` DB host, user, password, database name |
| DB connection failed | Confirm MySQL is running; import `schema.sql` |
| Blank page | Enable PHP error display temporarily; check PHP version ≥ 7.4 |
| Cannot log in | Use seed `admin` / `admin123`, or reset password in DB |
| No chapters in dropdown | Admin must create chapters for that subject first |
| PDF export empty | Select at least one record; check filters |
| CSS missing | Ensure `assets/css/` uploaded; hard-refresh browser (Ctrl+F5) |

### Useful checks

```sql
-- In MySQL / phpMyAdmin
SHOW TABLES;
SELECT id, username, role FROM users;
```

---

## Appendix — Main pages

| File | Purpose |
|------|---------|
| `login.php` | Authentication |
| `dashboard.php` | Home |
| `reports.php` | Add teaching record |
| `teaching_records.php` | List / filter / export |
| `view_teaching_record.php` | Detail view |
| `manage_users.php` | Users (admin) |
| `manage_class.php` | Classes (admin) |
| `manage_subject.php` | Subjects (admin) |
| `manage_chapter.php` | Chapters (admin) |
| `profile.php` | Account settings |
| `schema.sql` | Database install |

---

*ERCM — Education Records and Coursework Management*
