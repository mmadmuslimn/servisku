# ServisKu v3 — Entity-Relationship Diagram (ERD) & System Workflows (CakePHP 5)

> This documentation reflects the implemented **ServisKu v3 (CakePHP 5.4 / PHP 8.3 + MySQL 8.4, 9-Table 3NF)** architecture and is structured for direct use in **IMS566 Report Section 3.3c (ERD)**, **Section 3.3g (Workflow of Form / CRUD Cycle)**, and the Week 13/14 presentation.

---

## 1. Entity-Relationship Diagram (v3 Normalised 3NF)

```mermaid
erDiagram
    WORKSHOPS ||--o{ USERS : "employs (workshop_id)"
    WORKSHOPS |o--o{ SERVICE_RECORDS : "performs (workshop_id)"
    USERS ||--o{ VEHICLES : "owns (user_id)"
    VEHICLE_MODELS ||--o{ VEHICLES : "describes (vehicle_model_id)"
    VEHICLES ||--o{ SERVICE_RECORDS : "has (vehicle_id)"
    VEHICLES ||--o{ REMINDERS : "has (vehicle_id)"
    SERVICE_TYPES |o--o{ SERVICE_RECORDS : "classifies (service_type_id)"
    SERVICE_RECORDS |o--o{ REMINDERS : "creates (service_record_id)"
    SERVICE_RECORDS ||--o{ SERVICE_RECORD_PARTS : "uses (service_record_id)"
    PARTS ||--o{ SERVICE_RECORD_PARTS : "used in (part_id)"

    WORKSHOPS {
        bigint id PK
        varchar name
        varchar address "nullable"
        char postcode "char(5) nullable"
        varchar city
        varchar state "nullable"
        varchar phone "varchar(20) nullable"
        varchar email "nullable"
        boolean is_authorised "default false"
        varchar operating_hours "nullable"
        timestamp created_at
        timestamp updated_at
    }

    USERS {
        bigint id PK
        bigint workshop_id FK "nullable (staff only)"
        varchar name
        varchar email UK
        varchar phone "varchar(20) nullable"
        varchar password
        enum role "owner, workshop, admin"
        varchar remember_token "nullable"
        timestamp created_at
        timestamp updated_at
    }

    VEHICLE_MODELS {
        bigint id PK
        varchar make
        varchar model
        varchar variant "nullable"
        enum vehicle_type "car, motorcycle"
        smallint engine_cc "unsigned nullable"
        enum fuel_type "petrol, hybrid, ev"
        enum transmission "manual, auto, cvt"
    }

    VEHICLES {
        bigint id PK
        bigint user_id FK
        bigint vehicle_model_id FK
        varchar plate UK "varchar(15)"
        varchar chassis_no UK "varchar(17) nullable"
        smallint year "unsigned"
        varchar colour "nullable"
        int current_mileage "unsigned km"
        date road_tax_expiry "nullable"
        date insurance_expiry "nullable"
        timestamp created_at
        timestamp updated_at
    }

    SERVICE_TYPES {
        bigint id PK
        varchar name UK
        enum category "periodic, repair, tyre, other"
        int interval_km "unsigned nullable"
        smallint interval_months "unsigned nullable"
        text description "nullable"
        timestamp created_at
        timestamp updated_at
    }

    PARTS {
        bigint id PK
        varchar part_no UK "varchar(50)"
        varchar name
        decimal unit_price "decimal(10,2)"
        timestamp created_at
        timestamp updated_at
    }

    SERVICE_RECORDS {
        bigint id PK
        bigint vehicle_id FK
        bigint workshop_id FK "nullable"
        bigint service_type_id FK "nullable"
        varchar invoice_no UK "varchar(50) nullable"
        date service_date
        int mileage "unsigned km"
        varchar technician_name "nullable"
        decimal labour_cost "decimal(10,2)"
        decimal total_cost "decimal(10,2) stored invoice total"
        enum payment_method "cash, card, ewallet (nullable)"
        boolean under_warranty "default false"
        text notes "nullable"
        timestamp created_at
        timestamp updated_at
    }

    SERVICE_RECORD_PARTS {
        bigint id PK
        bigint service_record_id FK
        bigint part_id FK
        smallint quantity "unsigned"
        decimal unit_price "decimal(10,2) price snapshot"
        timestamp created_at
        timestamp updated_at
    }

    REMINDERS {
        bigint id PK
        bigint vehicle_id FK
        bigint service_record_id FK "nullable"
        varchar title
        enum reminder_type "date, mileage"
        date due_date "nullable"
        int due_mileage "unsigned km nullable"
        enum status "open, done"
        timestamp notified_at "nullable"
        timestamp completed_at "nullable"
        timestamp created_at
        timestamp updated_at
    }
```

