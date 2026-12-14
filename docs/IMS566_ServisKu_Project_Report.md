# IMS566: Advanced Web Design Development and Content Management

## Group Project Documentation Report & User Manual

**Universiti Teknologi MARA (UiTM)**

---

### Project Information

| Field | Details |
| :--- | :--- |
| **Course Code & Name** | IMS566 — Advanced Web Design Development and Content Management |
| **Project Title** | **ServisKu:** Car Service & Maintenance Management System |
| **Assessment Weightage** | 50% of Total Course Marks (Group Project) |
| **Framework & Runtime** | CakePHP 5.4 (PHP 8.3), MySQL 8.4, Bootstrap 5.3, Chart.js, Dompdf 3.1 |
| **Submission Week** | Week 14 |
| **Lecturer** | *[Insert Lecturer Name]* |

### Group Members

| No. | Full Name | Student ID | Role |
| :-: | :--- | :--- | :--- |
| 1 | *[Insert Member 1 Name]* | *[Insert ID]* | Project Manager, System Analyst & Authentication Developer |
| 2 | *[Insert Member 2 Name]* | *[Insert ID]* | Vehicles & Master Data Module Developer |
| 3 | *[Insert Member 3 Name]* | *[Insert ID]* | Service Records, Spare Parts & Business Logic Developer |
| 4 | *[Insert Member 4 Name]* | *[Insert ID]* | Maintenance Reminders, Dashboard, Charts & PDF Reports Developer |

---

## Table of Contents

