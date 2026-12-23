# Staff Movement System

## Introduction & Purpose

The **Staff Movement System** is a lightweight web and mobile-friendly (PWA) application designed to track staff movement when leaving and returning to the office during working hours.

Its main purpose is to:
- **Replace manual logbooks** with quick QR-code or mobile check-ins (`Clock Out` and `Clock In`).
- **Maintain clear accountability and visibility** over where staff are, why they are out, and whether they plan to return to the office the same day.
- **Notify supervisors immediately via WhatsApp** whenever a staff member clocks out, using pre-configured staff-to-supervisor reporting lines.
- **Give management and HR a live dashboard** to monitor daily movement counts, pending returns, and searchable movement history with CSV export.

---

## Key Features

### 1. Staff In / Out ([index.php](index.php))
- **Pre-registered Staff Selection:** Staff select themselves from the Admin-registered directory (filterable by Department and Name) and their profile is remembered in browser `localStorage` (automatically synced with Admin updates).
- **QR Code Modes:** Supports `?mode=out` and `?mode=in` query parameters for gate QR posters.
- **Return Status Indicator:** When clocking out, staff specify whether they:
  - **Yes, Coming Back** (`will_return = 1`) — expects a Clock In upon return.
  - **No, Not Coming Back** (`will_return = 0`) — e.g., end-of-day field visit or going straight home.
- **Supervisor WhatsApp Notification:** Automatically prepares and opens a pre-filled `wa.me` WhatsApp message to the staff member's assigned supervisor with time out, department, reason, and return plan.

### 2. Staff Movement Dashboard ([dashboard.php](dashboard.php))
- **Filter-Aware Summary Cards:** Shows `Total Out`, `Already Returned`, `Pending Return`, and `Not Returning`, dynamically calculated from the active filters.
- **Filtering & Search:** Filter movement records by **Date Range** (`From` / `To`, defaulting to today, with **Today** and **All Dates** quick buttons), Department, Status (`OUT — Will Return`, `OUT — Did Not Return`, `OUT — Not Returning`, `Returned (IN)`), and Staff Name/Reason.
  - **OUT — Did Not Return:** Automatically flags trips where a staff clocked out with *Will Return* on a previous date (`DATE(time_out) < CURDATE()`) and never clocked back in.
- **CSV Export:** Exports the currently filtered movement records to a `.csv` file.

### 3. Admin & Gate QR Module ([admin.php](admin.php))
Protected by session-based Admin Login (backed by the `admins` table) and organized into four tabs:
1. **Register Staff:**
   - Register and edit staff with **Full Name**, **Phone Number (WhatsApp)**, and **Department**.
   - Add new departments inline (`+ New Department`).
   - Search, filter by department, sort by **Name (A–Z)**, **Department**, or **Reports To**, and **Archive / Restore** staff without deleting past movement records.
2. **Staff $\to$ Supervisor (Reporting Structure):**
   - Assign supervisors directly from the registered active staff list (sortable by **Name A–Z** by default or **Department**).
   - Supports **Bulk Assignment** (pick 1 supervisor and tick multiple staff), **Inline Per-Staff Updates**, and a **Visual Reporting Hierarchy Tree**.
   - Includes health indicators (unassigned staff, supervisors missing phone numbers) and circular-chain prevention.
3. **Gate QR Codes:**
   - Generates printable **SCAN TO CLOCK OUT** and **SCAN TO CLOCK IN** QR posters.
4. **Staff Analysis:**
   - Per-staff movement summary for a selected **Date Range** (defaults to **Current Month**), showing staff with at least 1 movement.
   - Displays 5 summary cards and per-staff counts for **Total Out**, **Returned**, **Pending Return**, **Did Not Return**, and **Not Returning**.
   - Filter by Date Range (**This Month**, **All Dates**), Department, or Staff Name, with **CSV Export**.

---

## Project Structure

