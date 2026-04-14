![Maga Mithuru Banner](screenshots/banner.jpeg)

# Maga Mithuru – Multi-Role Ride-Hailing & Mobility Platform

**Maga Mithuru** is a full-stack, multi-role ride-hailing web application built for urban mobility across Sri Lanka using **PHP 8**, **PostgreSQL 18 (Triggers, User-Defined Functions, Stored Procedures & Row-Level Security)**, **Bootstrap 5**, and **Leaflet.js** interactive route mapping.

---

## Key Features

### Passenger Cockpit
- **Interactive Sri Lanka Route Map:** Powered by **Leaflet.js** with OpenStreetMap tiles, a Light/Dark map switcher, custom origin/destination pins, dashed route polylines, and live distance/ETA overlays across key hubs (`Colombo`, `Maharagama`, `Nugegoda`, `Kandy`, `Galle`).
- **Visual Vehicle Class Selector:** Choose between **Tuk-Tuk (`Tuk`)**, **Sedan (`Car`)**, and **Motorbike (`Bike`)** with passenger capacity indicators and live distance-based fare estimation (`base_fare + distance_km * per_km_rate`).
- **Ride Request Dispatch:** Submits rides via `CALL public.create_ride_request(...)` (`backend/api/request_ride.php`).
- **Real-Time Trip Telemetry:** Polls `backend/api/get_active_ride.php` every 3 seconds with a live sonar indicator while waiting and switches to a driver/vehicle details card (including Sri Lankan license plate pill and 4-stage trip stepper) once accepted.

### Driver Dispatch Console
- **Hub / City Switcher:** Switch active operating hubs (`Maharagama`, `Colombo`, `Nugegoda`, `Kandy`) from the top command bar.
- **Zone Radar Map:** Live Leaflet map centered on the driver's selected city hub with service radius rings and active route visualization.
- **Incoming Ride Request Queue:** Displays pending passenger dispatches matching the driver's city and vehicle rate tier with one-click ride acceptance via `CALL public.accept_ride_request(...)` (`backend/api/accept_ride.php`).
- **Active Trip Settlement:** Supports Cash and Card payment completion via `CALL public.complete_ride_and_payment(...)` (`backend/api/complete_ride.php`) with non-blocking toast notifications.

### Admin Operations Console
- **KPI Overview Strip:** Displays total users, registered drivers, total logged rides, and completed trips.
- **Fleet & User Directory:** Instant search by email, role filter pills (`All`, `Admin`, `Driver`, `Passenger`), vehicle color swatches, modal user detail editing (`backend/api/admin_update_user_details.php`), and user deletion (`backend/api/admin_delete_user.php`).
- **Driver & Vehicle Onboarding:** Registers new driver partners and assigns their vehicles (`Tuk`, `Car`, `Bike`) via `CALL public.register_new_user(...)` (`frontend/admin/add_driver.php`) with generated temporary passwords and mandatory first-login password reset (`frontend/auth/change_password.php`).
- **Complete Ride Audit Feed:** Live view of all system rides (`backend/api/admin_get_rides.php`).

---

## Database Engineering & PostgreSQL Architecture

Maga Mithuru pushes core security, transactional integrity, and auditing directly into **PostgreSQL 18** (`database/magamithuru.sql`):

- **Row-Level Security (RLS):** Fine-grained data isolation enforced directly at the PostgreSQL layer via dynamic session roles (`admin_role`, `driver_role`, `passenger_role`) and `app.current_user_id` context binding (`set_db_rls_context` in `backend/config/db.php`), ensuring passengers and drivers can only access or mutate their own authorized records on `public.ride`.
- **Stored Procedures (`CALL`):** Transactional business workflows encapsulated in PostgreSQL stored procedures—including `register_new_user`, `create_ride_request`, `accept_ride_request`, and `complete_ride_and_payment`—to guarantee atomic multi-table updates across `ride`, `payment`, and `driver` tables.
- **User-Defined Functions:** Server-side database functions such as `check_user_login` (performing `pgcrypto` bcrypt password verification via `crypt(..., gen_salt('bf'))`) and `get_driver_rides_only` for secure, encapsulated query execution.
- **Database Triggers:** Automated audit triggers (`trg_audit_user` and `trg_audit_ride` invoking `log_system_changes`, alongside `log_user_changes`) attached to `app_user` and `ride` that automatically capture `UPDATE` and `DELETE` events into `audit_log` for full accountability.
- **Relational Schema:** Core normalized tables (`app_user`, `admin`, `passenger`, `driver`, `vehicle_type`, `vehicle`, `city_route`, `ride`, `payment`, `audit_log`, plus `promotion`, `review`, and `service_zone`).

---

## Interface Preview

### Passenger Cockpit & Live Route Map
![Passenger Cockpit](screenshots/Screenshot%202026-12-12%20003604.png)

### Driver Dispatch Console & Zone Radar
![Driver Dispatch Console](screenshots/Screenshot%202026-12-12%20003854.png)

### Admin Operations Console
![Admin Operations Console](screenshots/Screenshot%202026-12-12%20003955.png)

---

## Local Setup Instructions

1. **Clone the repository:**
   ```bash
   git clone https://github.com/Sithum77/maga-mithuru.git
   cd maga-mithuru
   ```

2. **Create the PostgreSQL database and restore the schema + seed data:**
   ```bash
   createdb -U postgres MagaMithuru_db
   psql -U postgres -d MagaMithuru_db -f database/magamithuru.sql
   ```

3. **Configure PHP & Database Credentials:**
   - Ensure the `pgsql` and `pdo_pgsql` extensions are enabled in `php.ini`.
   - Verify the connection settings in `backend/config/db.php` (default database: `MagaMithuru_db`, user: `magamithuru_app`, port: `5432`).

4. **Start the local PHP server and open the application:**
   ```bash
   php -S 127.0.0.1:8000
   ```
   Open http://127.0.0.1:8000/frontend/login.php in your browser.

5. **Demo Credentials:**

   | Role | Email | Password |
   |---|---|---|
   | **Admin** | `sithum@magamithuru.com` | `password123` |
   | **Driver** | `kamal@driver.com` | `password123` |
   | **Passenger** | `nimal@passenger.com` | `password123` |
