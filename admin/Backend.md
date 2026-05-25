# EnnKha Franchise Management Admin Panel
## Project Specification & Development Guide

> **Client:** Ms. Mangaiyarkarasi — EnnKha No.1 Audit Firm, Tiruchirappalli
> **Website:** https://ennkha.com
> **Stack:** React 18 + Tailwind CSS (Frontend) · Plain PHP 8.x OOP (Backend API) · MySQL
> **No Composer. No Laravel. No frameworks.**

---

## 1. Project Overview

EnnKha runs an audit and taxation firm expanding via a franchise model. This platform gives the **Owner (Super Admin)** full visibility into all franchise operations — billing, quotations, client files, and performance — while giving each **Franchise Admin** a self-contained workspace to manage their own clients.

### Key Goals
- Centralized owner dashboard to monitor all franchises
- Each franchise manages its own clients, billings, and quotations
- Auto-generate Franchise Codes and Client Reference Numbers per the defined naming convention
- Role-based access: Owner sees everything; Franchise Admins see only their own data

---

## 2. Franchise Code System

### 2.1 Franchise Code Formula

```
Franchise Code = [Franchise No (3 digits)] + [District Code (3 digits)] + [Alpha Code (3 chars)] + [Year & Month (4 digits)]
```

| Field        | Format   | Example |
|--------------|----------|---------|
| Franchise No | 3 digits | 001     |
| District Code| 3 digits | 614     |
| Alpha Code   | 3 chars  | RKA     |
| Year & Month | 4 digits | 0326    |

**Example Franchise Codes:**

| Franchise              | Code          |
|------------------------|---------------|
| EnnKha No.1            | 000814MNK0326 |
| RK Audit Firm          | 001614RKA0326 |
| Demo Audit & Co        | 002814DAC0326 |
| NS Consultancy         | 003614NSC0326 |
| Thiruppathi & Co       | 004814TCC0326 |
| Radhaswamy & Assoc     | 005617RSA0326 |

### 2.2 Client Reference Number Formula

```
Client Ref No = [First Letter of Client Name] + [Enrol No (3 digits)] + [Alpha Code] + [Franchise No (3 digits)]
```

**Examples:**

| Client               | Franchise        | Result     |
|----------------------|------------------|------------|
| Sheak Mohamed        | RK Audit (001, RKA) | S001RKA001 |
| Mangaiyarkarasi      | Thiruppathi (004, TCC) | M001TCC004 |

---

## 3. Tech Stack & Architecture

### 3.1 Technology Decisions

| Layer       | Choice                                      | Notes                              |
|-------------|---------------------------------------------|------------------------------------|
| Frontend    | React 18 (CDN via esm.sh or unpkg)          | No build tool required for dev     |
| Styling     | Tailwind CSS (CDN Play CDN for dev, CLI for prod) | No PostCSS config needed with CDN |
| Build (Prod)| Vite (standalone binary) or React CRA       | Optional; CDN works for MVP        |
| Backend     | Plain PHP 8.x OOP                           | No Composer, no frameworks         |
| Database    | MySQL 8.x                                   | Via `mysqli` or `PDO` (built-in)   |
| Auth        | JWT (implemented manually in PHP)           | HS256, no library needed           |
| PDF         | mPDF or TCPDF (single `.php` include file)  | Drop-in, no Composer               |
| Hosting     | cPanel shared hosting or VPS                | PHP + MySQL standard setup         |

> **Why no Composer?** cPanel environments often restrict shell access. All PHP dependencies are included as single downloaded `.php` files placed in `backend/libs/`.

### 3.2 User Roles

| Role            | Access                                              |
|-----------------|-----------------------------------------------------|
| Super Admin     | Full access to all franchises, reports, user mgmt   |
| Franchise Admin | Own clients, invoices, quotations only              |
| Staff (Optional)| Data entry within a franchise                       |

---

## 4. Folder Structure

