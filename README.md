# ToolCycle

**A Dedicated Hybrid Marketplace for Pre-Owned Tools Across Pakistan**

Web Engineering Semester Project — Sindh Madressatul Islam University (SMIU), Department of Software Engineering, Section SE-6B (Instructor: Sir Amjad).

---

## Team

| Member | Role |
|---|---|
| Hunain Arain | Group Leader |
| Tasmia Mehmood | Group Member |
| Sonia Sehar | Group Member |
| Ubaid Ullah | Group Member |

---

## Overview

ToolCycle combines two complementary models in one responsive Laravel web application:

- **Our Store:** Verified pre-owned hardware and workshop tools sold directly by ToolCycle with a sliding Cart Drawer, Cash on Delivery (COD) checkout, and automatic stock management (stock deducts on order and restores automatically if an order is rejected).
- **Sellers (Shop Owners & Customers):** Shop owners register with shop details and list tools once approved by the Admin; regular verified customers can also list their own unused tools subject to per-product Admin approval. Buyers contact sellers via **private In-App Chat** (4-second AJAX polling, quick replies, and *Mark as Sold*) or **WhatsApp** after a safety warning popup.

## Key Features

- **Authentication & Security:** Session-based authentication (Laravel Breeze), strong password enforcement (8–16 characters with mixed case, digit, and special character + live checklist & show/hide buttons), 6-digit email verification OTP and password reset OTP, case-insensitive duplicate email checks, temporary email domain blocking, and role-based middleware.
- **Catalogue & Discovery:** 8 tool categories (with Admin Category CRUD and inline category creation), multi-image uploads (up to 5 photos per tool), keyword search, filters (source, category, city, condition, price range), sorting, Wishlist (Saved Tools), and a **"New since your last visit"** modal popup for returning visitors.
- **Standalone Admin Panel (`/admin`):** Separate admin layout with clickable Overview stat cards, Orders management, Shop Owner & Customer listing approvals, Category CRUD, User blocking, Tickets/Seller Reports (with private proof viewing), and an **Unread Notifications Popup** with one-click *Mark all as read*.
- **Bilingual AI Assistant:** Database-first hybrid assistant powered by Google Gemini API (`resources/assistant/instructions.txt`), supporting English and Roman Urdu queries, sharing zero personal data, and falling back seamlessly to local database search when offline.
- **Unified Support & Ticket System:** General queries, product requests, and seller reports (with mandatory screenshot proof stored privately), issuing unique `TKT-` tracking tokens and live SMTP email confirmations.

## Tech Stack

- **Backend:** PHP, Laravel (MVC, Eloquent ORM, Migrations, Seeders)
- **Frontend:** Blade Templates, HTML5, CSS3, Bootstrap 5, Vanilla JavaScript
- **Database:** SQLite (local development) / MySQL (production deployment)
- **Integrations:** Gmail SMTP (transactional emails & OTPs), Google Gemini API (AI Assistant)

## Local Setup

1. Install PHP dependencies:
   ```bash
   composer install
   ```
2. Copy the environment file and generate an application key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
3. Configure `.env` (set `SEED_PASSWORD`, and optionally `MAIL_*` SMTP credentials, `ADMIN_EMAIL`, `CONTACT_EMAIL`, and `GEMINI_API_KEY`).
4. Create the SQLite database file, link storage, migrate, and seed sample data:
   ```bash
   touch database/database.sqlite
   php artisan storage:link
   php artisan migrate --seed
   ```
5. Start the local server and open `http://localhost:8000`:
   ```bash
   php artisan serve
   ```

## Running Tests

```bash
php artisan test
```
