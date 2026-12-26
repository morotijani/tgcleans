# TG Cleans — Lightweight Laundry Management System

A clean, mobile-first laundry management and invoicing web application built with **PHP 8** and **MySQL** (PDO), designed to render in a centered mobile phone viewport (`430px` max width) on both phones and desktops.

## Features
- **Mobile-First Single-Column UI**: Centered mobile viewport shell on desktop and full-screen native-like feel on mobile phones.
- **Configurable Clothing Price List (`prices.php`)**: Pre-loaded with common items (Round Neck Shirt GH₵ 2.00, Trousers GH₵ 5.00, Bedsheet GH₵ 10.00, Blanket GH₵ 20.00, Hoodie GH₵ 8.00, etc.) with full Add, Edit, Search, Category Filter, and Delete support.
- **Fast Order & Invoice Creation (`new_order.php`)**: Returning customer lookup by phone number, tap-to-increment clothing quantities, custom item entry, discounts, and Paid / Unpaid / Partial payment options.
- **Authentic Digital TG Cleans Receipt (`receipt.php`)**: Matches the shop invoice layout (business info, 6-digit sequential invoice number, customer name/phone/date, QTY/Description/Unit Price/Amount GH₵ table, PAID stamp watermark, policy notes, and signature lines), plus one-tap **Print**, **WhatsApp Share**, **Laundry Status tracking**, and **Penalty / Lost Invoice Fine** support.
- **Overdue Policy Alerts**: Automatically flags uncollected orders left for 2+ weeks or 2+ months.
- **Shop Settings (`settings.php`)**: Customize business name, location, phone, email, currency symbol, next invoice sequence number, lost invoice fine, and receipt policy notes.

## Quick Setup (XAMPP / Live Hosting)
1. Ensure **Apache** and **MySQL** are running in the XAMPP Control Panel (or on your web host).
2. Place this folder inside `C:\xampp\htdocs\tgcleans` (or your hosting web root).
3. Copy `.env.example` to `.env` (already created for local XAMPP) and configure your MySQL credentials (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`) and app settings (`APP_ENV`, `APP_DEBUG`, `APP_URL`, shop defaults).
4. Open:
   - `http://localhost/tgcleans/` — **Public Customer Landing Page** (services, live database price list & WhatsApp estimator, order status tracker, contact & policies)
   - `http://localhost/tgcleans/dashboard.php` — **Staff Mobile Management App** (also the launch target when installed to a phone's home screen)
   - The app automatically creates the `tgcleans` database, tables, shop settings, and starter clothing prices on first load.
   - You can also manually import `database/schema.sql` via phpMyAdmin if preferred.