```
ennkha-app/
│
├── backend/                         ← PHP API (served at /api/)
│   ├── index.php                    ← Router entry point
│   ├── config/
│   │   ├── Database.php             ← PDO singleton
│   │   └── Config.php               ← Constants (JWT_SECRET, DB creds, etc.)
│   ├── core/
│   │   ├── Router.php               ← Simple request router
│   │   ├── Request.php              ← Parses body/headers
│   │   ├── Response.php             ← JSON output helper
│   │   ├── Auth.php                 ← JWT encode/decode (pure PHP)
│   │   └── Middleware.php           ← Auth + franchise scope check
│   ├── controllers/
│   │   ├── AuthController.php
│   │   ├── FranchiseController.php
│   │   ├── ClientController.php
│   │   ├── QuotationController.php
│   │   └── InvoiceController.php
│   ├── models/
│   │   ├── Franchise.php
│   │   ├── Client.php
│   │   ├── Quotation.php
│   │   └── Invoice.php
│   ├── utils/
│   │   ├── CodeGenerator.php        ← Franchise Code + Client Ref logic
│   │   └── PdfGenerator.php         ← Wraps TCPDF/mPDF
│   ├── libs/
│   │   └── tcpdf/                   ← Drop TCPDF here (download from tcpdf.org)
│   └── .htaccess                    ← Rewrite all to index.php
│
├── frontend/                        ← React app
│   ├── index.html
│   ├── src/
│   │   ├── main.jsx                 ← ReactDOM.createRoot entry
│   │   ├── App.jsx                  ← Router setup
│   │   ├── context/
│   │   │   └── AuthContext.jsx
│   │   ├── hooks/
│   │   │   └── useAuth.js
│   │   ├── api/
│   │   │   └── client.js            ← Fetch wrapper with JWT header
│   │   ├── pages/
│   │   │   ├── Login.jsx
│   │   │   ├── SuperAdmin/
│   │   │   │   ├── Dashboard.jsx
│   │   │   │   ├── Franchises.jsx
│   │   │   │   ├── FranchiseDetail.jsx
│   │   │   │   └── Reports.jsx
│   │   │   └── FranchiseAdmin/
│   │   │       ├── Dashboard.jsx
│   │   │       ├── Clients.jsx
│   │   │       ├── ClientForm.jsx
│   │   │       ├── Quotations.jsx
│   │   │       ├── QuotationForm.jsx
│   │   │       ├── Invoices.jsx
│   │   │       └── InvoiceForm.jsx
│   │   └── components/
│   │       ├── Sidebar.jsx
│   │       ├── Header.jsx
│   │       ├── StatCard.jsx
│   │       └── DataTable.jsx
│   ├── tailwind.config.js
│   └── package.json                 ← Only vite + react as devDeps
│
├── uploads/                         ← Client docs, logos (outside web root ideally)
└── README.md
```

---

## 5. Database Schema (MySQL)

Run these in order via phpMyAdmin or MySQL CLI.

