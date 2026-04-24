# 🏆 SportIQ POS — Point of Sale System

A fast, clean Point of Sale system built for **SportIQ** sporting goods store, Kandy, Akurana, Sri Lanka.
Built with **Laravel 12**, **Vite**, **Tailwind CSS**, and **MySQL** — runs locally via **Laragon**.

---

## ✨ Features

* **POS Terminal** — Barcode scanning, product search, cart management, cash & card payment processing with change calculation
* **💸 Discount System** — Apply percentage (%) or fixed amount discounts per sale before checkout
* **Product Management** — Add/edit/delete products with name, SKU, auto-generated barcode, price, stock & category
* **Category Management** — Men, Women, Kids, Footwear, Accessories, Sportswear (customisable)
* **Sales History** — View all transactions, reprint receipts, export PDF reports
* **Thermal Receipt Printing** — ESC/POS printing via Xprinter XP-365B (USB, Windows PowerShell RAW)
* **Barcode Label Printing** — Print price/barcode labels on 58mm rolls
* **Store Logo on Receipts** — Upload PNG/JPG logo, auto-converted to ESC/POS raster format
* **Store Settings** — Store name, address, phone, website, Instagram, Facebook, WhatsApp, receipt footer
* **Receipt Customisation** — Toggle receipt number, date, cashier name, barcode, Instagram QR code
* **PDF Reports** — Export product catalogue and sales history as PDFs

---

## 🛠️ Tech Stack

| Layer           | Technology                                       |
| --------------- | ------------------------------------------------ |
| Backend         | Laravel 12 (PHP 8.2+)                            |
| Frontend        | Blade Templates + Tailwind CSS                   |
| Build Tool      | Vite                                             |
| Database        | MySQL (via Laragon)                              |
| Printing        | ESC/POS via `mike42/escpos-php` + PowerShell RAW |
| Barcodes        | `picqer/php-barcode-generator`, `milon/barcode`  |
| Dev Environment | Laragon (Windows)                                |
| Editor          | VS Code                                          |

---

## ⚙️ Installation (Laragon — Windows)

### Requirements

* Laragon (Full)
* Composer
* Node.js 18+

### Steps

```bash
# 1. Clone repo
git clone https://github.com/RRROHITH13/sportiq-pos.git
cd sportiq-pos

# 2. Install PHP dependencies
composer install

# 3. Install Node dependencies
npm install

# 4. Copy environment file
cp .env.example .env
```

Edit `.env`:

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

```bash
# 5. Generate key
php artisan key:generate

# 6. Create DB manually in Laragon (HeidiSQL)
# DB name: sportiq_pos

# 7. Run migrations + seed
php artisan migrate --seed

# 8. Storage link
php artisan storage:link

# 9. Build assets
npm run build
```

---

## 🔐 Default Login

| Field    | Value                                         |
| -------- | --------------------------------------------- |
| Email    | [admin@sportiq.com](mailto:admin@sportiq.com) |
| Password | qwerty                                        |

---

## 🧾 Discount Feature (NEW)

The POS now supports:

* Percentage discount (e.g. 10% off total bill)
* Fixed amount discount (e.g. -500 LKR)
* Applied before final payment calculation
* Automatically reflected in:

  * Receipt print
  * Sales history
  * PDF reports

---

## 🖨️ Printer Setup (Windows only)

* Xprinter XP-365B
* ESC/POS RAW printing via PowerShell

---

## 📁 Project Structure

```
app/
  Http/Controllers/
  Models/
  Services/
  Helpers/
resources/
  views/
database/
  migrations/
  seeders/
routes/
  web.php
storage/
  app/print/
```

---

## 🌱 Demo Data

* 1 admin user
* 6 categories
* 22 sample products
* 15 sample sales

---

## 👨‍💻 Developer

Built by R.ROHITH · [rrravikumarrohith@gmail.com](mailto:rrravikumarrohith@gmail.com)
