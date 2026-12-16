# Dibonke Bookshop Management System

A PHP and MySQL business management application for **Dibonke Bookshop**. This repository starts from the reusable application architecture of [Stalk & Stable](https://github.com/benjahwambua/stalk_stable), maintained as a separate project so the original system remains unchanged.

## Initial application structure

- `admin/` – administrative pages
- `assets/` – shared stylesheets and front-end assets
- `auth/` – authentication endpoints
- `config/` – application and database configuration
- `database/` – SQL migrations and schema scripts
- `includes/` – shared authentication, layout and navigation
- `modules/` – inventory, sales, purchasing, suppliers, customers, payments, reporting and administration
- `public/` – public-facing authentication pages

## Planned business scope

The application is being adapted for a general bookshop and retail operation. It should support books, stationery and other sellable items, with flexible product categories, stock control, supplier purchasing, point-of-sale sales, customer accounts, expenses, reporting and payment integrations.

## Local development

1. Install XAMPP (PHP 8+ and MySQL/MariaDB).
2. Place this repository in `C:\xampp\htdocs\dibonke_bookshop`.
3. Create a MySQL database named `dibonke_bookshop_db`.
4. Review `config/db.php` and update credentials if your local setup differs.
5. Import `database/base_schema.sql` into the empty database first, then import `database/price_lists.sql` and `database/supply_chain_mpesa.sql` in that order.
6. Apply the remaining Dibonke migrations according to `database/README.md`.
7. Create the initial administrator from the project root with `php database/create_super_admin.php` (CLI only; password is prompted, not stored in the repo).
8. Open `http://localhost/dibonke_bookshop/`.

> The initial repository copy is an architectural starting point, not a claim that all alcohol-distribution terminology and workflows have already been converted. The next development stage is to adapt and validate each module for bookshop and general retail use.

## Excel product import

Products can be uploaded in bulk from an Excel .xlsx workbook under **Products → Import Products**. From the project folder, run `composer install` to install PhpSpreadsheet before using the importer. See [docs/EXCEL_PRODUCT_IMPORT.md](docs/EXCEL_PRODUCT_IMPORT.md) for the template columns, validation rules and import workflow.

## Security notes

- Never commit live payment credentials, production passwords, or customer data.
- Configure payment credentials locally and use sandbox mode during development.
- Review database migrations before running them against any existing database.

## Operations manual

The current user and operations guide is available at [docs/DIBONKE_USER_MANUAL.md](docs/DIBONKE_USER_MANUAL.md). It covers administration, products, purchasing/receiving, POS, customer statements, receivables, supplier payments, expenses, shifts, HR self-service, finance and current integration limitations.

## Docker development environment

See [docs/DOCKER.md](docs/DOCKER.md) for the PHP/Apache + MariaDB Docker Compose setup, environment configuration, database import/backup and deployment hardening checklist.

**Database setup warning:** `database/base_schema.sql` now provides the core schema draft, but it has not yet been imported and validated against a clean MariaDB instance. Docker starts the application and database services; it does not itself verify schema compatibility. Do not use a production database for initial testing.