```sql
CREATE DATABASE ennkha_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ennkha_db;

-- Franchises
CREATE TABLE franchises (
  id               INT PRIMARY KEY AUTO_INCREMENT,
  franchise_no     VARCHAR(3)   NOT NULL,
  co_name          VARCHAR(100) NOT NULL,
  co_logo          VARCHAR(255),
  email_preferred  VARCHAR(100),
  district_code    VARCHAR(3)   NOT NULL,
  alpha_code       VARCHAR(3)   NOT NULL,
  year_month       VARCHAR(4)   NOT NULL,      -- e.g. 0326 (MMYY)
  franchise_code   VARCHAR(20)  NOT NULL UNIQUE, -- auto-generated
  bank_account_no  VARCHAR(20),
  account_type     VARCHAR(20),
  ifsc             VARCHAR(15),
  branch           VARCHAR(100),
  mobile_for_pay   VARCHAR(15),
  qr_code          VARCHAR(255),
  status           ENUM('active','inactive') DEFAULT 'active',
  created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Franchise Users (Admins + Staff)
CREATE TABLE franchise_users (
  id           INT PRIMARY KEY AUTO_INCREMENT,
  franchise_id INT NOT NULL,
  name         VARCHAR(100) NOT NULL,
  email        VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role         ENUM('super_admin','franchise_admin','staff') NOT NULL,
  created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (franchise_id) REFERENCES franchises(id)
);

-- Clients
CREATE TABLE clients (
  id             INT PRIMARY KEY AUTO_INCREMENT,
  franchise_id   INT NOT NULL,
  client_ref_no  VARCHAR(20) NOT NULL UNIQUE,  -- e.g. S001RKA001
  enrol_no       VARCHAR(3),
  first_letter   CHAR(1),
  type_of_org    ENUM('Individual','HUF','Firm','BOI','AOP','Trust','Society','LLP','Company'),
  name           VARCHAR(150) NOT NULL,
  date_of_birth  DATE,
  pan            VARCHAR(10),
  aadhaar        VARCHAR(12),
  tan            VARCHAR(10),
  gst            VARCHAR(15),
  address_line1  VARCHAR(150),
  address_line2  VARCHAR(150),
  address_line3  VARCHAR(150),
  district       VARCHAR(100),
  state          VARCHAR(100),
  country        VARCHAR(100) DEFAULT 'India',
  pin_code       VARCHAR(10),
  mobile         VARCHAR(15),
  email          VARCHAR(100),
  it_password    VARCHAR(255),     -- AES-256 encrypted
  reference_note TEXT,
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (franchise_id) REFERENCES franchises(id)
);

-- Services Catalog
CREATE TABLE services_catalog (
  id            INT PRIMARY KEY AUTO_INCREMENT,
  category      VARCHAR(100),
  service_name  VARCHAR(150) NOT NULL,
  default_price DECIMAL(10,2) DEFAULT 0.00,
  is_active     TINYINT(1) DEFAULT 1
);

-- Quotations
CREATE TABLE quotations (
  id             INT PRIMARY KEY AUTO_INCREMENT,
  franchise_id   INT NOT NULL,
  client_id      INT NOT NULL,
  quotation_no   VARCHAR(30) NOT NULL UNIQUE,  -- e.g. QT-RKA-2026-0042
  service_type   VARCHAR(100),
  description    TEXT,
  amount         DECIMAL(10,2),
  tax_percent    DECIMAL(5,2) DEFAULT 0.00,
  total_amount   DECIMAL(10,2),
  status         ENUM('draft','sent','accepted','rejected','converted') DEFAULT 'draft',
  valid_until    DATE,
  created_by     INT,
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (franchise_id) REFERENCES franchises(id),
  FOREIGN KEY (client_id)    REFERENCES clients(id),
  FOREIGN KEY (created_by)   REFERENCES franchise_users(id)
);

-- Invoices
CREATE TABLE invoices (
  id             INT PRIMARY KEY AUTO_INCREMENT,
  franchise_id   INT NOT NULL,
  client_id      INT NOT NULL,
  quotation_id   INT DEFAULT NULL,
  invoice_no     VARCHAR(30) NOT NULL UNIQUE,  -- e.g. INV-RKA-2026-0087
  service_type   VARCHAR(100),
  description    TEXT,
  amount         DECIMAL(10,2),
  tax_percent    DECIMAL(5,2) DEFAULT 0.00,
  tax_amount     DECIMAL(10,2) DEFAULT 0.00,
  total_amount   DECIMAL(10,2),
  payment_status ENUM('unpaid','partial','paid') DEFAULT 'unpaid',
  payment_method VARCHAR(50),
  paid_at        TIMESTAMP NULL,
  due_date       DATE,
  created_by     INT,
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (franchise_id) REFERENCES franchises(id),
  FOREIGN KEY (client_id)    REFERENCES clients(id),
  FOREIGN KEY (quotation_id) REFERENCES quotations(id),
  FOREIGN KEY (created_by)   REFERENCES franchise_users(id)
);
```

---

## 6. Backend — Plain PHP OOP

### 6.1 `.htaccess` (Route everything to index.php)

Place in `backend/`:

```apache
Options -Indexes
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^(.*)$ index.php [QSA,L]
```

### 6.2 `config/Config.php`

```php
<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'ennkha_db');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
define('JWT_SECRET', 'change_this_to_a_random_64char_string');
define('JWT_EXPIRY', 28800); // 8 hours in seconds
define('UPLOAD_PATH', __DIR__ . '/../../uploads/');
define('AES_KEY', 'your_32_byte_key_for_aes_encryption');
```

### 6.3 `config/Database.php` — PDO Singleton

```php
<?php
class Database {
    private static ?PDO $instance = null;

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            self::$instance = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$instance;
    }
}
```

### 6.4 `core/Auth.php` — JWT (No Library)

```php
<?php
class Auth {
    public static function encode(array $payload): string {
        $header  = self::base64url(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload['exp'] = time() + JWT_EXPIRY;
        $body    = self::base64url(json_encode($payload));
        $sig     = self::base64url(hash_hmac('sha256', "$header.$body", JWT_SECRET, true));
        return "$header.$body.$sig";
    }

    public static function decode(string $token): ?array {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;
        [$header, $body, $sig] = $parts;
        $expected = self::base64url(hash_hmac('sha256', "$header.$body", JWT_SECRET, true));
        if (!hash_equals($expected, $sig)) return null;
        $payload = json_decode(self::base64urlDecode($body), true);
        if ($payload['exp'] < time()) return null;
        return $payload;
    }

    private static function base64url(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64urlDecode(string $data): string {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
```