1. [Introduction](#1-introduction)
2. [GitHub Repository Link](#2-github-repository-link)
3. [Entity-Relationship Diagram (ERD) & Database Schema](#3-entity-relationship-diagram-erd--database-schema)
4. [System Requirements](#4-system-requirements)
5. [User Interface Overview](#5-user-interface-overview)
6. [Features & Functionalities (User Manual)](#6-features--functionalities-user-manual)
7. [Workflow of Form (CRUD Cycle)](#7-workflow-of-form-crud-cycle)
8. [Team Roles & Contributions](#8-team-roles--contributions)
9. [Contact Information (Support)](#9-contact-information-support)
10. [Conclusion & Reflection](#10-conclusion--reflection)
11. [Appendix: Demo Accounts & Automated Test Verification](#11-appendix-demo-accounts--automated-test-verification)

---

## 1. Introduction

### 1.1 Overview of the System
**ServisKu** is a web-based Car Service & Maintenance Management System developed for **IMS566 (Advanced Web Design Development and Content Management)**. Built using **CakePHP 5.4** on **PHP 8.3**, **MySQL 8.4**, and **Bootstrap 5.3**, ServisKu digitalises the traditional paper-based automotive **Car Service Card / Maintenance Invoice** and **Windshield Service Reminder Sticker** into a centralised, database-driven web application.

### 1.2 Real-World Form Digitalised
In Malaysia, vehicle owners and independent or authorised automotive workshops commonly rely on paper service booklets, handwritten workshop invoices, and physical windshield mileage stickers to record servicing visits, spare parts replaced, labour charges, and upcoming maintenance intervals. These manual methods suffer from five recurring operational problems:

1. **Disorganised Customer and Vehicle Records:** Owner, vehicle, and service details are scattered across paper folders or separate spreadsheets, making retrieval slow and error-prone.
2. **Difficulty Tracking Service History:** Without a centralised database, workshop technicians and vehicle owners struggle to verify previous service dates, odometer readings, warranty status, and parts replaced.
3. **Inconsistent Cost Calculation and Pricing History:** Manual calculation of spare parts and labour costs leads to billing errors, and updating catalogue prices can obscure what was actually paid on historical invoices.
4. **Inefficient Maintenance Schedule Monitoring:** Relying on physical stickers makes it easy to miss mileage-based (e.g. every 10,000 km) or time-based (e.g. every 6 months) servicing, as well as road tax and insurance renewals.
5. **Limited Reporting and Operational Overview:** Paper logs cannot easily produce monthly expenditure summaries, workshop activity analytics, or standardised printable PDF service cards.

### 1.3 Purpose and Objectives
The primary objectives of **ServisKu** are:

1. To design and implement a **Third Normal Form (3NF)** relational MySQL database (`servisku_db`) covering workshops, users, normalised vehicle models, vehicles, service types, spare parts, service records, itemised service parts, and maintenance reminders.
2. To provide **secure authentication and Role-Based Access Control (RBAC)** for three distinct roles: **Admin**, **Workshop Staff**, and **Vehicle Owner**.
3. To deliver complete **CRUD (Create, Read, Update, Delete)** operations with server-side validation across all core and master-data modules.
4. To automate workshop calculations and workflows, including **itemised parts + labour cost calculation**, **unit price snapshotting**, **automatic vehicle mileage updates**, and **automatic next-service reminder generation**.
5. To provide **multi-criteria search and filtering**, an **interactive analytics dashboard**, and **PDF export** (individual service card invoices and summary reports) using **Dompdf**.

### 1.4 Target Users & Role Permissions

| Role | Description | Key Capabilities |
| :--- | :--- | :--- |
| **Admin** | System & Master Data Administrator | Full access to all operational modules plus Master Data CRUD (`Workshops`, `Vehicle Models`, `Service Types`, `Parts Catalogue`, and `Users` management). |
| **Workshop Staff** | Authorised / Independent Workshop Personnel | Assigned to a specific workshop (`workshop_id`). Manages customer vehicles, logs and edits service cards with spare parts, manages maintenance reminders, and generates reports & PDFs. |
| **Vehicle Owner** | Car / Motorcycle Owner | Self-registers via `/register` or logs in. Manages own vehicles, views own service history and printable PDF invoices, tracks own maintenance reminders, and views personal service reports. |

---

## 2. GitHub Repository Link

- **Repository URL:** `https://github.com/<your-github-username>/servisku` *(Replace with your group's live GitHub repository URL before final PDF submission)*
- **Branch:** `main`
- **Local Development Root (Laragon):** `C:\laragon\www\New folder\servisku` (or `http://localhost/New%20folder/servisku`)

### 2.1 Project Directory Structure (CakePHP 5 MVC)

| Directory / File | Purpose |
| :--- | :--- |
| `src/Application.php` | Application bootstrap, middleware stack (CSRF, BodyParser, Routing, Authentication), and subfolder-safe Form Authentication configuration. |
| `src/Controller/` | 12 MVC controllers (`DashboardController`, `UsersController`, `VehiclesController`, `ServiceRecordsController`, `RemindersController`, `ReportsController`, `WorkshopsController`, `VehicleModelsController`, `ServiceTypesController`, `PartsController`, `AppController`, `ErrorController`). |
| `src/Model/Table/` & `src/Model/Entity/` | CakePHP ORM table associations, validation rules, password hashing (`DefaultPasswordHasher`), and entity definitions for all 9 database tables. |
| `templates/` | Bootstrap 5.3 responsive views, layouts (`default.php`, `auth.php`), and PDF templates (`ServiceRecords/pdf/`, `Reports/pdf/`). |
| `config/routes.php` & `config/app_local.php` | Clean URL routing (`/`, `/dashboard`, `/login`, `/register`, `/logout`) and MySQL database connection settings. |
| `config/Migrations/` & `config/Seeds/` | Reproducible CakePHP database migrations and `ServisKuSeed` sample dataset. |
| `tests/TestCase/Controller/ServisKuIntegrationTest.php` | Automated PHPUnit 12 integration test suite (9 tests, 58 assertions). |

### 2.2 Local Installation & Setup Steps

1. Clone the repository into Laragon (`C:\laragon\www\servisku`) or any PHP 8.3 environment.
2. Install PHP dependencies via Composer:
   ```powershell
   composer install
   ```
3. Configure MySQL credentials in `config/app_local.php` (`host => '127.0.0.1'`, `port => '3306'`, `database => 'servisku_db'`, `username => 'root'`, `password => ''`).
4. Run CakePHP migrations and seed sample Malaysian automotive data:
   ```powershell
   php bin/cake.php migrations migrate
   php bin/cake.php seeds run ServisKuSeed
   ```
5. Access the application in **Google Chrome** via Laragon Apache (`http://localhost/servisku/login`) or the CakePHP built-in server:
   ```powershell
   php bin/cake.php server -H 127.0.0.1 -p 8088
   ```

---

## 3. Entity-Relationship Diagram (ERD) & Database Schema

### 3.1 Normalisation Design (1NF → 3NF)
The **ServisKu** database (`servisku_db`) consists of **9 normalised tables** designed to satisfy **Third Normal Form (3NF)**:

- **1NF (Eliminating Repeating Groups):** Instead of storing spare parts as a free-text comma-separated column inside `service_records`, parts are separated into a master `parts` catalogue and linked via the `service_record_parts` bridge table (Many-to-Many relationship).
- **2NF & 3NF (Eliminating Transitive Dependencies):**
  - Model specifications (`engine_cc`, `fuel_type`, `transmission`, `vehicle_type`) depend on the vehicle model/variant rather than an individual car plate, so they live once in `vehicle_models`.
  - Standard maintenance intervals (`interval_km`, `interval_months`, `category`) depend on the service package rather than each visit, so they live once in `service_types`.
  - `service_record_parts.unit_price` snapshots the part price on the date of service so historical invoices remain accurate even if catalogue prices in `parts.unit_price` change later.
  - `service_records.total_cost` stores the computed invoiced amount (`labour_cost + SUM(quantity * unit_price)`).

### 3.2 Entity-Relationship Diagram

*[INSERT IMAGE HERE: Embed `ServisKu: Car Service Maintenance ERD` (`media_1797173093403_816e8cb5.jpg`)]*

```mermaid
erDiagram
    WORKSHOPS ||--o{ USERS : "employs (workshop staff)"
    WORKSHOPS ||--o{ SERVICE_RECORDS : "performs"
    USERS ||--o{ VEHICLES : "owns"
    VEHICLE_MODELS ||--o{ VEHICLES : "describes"
    VEHICLES ||--o{ SERVICE_RECORDS : "has"
    VEHICLES ||--o{ REMINDERS : "has"
    SERVICE_TYPES ||--o{ SERVICE_RECORDS : "classifies"
    SERVICE_RECORDS ||--o{ SERVICE_RECORD_PARTS : "uses"
    PARTS ||--o{ SERVICE_RECORD_PARTS : "used in"
    SERVICE_RECORDS |o--o{ REMINDERS : "creates"
```

### 3.3 Database Data Dictionary (9 Tables)

| # | Table Name | Primary Key | Foreign Keys | Key Attributes | Purpose |
| :-: | :--- | :--- | :--- | :--- | :--- |
| 1 | `workshops` | `id` | — | `name`, `address`, `postcode`, `city`, `state`, `phone`, `email`, `is_authorised`, `operating_hours` | Stores authorised 3S service centres and independent workshops. |
| 2 | `users` | `id` | `workshop_id` (nullable → `workshops.id`) | `name`, `email` (UK), `phone`, `password` (bcrypt), `role` (`owner`/`workshop`/`admin`), `remember_token` | Stores all system users with role-based access control. |
| 3 | `vehicle_models` | `id` | — | `make`, `model`, `variant`, `vehicle_type` (`car`/`motorcycle`), `engine_cc`, `fuel_type` (`petrol`/`hybrid`/`ev`), `transmission` (`manual`/`auto`/`cvt`) | Normalised lookup catalogue of vehicle model specifications. |
| 4 | `vehicles` | `id` | `user_id` → `users.id`, `vehicle_model_id` → `vehicle_models.id` | `plate` (UK), `chassis_no` (UK), `year`, `colour`, `current_mileage`, `road_tax_expiry`, `insurance_expiry` | Stores each owner's registered vehicles and current odometer readings. |
| 5 | `service_types` | `id` | — | `name` (UK), `category` (`periodic`/`repair`/`tyre`/`other`), `interval_km`, `interval_months`, `description` | Lookup table of standard service packages and recommended intervals. |
| 6 | `parts` | `id` | — | `part_no` (UK), `name`, `unit_price` | Master spare parts catalogue with current standard prices (RM). |
| 7 | `service_records` | `id` | `vehicle_id` → `vehicles.id`, `workshop_id` → `workshops.id`, `service_type_id` → `service_types.id` | `invoice_no` (UK), `service_date`, `mileage`, `technician_name`, `labour_cost`, `total_cost`, `payment_method` (`cash`/`card`/`ewallet`), `under_warranty`, `notes` | Represents each digital service card / workshop visit. |
| 8 | `service_record_parts` | `id` | `service_record_id` → `service_records.id`, `part_id` → `parts.id` | `quantity`, `unit_price` (snapshotted RM price on service date) | M:N bridge table recording itemised spare parts used per service visit. |
| 9 | `reminders` | `id` | `vehicle_id` → `vehicles.id`, `service_record_id` (nullable → `service_records.id`) | `title`, `reminder_type` (`date`/`mileage`), `due_date`, `due_mileage`, `status` (`open`/`done`), `notified_at`, `completed_at` | Tracks upcoming and completed maintenance reminders per vehicle. |

---

## 4. System Requirements

### 4.1 Software & Version Compatibility

| Component | Software / Package | Version Used | Requirement / Purpose |
| :--- | :--- | :--- | :--- |
| **Backend Runtime** | PHP | **8.3.30** (Min. PHP 8.3 per IMS566 guideline) | Server-side execution, strict typing, password hashing. |
| **Web Framework** | `cakephp/cakephp` | `5.4.*` (v5.4.5) | MVC architecture, ORM, routing, validation, CSRF protection. |
| **Authentication** | `cakephp/authentication` | `^4.2` | Session + Form authentication with regex URL checking and bcrypt hashing. |
| **Database Migrations** | `cakephp/migrations` | `^5.0` | Version-controlled database schema creation and seeding. |
| **PDF Export Engine** | `dompdf/dompdf` | `^3.1` | Server-side HTML-to-PDF rendering for service invoices and reports. |
| **Database Server** | MySQL | **8.4.3** (InnoDB, `utf8mb4`) | Relational data storage with foreign key integrity. |
| **Web Server / Local Stack** | Laragon (Apache 2.4) / PHP Built-in Server | Apache 2.4.66 | Local hosting and `.htaccess` URL rewriting. |
| **Frontend CSS Framework** | Bootstrap + Bootstrap Icons | **5.3** | Responsive grid, sidebar navigation, cards, tables, badges, and forms. |
| **Data Visualisation** | Chart.js | **4.x** | Interactive monthly service cost and category analytics charts. |
| **Testing Framework** | `phpunit/phpunit` | **12.5.48** | Automated controller & workflow integration tests. |
| **Recommended Browser** | **Google Chrome** | Latest stable | Uniform development, testing, and lecturer evaluation browser (Guideline §5b & §8). |

### 4.2 Minimum Hardware Requirements
- **Processor:** Dual-core 2.0 GHz or higher
- **Memory (RAM):** 4 GB minimum (8 GB recommended for Laragon + Chrome)
- **Storage:** 500 MB free disk space for source code, Composer dependencies, and MySQL database
- **Display:** 1280 × 720 or higher (responsive UI also adapts cleanly to tablet and mobile viewports)

---

## 5. User Interface Overview

### 5.1 Layout Architecture
ServisKu uses two dedicated CakePHP layouts for clean visual separation:

1. **Authentication Layout (`templates/layout/auth.php`):**
   - Centred card design on a subtle gradient background for **Sign In (`/login`)** and **Owner Registration (`/register`)**.
   - Includes one-click **Demo Account Quick-Fill** buttons (`Admin`, `Workshop`, `Owner`) to streamline lecturer evaluation and presentation demos.
2. **Main Application Layout (`templates/layout/default.php`):**
   - **Fixed Dark Sidebar Navigation:** Organised into clear functional groups with active-state highlighting in signature crimson red (`#dc3545`):
     - **OVERVIEW:** `Dashboard`
     - **SERVICE OPERATIONS:** `Vehicles`, `Service Records`, `Reminders`, `Reports & PDF`
     - **ADMIN MASTER DATA** *(visible to Admin only)*: `Workshops`, `Vehicle Models`, `Service Types`, `Parts Catalogue`, `Users`
   - **Top Header Bar:** Displays the current page title, mobile off-canvas menu toggle on smaller screens, active user name, role badge (`Admin`, `Workshop`, or `Owner`), and quick Logout control.
   - **Main Content Area:** Dismissible Bootstrap Flash notifications (`success`, `error`, `info`), KPI summary cards, filter bars, responsive data tables (`table-responsive`), and clean form cards.

### 5.2 Responsive Design & Usability Highlights
- **Consistent Action Controls:** Primary create actions sit top-right in red (`+ Add Model`, `+ Add Vehicle`, `+ Log Service Record`), while table row actions use uniform icon buttons (View, Edit, PDF Export, Delete with confirmation).
- **Clear Data Hierarchy:** Monospace styling for plates, invoice numbers, and part codes; colour-coded badges for fuel types (`PETROL`, `HYBRID`, `EV`), reminder statuses (`Open`, `Overdue`, `Done`), warranty flags, and user roles.
- **Mobile & Tablet Adaptability:** All filter rows use Bootstrap responsive grid columns (`row g-2`), and tables scroll horizontally cleanly on narrow screens.

---

## 6. Features & Functionalities (User Manual)

### 6.1 User Authentication & Registration
- **Login (`/login` and `/users/login`):** Users can sign in using either their **Email Address** (e.g. `admin@servisku.my`) or **Full Name** (e.g. `Aiman Hakim`) together with their password. Invalid credentials display `"Invalid email address or password."` while preserving the entered identifier.
- **Security Controls:** Passwords are stored using PHP `password_hash()` (bcrypt) via CakePHP `DefaultPasswordHasher`. All POST/DELETE forms are protected by `CsrfProtectionMiddleware` (`_csrfToken`), and session cookies are set `HttpOnly` with `SameSite=Lax`.
- **Owner Self-Registration (`/register`):** New vehicle owners can register directly; the system validates unique email addresses, confirms password matching, hashes the password, assigns `role = 'owner'`, and signs them in automatically.
- **Logout (`/logout`):** Clears the authenticated session and redirects to `/login` with a confirmation flash message.

*[INSERT SCREENSHOT: Login Page (`http://localhost/New%20folder/servisku/login`)]*

### 6.2 Role-Aware Dashboard (`/dashboard`)
- Displays key performance indicators tailored to the signed-in user's role: total vehicles, total service records, total maintenance expenditure (RM), and open/overdue reminders.
- Renders interactive **Chart.js** visualisations (monthly service spending trend and service category breakdown).
- Lists recent service cards and upcoming maintenance reminders with direct links to detail views.

*[INSERT SCREENSHOT: Admin / Owner Dashboard (`/dashboard`)]*

### 6.3 Vehicle Management (`/vehicles`)
- **Create:** Register a vehicle by selecting its owner (Admin/Workshop) or auto-assigning the logged-in owner, choosing a normalised **Vehicle Model** (`make`, `model`, `variant`), and entering plate number, chassis number, year, colour, current mileage, road tax expiry, and insurance expiry.
- **Read (List & Detail):** Browse vehicles with search by plate/chassis/model and filter by owner or vehicle type. Clicking a vehicle opens its full profile, normalised model specifications, road tax/insurance status, complete service history, and open reminders.
- **Update & Delete:** Edit vehicle details or delete a vehicle record (with confirmation and owner RBAC enforcement — owners can only access and manage their own vehicles).

*[INSERT SCREENSHOT: Vehicles Listing & Vehicle Detail View (`/vehicles`)]*

### 6.4 Service Records & Spare Parts (`/service-records`)
- **Create Service Card:** Select a vehicle, workshop, service type, invoice number, service date, mileage, technician name, labour cost (RM), payment method (`Cash`, `Card`, `E-Wallet`), warranty flag, and notes.
- **Dynamic M:N Spare Parts Table:** Add one or more spare parts from the `parts` catalogue with quantity. The system snapshots each part's `unit_price` into `service_record_parts` and automatically computes:
  `total_cost = labour_cost + SUM(quantity × unit_price)`
- **Automated Business Logic on Save:**
  1. Automatically updates `vehicles.current_mileage` if the logged service mileage exceeds the vehicle's recorded mileage.
  2. Automatically creates the next maintenance reminder in `reminders` using the selected `service_types.interval_km` and `interval_months`.
- **Read, Search/Filter, Update & Delete:** Filter service records by keyword (plate/invoice/technician), workshop, service type, or date range. View the full digital service card with itemised parts breakdown, edit records, or delete entries.
- **Export Service Card to PDF (`/service-records/export-pdf/{id}`):** Generates a clean, printable PDF workshop service invoice powered by **Dompdf**.

*[INSERT SCREENSHOT: Service Records List, Add Service Record Form with Parts, and Exported PDF Service Card]*

### 6.5 Maintenance Reminders (`/reminders`)
- **Create & Track:** Create date-based or mileage-based maintenance reminders (in addition to reminders auto-generated from service records).
- **Status Filtering:** Filter by `All`, `Open`, or `Done` status and search by vehicle plate or reminder title.
- **One-Click Mark Done (`/reminders/mark-done/{id}`):** Marks an open reminder as `done` and timestamps `completed_at`.
- **Update & Delete:** Edit reminder targets/dates or remove obsolete reminders.

*[INSERT SCREENSHOT: Maintenance Reminders Page (`/reminders`)]*

### 6.6 Reports & PDF Export (`/reports`)
- Provides consolidated maintenance analytics filtered by **Date Range (`from` / `to`)**, **Workshop**, **Service Type**, and **Vehicle**.
- Summarises total service visits, total labour cost, total spare parts cost, and grand total expenditure (RM).
- **Export Summary Report to PDF (`/reports/export-pdf`):** Generates a downloadable PDF maintenance summary report preserving all active filter criteria.

*[INSERT SCREENSHOT: Reports & PDF Page (`/reports`) and Sample Exported PDF Report]*

### 6.7 Admin Master Data Modules (Admin Only)
Administrators manage all normalised reference tables through consistent CRUD interfaces with search and filtering:

1. **Workshops (`/workshops`):** Manage authorised 3S centres and independent workshops, operating hours, and contact addresses.
2. **Vehicle Models (`/vehicle-models`):** Manage vehicle makes, models, variants, type (`Car`/`Motorcycle`), engine CC, fuel type (`Petrol`/`Hybrid`/`EV`), and transmission (`Manual`/`Auto`/`CVT`).
3. **Service Types (`/service-types`):** Manage standard periodic, repair, tyre, and other packages along with default km and month intervals.
4. **Parts Catalogue (`/parts`):** Manage part numbers, names, and standard unit prices (RM).
5. **Users (`/users`):** Create, edit, search, filter by role, and delete user accounts; assigns Workshop Staff to their respective workshops and prevents administrators from deleting or demoting their own active account.

*[INSERT SCREENSHOT: Vehicle Models Page (`media_1797179243908_339ee403.png`) and Admin Master Data Pages]*

---

## 7. Workflow of Form (CRUD Cycle)

The diagram below illustrates the complete end-to-end **CRUD & Digital Service Card Workflow** in ServisKu, from user authentication through data creation, automated business rules, searching, updating, PDF export, and deletion.

```mermaid
flowchart TD
    A[User Opens ServisKu in Google Chrome] --> B{Authenticated?}
    B -- No --> C[Login at /login or Register at /register]
    C --> D[CakePHP FormAuthenticator verifies Email/Name + bcrypt Password]
    D -- Invalid --> C
    D -- Valid --> E[Role-Aware Dashboard /dashboard]
    B -- Yes --> E

    E --> F[Select Module e.g. Vehicles or Service Records]
    F --> G[READ ALL: Listing Table + Search & Multi-Filter]
    G --> H[CREATE: Fill Input Form + CSRF Token]
    H --> I{Server-Side Validation Passes?}
    I -- No --> H
    I -- Yes --> J[Save to MySQL 3NF Tables]
    J --> K[Auto-Compute Total Cost, Update Vehicle Mileage, Auto-Create Next Reminder]
    K --> L[READ ONE: View Detailed Digital Service Card]
    L --> M[EXPORT PDF: Download Service Card / Summary Report via Dompdf]
    L --> N[UPDATE: Edit Record / Mark Reminder Done]
    L --> O[DELETE: Remove Record with CSRF Confirmation]
```

### Step-by-Step CRUD Cycle Summary

| CRUD Phase | HTTP Route Example | User Action & System Behaviour |
| :--- | :--- | :--- |
| **Create** | `GET/POST /service-records/add` | User selects vehicle, workshop, service type, labour cost, and itemised spare parts. CakePHP validates inputs, saves `service_records` + `service_record_parts`, calculates `total_cost`, updates `vehicles.current_mileage`, and creates the next `reminders` entry. |
| **Read (All + Search/Filter)** | `GET /service-records?q=VKB&workshop_id=1` | Displays matching service records in a responsive Bootstrap table scoped to the user's RBAC role. |
| **Read (Detail)** | `GET /service-records/view/{id}` | Displays complete service card metadata, vehicle specs, workshop details, and itemised spare parts table. |
| **Update** | `GET/POST /service-records/edit/{id}` | Pre-populates existing values and line items; validates changes, recalculates `total_cost`, and persists updates. |
| **Delete** | `POST /service-records/delete/{id}` | Protected by CSRF token and RBAC check; removes the record and redirects with a confirmation flash alert. |
| **Export to PDF** | `GET /service-records/export-pdf/{id}` & `GET /reports/export-pdf` | Renders clean HTML into a downloadable `application/pdf` file via **Dompdf**. |

---

## 8. Team Roles & Contributions

| Member | Assigned Role | Modules & Key Deliverables | Contribution (%) |
| :--- | :--- | :--- | :-: |
| **Member 1** *(Insert Name)* | **Project Manager, System Analyst & Authentication Developer** | Project coordination, IMS566 proposal & requirements, CakePHP 5 project architecture, `Application.php` authentication & RBAC, `UsersController`, responsive Bootstrap 5 layouts (`default.php`, `auth.php`), and final presentation lead. | 25% |
| **Member 2** *(Insert Name)* | **Vehicles & Master Data Module Developer** | 3NF database design (`vehicle_models`, `vehicles`, `workshops`), migrations & seeders, `VehiclesController`, `VehicleModelsController`, `WorkshopsController`, owner scoping, and vehicle search/filtering. | 25% |
| **Member 3** *(Insert Name)* | **Service Records, Spare Parts & Business Logic Developer** | `ServiceRecordsController`, `ServiceTypesController`, `PartsController`, M:N `service_record_parts` bridge implementation, unit price snapshotting, automatic `total_cost` calculation, and automatic mileage updates. | 25% |
| **Member 4** *(Insert Name)* | **Maintenance Reminders, Dashboard, Charts & PDF Reports Developer** | `RemindersController` (auto-generation & one-click Mark Done), `DashboardController` with Chart.js analytics, `ReportsController` with Dompdf PDF exports, PHPUnit integration tests, and User Manual documentation. | 25% |

*All four team members collaborated on GitHub version control, system integration, testing in Google Chrome, documentation review, and the Week 13/14 final presentation.*

---

## 9. Contact Information (Support)

For technical assistance, bug reports, database setup queries, or evaluation support regarding **ServisKu**, please contact the project team:

| Support Area | Contact Person | Email | Phone / Channel |
| :--- | :--- | :--- | :--- |
| **Project Manager & General Inquiries** | *[Insert Member 1 Name]* | *[member1@student.uitm.edu.my]* | *[+60 1X-XXX XXXX]* |
| **Backend & Database Support** | *[Insert Member 2 Name]* | *[member2@student.uitm.edu.my]* | *[+60 1X-XXX XXXX]* |
| **Service & Parts Module Support** | *[Insert Member 3 Name]* | *[member3@student.uitm.edu.my]* | *[+60 1X-XXX XXXX]* |
| **Reporting, PDF & Documentation** | *[Insert Member 4 Name]* | *[member4@student.uitm.edu.my]* | *[+60 1X-XXX XXXX]* |
| **Issue Tracker** | GitHub Issues | `https://github.com/<your-github-username>/servisku/issues` | Public / Academic Repo |

---

## 10. Conclusion & Reflection

### 10.1 Conclusion
**ServisKu: Car Service & Maintenance Management System** successfully fulfills all technical and documentation requirements of the **IMS566 Group Project**. By digitalising the paper car service card and maintenance reminder process using **CakePHP 5.4 (PHP 8.3)**, **MySQL 8.4 (9-table 3NF schema)**, **Bootstrap 5.3**, **Chart.js**, and **Dompdf**, the system delivers a secure, responsive, and practical solution for automotive workshops and vehicle owners. Every required capability — authentication, role-based access control, full CRUD with validation, multi-criteria search/filtering, automated business logic, and PDF export — has been implemented and verified through automated PHPUnit integration tests (**9/9 tests, 58 assertions passing**) as well as live browser testing in **Google Chrome** on Laragon.

### 10.2 Team Reflection & Lessons Learned
- **Database Normalisation Matters Early:** Refactoring the schema into 9 normalised 3NF tables (`vehicle_models`, `service_types`, `parts`, and `service_record_parts`) prevented redundant data entry and made price snapshotting and interval-based auto-reminders straightforward to implement.
- **Framework Conventions & Subfolder Deployment:** Deploying CakePHP 5 inside a Laragon subdirectory with spaces (`/New%20folder/servisku`) taught the team how PSR-7 URI encoding interacts with CakePHP Authentication URL checkers, leading us to implement a subfolder-safe `Authentication.String` regex URL checker that works consistently across both Laragon and standalone PHP servers.
- **Automated Testing Builds Confidence:** Writing end-to-end integration tests for authentication, RBAC boundaries, cost calculation, mileage updates, and PDF generation caught regressions immediately and gave the team confidence prior to the final demonstration.

### 10.3 Future Enhancements
- Automated email, SMS, or WhatsApp notifications when a vehicle's road tax, insurance, or service reminder approaches its due date.
- Online workshop appointment booking with calendar slot availability.
- Spare parts stock inventory tracking and low-stock alerts for workshops.

---

## 11. Appendix: Demo Accounts & Automated Test Verification

### 11.1 Seeded Demo Accounts (Password for All Accounts: `password123`)

| Role | Full Name | Email Address | Workshop Assigned |
| :--- | :--- | :--- | :--- |
| **Admin** | System Administrator | `admin@servisku.my` | None (`NULL`) |
| **Workshop Staff** | Faizal Rosli | `faizal@servisku.my` | Honda Authorised Service Centre (Shah Alam) |
| **Workshop Staff** | Hafizuddin Kamarul | `hafiz@servisku.my` | Independent Workshop |
| **Vehicle Owner** | Aiman Hakim | `aiman@example.test` | None (`NULL`) |
| **Vehicle Owner** | Siti Nurhaliza Zainal | `siti@example.test` | None (`NULL`) |
| **Vehicle Owner** | Tan Wei Ming | `weiming@example.test` | None (`NULL`) |

### 11.2 Automated Verification Summary (`vendor\bin\phpunit`)
All **9 integration tests (58 assertions)** in `tests/TestCase/Controller/ServisKuIntegrationTest.php` pass with **0 errors and 0 failures** on **PHP 8.3.30**:

1. Guest redirect to `/login` and owner self-registration (`/register`).
2. Form login via both `/login` and `/users/login` using email or full name, plus invalid password error handling.
3. RBAC enforcement blocking Owners from Admin master-data routes and other owners' vehicles.
4. Admin CRUD for Master Data (`Workshops`, `Vehicle Models`, `Service Types`, `Parts`) and Workshop Staff assignment.
5. Vehicle CRUD, search/filtering, and owner scoping.
6. Service Record creation with M:N `service_record_parts`, automatic `total_cost` calculation, automatic `vehicles.current_mileage` update, and automatic next-service `reminders` creation.
7. Service Record edit/delete and recalculation integrity.
8. Reminder completion (`mark-done`) with `completed_at` timestamping.
9. Dompdf PDF exports (`/service-records/export-pdf/{id}` and `/reports/export-pdf`) returning valid `application/pdf` (`%PDF-`) documents.
