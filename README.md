# KISMEC Staff Movement System

## Introduction & Purpose

The **KISMEC Staff Movement System** is a lightweight web and mobile-friendly (PWA) application designed to track staff movement when leaving and returning to the office during working hours.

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
- **Today's Summary Cards:** Shows `Today Out`, `Already Returned`, `Pending Return`, and `Not Returning`.
- **Filtering & Search:** Filter movement records by Date (or All Dates), Department, Status (`OUT — Will Return`, `OUT — Not Returning`, `Returned (IN)`), and Staff Name/Reason.
- **CSV Export:** Exports the currently filtered movement records to a `.csv` file.

### 3. Admin & Gate QR Module ([admin.php](admin.php))
Protected by an Admin PIN (`ADMIN_PIN` in [config/db.php](config/db.php)) and organized into three tabs:
1. **Register Staff:**
   - Register and edit staff with **Full Name**, **Phone Number (WhatsApp)**, and **Department**.
   - Add new departments inline (`+ New Department`).
   - Search, filter by department, and **Archive / Restore** staff without deleting past movement records.
2. **Staff $\to$ Supervisor (Reporting Structure):**
   - Assign supervisors directly from the registered active staff list.
   - Supports **Bulk Assignment** (pick 1 supervisor and tick multiple staff), **Inline Per-Staff Updates**, and a **Visual Reporting Hierarchy Tree**.
   - Includes health indicators (unassigned staff, supervisors missing phone numbers) and circular-chain prevention.
3. **Gate QR Codes:**
   - Generates printable **SCAN TO CLOCK OUT** and **SCAN TO CLOCK IN** QR posters.

---

## Project Structure

```text
staff_movement/
├── index.php                  # Staff Clock In / Clock Out page
├── dashboard.php              # Live summary & movement history dashboard
├── admin.php                  # PIN-protected Admin & QR management page
├── manifest.json              # PWA manifest
├── schema.sql                 # Full MySQL schema and initial seed data
├── upgrade.sql                # Upgrade script for existing databases
├── config/
│   └── db.php                 # DB credentials, Admin PIN, PDO & schema helpers
├── api/
│   ├── get_options.php        # Returns active staff and departments
│   ├── clock_out.php          # Records OUT movement + return plan
│   ├── clock_in.php           # Records IN movement / closes open OUT trip
│   ├── get_dashboard.php      # Summary counters & filtered history API
│   └── manage_staff.php       # Admin CRUD, department add, and supervisor assignment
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
   - Fresh install: Import [schema.sql](schema.sql) into MySQL / phpMyAdmin (creates database `kismec_staff_movement` with tables `departments`, `staff`, and `movements`).
   - Existing database: Run [upgrade.sql](upgrade.sql) once to add `staff.is_active` and `movements.will_return` (the PHP APIs also attempt an automatic schema upgrade if needed).
2. **Configuration ([config/db.php](config/db.php)):**
   - Update `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` to match your environment.
   - Change `ADMIN_PIN` from the default `'1234'` before deploying to production.
3. **Run Locally (XAMPP):**
   - Place the folder under `htdocs/staff_movement` and open `http://localhost/staff_movement/`.

---

## Basic Workflow

1. **Admin Setup ([admin.php](admin.php)):**
   - Unlock with the Admin PIN.
   - Register all staff (**Name**, **Phone Number**, **Department**) under **1. Register Staff**.
   - Assign who reports to whom under **2. Staff $\to$ Supervisor**.
   - Print the Clock Out / Clock In posters under **3. Gate QR Codes**.
2. **Daily Staff Use ([index.php](index.php)):**
   - Scan the **Clock Out** QR (or open `index.php`), select your name from the list, enter your reason, choose **Yes, Coming Back** or **No, Not Coming Back**, tap **CLOCK OUT**, and send the WhatsApp notification to your supervisor.
   - If returning to the office, scan the **Clock In** QR (or tap **CLOCK IN**) to mark your status as `IN`.
3. **Monitoring ([dashboard.php](dashboard.php)):**
   - View live counts, filter by department/date/status, and export reports to CSV.