### 6.5 `core/Router.php` — Minimal Router

```php
<?php
class Router {
    private array $routes = [];

    public function add(string $method, string $path, callable $handler): void {
        $this->routes[] = compact('method', 'path', 'handler');
    }

    public function dispatch(): void {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $uri    = str_replace('/api', '', $uri); // strip prefix

        foreach ($this->routes as $route) {
            $pattern = preg_replace('#\{[^/]+\}#', '([^/]+)', $route['path']);
            if ($route['method'] === $method && preg_match("#^$pattern$#", $uri, $m)) {
                array_shift($m);
                call_user_func_array($route['handler'], $m);
                return;
            }
        }
        http_response_code(404);
        echo json_encode(['error' => 'Not Found']);
    }
}
```

### 6.6 `core/Middleware.php` — Auth + Scope

```php
<?php
class Middleware {
    public static function requireAuth(): array {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        $token  = str_replace('Bearer ', '', $header);
        $user   = Auth::decode($token);
        if (!$user) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }
        return $user;
    }

    public static function requireSuperAdmin(array $user): void {
        if ($user['role'] !== 'super_admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden']);
            exit;
        }
    }

    // Enforce franchise_id scoping for franchise admins
    public static function scopedFranchiseId(array $user): int {
        if ($user['role'] === 'super_admin') {
            return (int)($_GET['franchise_id'] ?? 0); // super admin can pass it
        }
        return (int)$user['franchise_id']; // force their own
    }
}
```

### 6.7 `utils/CodeGenerator.php`

```php
<?php
class CodeGenerator {
    // 001614RKA0326
    public static function franchiseCode(
        int $franchiseNo,
        int $districtCode,
        string $alphaCode,
        string $yearMonth
    ): string {
        return sprintf('%03d', $franchiseNo)
             . sprintf('%03d', $districtCode)
             . strtoupper($alphaCode)
             . $yearMonth;
    }

    // S001RKA001
    public static function clientRefNo(
        string $clientName,
        int $enrolNo,
        string $alphaCode,
        int $franchiseNo
    ): string {
        $first = strtoupper($clientName[0]);
        return $first
             . sprintf('%03d', $enrolNo)
             . strtoupper($alphaCode)
             . sprintf('%03d', $franchiseNo);
    }

    // QT-RKA-2026-0042
    public static function quotationNo(string $alphaCode, int $sequential): string {
        return 'QT-' . strtoupper($alphaCode) . '-' . date('Y') . '-' . sprintf('%04d', $sequential);
    }

    // INV-RKA-2026-0087
    public static function invoiceNo(string $alphaCode, int $sequential): string {
        return 'INV-' . strtoupper($alphaCode) . '-' . date('Y') . '-' . sprintf('%04d', $sequential);
    }
}
```

### 6.8 `index.php` — Entry Point

```php
<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Authorization, Content-Type');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once __DIR__ . '/config/Config.php';
require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Router.php';
require_once __DIR__ . '/core/Middleware.php';
require_once __DIR__ . '/core/Request.php';
require_once __DIR__ . '/core/Response.php';
require_once __DIR__ . '/utils/CodeGenerator.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/FranchiseController.php';
require_once __DIR__ . '/controllers/ClientController.php';
require_once __DIR__ . '/controllers/QuotationController.php';
require_once __DIR__ . '/controllers/InvoiceController.php';

$router = new Router();

// Auth
$router->add('POST', '/auth/login',   [AuthController::class, 'login']);

// Franchises
$router->add('GET',  '/franchises',         [FranchiseController::class, 'index']);
$router->add('POST', '/franchises',         [FranchiseController::class, 'store']);
$router->add('GET',  '/franchises/{id}',    [FranchiseController::class, 'show']);
$router->add('PUT',  '/franchises/{id}',    [FranchiseController::class, 'update']);

// Clients
$router->add('GET',  '/clients',            [ClientController::class, 'index']);
$router->add('POST', '/clients',            [ClientController::class, 'store']);
$router->add('GET',  '/clients/{id}',       [ClientController::class, 'show']);
$router->add('PUT',  '/clients/{id}',       [ClientController::class, 'update']);

// Quotations
$router->add('GET',  '/quotations',         [QuotationController::class, 'index']);
$router->add('POST', '/quotations',         [QuotationController::class, 'store']);
$router->add('PUT',  '/quotations/{id}',    [QuotationController::class, 'update']);
$router->add('POST', '/quotations/{id}/convert', [QuotationController::class, 'convert']);
$router->add('GET',  '/quotations/{id}/pdf',[QuotationController::class, 'pdf']);

// Invoices
$router->add('GET',  '/invoices',           [InvoiceController::class, 'index']);
$router->add('POST', '/invoices',           [InvoiceController::class, 'store']);
$router->add('PUT',  '/invoices/{id}',      [InvoiceController::class, 'update']);
$router->add('POST', '/invoices/{id}/pay',  [InvoiceController::class, 'recordPayment']);
$router->add('GET',  '/invoices/{id}/pdf',  [InvoiceController::class, 'pdf']);

$router->dispatch();
```

