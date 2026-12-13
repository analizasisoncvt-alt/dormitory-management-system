# Dormitory Management System

A Core PHP and MySQL web application with Role-Based Access Control (RBAC) for managing dormitory rooms, tenant accounts, monthly rent payments, and maintenance requests.

## User Roles & Features
- **Administrator:** Room Management (Create/Read/Delete), Tenant & User Account Management, Payment & Billing Overview.
- **Dorm Staff:** Rent Payment Recording & Status Updates, Maintenance Request Handling.
- **Tenant:** View Assigned Room & Billing History, Submit Maintenance Requests.

## Setup Instructions
1. Install XAMPP and start **Apache** and **MySQL**.
2. Place the `dorm_system` folder inside `C:\xampp\htdocs\`.
3. Open `http://localhost/phpmyadmin`, create a database named `dorm_db`, and import `dorm_db.sql`.
4. Access the system via `http://localhost/dorm_system/`.

## Default Login Credentials
- **Admin:** `admin` / `1234`
- **Staff:** `staff` / `1234`
- **Tenant:** `tenant1` / `1234`