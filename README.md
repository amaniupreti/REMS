# REMS (Real Estate Management System)

A PHP and MySQL web application for listing, approving, browsing, and managing real estate properties with role-based access for admin, seller, and buyer users.

## Tech Stack

- PHP 8+
- MySQL / MariaDB
- Bootstrap 5 (CDN)
- XAMPP (recommended local environment)

## Features

- Public property browsing on the home page
- Role-based authentication (admin, seller, buyer)
- Seller property submission and listing management
- Admin approval workflows for sellers and properties
- Buyer favorites and visit requests
- Property detail pages with media paths
- Basic chat and seller-buyer chat JSON storage in `chats/`
- CSV/Kaggle-style property import (web + CLI scripts)
- Optional AI chatbot endpoint via OpenRouter API

## Project Structure

- `index.php`: Public home page with approved listings
- `login.php`, `register.php`, `logout.php`: Authentication
- `admin_dashboard.php`: Admin landing page
- `sellers_dashboard.php`: Seller landing page
- `buyer_dashboard.php`: Buyer landing page
- `manage_users.php`, `approve_sellers.php`: Seller/admin user management
- `manage_properties.php`, `approve_properties.php`: Property moderation
- `add_property.php`, `my_listings.php`: Seller property flows
- `property_details.php`, `browse_properties.php`: Browsing and details
- `my_favorites.php`: Buyer favorites
- `schedule_visit.php`, `buyer_visit_request.php`, `seller_visit_request.php`, `respond_visit.php`: Visit scheduling flow
- `import_kaggle_properties.php`: Admin CSV import from browser
- `import_csv_cli.php`: CLI CSV import
- `chat.php`, `seller_chats.php`, `chatbot.php`: Chat-related pages and endpoint
- `db.php`: Database connection settings
- `realestate.sql`: Main database schema + sample data

## Local Setup (XAMPP)

1. Place this project in your XAMPP web root:
   - `C:/xampp/htdocs/REMS`
2. Start Apache and MySQL from XAMPP Control Panel.
3. Create a MySQL database named `realestate`.
4. Import `realestate.sql` into the `realestate` database (phpMyAdmin or CLI).
5. Verify database connection in `db.php`:
   - host: `localhost`
   - user: `root`
   - password: `` (empty by default in XAMPP)
   - database: `realestate`
6. Open the app in browser:
   - `http://localhost/REMS/`

## Default Accounts

The SQL dump includes seeded users in the `users` table.

- Some passwords are hashed and cannot be read directly.
- At least one legacy plain-text user exists in the dump and on successful login the password is migrated to a secure hash automatically by `login.php`.

If you want predictable local credentials, create your own users through `register.php` or insert your own seed data.

## CSV Import

### Browser import (admin only)

- Open `import_kaggle_properties.php`
- Upload a CSV file and submit

### CLI import

Run from project directory:

```bash
php import_csv_cli.php <csv_path> [seller_id] [default_booking]
```

Example:

```bash
php import_csv_cli.php sample_kaggle_properties.csv 18 rent
```

Notes:

- `default_booking` supports `rent`, `sale`, or `lease`
- If `seller_id` is omitted, the first approved seller is used

## Chatbot Configuration (Optional)

`chatbot.php` contains:

- `$api_key = "your_api_key";`

To enable chatbot responses:

1. Add your OpenRouter API key in `chatbot.php`
2. Keep the API key out of version control for production use

## Security Notes

- `db.php` uses local root credentials intended for development only.
- Move secrets (DB credentials, API keys) to environment variables before production deployment.
- Review and sanitize uploaded files and chat JSON storage before production use.

## Git

Basic workflow:

```bash
git add -A
git commit -m "Update project"
git push
```