### 6.9 Sample Controller — `AuthController.php`

```php
<?php
class AuthController {
    public static function login(): void {
        $data  = json_decode(file_get_contents('php://input'), true);
        $email = trim($data['email'] ?? '');
        $pass  = $data['password'] ?? '';

        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM franchise_users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($pass, $user['password_hash'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid credentials']);
            return;
        }

        $token = Auth::encode([
            'user_id'      => $user['id'],
            'franchise_id' => $user['franchise_id'],
            'role'         => $user['role'],
            'name'         => $user['name'],
        ]);

        echo json_encode(['token' => $token, 'user' => [
            'id'           => $user['id'],
            'name'         => $user['name'],
            'role'         => $user['role'],
            'franchise_id' => $user['franchise_id'],
        ]]);
    }
}
```

---

## 7. Frontend — React 18 + Tailwind CSS

### 7.1 Setup (No Build Tool — Dev CDN Mode)

For quick development without Node.js tooling, use CDN links in `frontend/index.html`:

```html
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>EnnKha Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
  <div id="root"></div>
  <script type="module">
    import React from 'https://esm.sh/react@18';
    import ReactDOM from 'https://esm.sh/react-dom@18/client';
    import App from './src/App.jsx';
    ReactDOM.createRoot(document.getElementById('root')).render(React.createElement(App));
  </script>
</body>
</html>
```

> **For Production:** Use Vite (`npm create vite@latest frontend -- --template react`) and run `npm run build`. Upload the `dist/` folder to public_html.

### 7.2 `src/api/client.js` — Fetch Wrapper

```javascript
const BASE_URL = '/api'; // same origin; change if on separate subdomain

export async function apiFetch(path, options = {}) {
  const token = localStorage.getItem('ennkha_token');
  const res = await fetch(`${BASE_URL}${path}`, {
    headers: {
      'Content-Type': 'application/json',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
    ...options,
  });
  if (!res.ok) {
    const err = await res.json().catch(() => ({}));
    throw new Error(err.error || 'Request failed');
  }
  return res.json();
}

export const api = {
  get:    (path)         => apiFetch(path),
  post:   (path, body)   => apiFetch(path, { method: 'POST',   body: JSON.stringify(body) }),
  put:    (path, body)   => apiFetch(path, { method: 'PUT',    body: JSON.stringify(body) }),
  delete: (path)         => apiFetch(path, { method: 'DELETE' }),
};
```

### 7.3 `context/AuthContext.jsx`

```jsx
import { createContext, useContext, useState } from 'react';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(() => {
    const stored = localStorage.getItem('ennkha_user');
    return stored ? JSON.parse(stored) : null;
  });

  const login = (token, userData) => {
    localStorage.setItem('ennkha_token', token);
    localStorage.setItem('ennkha_user', JSON.stringify(userData));
    setUser(userData);
  };

  const logout = () => {
    localStorage.removeItem('ennkha_token');
    localStorage.removeItem('ennkha_user');
    setUser(null);
  };

  return (
    <AuthContext.Provider value={{ user, login, logout }}>
      {children}
    </AuthContext.Provider>
  );
}

export const useAuth = () => useContext(AuthContext);
```

### 7.4 Tailwind Design Tokens

```javascript
// tailwind.config.js
export default {
  content: ['./src/**/*.{jsx,js,html}'],
  theme: {
    extend: {
      colors: {
        brand: {
          primary:  '#1E3A5F',   // Deep navy — EnnKha primary
          accent:   '#F59E0B',   // Amber — highlights, CTAs
          light:    '#EFF6FF',   // Light blue bg
        },
      },
      fontFamily: {
        sans: ['Inter', 'system-ui', 'sans-serif'],
      },
    },
  },
};
```

---

## 8. Auto-Generated Number Formats

