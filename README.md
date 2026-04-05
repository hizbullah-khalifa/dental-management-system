# Zeeshan Dental Clinic — Project Structure
=============================================

## Folder Structure

```
zeeshan_dental/
│
├── index.php                   ← Main landing page (public-facing)
├── login.php                   ← Admin login page
├── dashboard.php               ← Admin dashboard (protected)
├── logout.php                  ← Session destroy & redirect
│
├── frontend/                   ← All client-side assets
│   ├── css/
│   │   ├── landing.css         ← Styles for index.php (landing page)
│   │   └── login.css           ← Styles for login.php
│   ├── js/
│   │   ├── landing.js          ← Scripts for landing page (forms, FAQ, animations)
│   │   └── login.js            ← Scripts for login page (validation, toggle password)
│   └── img/
│       └── denti.png           ← Clinic logo / favicon
│
├── backend/                    ← All server-side logic
│   ├── config/
│   │   └── connect.php         ← MySQL database connection
│   └── includes/
│       ├── auth_check.php      ← Session guard (include in every protected page)
│       └── sidebar.php         ← Admin sidebar nav (shared across admin pages)
│
├── admin/                      ← Protected admin panel pages
│   ├── patient.php             ← Patient records CRUD
│   ├── staff.php               ← Staff & dentists management
│   ├── appointment.php         ← Appointments management
│   ├── treatment.php           ← Treatments management
│   ├── prescription.php        ← Prescriptions management
│   ├── reports.php             ← Reports page
│   └── analytics.php           ← Analytics & charts
│
└── database/
    └── dental_db.sql           ← Full database schema + sample data
```

---

## Setup Instructions

### 1. Database
```sql
-- Import via phpMyAdmin OR run in MySQL terminal:
mysql -u root -p < database/dental_db.sql
```

### 2. Database Connection
Edit `backend/config/connect.php`:
```php
$host = "localhost";
$user = "root";      // your MySQL username
$pass = "";           // your MySQL password
$db   = "dental_db";
```

### 3. Place files
Copy the entire `zeeshan_dental/` folder into your web server root:
- **XAMPP:** `C:/xampp/htdocs/zeeshan_dental/`
- **WAMP:** `C:/wamp64/www/zeeshan_dental/`
- **Linux:** `/var/www/html/zeeshan_dental/`

### 4. Access the site
| Page            | URL                                          |
|-----------------|----------------------------------------------|
| Landing Page    | http://localhost/zeeshan_dental/             |
| Admin Login     | http://localhost/zeeshan_dental/login.php    |
| Dashboard       | http://localhost/zeeshan_dental/dashboard.php|

### 5. Demo Login
| Field    | Value                       |
|----------|-----------------------------|
| Email    | admin@zeeshanclinic.com     |
| Password | password                    |

---

## Technology Stack
- **Frontend:** HTML5, CSS3, Vanilla JavaScript
- **Backend:** PHP 8+
- **Database:** MySQL (via MySQLi)
- **Icons:** Font Awesome 6
- **Fonts:** Google Fonts (Outfit, Playfair Display, Plus Jakarta Sans)