### 1.1 Relationship & Cardinality Summary

| Parent Table | Child Table | Foreign Key | Cardinality | On Delete Rule |
| :--- | :--- | :--- | :--- | :--- |
| `workshops` | `users` | `workshop_id` (nullable) | `1 : 0..N` | `SET NULL` |
| `workshops` | `service_records` | `workshop_id` (nullable) | `0..1 : N` | `SET NULL` |
| `users` | `vehicles` | `user_id` | `1 : N` | `CASCADE` |
| `vehicle_models` | `vehicles` | `vehicle_model_id` | `1 : N` | `RESTRICT` |
| `vehicles` | `service_records` | `vehicle_id` | `1 : N` | `CASCADE` |
| `vehicles` | `reminders` | `vehicle_id` | `1 : N` | `CASCADE` |
| `service_types` | `service_records` | `service_type_id` (nullable) | `0..1 : N` | `SET NULL` |
| `service_records` | `reminders` | `service_record_id` (nullable) | `0..1 : N` | `SET NULL` |
| `service_records` | `service_record_parts` | `service_record_id` | `1 : N` | `CASCADE` |
| `parts` | `service_record_parts` | `part_id` | `1 : N` | `RESTRICT` |

### 1.2 Normalisation Rules (1NF, 2NF, 3NF)
- **1NF (Atomic Parts Line Items):** Repeating free-text parts are eliminated by introducing `parts` and the `service_record_parts` M:N bridge table so every replaced part is its own atomic row.
- **2NF & 3NF (Eliminating Transitive Dependencies):**
  - `engine_cc`, `fuel_type`, `transmission`, and `vehicle_type` depend on the vehicle model rather than the individual car, so they reside in `vehicle_models` (with no timestamps, matching the lookup specification).
  - Standard maintenance intervals (`interval_km`, `interval_months`) reside once in `service_types` rather than repeating across every service record.
- **Historical Invoice Integrity:** `service_record_parts.unit_price` copies the catalogue price on the day of service, and `service_records.total_cost` persists `labour_cost + sum(quantity * unit_price)` so historical invoices remain unchanged if catalogue prices change later.
- **Role Isolation:** `admin` and `owner` users always store `workshop_id = NULL`; only `workshop` staff link to a workshop.

---

## 2. End-to-End Multi-Role System Workflow

```mermaid
flowchart TD
    Start(["User Opens ServisKu"]) --> AuthCheck{"CakePHP AuthenticationMiddleware"}
    AuthCheck -- "Unauthenticated" --> LoginOrReg["Login (/users/login) or Owner Register (/users/register)"]
    LoginOrReg --> AuthAttempt["Verify Password Hash + CSRF Token"]
    AuthAttempt -- "Valid" --> Dashboard["Dashboard (/dashboard): Role-Scoped KPIs & Chart.js"]
    AuthCheck -- "Authenticated" --> Dashboard

    Dashboard --> RoleGate{"AppController::requireRole Check"}

    RoleGate -- "Admin" --> AdminMenu["Admin Master Data CRUD"]
    AdminMenu --> AdminOps["Manage Workshops, Vehicle Models, Service Types, Parts & Users"]

    RoleGate -- "Admin or Workshop Staff" --> OpsMenu["Workshop Service Operations"]
    OpsMenu --> ManageVehicles["Vehicles CRUD & Odometer Tracking"]
    OpsMenu --> CreateService["Create / Edit Service Card + M:N Parts"]
    CreateService --> TxCalc["CakePHP Transaction: Calc total_cost, Update Mileage & Auto-Create Reminder"]

    RoleGate -- "Vehicle Owner" --> OwnerMenu["Owner Self-Service Portal"]
    OwnerMenu --> OwnVehicles["Manage Own Vehicles (user_id Scoped)"]
    OwnerMenu --> OwnHistory["View Own Service Cards & Download Invoice PDF"]

    Dashboard --> RemindersMod["Maintenance Reminders: Track Open / Overdue / Done"]
    Dashboard --> ReportsMod["Reports (/reports): Multi-Filter Query + Export Landscape PDF"]
    TxCalc --> PdfInvoice["Export Official Service Invoice PDF (/service-records/export-pdf/{id})"]
```

