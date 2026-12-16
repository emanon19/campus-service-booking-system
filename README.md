# Campus Service Booking System

The **Campus Service Booking System** is a web-based application developed to manage campus facility reservations. It allows users to browse available resources, make bookings, and track reservation status, while supervisors and administrators manage approvals and system operations.

The project follows a **Native PHP MVC architecture**, with a layered backend design, PostgreSQL database, REST API, and AJAX-powered frontend for a responsive user experience.

---

## 📋 PROJECT MANAGEMENT

- **Issue Tracking:** [Jira – Campus Service Booking System](https://web-campus-2026.atlassian.net/jira/software/projects/CSBS/summary)
- **Repository:** [GitHub](https://github.com/emanon19/campus-service-booking-system)
- **Workflow:** Scrum
- **Board:** CSBS Dev

---

## TECHNOLOGY USED

- **Backend:** PHP 8.2+ (Native PHP / Vanilla PHP)
- **Database:** PostgreSQL
- **Database Access:** PDO with Singleton Database Connection
- **Architecture:** MVC (Model-View-Controller)
- **Backend Structure:** Controller → Service → Repository
- **Frontend:** HTML5, CSS3, JavaScript, jQuery 4, AJAX
- **UI Framework:** Bootstrap 5
- **API:** REST-style JSON API
- **Email:** PHPMailer with SMTP
- **Email Testing:** Mailpit
- **Dependency Management:** Composer
- **Local Development:** XAMPP (Apache)

---

## SYSTEM REQUIREMENTS

Make sure the following software is installed:

- **XAMPP** with Apache.
- **PHP >= 8.2**.
- **Composer** (latest stable version recommended).
- **PostgreSQL**.
- **Mailpit** for local email testing.
- Modern web browser (Chrome, Edge, Firefox, etc.).

### Required PHP Extensions

Make sure the following PHP extensions are enabled:

- `pdo`
- `pdo_pgsql`
- `pgsql`
- `mbstring`
- `openssl`
- `fileinfo`
- `json`

You can check the installed PHP version using:

```powershell
php -v
```

Check Composer:

```powershell
composer --version
```

---

## DEMO ACCOUNTS

The following accounts are available for testing the system.

| Role | Email / Username | Password |
|---|---|---|
| Admin | `admin@campus.local` | `Password123!` |
| Supervisor | `supervisor1@campus.local` | `Password123!` |
| Supervisor | `supervisor2@campus.local` | `Password123!` |
| User | `user1@campus.local` | `Password123!` |
| User | `user2@campus.local` | `Password123!` |

**Note:** These are development/demo credentials. Do not use them in production.

---

## INSTALLATION AND LOCAL SETUP

### 1. Clone the Repository

Open PowerShell and navigate to the XAMPP `htdocs` directory:

```powershell
cd C:\xampp\htdocs\ins3064\finalterm
```

Clone the repository:

```powershell
git clone https://github.com/emanon19/campus-service-booking-system.git campus-booking-2026
```

Navigate into the project directory:

```powershell
cd campus-booking-2026
```

The expected project structure is:

```text
campus-booking-2026/
├── app/
│   ├── Controllers/
│   ├── Core/
│   ├── Database/
│   ├── Events/
│   ├── Exceptions/
│   ├── Middleware/
│   ├── Models/
│   ├── Observers/
│   ├── Policies/
│   ├── Repositories/
│   ├── Security/
│   ├── Services/
│   ├── Support/
│   └──Validators/
├── config/
├── database/
│   ├── schema.sql
│   ├── migrations/
│   └── seeders/
├── docs/
│   ├── architecture/
│   ├── specification/
├── public/
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   └── images/
│   ├── .htaccess
│   └── index.php
├── resources/
│   └── views/
├── routes/
│   ├── api.php
│   └── web.php
├── tests/
├── .env.example
├── .gitignore
├── composer.json
├── composer.lock
└── README.md
```

### 2. Install PHP Dependencies

Open a terminal in the project root:

```powershell
composer install
```

Generate the Composer autoloader if needed:

```powershell
composer dump-autoload
```

Check the PHP environment using the project's Composer script:

```powershell
composer run check
```

### 3. Configure PostgreSQL

Start PostgreSQL and create a new database.

Database configuration:

| Setting | Value |
|---|---|
| Database name | `campus_booking` |
| Host | `127.0.0.1` |
| Port | `5432` |
| Default username | `postgres` |
| Password | Your PostgreSQL password |

Create the database using SQL:

```sql
CREATE DATABASE campus_booking;
```

Import the database schema from the project root:

```powershell
psql -U postgres -d campus_booking -f database/schema.sql
```

Import the development seed data:

```powershell
psql -U postgres -d campus_booking -f database/seeders/01_development_seed.sql
```

Alternatively, use pgAdmin to create the database and execute the SQL files.

### 4. Configure Environment Variables

Create a `.env` file in the project root by copying `.env.example`:

```powershell
Copy-Item .env.example .env
```

Open `.env` and configure the application:

```dotenv
APP_NAME="Campus Service Booking System"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost/ins3064/finalterm/campus-booking-2026/public
APP_TIMEZONE=Asia/Ho_Chi_Minh

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=campus_booking
DB_USERNAME=postgres
DB_PASSWORD=your_postgresql_password

SESSION_NAME=campus_booking_session
SESSION_LIFETIME=120

MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=
MAIL_FROM_ADDRESS=no-reply@campus-booking.local
MAIL_FROM_NAME="Campus Service Booking System"
```

Replace `your_postgresql_password` with your actual PostgreSQL password.

**Important:** Never commit the `.env` file or expose database and email credentials in a public repository.

---

## 📧 EMAIL TESTING WITH MAILPIT

The application uses SMTP for sending emails. **Mailpit** provides a local SMTP server and web interface to capture outgoing emails without sending them to real recipients.

### 1. Install and Start Mailpit

Download Mailpit for Windows:

https://github.com/axllent/mailpit/releases

Extract the executable and run:

```powershell
.\mailpit.exe
```

By default, Mailpit provides:

| Service | Address |
|---|---|
| SMTP Server | `127.0.0.1:1025` |
| Web Interface | `http://127.0.0.1:8025` |

Keep Mailpit running while testing email functionality.

### 2. Configure SMTP in `.env`

Make sure the following settings are configured:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=
MAIL_FROM_ADDRESS=no-reply@campus-booking.local
MAIL_FROM_NAME="Campus Service Booking System"
```

Restart Apache after changing environment configuration if necessary.

### 3. Test Email Functionality

1. Start Mailpit.
2. Open the Mailpit interface: http://127.0.0.1:8025
3. Open the Campus Service Booking System.
4. Perform an action that triggers an email, such as a booking approval or rejection, if configured for that workflow.
5. Return to Mailpit.
6. Check the captured email, including its recipient, subject, and content.

All emails sent to the configured local SMTP server should appear in Mailpit. No real email will be delivered.

---

## 🌐 RUNNING THE PROJECT LOCALLY

### 1. Start XAMPP

Open XAMPP Control Panel and start:

- **Apache**

PostgreSQL must also be running separately.

### 2. Verify the Project Directory

The project must be located at:

```text
C:\xampp\htdocs\ins3064\finalterm\campus-booking-2026\
```

The public entry point should be:

```text
C:\xampp\htdocs\ins3064\finalterm\campus-booking-2026\public\index.php
```

### 3. Open the Application

Visit the following URL:

**Application:**

http://localhost/ins3064/finalterm/campus-booking-2026/public/

**Health Check:**

http://localhost/ins3064/finalterm/campus-booking-2026/public/health

The health endpoint can be used to verify that the application bootstrap, configuration, and database connection are working correctly.

---

## 🧪 TESTING AND VERIFICATION

### 1. Environment Check

Run the following commands from the project root:

```powershell
php -v
composer --version
composer run check
```

### 2. Database Connection Test

Open:

http://localhost/ins3064/finalterm/campus-booking-2026/public/health

Verify that the application, configuration, and database health checks return successful responses.

Expected response structure:

```json
{
    "success": true,
    "message": "Application is healthy.",
    "data": {
        "application": {
            "status": "ok"
        },
        "configuration": {
            "status": "ok"
        },
        "database": {
            "status": "ok"
        }
    }
}
```

### 3. Functional Testing

Test the main application workflows:

- User authentication and logout.
- Role-based access control.
- Resource and resource type management.
- Location management.
- Time slot management.
- Booking creation and cancellation.
- Booking approval and rejection.
- Booking status history.
- Notifications.
- Email notifications through Mailpit.
- Reports and data exports.
- Audit logs and system settings.

### 4. AJAX and API Testing

Use browser Developer Tools:

1. Open the application.
2. Press `F12`.
3. Navigate to the **Network** tab.
4. Perform actions such as creating a booking or updating a resource.
5. Inspect the API requests and JSON responses.

The application uses a consistent JSON response structure:

**Successful response:**

```json
{
    "success": true,
    "data": {}
}
```

**Error response:**

```json
{
    "success": false,
    "error": {
        "code": "ERROR_CODE",
        "message": "Error description",
        "details": {}
    }
}
```

---

## 🌟 KEY FEATURES

1. **Resource Management:** Manage campus facilities such as rooms, laboratories, sports courts, meeting rooms, and other bookable resources.

2. **Booking Management:** Allow users to browse available resources, select time slots, create bookings, and track booking status.

3. **Approval Workflow:** Support supervisor approval for resources that require authorization, with administrative approval capabilities.

4. **Role-Based Access Control (RBAC):** Separate permissions and access levels for users, supervisors, and administrators.

5. **Availability and Booking Policies:** Validate resource availability, prevent conflicting reservations, and enforce booking policies.

6. **AJAX REST API:** Perform application operations asynchronously without requiring full-page reloads.

7. **Notification System:** Provide in-application notifications for important booking events.

8. **Email Integration:** Send email notifications through SMTP, with Mailpit support for local development and testing.

9. **Reports and Exports:** Provide reporting and data export functionality.

10. **Audit Logging:** Record important system operations for accountability and tracking.

11. **Security:** Apply CSRF protection, authentication middleware, permission checks, server-side validation, and database transaction handling.

---

## 🏗️ ARCHITECTURE AND DESIGN PATTERNS

The application follows a layered MVC architecture:

```text
Request
   |
   v
Router
   |
   v
Middleware
   |
   v
Controller
   |
   v
Service
   |
   +------> Validator
   |
   +------> Policy / RBAC
   |
   v
Repository
   |
   v
PostgreSQL
```

Key architectural components:

- **MVC Architecture:** Separates application logic, data access, and presentation.
- **Singleton Pattern:** Provides a centralized database connection.
- **Repository Pattern:** Separates database operations from business logic.
- **Service Layer:** Encapsulates application workflows and business rules.
- **Middleware:** Handles authentication, authorization, and CSRF verification.
- **Observer / Event Pattern:** Supports handling application events and related side effects.

---

## 👥 PROJECT INFORMATION

**Project:** Campus Service Booking System  
**Course:** INS3064  
**Institution:** VNU International School  
**Development Stack:** Native PHP, PostgreSQL, JavaScript, and Bootstrap

Developed as an academic group project.