```text
staff_movement/
├── index.php                  # Staff Clock In / Clock Out page
├── dashboard.php              # Live summary & movement history dashboard
├── admin.php                  # PIN-protected Admin & QR management page
├── manifest.json              # PWA manifest
├── schema.sql                 # Full MySQL schema and initial seed data
├── config/
│   └── db.php                 # DB credentials, PDO, session auth & schema helpers
├── api/
│   ├── admin_login.php        # Admin username/password login (creates PHP session)
│   ├── admin_logout.php       # Admin logout (destroys PHP session)
│   ├── get_options.php        # Returns active staff and departments
│   ├── clock_out.php          # Records OUT movement + return plan
│   ├── clock_in.php           # Records IN movement / closes open OUT trip
│   ├── get_dashboard.php      # Filter-aware summary counters & date-range history API
│   ├── get_staff_analytics.php # Per-staff movement analytics API (Admin session protected)
│   └── manage_staff.php       # Admin CRUD, department add, and supervisor assignment (Admin session protected)
└── assets/
    ├── css/style.css          # Application styles
    ├── js/
    │   ├── app.js             # Clock In / Out frontend logic
    │   ├── dashboard.js       # Dashboard filtering & CSV export logic
    │   └── admin.js           # Admin tabs, staff directory, bulk/tree reporting & QR
    └── icons/                 # PWA app icons (192x192, 512x512)
```

---

## Setup & Installation

1. **Database Setup:**
   - Fresh install: Import [schema.sql](schema.sql) into MySQL / phpMyAdmin (creates database `kismec_staff_movement` with tables `departments`, `staff`, `movements`, and `admins`).
   - Existing database: The PHP APIs automatically run `ensureSchemaUpgrades()` to add `staff.is_active`, `movements.will_return`, and the `admins` table with a default account (`admin` / `admin123`).
2. **Configuration ([config/db.php](config/db.php)):**
   - Update `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` to match your environment.
   - Change the default `admin` password (`admin123`) before deploying to production.
3. **Run Locally (XAMPP):**
   - Place the folder under `htdocs/staff_movement` and open `http://localhost/staff_movement/`.

---

## Adding a New Admin (SQL)

1. Generate a bcrypt password hash using PHP (run in terminal / Command Prompt):
   ```bash
   C:\xampp\php\php.exe -r "echo password_hash('YourStrongPassword', PASSWORD_DEFAULT);"
   ```
2. Run this SQL statement in **phpMyAdmin** or MySQL CLI (replace the username, generated hash, and full name):
   ```sql
   INSERT INTO `admins` (`username`, `password_hash`, `full_name`, `is_active`)
   VALUES ('hr_admin', '$2y$10$REPLACE_WITH_GENERATED_HASH', 'HR Admin', 1);
   ```
3. To update an existing admin's password:
   ```sql
   UPDATE `admins`
   SET `password_hash` = '$2y$10$REPLACE_WITH_GENERATED_HASH'
   WHERE `username` = 'admin';
   ```

---

## Basic Workflow

1. **Admin Setup ([admin.php](admin.php)):**
   - Sign in with your Admin username and password (default: `admin` / `admin123`).
   - Register all staff (**Name**, **Phone Number**, **Department**) under **1. Register Staff**.
   - Assign who reports to whom under **2. Staff $\to$ Supervisor**.
   - Print the Clock Out / Clock In posters under **3. Gate QR Codes**.
2. **Daily Staff Use ([index.php](index.php)):**
   - Scan the **Clock Out** QR (or open `index.php`), select your name from the list, enter your reason, choose **Yes, Coming Back** or **No, Not Coming Back**, tap **CLOCK OUT**, and send the WhatsApp notification to your supervisor.
   - If returning to the office, scan the **Clock In** QR (or tap **CLOCK IN**) to mark your status as `IN`.
3. **Monitoring ([dashboard.php](dashboard.php)):**
   - View live counts, filter by department/date/status, and export reports to CSV.
