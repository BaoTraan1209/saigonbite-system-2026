# SaigonBite

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-Framework-FF2D20?logo=laravel&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8%2B-4479A1?logo=mysql&logoColor=white)

A food ordering and delivery management web app built with **Laravel**, **Blade/JavaScript**, and **MySQL**. It covers the full operational chain: customers order, kitchens prepare, couriers deliver, and managers review reports.

## Features

| Use case | Description |
|---|---|
| **UC3** Place an order | Select a hub and menu items, enter delivery details, review the total, and confirm |
| **UC8** Prepare an order | Kitchen staff process incoming orders and mark them ready |
| **UC10** Deliver an order | Couriers collect ready orders, deliver them, and update the result |
| **UC13** Manage hubs | Admins manage hubs and kitchen capacity |
| **UC14** Manage brands & menus | Admins manage brands and menu items |
| **UC16** Management reports | Managers review sales, hub workload, and delivery performance |

**Highlights:** role-based access (Admin, Customer, Manager, Kitchen, Delivery) · orders routed to each Kitchen's assigned Hub · server-side price calculation · duplicate-order protection via `idempotency_key` · automatic delivery record when an order is ready.

## Tech Stack

- **Backend:** PHP 8.2+, Laravel (Controller → Service → Repository → Model)
- **Frontend:** Blade, static CSS/JS in `public/` (no Node.js or npm needed)
- **Database:** MySQL 8+ (tests run on in-memory SQLite)
- **Auth:** Laravel session/cookie

## Getting Started

**Prerequisites:** PHP 8.2+ (extensions: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`), Composer 2, MySQL 8+, Git.

**1. Clone and install**

```bash
git clone https://github.com/BaoTraan1209/saigonbite-system-2026.git
cd saigonbite-system-2026
composer install
cp .env.example .env          # Windows PowerShell: Copy-Item .env.example .env
```

**2. Create the database**

```sql
CREATE DATABASE saigonbite CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

**3. Configure `.env`**

```dotenv
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=saigonbite
DB_USERNAME=root
DB_PASSWORD=your_password
```

**4. Initialize and run**

```bash
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Open <http://127.0.0.1:8000>. The frontend and API run in a single process.

> Never run `php artisan migrate:fresh` on a database that contains data.

## Demo Accounts

All seeded accounts use the password `123456`.

| Role | Username | Access |
|---|---|---|
| Admin | `admin` | Hubs, brands, menus, orders, kitchen accounts, reports |
| Customer | `customer` | Browse and place orders |
| Manager | `manager` | Reports |
| Kitchen | `kitchen` | Orders of the assigned hub |
| Delivery | `delivery` | Delivery jobs |

To reset only the default accounts: `php artisan db:seed --class=DefaultAccountsSeeder`

## Demo Walkthrough

1. **Admin:** assign the Kitchen account to a hub under **Kitchen Accounts**.
2. **Customer:** choose a hub and items, enter an address, confirm the order.
3. **Kitchen:** accept the order, prepare it, mark it ready.
4. **Delivery:** accept the delivery, update pickup and delivery status.
5. **Admin / Manager:** review the reports.

If the Kitchen queue is empty, check that the account is assigned to the correct hub.

## Testing

```bash
composer test
```

Tests use in-memory SQLite, so no separate MySQL instance is needed.

## API

Served under `/api` with session/cookie authentication (log in first and keep the cookie when using Postman).

| Area | Main endpoints |
|---|---|
| Hubs | `/api/hubs`, `/api/hubs/{hub}/status`, `/api/hubs/{hub}/brands` |
| Brands & menus | `/api/brands`, `/api/menu-items` |
| Orders | `POST /api/orders/preview`, `POST /api/orders`, `GET /api/orders/{order}` |
| Kitchen | `/api/kitchen/orders`, `/api/kitchen/staff` |
| Deliveries | `/api/deliveries`, `/api/deliveries/{delivery}/status` |
| Reports | `GET /api/reports/summary?from=YYYY-MM-DD&to=YYYY-MM-DD` |

Orders support **COD** only. Each order request needs an `idempotency_key` (UUID), a hub, a brand, and at least one valid item; resending the same key returns the existing order.

## Configuration

| Variable | Default | Description |
|---|---|---|
| `SAIGONBITE_DELIVERY_FEE` | `15000` | Delivery fee (VND) |
| `SAIGONBITE_SURCHARGE` | `0` | Surcharge (VND) |

## Production Notes

Before any real deployment: set `APP_ENV=production` and `APP_DEBUG=false`, replace all default passwords, use a least-privilege database account, enable HTTPS and backups, and never commit `.env`.

**Limitations:** no POS/stock synchronization, no online payment gateway, and no voucher provider integration. Seeded data is for demo purposes only.
