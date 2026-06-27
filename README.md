# EduManage Pro — Student Management System

> **Stack**: PHP 8+ · MySQL · HTML5 · Vanilla CSS · JavaScript

---

## 🚀 Quick Setup

### 1. Prerequisites
- PHP 8.0+ (with PDO, PDO_MySQL extensions)
- MySQL 5.7+ or MariaDB 10.3+
- Apache / Nginx with PHP support (XAMPP, Laragon, WAMP, etc.)

### 2. Place files
Copy the entire `Student Management/` folder into your web server's root:
- **XAMPP**: `C:\xampp\htdocs\student-management\`
- **Laragon**: `C:\laragon\www\student-management\`

### 3. Configure the database
Edit **`config/db.php`** and set your MySQL credentials:
```php
define('DB_USER', 'root');   // your MySQL username
define('DB_PASS', '');       // your MySQL password
```

### 4. Import the schema
Open **phpMyAdmin** (or MySQL CLI) and run `sql/schema.sql`:
```bash
mysql -u root -p < sql/schema.sql
```

### 5. Configure the app URL
Edit **`config/config.php`** — update `APP_URL` to match your setup:
```php
define('APP_URL', 'http://localhost/student-management');
```

### 6. Open in browser
Navigate to `http://localhost/student-management`

---

## 🔑 Default Login Credentials

| Role    | Username      | Password   |
|---------|---------------|------------|
| Admin   | `admin`       | `password` |
| Teacher | `prof_sharma` | `password` |
| Teacher | `prof_mehta`  | `password` |
| Student | `stu_001`     | `password` |
| Student | `stu_002`     | `password` |

> ⚠️ **Change all default passwords immediately** after first login in production!

---

## 📁 Project Structure

```
student-management/
├── index.php              # Entry point (redirects)
├── login.php              # Login page
├── logout.php
├── .htaccess              # Apache security rules
│
├── config/
│   ├── config.php         # App constants, roles, grade scale
│   └── db.php             # PDO singleton connection
│
├── includes/
│   ├── auth.php           # Login, logout, CSRF, session, audit
│   ├── functions.php      # Utilities, helpers, grade calc
│   ├── header.php         # Sidebar + topbar layout
│   └── footer.php         # Closing HTML, scripts
│
├── pages/
│   ├── dashboard.php      # Role-aware home dashboard
│   ├── profile.php        # User profile + password change
│   ├── students/
│   │   ├── index.php      # Students list + search/filter
│   │   ├── add.php        # Add new student
│   │   └── view.php       # Student profile + edit
│   ├── courses/
│   │   ├── index.php      # Course card grid
│   │   └── add.php        # Add / edit course
│   ├── grades/
│   │   └── index.php      # Grade table + add/edit modal
│   ├── reports/
│   │   └── index.php      # Analytics charts (Chart.js)
│   ├── users/
│   │   └── index.php      # User management (admin)
│   └── audit/
│       └── index.php      # Security audit log (admin)
│
├── api/                   # REST JSON endpoints
│   ├── students.php       # GET/POST/PUT/DELETE
│   ├── courses.php
│   ├── enrollments.php
│   ├── grades.php
│   └── users.php
│
├── assets/
│   ├── css/
│   │   ├── main.css       # Design system (dark glassmorphism)
│   │   └── auth.css       # Login/register page styles
│   └── js/
│       └── app.js         # Global JS, API helper, Toast, Confirm
│
└── sql/
    └── schema.sql         # Full DB schema + seed data
```

---

## 🔒 Security Features

| Feature | Implementation |
|---|---|
| Password hashing | `password_hash()` with `PASSWORD_BCRYPT` cost=12 |
| SQL injection prevention | PDO prepared statements everywhere |
| CSRF protection | Per-session random token on all POST forms & API calls |
| Session fixation | `session_regenerate_id(true)` on login |
| Session timeout | 1-hour idle timeout with auto-logout |
| HttpOnly cookies | Set via `ini_set('session.cookie_httponly', 1)` |
| SameSite cookies | `session.cookie_samesite = Strict` |
| Role-based access | `require_admin()`, `require_teacher()`, `require_login()` guards |
| Directory protection | `.htaccess` blocks `/config/`, `/includes/`, `/sql/` |
| Audit trail | Every LOGIN/LOGOUT/INSERT/UPDATE/DELETE logged with IP |
| Output escaping | `clean()` (htmlspecialchars) on all rendered user data |

---

## 🎨 UI Features

- **Dark glassmorphism** design with purple/cyan gradient palette
- **Animated sidebar** with collapse/expand and mobile responsive drawer
- **Role-aware navigation** — different menus per Admin/Teacher/Student
- **Interactive data tables** with client-side search + column sorting
- **GPA ring** — animated SVG circular progress ring
- **Progress bars** — animated enrollment and grade bars
- **Toast notifications** — slide-in success/error/warning toasts
- **Confirm dialog** — reusable async confirmation modal
- **Chart.js analytics** — line, doughnut, bar, and horizontal bar charts
- **Counter animations** — numbers count up on page load

---

## 🌐 REST API

All endpoints under `/api/` return JSON and require an active session.  
Include `X-CSRF-Token: <token>` header on POST/PUT/DELETE requests.

| Method | Endpoint | Auth |
|---|---|---|
| GET | `/api/students.php` | Admin/Teacher |
| POST | `/api/students.php` | Admin |
| PUT | `/api/students.php?id=X` | Admin |
| DELETE | `/api/students.php?id=X` | Admin |
| GET | `/api/courses.php` | All |
| POST/PUT/DELETE | `/api/courses.php` | Admin |
| GET/POST/DELETE | `/api/enrollments.php` | Admin |
| GET | `/api/grades.php` | All (filtered) |
| POST/PUT/DELETE | `/api/grades.php` | Teacher/Admin |
| GET/POST/PUT/DELETE | `/api/users.php` | Admin |