| Document         | Format                            | Example              |
|------------------|-----------------------------------|----------------------|
| Franchise Code   | `[FNo][DC][Alpha][MMYY]`          | `001614RKA0326`      |
| Client Ref No    | `[Letter][EnrolNo][Alpha][FNo]`   | `S001RKA001`         |
| Quotation No     | `QT-[Alpha]-[YYYY]-[Seq]`         | `QT-RKA-2026-0042`   |
| Invoice No       | `INV-[Alpha]-[YYYY]-[Seq]`        | `INV-RKA-2026-0087`  |

---

## 9. Module Breakdown

### 9.1 Super Admin Panel

**Dashboard:** Active franchise count · Total revenue (month/year) · Top franchise by revenue · Recent invoices and quotations · Pending payments summary

**Franchise Management:** List with active/inactive status · Create new franchise (auto-generates code) · Edit details, logo, bank info, QR · Deactivate/reactivate · Drill-down into each franchise

**Reports:** Revenue by franchise with date range · Comparative franchise chart · Service-wise breakdown · Client growth report · Export to Excel / PDF

**User & Access Management:** Create franchise admin accounts · Assign to franchise · Reset passwords · Login activity log

### 9.2 Franchise Admin Panel

**Dashboard:** Client count · This month's revenue · Pending quotations · Outstanding invoices · Quick actions

**Client Master File:** Add/edit clients · Auto-generate Client Ref No · View client history (invoices + quotations) · Search by name, PAN, GST, Ref No · Upload documents

**Quotations:** Create → Preview → Download PDF · Mark as Sent/Accepted/Rejected · Convert to Invoice in one click · Filter by status

**Invoices:** Create standalone or from quotation · GST toggle (CGST+SGST or IGST) · Download PDF · Record full/partial payment · Overdue flagging

**Profile & Settings:** Update franchise details · Logo and QR code upload · Bank info · Change password

---

## 10. PDF Generation (No Composer)

Download TCPDF from https://tcpdf.org (single folder, no install needed). Place in `backend/libs/tcpdf/`.

```php
// backend/utils/PdfGenerator.php
<?php
require_once __DIR__ . '/../libs/tcpdf/tcpdf.php';

class PdfGenerator {
    public static function invoice(array $invoice, array $franchise, array $client): string {
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8');
        $pdf->SetCreator('EnnKha');
        $pdf->SetAuthor($franchise['co_name']);
        $pdf->AddPage();

        // Logo
        if ($franchise['co_logo']) {
            $pdf->Image($franchise['co_logo'], 15, 10, 40);
        }

        // Franchise header
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 10, $franchise['co_name'], 0, 1, 'C');
        $pdf->SetFont('helvetica', '', 10);

        // Invoice details, client details, line items...
        // (Build out per Section 11 PDF requirements)

        // Footer
        $pdf->SetY(-20);
        $pdf->SetFont('helvetica', 'I', 8);
        $pdf->Cell(0, 5, 'EnnKha No.1 Audit Firm — Powered by EnnKha Franchise Network', 0, 0, 'C');

        return $pdf->Output('invoice.pdf', 'S'); // return as string
    }
}
```

---

## 11. PDF Template Requirements

### Invoice PDF
- Franchise name, logo, address, GSTIN
- Invoice number, date, due date
- Client name, Client Ref No, address, PAN/GST
- Itemized service table with amounts
- GST breakdown (CGST + SGST or IGST)
- Total in figures and words
- Payment instructions: bank details + QR code
- Footer: `EnnKha No.1 Audit Firm — Powered by EnnKha Franchise Network`

### Quotation PDF
- Same header as invoice
- Quotation number and validity date
- Itemized services with prices
- Terms and conditions (configurable)
- Acceptance instructions

---

## 12. Security Requirements

