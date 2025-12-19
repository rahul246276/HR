# 🚀 HR CRM System

Multi-tenant HR Management System with RBAC (Role-Based Access Control).

---

## ⚡ Quick Start

### 1. Setup Database
```bash
# Import schema
mysql -u root hr < schema.sql

# Create demo users and roles
cd C:\xampp\htdocs\hr
C:\xampp\php\php.exe backend\seed.php
```

### 2. Configure
```bash
# Copy config file
cp backend/config.example.php backend/config.php

# Edit backend/config.php with your database credentials
```

### 3. Start XAMPP
- Start Apache (must be GREEN)
- Start MySQL (must be GREEN)

### 4. Login
```
URL: http://localhost/hr/backend/public/login.html

Demo Admin:
Email: admin@demo.com
Password: admin123

Demo Employee:
Email: user@demo.com
Password: user123
```

---

## 📁 Project Structure

```
hr/
├── backend/
│   ├── app/Controllers/     # MVC Controllers
│   ├── src/Lib/             # Core libraries (Auth, RBAC, Router, DB)
│   ├── public/              # Web root
│   │   ├── api.php          # Main API router (no mod_rewrite needed!)
│   │   ├── login.html       # Login page
│   │   ├── dashboard.html   # Main dashboard
│   │   ├── *.html           # Module pages
│   │   └── app.js           # Frontend JS
│   ├── bootstrap.php        # App initialization
│   ├── routes.php           # Route definitions
│   ├── seed.php             # Database seeder
│   └── config.php           # Configuration
└── schema.sql               # Database schema
```

---

## 🔧 API Usage

All API calls go through `api.php`:

```javascript
// Example: Login
POST /api.php/auth/login
{
  "email": "admin@demo.com",
  "password": "admin123"
}

// Example: Get employees
GET /api.php/employees
Headers: Authorization: Bearer {token}
```

---

## 🎯 Features

### HRMS Module
- ✅ Employee Management
- ✅ Attendance Tracking
- ✅ Leave Management
- ✅ Payroll Processing

### Recruitment Module
- ✅ Job Openings
- ✅ Candidate Management
- ✅ Application Tracking
- ✅ Interview Scheduling
- ✅ Offer Management

### Consultancy Module
- ✅ Project Management
- ✅ Time Tracking
- ✅ Invoicing
- ✅ Payment Tracking

### User Management
- ✅ User CRUD
- ✅ Role Management
- ✅ Permission Assignment
- ✅ Multi-tenant Data Isolation

---

## 🔐 Security

- **Authentication:** HMAC-based JWT tokens
- **Authorization:** Role-Based Access Control (RBAC)
- **Multi-tenancy:** company_id isolation on all tables
- **Password Hashing:** bcrypt
- **SQL Injection Protection:** PDO prepared statements
- **Audit Logging:** All actions logged

---

## 🐛 Troubleshooting

### Login Error: "Unexpected token '<'"
**Fixed!** We now use `api.php` instead of `index.php` routing.  
No need for mod_rewrite configuration!

### Can't Login
1. Check Apache & MySQL are running (GREEN in XAMPP)
2. Run: `C:\xampp\php\php.exe backend\seed.php`
3. Clear browser cache: `Ctrl + Shift + R`
4. Use: admin@demo.com / admin123

### Permission Denied (403)
User needs roles assigned. Login as admin and assign roles in User Management.

---

## 📊 Database Schema

- **companies** - Multi-tenant companies
- **users** - System users
- **roles** - User roles
- **permissions** - System permissions
- **user_roles** - User-role assignments
- **role_permissions** - Role-permission assignments
- **employees** - HR employees
- **attendance** - Attendance records
- **leaves** - Leave requests
- **payroll_runs** - Payroll processing
- **job_openings** - Recruitment jobs
- **candidates** - Job candidates
- **applications** - Job applications
- **interviews** - Interview schedules
- **offers** - Job offers
- **projects** - Consultancy projects
- **timesheets** - Time tracking
- **invoices** - Billing
- **payments** - Payment records
- **audits** - Audit trail

---

## 🎓 Technical Details

### Backend
- **Language:** PHP 7.4+
- **Database:** MySQL 5.7+
- **Architecture:** MVC with custom routing
- **Authentication:** Custom JWT implementation
- **ORM:** None (raw PDO for performance)

### Frontend
- **Pure HTML/CSS/JavaScript** (no framework)
- **API Communication:** Fetch API
- **Session Management:** localStorage
- **UI:** Modern gradient design

---

## 📝 License

Proprietary - All Rights Reserved

---

## 👥 Support

For issues or questions, check the code comments or create an issue.

---

**Last Updated:** December 2025  
**Version:** 1.0.0
