# EcoTrack: Smart Waste Management and Monitoring System

PHP 8.1+ and MySQL web app. Residents track their waste bins and request pickups; collectors complete pickups.

## Features (required interfaces)
| Requirement | Page |
|---|---|
| Registration | `register.php` |
| Login / Logout | `login.php`, `logout.php` |
| Data entry (add bin) | `bin_add.php` |
| Display (bins, pickups) | `dashboard.php`, `requests.php` |
| Update | `bin_edit.php` |
| Delete | `bin_delete.php` (button on dashboard) |
| Transaction (resident and collector) | `complete_pickup.php` |

## The transaction
When a **collector** completes a **resident's** pickup request, four tables change inside one
`beginTransaction() ... commit()` block (with `rollBack()` on any error and `SELECT ... FOR UPDATE` on the request row):
1. `pickup_requests`: pending -> completed
2. `collections`: new record with weight and points
3. `bins`: fill level reset to 0
4. `users`: resident's `eco_points` increase, collector's `total_collected_kg` increase

## Setup (XAMPP / WAMP / Laragon)
1. Start Apache and MySQL.
2. Import the database: open phpMyAdmin > Import > choose `database.sql`
   (or run `mysql -u root < database.sql`).
3. Copy the `ecotrack` folder into `htdocs` (XAMPP) or `www` (WAMP).
4. If your MySQL user or password is not `root` / empty, edit them at the top of `config.php`.
5. Open http://localhost/ecotrack/login.php

Or without XAMPP: `php -S localhost:8000` inside the folder, then open http://localhost:8000/login.php
(requires the PHP `pdo_mysql` extension).

## Demo accounts (password: `password123`)
- Resident: `maria@ecotrack.test`
- Collector: `jose@ecotrack.test`

## Demo script for your presentation
1. Register a new resident, log in, **add** a bin (data entry).
2. See it on the dashboard (display), then **update** its fill level and **delete** a bin.
3. Go to Pickups and request a pickup for a bin.
4. Log out, log in as the collector, enter the weight and click Complete (transaction).
5. Log back in as the resident: the bin is empty and eco points increased.

## Security notes
Passwords are hashed with `password_hash()`, all queries use prepared statements (PDO), output is escaped with `htmlspecialchars`, and forms carry CSRF tokens.