- Passwords hashed with `password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12])`
- JWT expires in 8 hours; tokens validated on every request
- Franchise Admins can ONLY query records where `franchise_id = their own` — enforced in `Middleware::scopedFranchiseId()`, not just frontend
- IT Passwords of clients stored with `openssl_encrypt($val, 'AES-256-CBC', AES_KEY, ...)`
- HTTPS mandatory on production (Let's Encrypt via cPanel)
- Login endpoint rate-limited: track failed attempts in `login_attempts` table
- File uploads: validate MIME type + size, store outside web root in `/uploads/`
- All DB queries use PDO prepared statements — no raw string interpolation

---

## 13. Existing Franchise Seed Data

Insert after schema creation:

```sql
INSERT INTO franchises
  (franchise_no, co_name, email_preferred, district_code, alpha_code, year_month, franchise_code, status)
VALUES
  ('000','EnnKha No.1 Audit Firm',    'mmts2026@ennkha.com',       '814','MNK','0326','000814MNK0326','active'),
  ('001','RK Audit Firm',             'rajkaudit65@ennkha.com',    '614','RKA','0326','001614RKA0326','active'),
  ('002','Demo Audit & Co',           'demoaudit@ennkha.com',      '814','DAC','0326','002814DAC0326','active'),
  ('003','NS Consultancy',            'nsshalini98@ennkha.com',    '614','NSC','0326','003614NSC0326','active'),
  ('004','Thiruppathi & Co Consulting','tcconsulting@ennkha.com',  '814','TCC','0326','004814TCC0326','active'),
  ('005','Radhaswamy & Associates',   'rsassociates26@ennkha.com', '617','RSA','0326','005617RSA0326','active');

-- Super Admin account (password: Change@123)
INSERT INTO franchise_users (franchise_id, name, email, password_hash, role)
VALUES (1, 'Mangaiyarkarasi', 'mmts2026@ennkha.com',
        '$2y$12$REPLACE_WITH_REAL_BCRYPT_HASH', 'super_admin');
```

> Generate bcrypt hash with: `echo password_hash('Change@123', PASSWORD_BCRYPT, ['cost'=>12]);`

---

## 14. Services Catalog Seed (MySQL)

```sql
INSERT INTO services_catalog (category, service_name, default_price) VALUES
-- Income Tax
('Income Tax', 'Income Tax E-Filing Returns', 500.00),
('Income Tax', 'Income Tax Notice Replies', 1000.00),
('Income Tax', 'Income Tax Advance Tax Challans', 500.00),
('Income Tax', 'Income Tax Capital Gains Works', 2000.00),
-- GST
('GST', 'GST Registration', 1500.00),
('GST', 'GST Return Filings', 750.00),
('GST', 'GST 9 & 9C Filings', 3000.00),
('GST', 'GST Notice Replies', 1000.00),
('GST', 'GST Refund for Exports', 2000.00),
('GST', 'GST Refund for Inverted Duty Structure', 2000.00),
-- Book Keeping
('Book Keeping', 'Tally Books', 1500.00),
('Book Keeping', 'Zoho Books', 1500.00),
-- Certificates
('Certificates', 'MSME Udyam Certificate', 1000.00),
('Certificates', 'ISO Certificate', 5000.00),
('Certificates', 'IEC Certificate', 2000.00),
('Certificates', 'Turnover Certificate', 500.00),
('Certificates', 'Networth Certificate', 500.00),
('Certificates', '15CA-CB / Form 145-146', 1500.00),
-- Registrations
('Registrations', 'PAN Application', 200.00),
('Registrations', 'TAN Application', 300.00),
('Registrations', 'FSSAI License', 3000.00),
('Registrations', 'Trade Mark Application', 5000.00),
('Registrations', 'Professional Tax Registration', 1000.00),
-- Support Services
('Support', 'TDS and TCS Returns', 750.00),
('Support', 'Digital Signature Certificate', 1500.00),
('Support', 'ROC Filing', 2000.00),
-- Reports & Audits
('Audit', 'Project Report', 3000.00),
('Audit', 'CMA Report', 3000.00),
('Audit', 'Income Tax Audit', 5000.00),
('Audit', 'Companies Act Audit', 8000.00),
-- Deeds
('Deeds', 'Partnership Deed', 2000.00),
('Deeds', 'LLP Deed', 3000.00),
('Deeds', 'Trust Deed', 2500.00);
```

---

## 15. Development Phases

### Phase 1 — Setup & Auth (Week 1–2)
- Set up folder structure; configure MySQL database
- Build `Database.php`, `Auth.php`, `Router.php`, `Middleware.php`
- `POST /auth/login` endpoint returning JWT
- React: Login page, AuthContext, protected route wrapper
- Test login for super_admin and franchise_admin roles

### Phase 2 — Franchise Management (Week 3–4)
- Franchise CRUD API with auto-code generation
- Super Admin: Franchise List + Add/Edit form
- Logo upload (validate type/size, store in `/uploads/logos/`)
- Test code generation against all 6 seed franchises

### Phase 3 — Client Master File (Week 5–6)
- Clients API with franchise scoping middleware
- Auto-generate Client Ref No on save
- Franchise Admin: Client List, Add/Edit form (all fields)
- Client search by name, PAN, GST, Ref No
- Super Admin: View all clients across franchises

### Phase 4 — Quotations Module (Week 7–8)
- Services catalog API + seed data
- Quotations CRUD + auto-number generation
- Quotation form: client picker → service picker → pricing
- PDF generation via TCPDF
- Status workflow: draft → sent → accepted/rejected
- Convert Quotation → Invoice endpoint

### Phase 5 — Invoice/Billing Module (Week 9–10)
- Invoices API + auto-number generation
- Invoice form (from quotation or standalone)
- GST toggle (CGST+SGST or IGST)
- PDF generation with franchise branding
- Record payment (full/partial)
- Overdue flagging (due_date < today && unpaid)

### Phase 6 — Owner Dashboard & Reports (Week 11–12)
- Aggregation APIs: revenue by franchise, service-wise breakdown
- React charts using Recharts (CDN: `https://esm.sh/recharts`)
- Export to Excel: use SheetJS (`https://cdn.sheetjs.com/`)
- Export to PDF: server-side via TCPDF
- Franchise drill-down page
- Final UAT with Ms. Mangaiyarkarasi

---

## 16. Deployment — cPanel (Step-by-Step)

### Step 1: Upload Files
- Log in to cPanel → File Manager
- Upload `backend/` contents to `public_html/api/` (or a subdomain `api.ennkha.com/`)
- Upload built React `dist/` contents to `public_html/` (or `app.ennkha.com/`)
- Upload `uploads/` folder **above** `public_html/` so it is not web-accessible

### Step 2: Create MySQL Database
- cPanel → MySQL Databases
- Create database: `ennkha_db`
- Create user: `ennkha_user` with strong password
- Assign user to database with **All Privileges**
- Open phpMyAdmin → select `ennkha_db` → SQL tab → paste and run schema from Section 5
- Run seed data from Sections 13 and 14

### Step 3: Configure Backend
- Edit `backend/config/Config.php` with your real DB credentials, JWT secret, and AES key
- Ensure `backend/.htaccess` is uploaded (may be hidden — enable "Show Hidden Files" in File Manager)

### Step 4: Configure Frontend
- In `src/api/client.js`, set `BASE_URL` to your API URL, e.g. `https://app.ennkha.com/api`
- Run `npm run build` locally and upload the `dist/` folder contents to `public_html/`

### Step 5: SSL Certificate
- cPanel → SSL/TLS → Let's Encrypt (AutoSSL)
- Enable for your domain and subdomain
- Verify `https://app.ennkha.com` loads correctly

### Step 6: PHP Version Check
- cPanel → MultiPHP Manager → set `public_html/api/` to **PHP 8.1** or higher
- Ensure PDO and PDO_MySQL extensions are enabled (cPanel → PHP Extensions)

### Step 7: Set File Permissions
- `uploads/` directory: `755`
- PHP files: `644`
- `.htaccess`: `644`
- Never set files to `777`

### Step 8: Test Checklist
- [ ] Login as super_admin → see all franchises
- [ ] Login as franchise_admin → see only own clients
- [ ] Create a client → verify Client Ref No auto-generated
- [ ] Create quotation → download PDF → convert to invoice
- [ ] Record payment → verify status changes to `paid`
- [ ] Generate invoice PDF with franchise logo
- [ ] Run reports → export Excel and PDF

### Step 9: Go Live
- [ ] Change all default passwords
- [ ] Update JWT_SECRET to a strong random value
- [ ] Set up cPanel daily backup (Backup Wizard)
- [ ] Enable cPanel error logging → PHP Error Logs
- [ ] Optionally configure SMTP email via cPanel → Email Accounts and update PHP mail settings

---

## 17. Notes & Constraints

- **No Composer:** All PHP dependencies (TCPDF) are downloaded as zip files and extracted into `backend/libs/`. No `vendor/` folder, no `autoload.php` from Composer.
- **No Laravel/Symfony:** Pure OOP PHP using `require_once` for class loading. For scale, implement a simple PSR-4-style autoloader using `spl_autoload_register()`.
- **Tailwind CDN for MVP:** Use `<script src="https://cdn.tailwindcss.com">` during development. Before production build, switch to Tailwind CLI to generate a purged CSS file.
- **React CDN vs Build:** `esm.sh` imports work for development. For production always use Vite build for bundle optimization and caching.
- **IT Passwords:** Client IT portal passwords are sensitive. Store encrypted with `openssl_encrypt` using AES-256-CBC. Never store in plaintext. Decrypt only when displayed to authorized user.

---

*Specification prepared for EnnKha Franchise Management Platform. Stack: React 18 + Tailwind CSS + Plain PHP 8 OOP + MySQL. No Composer, no frameworks.*
