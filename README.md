# HRM Pro - Human Resource Management System

A premium HRM portal designed for businesses to manage employees, attendance, leaves, shifts, and documents.

## 🚀 Quick Setup Instructions

1. **Move Folder**: Ensure this `new_hrm` folder is inside your `xampp/htdocs/` directory.
2. **Access Project**: Open your browser and go to: `http://localhost/new_hrm/setup.php`
3. **Run Setup**: Follow the on-screen instructions to automatically create the database (`new_hrm_db`) and sample data.
4. **Security**: After successful setup, **DELETE** the `setup.php` file from the folder.

## 🔑 Login Credentials

### Administrator
- **Login URL**: `http://localhost/new_hrm/admin/login.php`
- **Username**: `admin`
- **Password**: `password`

### Sample Employee
- **Login URL**: `http://localhost/new_hrm/employee/login.php`
- **Email**: `john@example.com`
- **Password**: `password`

## 🛠️ Configuration
If you need to change the database port (default is 3307) or database name, edit:
`includes/config.php`

## ✨ Features
- **Admin Dashboard**: Real-time stats and attendance charts.
- **Employee Management**: Full profile tracking, departments, and designations.
- **Attendance**: Daily logs with WFH, Late, and Present statuses.
- **Leave System**: Employees can apply for leave; Admins can approve/reject.
- **Document Vault**: Securely upload and store employee PDFs/Images.
- **Shift Management**: Create and assign work shifts to employees.
- **Reports**: Generate and export monthly attendance and leave reports to CSV.

---
*Built with PHP, MySQL (PDO), and Modern CSS.*
