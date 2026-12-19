# Database Schema

The database schema is defined in [`db/car_wash_db.sql`](../db/car_wash_db.sql) for MySQL 8.0 / MariaDB using `utf8mb4` (`utf8mb4_unicode_ci`).

---

## Entity-Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ SERVICE_REQUESTS : "submits (user_id)"
    SERVICE_REQUESTS ||--o{ APPOINTMENTS : "scheduled as (request_id)"
    USERS ||--o{ APPOINTMENTS : "assigned to (assigned_to)"

    USERS {
        int id PK
        varchar(100) username UK
        varchar(255) password
        enum role "admin | technician | customer"
        timestamp created_at
    }

    SERVICE_REQUESTS {
        int id PK
        int user_id FK
        varchar(255) car_model
        text service_description
        enum status "open | in_progress | closed"
        timestamp created_at
    }

    APPOINTMENTS {
        int id PK
        int request_id FK
        datetime scheduled_for
        int assigned_to FK "nullable"
        text notes
        timestamp created_at
    }
```

---

## Tables & Constraints

### 1. `users`
- **Primary Key**: `id` (`INT AUTO_INCREMENT`)
- **Unique Constraint**: `username` (`VARCHAR(100) NOT NULL UNIQUE`)
- **Columns**:
  - `password` (`VARCHAR(255) NOT NULL`) — stores bcrypt hashes for newly registered accounts; seed accounts use plaintext for demo convenience.
  - `role` (`ENUM('admin','technician','customer') NOT NULL DEFAULT 'customer'`)
  - `created_at` (`TIMESTAMP DEFAULT CURRENT_TIMESTAMP`)
- **Indexes**: `idx_users_role (role)`

### 2. `service_requests`
- **Primary Key**: `id` (`INT AUTO_INCREMENT`)
- **Foreign Key**: `fk_sr_user` -> `users(id)` (`ON DELETE CASCADE`, `ON UPDATE CASCADE`)
- **Columns**:
  - `car_model` (`VARCHAR(255) NOT NULL DEFAULT ''`)
  - `service_description` (`TEXT`)
  - `status` (`ENUM('open','in_progress','closed') NOT NULL DEFAULT 'open'`)
  - `created_at` (`TIMESTAMP DEFAULT CURRENT_TIMESTAMP`)
- **Indexes**: `idx_sr_user_id (user_id)`, `idx_sr_status (status)`

### 3. `appointments`
- **Primary Key**: `id` (`INT AUTO_INCREMENT`)
- **Foreign Keys**:
  - `fk_apt_request` -> `service_requests(id)` (`ON DELETE CASCADE`, `ON UPDATE CASCADE`)
  - `fk_apt_technician` -> `users(id)` (`ON DELETE SET NULL`, `ON UPDATE CASCADE`)
- **Columns**:
  - `scheduled_for` (`DATETIME NOT NULL`)
  - `assigned_to` (`INT DEFAULT NULL`) — `NULL` when unassigned
  - `notes` (`TEXT`)
  - `created_at` (`TIMESTAMP DEFAULT CURRENT_TIMESTAMP`)
- **Indexes**: `idx_apt_request_id (request_id)`, `idx_apt_assigned_to (assigned_to)`, `idx_apt_scheduled_for (scheduled_for)`

---

## Seed Data Summary

`db/car_wash_db.sql` seeds:
- **8 users**: 1 `admin` (`admin`), 2 `technician` (`tech1`, `tech2`), and 5 `customer` accounts (`john_doe`, `jane_smith`, `mike_johnson`, `sarah_williams`, `david_brown`) with plaintext demo passwords.
- **15 service requests**: Distributed across the 5 customers in `open`, `in_progress`, and `closed` states.
- **5 appointments**: Linked to service request IDs `2`, `5`, `6`, `9`, and `13`, assigned to `tech1` (`id=2`) and `tech2` (`id=3`).

---

## Known Setup Note

In `docker-compose.yml`, the `db` service mounts `./car_wash_db.sql:/docker-entrypoint-initdb.d/01_schema.sql:ro`. In the repository root, `car_wash_db.sql` is an **empty directory**, while the actual SQL file is located at `db/car_wash_db.sql`. When initializing a fresh Docker database, update that mount path to `./db/car_wash_db.sql` or import `db/car_wash_db.sql` manually.
