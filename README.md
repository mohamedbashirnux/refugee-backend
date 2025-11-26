# 🏕️ Refugee Camp Management System

Backend API for managing refugee camps - handles refugee registration, food donations, inventory tracking, and distribution management.

## What It Does

- Register and manage refugees across multiple camps
- Track food donations from donors
- Manage food inventory and stock levels
- Distribute food to refugees with automatic stock updates
- Generate reports on donations, distributions, and inventory

## Tech Stack

**PHP + MySQL** - RESTful API with CORS enabled

## Quick Setup

1. Clone the repo
2. Create MySQL database named `qaxooti`
3. Update `connection/conn.php` with your database credentials
4. Import your database tables
5. Point your web server to the project folder

## Main Features

**Refugees** - Register refugees with personal info and camp assignment  
**Camps** - Manage multiple refugee camps  
**Donors** - Track individuals and organizations making donations  
**Donations** - Log food donations with approval workflow  
**Food Items** - Catalog of available food types  
**Stock** - Real-time inventory per camp  
**Distribution** - Distribute food to refugees (auto-updates stock)  
**Reports** - Generate reports filtered by date

## API Examples

**Add Refugee:**
```bash
POST /admin/add_Refugee.php
{"full_name": "John Doe", "gender": "Male", "age": 25, "camp_id": 1}
```

**Record Donation:**
```bash
POST /admin/add_donations.php
{"donor_id": 1, "food_item_id": 2, "quantity": 100, "camp_id": 1}
```

**Distribute Food:**
```bash
POST /admin/add_distributions.php
{"refugee_id": "REF001", "camp_id": 1, "food_item_id": 2, "quantity": 5}
```

## Security

- Password hashing with bcrypt
- SQL injection protection (prepared statements)
- Input validation on all endpoints

## Project Structure

```
admin/          - Main API endpoints (add, show, login, etc.)
delete_edit/    - Update and delete operations
Reports/        - Reporting endpoints
connection/     - Database config
```

---

Built for humanitarian organizations to streamline refugee camp operations.
