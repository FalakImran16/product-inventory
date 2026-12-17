# Product Inventory System

A web-based Product Inventory System built with **PHP**, **MySQL**, **Bootstrap 5**, and **DataTables** to manage product listings, stock quantities, categories, pricing, and product images. Product images are stored directly in MySQL as `BLOB` data (`image_data` and `image_mime`) rather than in an external `/uploads` directory.

---

## Features

- Admin authentication (`login.php` and `logout.php`)
- Product listing with search, sorting, and pagination via DataTables
- Add and edit products with image upload (`api/product_save.php`)
- Serve product images directly from MySQL (`api/product_image.php`)
- Delete products (`api/product_delete.php`)

---

## Tech Stack

- **Backend:** PHP
- **Database:** MySQL (`product_inventory_db`)
- **Frontend:** HTML, CSS, JavaScript, Bootstrap 5, DataTables

---

## Local Setup (XAMPP)

1. Start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Place the project folder at `C:\xampp\htdocs\CIT331\product-inventory`.
3. Copy `.env.example` to `.env` (keep `.env` ignored via `.gitignore`) and configure your local database settings.
4. Open **phpMyAdmin** (`http://localhost/phpmyadmin`), create or select the database, and import/run `schema.sql` to create tables, sample records, and placeholder images.
5. Create an admin account if needed, and remove any temporary setup/admin creation script (`create_admin.php`) after setup.
6. Open `http://localhost/CIT331/product-inventory/login.php` in your browser and sign in.

---

## Deployment & Redeployment

### Local / XAMPP Deployment & Updates
- Run the application locally via Apache and MySQL in XAMPP.
- To apply code or documentation changes, update the files in `product-inventory`, commit changes to Git, and push to the repository (`git add .`, `git commit -m "..."`, `git push` or via GitHub Desktop).

### Cloud Deployment Notes (If Deploying to Vercel + Neon)
- Deploy the repository on Vercel and attach a **Neon** database under **Integrations / Storage**.
- Open the SQL query editor, run the schema SQL statements, and **Redeploy** the project on Vercel whenever code or schema updates are made.

---

## Testing Summary

### Tested Features
- **Login & Logout:** Verified signing in and signing out.
- **Add Product & Image Upload:** Tested adding products (including `Permanent Bracelet`) with images and confirmed thumbnails display properly.
- **Read / Search:** Verified table display, search filtering, and pagination.
- **Edit / Update:** Tested updating product details/stock/price.
- **Delete:** Tested removing product records.

### What Was Not Tested
- Cloud deployment on Vercel/Neon and edge cases (such as oversized image files or concurrent multi-user sessions) were not tested in this local XAMPP run.