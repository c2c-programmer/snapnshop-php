# SNAPNSHOP – Custom E-Commerce Web Application

## 1. Project Overview

SNAPNSHOP is a dynamic e-commerce web application that allows customers to browse products, filter and sort items, add products to a shopping cart, and place orders.

The application includes an admin dashboard for managing products and an automated email notification system for order confirmations.

## 2. Technologies Used

- **Frontend:** HTML5, CSS3, JavaScript
- **Backend:** PHP
- **Database:** PostgreSQL
- **Email Service:** Resend API
- **Development Environment:** Visual Studio Code

## 3. Main Features

### Product Catalog
- Displays products with images, descriptions, and prices.
- Shows product availability.
- Supports category filtering.
- Supports price sorting.

### Shopping Cart
- Add products to the cart.
- Increase or decrease product quantities.
- Automatically calculates subtotal, tax, and final total.

### Admin Dashboard
- Admin login.
- Add new products.
- Edit existing products.
- Archive and restore products.
- Manage product inventory.

### Order Placement
- Customer checkout.
- Saves customer and order information in PostgreSQL.
- Automatically deducts purchased quantities from inventory.
- Sends order confirmation emails through Resend.

## 4. Project Files

- `index.php` – Main storefront.
- `admin.php` – Admin dashboard and product management.
- `checkout.php` – Checkout and order processing.
- `db.php` – Database connection.
- `script.js` – Frontend functionality.
- `style.css` – Website styling.
- `test-db.php` – Database connection testing.
- `snapnshop.sql` – Database backup.

## 5. Requirements

Before running the application, make sure you have:

- PHP installed.
- PostgreSQL installed and running.
- PHP PostgreSQL database extension enabled.
- PHP cURL extension enabled.
- A Resend API key for email notifications.

## 6. Database Setup

1. Start PostgreSQL.
2. Create a database named `snapnshop`.
3. Import the provided `snapnshop.sql` database backup.
4. Configure the database connection details in `db.php`.

Update the database username, password, host, and database name according to your local PostgreSQL configuration.

## 7. Running the Application

1. Open the project folder in Visual Studio Code.
2. Open the integrated terminal.
3. Navigate to the project directory.
4. Start the PHP development server:

```bash
php -S localhost:8000
```

5. Open your browser and visit:

**Customer Storefront:**
http://localhost:8000

**Admin Dashboard:**
http://localhost:8000/admin.php

Keep the PHP server running while using the application.

## 8. Email Configuration

The application uses the Resend API to send order confirmation emails.

Configure the `RESEND_API_KEY` environment variable before starting the PHP server. Do not expose your API key in the source code.

## 9. Conclusion

SNAPNSHOP demonstrates a functional e-commerce application integrating frontend technologies, PHP backend development, PostgreSQL database management, product inventory, shopping cart calculations, order processing, and automated email notifications.