---

## 3. Service Card Form & CRUD Cycle (`ServiceRecordsController`)

### 3.1 CRUD & PDF Lifecycle

```mermaid
flowchart LR
    C["Create (GET/POST /service-records/add)"] --> R1["Read List & Filter (GET /service-records)"]
    R1 --> R2["Read Detail View (GET /service-records/view/{id})"]
    R2 --> PDF["Export Invoice PDF (Dompdf)"]
    R2 --> U["Update & Resync Parts (POST /service-records/edit/{id})"]
    U --> R2
    R1 --> D["Delete Record (POST /service-records/delete/{id})"]
```

### 3.2 Transaction Sequence (`add` Workflow)

```mermaid
sequenceDiagram
    actor Staff as Workshop Staff / Admin
    participant UI as Service Card Form (Bootstrap + JS)
    participant Ctrl as ServiceRecordsController
    participant ORM as CakePHP ORM Transaction (MySQL)
    participant PDF as Dompdf Generator

    Staff->>UI: Select Vehicle, Workshop, Service Type & Parts rows
    UI-->>Staff: Live JS preview of Parts Subtotal & Grand Total
    Staff->>Ctrl: POST /service-records/add (with _csrfToken)
    Ctrl->>Ctrl: Patch Entity & Validate inputs + parts[] array
    Ctrl->>ORM: Begin getConnection()->transactional()
    ORM->>ORM: Compute total_cost = labour_cost + sum(qty * unit_price)
    ORM->>ORM: Save ServiceRecords entity
    ORM->>ORM: Save ServiceRecordParts entities (snapshot unit_price)
    ORM->>ORM: Update Vehicles.current_mileage if service mileage is higher
    opt auto_reminder checked AND ServiceTypes has intervals
        ORM->>ORM: Save open Reminder (due_mileage / due_date)
    end
    ORM->>ORM: Commit Transaction
    Ctrl-->>Staff: Redirect to /service-records/view/{id}
    Staff->>PDF: GET /service-records/export-pdf/{id}
    PDF-->>Staff: Stream A4 Official Invoice PDF
```

---

## 4. Maintenance Reminder State Lifecycle

```mermaid
stateDiagram-v2
    [*] --> Open : Created manually or auto-created from Service Card
    Open --> Overdue : due_date < today OR vehicle.current_mileage >= due_mileage
    Overdue --> Open : Due date or target mileage extended via Edit
    Open --> Notified : Staff or Owner logs notification (notified_at)
    Overdue --> Notified : Staff or Owner logs notification (notified_at)
    Notified --> Done : Marked Done (completed_at recorded)
    Open --> Done : Marked Done (completed_at recorded)
    Overdue --> Done : Marked Done (completed_at recorded)
    Done --> Open : Re-opened via Edit (completed_at cleared)
```

---

## 5. Role-Based Access Control (RBAC) Matrix

| Module / Feature | System Admin (`admin`) | Workshop Staff (`workshop`) | Vehicle Owner (`owner`) |
| :--- | :--- | :--- | :--- |
| **Dashboard KPIs & Charts** | Full workshop-wide view | Workshop-scoped services + all vehicles/owners | Strictly own vehicles, spend & reminders |
| **Vehicles CRUD** | Full CRUD (all owners) | Full CRUD (all owners) | Full CRUD (own vehicles only; 403 otherwise) |
| **Service Cards (Add / Edit / Delete)** | Full CRUD | Full CRUD (defaults to assigned `workshop_id`) | Forbidden (`403`) — read-only on own vehicles |
| **Service Cards (View & Invoice PDF)** | All service cards | All service cards | Own vehicles' service cards only (`403` otherwise) |
| **Maintenance Reminders** | Full CRUD + Mark Done / Notified | Full CRUD + Mark Done / Notified | Full CRUD + Mark Done / Notified (own vehicles only) |
| **Reports & Summary PDF** | All records + multi-filter | All records + multi-filter | Own vehicles' records + multi-filter |
| **Workshops, Vehicle Models, Service Types, Parts, Users** | **Full CRUD** (`requireRole(['admin'])`) | Forbidden (`403`) | Forbidden (`403`) |
