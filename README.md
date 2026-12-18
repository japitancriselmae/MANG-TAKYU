<p align="center">
  <img src="public/images/mang-takyu-logo.png" alt="Mang Takyu" width="140">
</p>

# Mang Takyu Management System

Mang Takyu connects the cashier, kitchen, and stockroom in one Laravel application. When a cashier checks out an order, the app records payment and deducts ingredients using the product recipes. For fresh chicken orders, the kitchen can notify cashiers when a batch is ready.

[Quick start](#quick-start) · [First sale](#first-sale) · [Stock import](#stock-import) · [Docker commands](#docker-commands) · [Troubleshooting](#troubleshooting) · [Development](#development)

## Quick start

Start **Docker Desktop** and open **PowerShell** in the folder containing [docker-compose.yml](docker-compose.yml). Docker builds the frontend and installs PHP dependencies, so you only need Docker with Compose for this setup.

Keep database exports private. The Docker build excludes SQL dumps, and Git ignores `*.sql` files.

```powershell
docker compose up -d --build
docker compose ps
docker compose logs --tail 30 app
```

Wait for `db` to become healthy and for Apache to start, then open [http://localhost:8000](http://localhost:8000). The first build can take a few minutes.

| Service | What runs | What persists |
| --- | --- | --- |
| `app` | Laravel 13 on PHP 8.4 and Apache, published on port 8000 | `laravel_storage` holds uploads and the generated application key |
| `db` | MariaDB 10.11, reachable by the app at `db:3306` | `mariadb_data` holds the `mang_takyu_db` database |

On startup, the [entrypoint](docker/render-entrypoint.sh) runs migrations, sets up roles, and checks for an initial Manager. The default Compose configuration uses local development credentials and enables debug mode.

### Create the first Manager

A fresh database has no default login. If the logs say `Initial Manager credentials are not configured; setup was skipped.`, run this block once. Choose a password of **16 to 128 characters**. PowerShell hides it as you type.

```powershell
$managerEmail = Read-Host "Manager email"
$securePassword = Read-Host "Manager password" -AsSecureString
$managerLogin = [PSCredential]::new($managerEmail, $securePassword)

try {
    $env:INITIAL_MANAGER_PASSWORD = $managerLogin.GetNetworkCredential().Password
    docker compose exec -T -e INITIAL_MANAGER_PASSWORD `
        -e "INITIAL_MANAGER_EMAIL=$managerEmail" `
        -e INITIAL_MANAGER_FIRST_NAME=Store `
        -e INITIAL_MANAGER_LAST_NAME=Manager `
        app php artisan mang-takyu:bootstrap-manager --no-interaction
}
finally {
    Remove-Item Env:INITIAL_MANAGER_PASSWORD -ErrorAction SilentlyContinue
    $managerLogin = $null
    $securePassword.Dispose()
}
```

After `Initial Manager account created.` appears, sign in with the email and password you entered. If a Manager already exists, this command leaves that account unchanged.

**Joining a team with existing data?** Cloning the repository does not copy a teammate's Docker volumes. Their login works only if the account exists in your database. Use a local Manager to create staff accounts, or arrange a private copy of the team's development database. SQL exports omit uploaded product photos and payment proofs.

## First sale

### Set up the menu and stock

Sign in as a Manager and open **Inventory → Products** in the sidebar. The tabs across the top cover the setup steps below.

| Tab | What to enter | Example |
| --- | --- | --- |
| **Categories** | An optional group for related ingredients | Poultry |
| **Ingredients** | The ingredient name, unit, and category | Chicken Leg (Raw), pcs, Poultry |
| **Stock Items** | Select the existing ingredient, then enter the actual quantity on hand and minimum stock | 20 pcs on hand, minimum 5 |
| **Products** | A menu item, selling price, and active status | Fried Chicken Leg |
| **Recipes** | Select the product and check all its ingredients. Each defaults to one unit per serving. Use **Edit** to change the amount. | 1 pc of Chicken Leg (Raw) per serving |

For this example, selling two servings reduces stock from 20 to 18 pieces. Every recipe ingredient needs its own stock record. Creating an ingredient alone leaves its quantity untracked.

### Set up staff

1. In **Team → Employees**, create active employees with the **Cashier** and **Kitchen Staff** roles. Saving each employee also creates a login with the email and password you enter.
2. In **Shift Templates** and **Schedule**, set up shifts. You can generate a weekly draft, review it, approve it, and publish it. Give each employee an active shift with start and end times for the day of the sale.
3. Have staff sign in and clock in from **Attendance**. They can upload proof photos and clock out there. The app defaults to the `Asia/Manila` time zone and also accepts the role name `Kitchen`.

### Take payment and prepare the order

1. The cashier opens **New Order**, chooses **Dine-in** or **Take-out**, and adds active products. Select fresh chicken if the order needs a batch.
2. For **Cash**, enter the amount received. The app calculates change. For **GCash**, enter the exact total and attach a JPG, PNG, or WebP proof of payment.
3. Checkout records the sale, deducts stock, and shows a receipt. An ordinary order is **Completed** immediately. A fresh chicken order is **Ready** if a batch is already ready, or **Pending** while it waits.
4. In **Kitchen Queue**, kitchen staff start a chicken batch and mark it ready after the timer finishes. Waiting paid chicken orders become **Ready**. The cashier can then complete them in **Orders**.

Managers can review **Transactions**, the **Daily Report**, sales reports, and **Inventory Reports**. Managers and Admins can filter **Activity Logs** and export them as CSV. Admins also have a **User Accounts** sidebar entry.

## Stock import

Use **Import Stock CSV** to create new ingredients and opening stock in bulk. Save a comma-separated `.csv` file with these seven headers in this order. The data rows below are examples.

```csv
ingredient_name,category_name,unit,quantity,minimum_stock,purchase_price,status
Chicken Leg (Raw),Poultry,pcs,20,5,35.00,Active
Cooking Oil,Pantry,L,10,2,90.00,Active
```

- The limit is **2 MB** and **500 data rows**. Incorrect headers or too many rows reject the file.
- Fill every column. Use `Active` or `Inactive` and nonnegative quantities and prices with at most two decimal places.
- The importer creates missing categories. It skips invalid rows, duplicate names, and ingredients already in the database. Review the row numbers and reasons after import.
- To correct existing quantities, use **Stock Items → Edit**. The app records the difference as an adjustment.

## Docker commands

Run these from the same folder as the Compose file.

| Task | PowerShell command |
| --- | --- |
| Start or recreate the services | `docker compose up -d` |
| Stop both services | `docker compose stop` |
| Follow startup logs | `docker compose logs -f app db` |
| Rebuild after pulling code or changing Blade, PHP, CSS, or JavaScript | `docker compose up -d --build app` |
| Remove containers and keep named volumes | `docker compose down` |

The image contains a copy of the source. Restarting a container reuses that copy. Rebuild to pick up edits. **Avoid `docker compose down -v` if you need the data.** It removes both named volumes, including accounts, orders, uploads, and the generated key.

### Back up the local database

With `db` running, create the dump inside MariaDB and copy it to the parent folder. This preserves the original bytes even in Windows PowerShell, where redirecting output with `>` can produce a UTF-16 file.

```powershell
$backup = "mang-takyu-$(Get-Date -Format yyyyMMdd-HHmmss).sql"
docker compose exec -T db sh -c 'mariadb-dump --single-transaction -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" --result-file=/tmp/backup.sql "$MARIADB_DATABASE"'
if ($LASTEXITCODE -eq 0) {
    docker compose cp db:/tmp/backup.sql "..\$backup"
}
```

Keep the dump private. Back up the `laravel_storage` volume separately if you need the uploaded files and application key.

<details>
<summary>Alternative setup for an existing standalone SQLite installation</summary>

If you previously ran the standalone container, its SQLite database lives in the `mang-takyu-web-data` volume. Compose uses a separate MariaDB database. Stop the Compose app with `docker compose stop app` to free port 8000 before starting the standalone container.

For an existing stopped container, run `docker start mang-takyu-web`. To create a container when that name is free, use the original volume and the image's default internal port of 10000.

```powershell
docker build -t mang-takyu-web:latest .
docker run -d --name mang-takyu-web -p 8000:10000 `
    -v mang-takyu-web-data:/var/www/html/storage/app `
    -e DB_CONNECTION=sqlite `
    -e DB_DATABASE=/var/www/html/storage/app/database.sqlite `
    mang-takyu-web:latest
```

Use `docker stop mang-takyu-web` before switching back to Compose.

</details>

## Troubleshooting

| Symptom | What to check |
| --- | --- |
| The login page does not open | Check `docker compose ps` and `docker compose logs --tail 50 app db`. If port 8000 is occupied, stop the other service using it. |
| “The provided credentials are incorrect.” | Check the local account email and password. On a new installation, [create the first Manager](#create-the-first-manager). |
| “No active shift is scheduled for today.” | Check the employee's active schedule and start and end times. Sign-in checks today and yesterday to accommodate overnight shifts. |
| “Stock not set up” | As a Manager, open **Stock Items → Set up missing recipe stock**, enter the quantities on hand, and click **Save opening stock**. Refresh the cashier menu. |
| “Insufficient” stock | Compare the ingredient's available quantity with the recipe amount multiplied by the number of servings. Check that the units agree. |
| A stock item cannot be deleted | An opening balance or other movement protects the record. Edit the quantity to match the physical count, including zero if depleted. |
| Categories still shows the stock list | Rebuild the app image, refresh the page, and select **Categories** again. It opens the category list at `/inventory-categories`. |
| A SQL import reports an ASCII null character | Check the dump encoding. Re-export using the backup steps above or convert a UTF-16 copy to UTF-8 before importing. |

## Vercel exam deployment

The root [Dockerfile](Dockerfile) is selected by [vercel.json](vercel.json). Vercel's Git auto deployments are disabled; the [GitHub Actions workflow](.github/workflows/build.yml) tests pull requests and main, then calls a Vercel Deploy Hook only after main's tests pass. The app serves `/health` and displays the deployed commit when Vercel system environment variables are enabled.

The repository owner should import this repository into a Vercel project, select the **Container** framework, enable access to **System Environment Variables**, and create a **Production** Deploy Hook for `main`. Add the hook URL as the GitHub Actions secret `VERCEL_DEPLOY_HOOK`; treat it like a password. After setting the environment variables, create the initial deployment manually from `main` or run the workflow on a new main push. Check the deployment history before the demonstration.

Set these Vercel **Production** environment variables (use the cloud database's actual connection details):

| Setting | Value |
| --- | --- |
| `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL` | `Mang Takyu`, `production`, `false`, and the final HTTPS site URL |
| `APP_KEY` | One stable `base64:` key generated with `php artisan key:generate --show` |
| `DB_CONNECTION` | `mysql` for a MySQL compatible cloud database |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Values from the cloud database provider, never the local Compose `db` host or passwords |
| `MYSQL_ATTR_SSL_CA` | `/etc/ssl/certs/ca-certificates.crt` when the provider requires TLS, such as TiDB Cloud Starter |
| `INITIAL_MANAGER_EMAIL`, `INITIAL_MANAGER_PASSWORD`, `INITIAL_MANAGER_FIRST_NAME`, `INITIAL_MANAGER_LAST_NAME` | Optional first account on an empty database; use a unique password of at least 16 characters |

The container startup applies pending migrations and bootstraps roles and the optional first Manager. Use the Vercel deployment logs to confirm that it connected to the external database. Then check `/health`, sign in, and verify that the footer's short commit matches GitHub. Do not upload the local SQL dump to the public repository.

**Uploads need separate work before production use.** Product photos, attendance proofs, and payment proofs currently use local container storage; those files can disappear when Vercel replaces an instance. Move them to durable object storage and test all upload and download flows before relying on them. Database backed sessions and cache already avoid local container state.

For the live exam, prepare two small changes on separate branches, one with a relevant automated test. Have different members make each change, open PRs, wait for the test job, merge to `main`, and watch the deploy job and Vercel deployment. Confirm your Vercel plan permits deployments from each commit author before the presentation.

## Development

The [CI workflow](.github/workflows/build.yml) uses PHP 8.4, Composer, Node.js 22, and SQLite. The frontend uses Blade, Tailwind CSS 4, and Vite 8. The Docker runtime image excludes tests and development dependencies.

For a local development checkout with PHP, Composer, Node.js, and the SQLite PHP extension installed, run these commands from PowerShell on the host.

```powershell
composer install --no-interaction
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
    php artisan key:generate --no-interaction
}
npm ci
npm run build
php artisan test --compact --no-interaction
```

[phpunit.xml](phpunit.xml) configures an in-memory SQLite database for the test suite. The running Compose app uses MariaDB.
