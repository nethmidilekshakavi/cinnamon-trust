# Cinnamon Trust

A curated online marketplace for Sri Lankan cinnamon brands. Sellers apply with their brand, an administrator approves them, approved sellers list products, and buyers browse, order, pay (sandbox) and rate sellers after delivery. The whole site can be read in English or Sinhala.

Final year project, Canterbury Christ Church University (Saegis Campus), 2026.
Author: T.K.N.D. Kavindi (100197717). Supervisor: Ms. Ashani Gallage.

> All data is invented. Payment uses the PayHere sandbox, so no real money moves. E-mails are written to the log file. Product details such as grade and quality notes are written by sellers and are **not checked by the website**.

## Screenshots

| | |
|---|---|
| ![Home](docs/screenshots/01-home.png) **Home** | ![Marketplace](docs/screenshots/02-marketplace.png) **Marketplace with filters** |
| ![Product](docs/screenshots/03-product.png) **Product page** | ![Sinhala](docs/screenshots/04-sinhala.png) **Sinhala interface** |
| ![Seller form](docs/screenshots/05-brand-form.png) **Seller brand form** | ![Add product](docs/screenshots/06-add-product.png) **Add product (quality notes)** |
| ![Admin](docs/screenshots/07-admin-approval.png) **Admin approval** | ![Categories](docs/screenshots/08-admin-categories.png) **Admin categories** |
| ![Checkout](docs/screenshots/09-checkout.png) **Checkout** | ![Orders](docs/screenshots/10-orders-rating.png) **Orders and rating** |
| ![Validation](docs/screenshots/11-validation.png) **Validation messages** | ![Tests](docs/screenshots/12-tests.png) **Automated tests** |

## Roles and features

| Role | What they can do |
|---|---|
| Visitor | Browse the marketplace, search, filter, sort, view products and brand pages, switch language |
| Buyer | Register, order, pay with PayHere (sandbox), cancel a placed order, confirm receipt, rate the seller once per delivered order |
| Seller | Apply with a six-step brand profile, add and edit products (including quality notes written in their own words), see orders and statistics, ship orders, message the administrator |
| Administrator | Approve or decline brands (a decline needs a reason), message sellers, manage categories (with Sinhala names and images), form options and site settings |

## Validation and rules

- Required fields, maximum lengths and allowed values are checked on the server, and errors are shown beside the fields.
- Product: expiry date not before production date; quality level, grade and unit from allowed lists; price and stock limits; photo up to 2 MB; quality notes up to 1,000 characters.
- Orders: quantity cannot exceed stock; a seller cannot order their own product; stock is locked inside a database transaction; only placed orders can be shipped or cancelled.
- Ratings: delivered orders only, one per order, from 1 to 5, by the buyer.
- Payment: the PayHere callback must have a valid signature.
- Access: role middleware and ownership checks (for example, a buyer sees only their own orders).

## Tech stack

Laravel 13, Vue 3 with Inertia, Tailwind CSS, SQLite, Pest and PHPUnit, PayHere sandbox.

## Setup (Windows PowerShell)

```powershell
composer install
npm install
copy .env.example .env
php artisan key:generate
New-Item database\database.sqlite -ItemType File
php artisan migrate:fresh --seed
php artisan storage:link
npm run build
php artisan serve
```

Open http://127.0.0.1:8000. For development with live reload use `npm run dev` in a second terminal.

If uploaded images or logos do not show (for example after renaming the project folder), recreate the link: `cmd /c rmdir public\storage` then `php artisan storage:link`.

### Demo accounts

All demo accounts use the password `password` (for example `ceylongold@demo.test`, `kandyhills@demo.test`, `matara@demo.test`, `southernleaf@demo.test` for sellers). To use the administrator area, an account with `is_admin = 1` is needed; the project author's demo administrator is `admin@cinnamontrust.lk`.

### Payment

Set `PAYHERE_MERCHANT_ID` and `PAYHERE_SECRET` in `.env` for the sandbox. Without them a simulated payment path keeps the demo working. `PAYHERE_LKR_RATE` sets the dollar to rupee rate (default 300).

## Tests

```powershell
php artisan test
```

The repository holds 245 automated tests; 178 cover the marketplace, accounts, orders, payment and administrator features. Some older tests belong to an earlier prototype idea that is no longer part of the project.

## Project structure

- `app/Http/Controllers` thin controllers; `app/Http/Requests` form validation
- `app/Models` User, Brand, Category, Product, Order, Review, FormOption, Setting
- `resources/js/Pages` Vue pages by area (Market, Seller, Checkout, Orders, Admin, Auth, Profile)
- `resources/js/i18n` English and Sinhala dictionaries and translator
- `tests` Pest feature and unit tests
 
