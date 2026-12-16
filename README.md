# ennkha-accounts-software

EnnKha website and franchise management platform: clients, quotations, invoices and reports for each franchise.

| Path | What it is |
| --- | --- |
| `index.php`, `services/` | Public EnnKha website |
| `thiruppathi_consulting/` | Thiruppathi Consulting website |
| `admin/backend/` | PHP API |
| `admin/frontend/` | React admin panel (source) |
| `admin/public/` | Built admin panel, served by Apache |
| `admin/ennkha.sql` | Database schema and starter data |

## Requirements

- XAMPP with PHP 8 and MariaDB 10.4 or later
- PHP extensions: `pdo_mysql`, `openssl`, `gd`, `fileinfo`
- Apache `mod_rewrite` enabled, with `AllowOverride All` for `htdocs`
- Node.js 20 or later, only if you will change the admin panel

## Run it locally

### 1. Clone into htdocs

The folder must be named `ennkhaadmin`, because the frontend dev server expects that path.

```bash
cd C:/xampp/htdocs
git clone https://github.com/Kenstack-Technologies/ennkha-accounts-software.git ennkhaadmin
```

### 2. Create the database

Start **Apache** and **MySQL** in the XAMPP Control Panel, then:

1. Open http://localhost/phpmyadmin
2. Create a database named `ennkha_db` with collation `utf8mb4_unicode_ci`
3. Select it, open **Import**, choose `admin/ennkha.sql` and run it

Import into an empty database only. The file contains the full schema, so a new setup does not need the scripts in `admin/backend/migrations/`.

### 3. Check the configuration

`admin/backend/config/Config.php` works with a default XAMPP install (user `root`, no password). If yours differs, change `DB_HOST`, `DB_USER` and `DB_PASS`.

### 4. Open it

| Page | URL |
| --- | --- |
| Website | http://localhost/ennkhaadmin/ |
| Thiruppathi Consulting | http://localhost/ennkhaadmin/thiruppathi_consulting/ |
| Admin panel | http://localhost/ennkhaadmin/admin/login |

Local admin login:

- Email: `mmts2026@ennkha.com`
- Password: `Local@12345`

This password is for local development only. Never use it on the live server.

## Change the admin panel

Keep Apache and MySQL running, because the dev server sends API calls to them.

```bash
cd admin/frontend
npm install
npm run dev
```

Open http://localhost:5174

To update the version Apache serves:

```bash
npm run build
```

This replaces everything in `admin/public/`. Commit that folder along with your source changes.

## Troubleshooting

| Problem | Fix |
| --- | --- |
| "Cannot connect to server" at login | Start Apache and MySQL in XAMPP |
| `Unknown database 'ennkha_db'` | Repeat step 2 |
| `Table ... already exists` on import | The database is not empty. Import into a new one |
| 404 on `/admin/login` | Enable `mod_rewrite` and `AllowOverride All`, then restart Apache |
| Port 5174 is already in use | Stop the other process. The port is fixed in `vite.config.js` |
| Account locked after failed logins | Wait 15 minutes |

## Data safety

Never commit a production database export. It contains PAN, Aadhaar and encrypted client passwords. Update `admin/ennkha.sql` with schema changes and starter data only.
