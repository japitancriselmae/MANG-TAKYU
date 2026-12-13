# MANG TAKYU Management System

MANG TAKYU is a Laravel web app for managing a fried-chicken restaurant. It brings point-of-sale orders, kitchen preparation, payments, ingredients and stock, staff schedules, attendance, and reports into one system.

## What the system does

- **Orders and payments:** Cashiers create dine-in or take-out orders, record payments, and track order status.
- **Kitchen operations:** Kitchen staff use the kitchen queue, update preparation status, and track fresh-chicken cooking batches.
- **Inventory:** Managers manage ingredients, categories, recipes, stock movements, low-stock alerts, and inventory reports. Stock can be imported from a validated CSV file.
- **Staff and attendance:** Managers manage employees, login accounts, roles, shift templates, schedules, clock-ins, clock-outs, and attendance proof photos.
- **Reports and activity history:** Managers review sales, transaction, inventory, and daily reports. Authorized users can review activity logs.

## Main workflow

1. A Manager signs in and sets up products, ingredients, recipes, and opening stock.
2. The Manager creates employee records and login accounts, then assigns shifts on the schedule.
3. A Cashier signs in for a scheduled shift, clocks in, creates orders, and records payments. Recipe-linked stock is deducted as orders are processed.
4. Kitchen staff work from the kitchen queue and update order preparation. Fresh-chicken batches use a timer before waiting orders can be marked ready.
5. The Manager reviews stock alerts, reports, attendance, and activity history.

The built-in role names are **Admin**, **Manager**, **Cashier**, and **Kitchen**. Existing accounts with the older **Kitchen Staff** role name are also supported. Cashier and Kitchen accounts need an active shift scheduled for today (or an overnight shift that began yesterday) before they can sign in.

## Run with Docker Desktop on Windows

Open PowerShell in the project folder. Build the full website image:

```powershell
docker build -t mang-takyu-web:latest .
```

Start the website with a persistent SQLite database:

```powershell
docker run -d --name mang-takyu-web -p 8000:10000 `
  -v mang-takyu-web-data:/var/www/html/storage/app `
  -e DB_CONNECTION=sqlite `
  -e DB_DATABASE=/var/www/html/storage/app/database.sqlite `
  mang-takyu-web:latest
```

Open [http://localhost:8000](http://localhost:8000).

### Create the first Manager login

On a brand-new database, the container skips Manager setup unless credentials are provided. After starting the container, run this in PowerShell and choose a password of at least 16 characters. The password prompt is hidden as you type.

```powershell
$securePassword = Read-Host "Choose a Manager password (16+ characters)" -AsSecureString
$passwordPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($securePassword)

try {
    $managerPassword = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($passwordPointer)
    docker exec -e "INITIAL_MANAGER_EMAIL=manager@example.com" -e "INITIAL_MANAGER_PASSWORD=$managerPassword" -e "INITIAL_MANAGER_FIRST_NAME=Store" -e "INITIAL_MANAGER_LAST_NAME=Manager" mang-takyu-web php artisan mang-takyu:bootstrap-manager
}
finally {
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($passwordPointer)
    $managerPassword = $null
}
```

Use `manager@example.com` and the password you chose to sign in. This setup command does not change an existing Manager account.

## Docker commands

Stop and restart the website:

```powershell
docker stop mang-takyu-web
docker start mang-takyu-web
```

To replace the container after building a newer image, remove only the old container and run the `docker run` command above again:

```powershell
docker stop mang-takyu-web
docker rm mang-takyu-web
```

The `mang-takyu-web-data` volume stores the SQLite database and generated app key. Keep this volume when replacing the container to retain your data. Removing the container does not remove the volume; avoid `docker volume rm mang-takyu-web-data` unless you intend to erase the database.

## Stock CSV format

The importer expects these exact headers in this order and accepts up to 500 data rows per file:

```text
ingredient_name,category_name,unit,quantity,minimum_stock,purchase_price,status
```

Each row is validated independently. Valid rows are imported; rows with missing or invalid values, duplicate names, or existing ingredients are skipped and reported with their row number and rejection reason. Names must be unique, quantities and prices must be zero or higher with up to two decimal places, and status must be `Active` or `Inactive`.

## Development checks

With PHP and Composer dependencies installed, run the Laravel feature and unit tests with:

```powershell
php artisan test --compact
```

Build frontend assets with `npm run build`.
