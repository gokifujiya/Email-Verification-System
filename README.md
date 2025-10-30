# Email Verification System

This project is a simple PHP-based web application that demonstrates:
- User registration and login using hashed passwords
- Email verification via secure signed URLs
- Custom middleware architecture (A, B, C, Auth, Guest, SignedUrl)
- Modular routing and controller system

## 🔧 Features
- **Login/Logout system** using `password_hash()` and `password_verify()`
- **Email verification** with signed URL expiration
- **Middleware pipeline** for authentication, session, and security
- **PHPMailer integration** for sending verification emails
- **MySQL backend** with PDO

## 🗂️ Project Structure
php_dynamic_server_v2/
├── Controllers/
├── Middleware/
├── Helpers/
├── Models/
├── public/
│ └── index.php
├── Scripts/
├── Views/
├── routes.php
├── .gitignore
└── README.md

## 🛠️ Installation
```bash
git clone git@github.com:gokifujiya/Email-Verification-System.git
cd Email-Verification-System
composer install
cp .env.example .env
php -S 127.0.0.1:8000 -t public
```
Update .env with your MySQL and Gmail App Password credentials.

## ⚙️ Environment Variables
Key	Description
DB_HOST	Database host
DB_PORT	Database port
DB_DATABASE	Database name
DB_USERNAME	MySQL username
DB_PASSWORD	MySQL password
SIGNATURE_SECRET_KEY	Secret key for signed URL generation
MAIL_HOST	SMTP server (e.g. smtp.gmail.com)
MAIL_USERNAME	Your Gmail address
MAIL_PASSWORD	Gmail App Password

## 🧪 Usage
1. Register with your email and password.
2. Receive a verification email.
3. Click the link within 30 minutes to verify.
4. Login to access protected pages.

## 🧱 Tech Stack
- PHP 8.3
- MySQL 8
- Bootstrap 5 (Frontend)
- PHPMailer
- Custom middleware system

## 📄 License
MIT License © 2025 Goki Fujiya
