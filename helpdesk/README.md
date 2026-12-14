# HelpDesk for Laravel + MySQL (XAMPP)

An osTicket-style ticketing system for Laravel 11 or 12.

- **Clients** register, get a client ID (for example `CL-00012`), and must sign in to open tickets. They see all their tickets in a table and reply from there.
- **Agents** are assigned to departments. New tickets in a department are **assigned automatically** to the agent of that department with the fewest open tickets.
- **Forms are configurable**: admins add text, long text, list (dropdown) and file-upload fields per help topic.
- **SLA plans**: admins define plans (hours until due) and attach them to departments or help topics. Open tickets past their due time show as Overdue.
- **Database**: MySQL, set up for XAMPP.

This folder is an **overlay**: it contains only the files you add to a fresh Laravel project.

## 1. Set up XAMPP (Windows)

1. Install [XAMPP](https://www.apachefriends.org) with **PHP 8.2 or newer**.
2. Open the XAMPP Control Panel and **Start** Apache and MySQL.
3. Install [Composer](https://getcomposer.org). When it asks for PHP, choose `C:\xampp\php\php.exe`. Also add `C:\xampp\php` to your Windows PATH so `php` works in a terminal.
4. In `C:\xampp\php\php.ini`, make sure these lines do not start with a semicolon: `extension=fileinfo`, `extension=mbstring`, `extension=openssl`, `extension=pdo_mysql`. Restart Apache after changing it.
5. Open http://localhost/phpmyadmin, click **New**, name the database `helpdesk`, choose collation `utf8mb4_unicode_ci`, and click **Create**.

## 2. Install the app

Open a terminal (Command Prompt or PowerShell):

```
cd C:\xampp\htdocs
composer create-project laravel/laravel helpdesk
cd helpdesk
```

Copy everything from this folder into `C:\xampp\htdocs\helpdesk`. Say yes when asked to overwrite these files:
`app/Models/User.php`, `routes/web.php`, `database/seeders/DatabaseSeeder.php`.

Open `C:\xampp\htdocs\helpdesk\.env` and set these lines (they replace the existing SQLite lines):

```
APP_NAME=HelpDesk
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=helpdesk
DB_USERNAME=root
DB_PASSWORD=
```

(XAMPP's MySQL user is `root` with an empty password by default. Use your own time zone for `APP_TIMEZONE`.)

Create the tables and the first-run data, then start the server:

```
php artisan migrate --seed
php artisan serve
```

Open http://127.0.0.1:8000.

To use Apache instead of `php artisan serve`, open http://localhost/helpdesk/public after the steps above.

## First-run accounts

| Who | Email | Password |
|-----|-------|----------|
| Admin | admin@example.com | admin123 |
| Agent (Support, Billing) | dewi@example.com | agent123 |
| Agent (Billing, Sales) | agus@example.com | agent123 |
| Client | budi@example.com | client123 |
| Client | sari@example.com | client123 |
| Client | rizky@example.com | client123 |

Change the staff passwords from your name in the top bar. Set `HELPDESK_DEMO_DATA=false` in `.env` before seeding if you do not want the demo clients and tickets. To start over: `php artisan migrate:fresh --seed`.

## How it works

**Clients.** `/register` creates a client account and a client ID. Only signed-in clients can open tickets (My Tickets, New ticket). The My Tickets page is a table of that client's tickets with Open / Answered / Closed filters. Clients never see internal notes. A client reply reopens the ticket and restarts its SLA clock.

**Automatic assignment.** On the Users page, tick the departments each agent works in. When a client opens a ticket, the help topic picks the department, and the ticket goes to the agent of that department with the fewest open or answered tickets. If the department has no agents, the ticket stays unassigned. Agents only see tickets of their departments (plus tickets assigned to them). Admins see everything and are not auto-assigned.

**SLA plans.** Settings > SLA plans. When a ticket is created, its plan is the help topic's plan, else the department's plan, else the default plan. Due time = creation time + the plan's hours. Changing a plan later does not change tickets that already exist. Reopening a ticket restarts the clock.

**Forms.** The Forms page lets an admin add fields. Types: short text, long text, list (one choice per line), and file upload. A field can apply to all help topics or just one. The client's New ticket form shows only the fields for the chosen topic. Answers and files appear on the ticket for staff. Uploaded files are stored privately in `storage/app` and only the ticket's client and permitted staff can download them.

## What is where

| File | What it does |
|------|--------------|
| `routes/web.php` | Every URL and who can open it |
| `app/Services/TicketService.php` | Creating a ticket: SLA plan, due time, auto-assignment, saving answers and files |
| `app/Http/Controllers/ClientTicketController.php` | Client: My Tickets, new ticket, ticket page, replies |
| `app/Http/Controllers/TicketController.php` | Staff: queues, ticket page, replies, assignment |
| `app/Http/Controllers/UserController.php` | Admin: staff accounts, agent departments, client list |
| `app/Http/Controllers/SettingsController.php` | Admin: SLA plans, departments, help topics |
| `app/Http/Controllers/FormFieldController.php` | Admin: form fields |
| `app/Http/Controllers/LoginController.php` | Sign in, register, sign out |
| `app/Models/*` | `Ticket`, `Entry`, `User`, `Department`, `Topic`, `SlaPlan`, `FormField`, `TicketValue`, `Attachment` |
| `database/migrations/*` | Table definitions |
| `database/seeders/DatabaseSeeder.php` | First-run users, departments, SLA plans, fields, demo tickets |
| `config/helpdesk.php` | Upload limits, fallback SLA hours, top-bar sections |
| `resources/views/*` | The screens (Blade templates) |
| `public/css/helpdesk.css` | Look and feel; colours are variables at the top |

## Common edits

**Colours.** Edit `--nav` and `--acc` at the top of `public/css/helpdesk.css`.

**Upload limits and allowed file types.** Set `HELPDESK_MAX_UPLOAD_KB` and `HELPDESK_ALLOWED_FILES` in `.env`, or edit `config/helpdesk.php`. XAMPP's PHP also has its own limits (`upload_max_filesize` and `post_max_size` in `php.ini`).

**Change how tickets are auto-assigned.** Edit `pickAgent()` in `app/Services/TicketService.php`. Today it picks the agent with the fewest open tickets. For a different rule, change the `orderBy` lines.

**Add a page (module).** Add a route in `routes/web.php` (inside the right group), make a controller and a Blade view, then add one line to `modules` in `config/helpdesk.php`.

**Add a fixed field to every ticket (not a form field).** Add a migration with `php artisan make:migration`, add the column to `$fillable` in `app/Models/Ticket.php`, then update `TicketService::create` and the views.

## Before you put it on the internet

- Change all default passwords and remove demo accounts you do not need.
- Set a MySQL password for `root` (or use a separate MySQL user) and update `.env`.
- Use `APP_ENV=production` and `APP_DEBUG=false`, and serve over HTTPS.
- Back up the `helpdesk` database and the `storage/app` folder (uploaded files).
- Not included: email notifications, business-hours SLAs, and a knowledgebase backed by the database. These would be new modules.
