# Kago HC - Human Capital Management System

A comprehensive, full-stack **Human Capital Management (HCM)** web application built for [Kago Digital](https://kago.digital). The system provides end-to-end HR operations for both employers/admins and employees through role-based dashboards.

**Live Demo:** [https://demohc.kago.digital](https://demohc.kago.digital)

---

## Features

### Authentication & Access Control
- Secure login with bcrypt password hashing
- Role-based access (Admin / Employee)
- Session management and access request workflow
- Admin user provisioning

### Employee Management
- Full employee CRUD (add, edit, view, terminate)
- Employee profile management with photo uploads
- Department and position tracking
- Employee search and filtering

### Attendance Tracking
- Clock in/out functionality
- Attendance history and reports
- Time-tracking dashboard

### Leave Management
- Leave request submission and approval workflow
- Leave balance tracking
- Multiple leave types support
- Manager approval/decline with comments

### Payroll
- Payroll processing and records
- Employee payroll history
- Payslip generation

### Asset Management
- Company asset registry (laptops, equipment, vehicles, etc.)
- Asset assignment to employees
- Return request and approval workflow
- Full assignment history tracking
- RESTful API backend

### Performance Evaluation
- Goal setting and OKR tracking
- Competency assessments
- Self-assessment and manager reviews
- 360-degree feedback
- Employee recognition and badges
- Development planning
- Review cycle management

### Document Management
- Document upload, storage, and categorization
- Access-controlled document downloads
- Document templates

### Compliance & Reports
- Compliance report generation (PDF)
- HR analytics and dashboard charts
- Admin activity logs

### Additional Modules
- Notifications system
- Employee support/ticketing
- Conduct management
- Termination processing
- Settings and configuration

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| **Frontend** | HTML5, CSS3, Vanilla JavaScript |
| **Backend** | PHP 8+ |
| **Database** | MySQL |
| **Server** | Apache (XAMPP compatible) |
| **PDF Generation** | PHP-based report templates |
| **UI Components** | Custom responsive components, Alpine.js |

---

## Project Structure

```
build12/
├── index.html                  # Login page
├── register.html               # Registration
├── 404.html                    # Custom error page
├── Css/                        # Global stylesheets
├── Js/                         # Shared JavaScript modules
├── images/                     # Logos, icons, SVG assets
├── partials/                   # Reusable UI components (header, sidebar, alerts, charts)
│
├── employee/                   # Employee-facing interface
│   ├── dashboard/              # Employee dashboard
│   ├── profile/                # Profile management
│   ├── attandance/             # Clock in/out, attendance history
│   ├── leave/                  # Leave requests
│   ├── payroll/                # Payslip viewing
│   ├── MyAssets/               # Assigned assets & return requests
│   ├── notifications/          # Notification center
│   ├── settings/               # Account settings
│   └── support/                # Help & support
│
├── employer/                   # Admin/Employer interface
│   ├── dashboard/              # Admin dashboard with analytics
│   ├── manage-employees/       # Employee CRUD
│   ├── employee-profile/       # Detailed employee view
│   ├── attandance/             # Attendance management
│   ├── leave/                  # Leave approval workflow
│   ├── payroll/                # Payroll processing
│   ├── assets/                 # Asset management
│   ├── documents/              # Document management
│   ├── compliance/             # Compliance tracking
│   ├── conduct/                # Conduct records
│   ├── Termination/            # Termination processing
│   ├── admin-profile/          # Admin profile
│   ├── admin-logs/             # Activity audit logs
│   ├── add-admin/              # Admin user creation
│   ├── settings/               # System settings
│   ├── support/                # Support management
│   └── evaluation/             # Performance evaluation admin
│
└── Php/                        # Backend API & business logic
    ├── config/                 # Database configuration
    ├── login.php               # Authentication
    ├── auth.php                # Session validation
    ├── admin/                  # Admin operations
    ├── EmployeeManagement/     # Employee CRUD API
    ├── attandance/             # Attendance API
    ├── leave/                  # Leave management API
    ├── payroll/                # Payroll API
    ├── Asset/                  # Asset management REST API
    ├── Evaluation/             # Performance evaluation system
    ├── manage-documents/       # Document upload/download
    ├── reports/                # PDF report generation
    ├── notifications.php       # Notifications API
    ├── termination/            # Termination processing
    └── send-access-request/    # Account access requests
```

---

## Getting Started

### Prerequisites
- PHP 8.0+
- MySQL 5.7+ / MariaDB 10.3+
- Apache with mod_rewrite enabled
- XAMPP, WAMP, or equivalent local server

### Installation

1. **Clone the repository**
   ```bash
   git clone https://github.com/PrinceTNG/kago-hcm.git
   ```

2. **Place in web server directory**
   ```bash
   # For XAMPP
   cp -r kago-hcm /path/to/xampp/htdocs/
   ```

3. **Create the database**
   ```sql
   CREATE DATABASE humancapital2;
   ```

4. **Run migration scripts**
   ```bash
   # Run SQL files found in Php/Asset/database/ and Php/leave/migrations/
   mysql -u root humancapital2 < Php/Asset/database/setup_kago.sql
   ```

5. **Configure database connection**
   Update credentials in `Php/config/database.php` if needed.

6. **Access the application**
   ```
   http://localhost/kago-hcm/
   ```

---

## Key Technical Highlights

- **Role-based architecture** with separate employer and employee interfaces sharing a common backend
- **RESTful API design** for the Asset Management module with proper HTTP methods and status codes
- **Modular PHP backend** with clean separation of concerns (config, API endpoints, middleware)
- **Responsive UI** with mobile-friendly layouts and custom CSS
- **Security practices**: bcrypt hashing, prepared statements (PDO), session-based auth, `.htaccess` protection on uploads
- **PDF report generation** for compliance and HR documentation
- **Comprehensive evaluation system** with goals, OKRs, competencies, reviews, and recognition

---

## License

This project was developed for Kago Digital / TNG Solutions.

---

## Author

Built by **[Prince Mthethwa]** - Full-Stack Web Developer

- GitHub: [@PrinceTNG](https://github.com/PrinceTNG)
