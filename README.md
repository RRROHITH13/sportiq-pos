# 🏆 SportIQ POS — Point of Sale System

A fast, clean Point of Sale system built for **SportIQ** sporting goods store, Kandy, Akurana, Sri Lanka.  
Built with **Laravel 12**, **Vite**, **Tailwind CSS**, and **MySQL** — runs locally via **Laragon**.

---

## ✨ Features

- **POS Terminal** — Barcode scanning, product search, cart management, cash & card payment processing with change calculation
- **Product Management** — Add/edit/delete products with name, SKU, auto-generated barcode, price, stock & category
- **Category Management** — Men, Women, Kids, Footwear, Accessories, Sportswear (customisable)
- **Sales History** — View all transactions, reprint receipts, export PDF reports
- **Thermal Receipt Printing** — ESC/POS printing via Xprinter XP-365B (USB, Windows PowerShell RAW)
- **Barcode Label Printing** — Print price/barcode labels on 58mm rolls
- **Store Logo on Receipts** — Upload PNG/JPG logo, auto-converted to ESC/POS raster format
- **Store Settings** — Store name, address, phone, website, Instagram, Facebook, WhatsApp, receipt footer
- **Receipt Customisation** — Toggle receipt number, date, cashier name, barcode, Instagram QR code
- **PDF Reports** — Export product catalogue and sales history as PDFs

---

## 🛠️ Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend | Laravel 12 (PHP 8.2+) |
| Frontend | Blade Templates + Tailwind CSS |
| Build Tool | Vite |
| Database | MySQL (via Laragon) |
| Printing | ESC/POS via `mike42/escpos-php` + PowerShell RAW |
| Barcodes | `picqer/php-barcode-generator`, `milon/barcode` |
| Dev Environment | Laragon (Windows) |
| Editor | VS Code |

---

## ⚙️ Installation (Laragon — Windows)

### Requirements
- [Laragon](https://laragon.org/) (Full) — includes PHP 8.2+, MySQL, Apache
- Composer
- Node.js 18+

### Steps

```bash
# 1. Clone into your Laragon www folder (e.g. C:\laragon\www\)
git clone https://github.com/RRROHITH13/sportiq-pos.git
cd sportiq-pos

# 2. Install PHP dependencies
composer install

# 3. Install Node dependencies
npm install

# 4. Copy environment file
cp .env.example .env
```

Edit `.env` and set your database credentials:

```env
APP_NAME=SportIQ
APP_URL=http://sportiq-pos.test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sportiq_pos
DB_USERNAME=root
DB_PASSWORD=
```

> Laragon's default MySQL root password is blank. Update `DB_PASSWORD` if yours differs.

```bash
# 5. Generate application key
php artisan key:generate

# 6. Create the MySQL database
# Open Laragon → Menu → Database (HeidiSQL) → create a new database named: sportiq_pos

# 7. Run migrations and seed demo data
php artisan migrate --seed

# 8. Link storage (required for logo uploads)
php artisan storage:link

# 9. Build frontend assets
npm run build
```

Visit: **http://sportiq-pos.test** (Laragon sets up the virtual host automatically)

---

## 🔐 Default Login Credentials

After seeding:

| Field | Value |
|-------|-------|
| Email | `admin@sportiq.com` |
| Password | `qwerty` |

> ⚠️ Change the password immediately after first login via the Profile menu (top right).

---

## 🖨️ Printer Setup (Windows only)

This system prints via **ESC/POS RAW** using PowerShell on Windows.

1. Install the **Xprinter XP-365B** USB driver
2. Note the exact name shown in **Windows → Devices and Printers**
3. Enter that exact name in **Settings → Printer Name** inside the app
4. Click **Test Printer** to verify the connection

Supports:
- **80mm roll** — customer receipts
- **58mm roll** — product barcode/price labels

---

## 🗄️ Database

- **Engine:** MySQL (managed by Laragon)
- **Database name:** `sportiq_pos`
- **ORM:** Laravel Eloquent

Key tables: `users`, `products`, `categories`, `sales`, `sale_items`, `settings`

Reset with fresh demo data:
```bash
php artisan migrate:fresh --seed
```

---

## 📁 Project Structure

```
app/
  Http/Controllers/   # PosController, ProductController, CategoryController,
  │                   # SaleController, SettingsController, ProfileController
  Models/             # Product, Category, Sale, SaleItem, Setting, User
  Services/           # PrinterService (ESC/POS), LogoService (raster conversion)
  Helpers/            # BarcodeHelper
resources/
  views/              # Blade templates — pos, products, categories, sales, settings
database/
  migrations/         # Full database schema
  seeders/            # Admin user, categories, products, sample sales, settings
routes/
  web.php             # All application routes
storage/
  app/print/          # rawprint.ps1 — PowerShell RAW print helper script
```

---

## 🌱 Demo Data (included after `--seed`)

- **1 admin user** — `admin@sportiq.com`
- **6 categories** — Men, Women, Kids, Footwear, Accessories, Sportswear
- **22 sample products** — sporting goods with prices in LKR
- **15 sample sales** — spread across the past 30 days

---

## 📄 License

Private project — built for SportIQ, Kandy, Akurana Sri Lanka. All rights reserved.

---

## 👨‍💻 Developer

Built by R.ROHITH · rrravikumarrohith@gmail.com
