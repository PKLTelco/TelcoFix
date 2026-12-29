# HelpDesk for Laravel + MySQL (XAMPP)

An osTicket-style ticketing system for Laravel 11 or 12.

- This is an **internal** system: there is no public sign-up. Admins and agents create client accounts on the **Clients** page. Each client gets a client ID (for example `CL-00012`), signs in, and must be signed in to open tickets. Clients see all their tickets in a table and reply from there.
- **Agents** are assigned to departments. New tickets in a department are **assigned automatically** to the agent of that department with the fewest open tickets.
- **Forms are configurable**: on the Forms page an admin picks a form from a list (one per help topic, plus "All help topics") and edits it on its own page. Fields can be text, long text, list (dropdown) or file upload.
- **SLA plans**: admins define plans (hours until due) and attach them to departments or help topics. A plan can count every hour or **business hours only** (with a weekly schedule and holidays). Open tickets past their due time show as Overdue.
- **Email notifications**: clients and staff are emailed about new tickets, replies, assignments and overdue tickets.
- **Knowledgebase**: staff (admins and agents) write, edit, categorise and delete articles in Markdown, with drafts; everyone signed in can read and search the published ones. Articles can have files attached (manuals, forms, PDFs).
- **Dashboard**: workload, overdue and unassigned tickets, average first-response and closing times, client satisfaction, tickets per day, per department, per priority, and agent workload (admins).
- **Organizations** (companies or offices): clients and staff can each belong to one. Tickets can be filtered by it, and new tickets prefer an agent from the client's own office.
- **Merging** duplicate tickets, **emails** when a ticket is transferred or merged, and the **support hours** and an expected reply time shown to clients.
- **Canned replies**, **ticket priority**, an **activity history** on every ticket, **department transfer**, **client ratings** on closed tickets, **auto-closing** of tickets the client never answers, and **CSV export** of any ticket list.
- **Database**: MySQL, set up for XAMPP.

The interface uses **Bootstrap 5.3** (included in `public/vendor/bootstrap`, so there is nothing to install and no Node.js or build step) with a colour theme you can change from `.env` or `config/helpdesk.php`.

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

Change the staff passwords from your name in the top bar. To add more clients, sign in as an agent or admin and open **Clients**. Set `HELPDESK_DEMO_DATA=false` in `.env` before seeding if you do not want the demo clients and tickets. To start over: `php artisan migrate:fresh --seed`.

## How it works

**Clients.** Staff (admins and agents) create client accounts on the Clients page, set a temporary password, and can set a new password later. Each client gets a client ID. Only signed-in clients can open tickets (My Tickets, New ticket). Anyone not signed in is sent to the sign-in page. The My Tickets page is a table of that client's tickets with Open / Answered / Closed filters. Clients never see internal notes. A client reply reopens the ticket and restarts its SLA clock.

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
| `app/Http/Controllers/UserController.php` | Admin: staff accounts and agent departments |
| `app/Http/Controllers/ClientController.php` | Staff: create client accounts, reset client passwords |
| `app/Http/Controllers/KbController.php` | Knowledgebase: read, search, and (staff) articles and categories |
| `app/Http/Controllers/DashboardController.php` | The dashboard numbers |
| `app/Http/Controllers/OrganizationController.php` | Organizations (companies and offices) |
| `app/Http/Controllers/CannedResponseController.php` | Canned replies |
| `app/Console/Commands/AutoCloseTickets.php` | `helpdesk:auto-close` |
| `database/seeders/ExtrasSeeder.php` | Starter knowledgebase articles and canned replies |
| `tests/Feature/*` | Automated tests (`php artisan test`) |
| `app/Http/Controllers/SettingsController.php` | Admin: SLA plans, departments, help topics |
| `app/Http/Controllers/FormFieldController.php` | Admin: pick a form, edit its fields |
| `app/Services/BusinessHours.php` | Adds working hours to a start time (skips nights, closed days, holidays) |
| `app/Services/NotificationService.php` | Every email the system sends and who gets it |
| `app/Mail/TicketNotification.php`, `resources/views/emails/ticket.blade.php` | The email layout |
| `app/Console/Commands/*` | `helpdesk:notify-overdue` and `helpdesk:test-email` |
| `app/Http/Controllers/LoginController.php` | Sign in and sign out |
| `app/Models/*` | `Ticket`, `Entry`, `User`, `Department`, `Topic`, `SlaPlan`, `FormField`, `TicketValue`, `Attachment` |
| `database/migrations/*` | Table definitions |
| `database/seeders/DatabaseSeeder.php` | First-run users, departments, SLA plans, fields, demo tickets |
| `config/helpdesk.php` | Upload limits, fallback SLA hours, top-bar sections |
| `resources/views/*` | The screens (Blade templates) |
| `public/css/helpdesk.css` | Theme on top of Bootstrap (colours come from the config) |
| `public/vendor/bootstrap/*` | Bootstrap 5.3 (CSS and JS), included so no install is needed |
| `app/Support/Theme.php` | Reads the theme colours from the config |
| `resources/views/components/status.blade.php` | The coloured status badge (`<x-status :value="..." />`) |

## Changing the name, logo and tab icon

- **Site name:** set `APP_NAME` in `.env`. Use quotes if it has spaces: `APP_NAME="Acme Support"`. It appears in the top bar, the browser tab title (for example "Tickets | Acme Support") and the emails.
- **Logo in the top bar:** copy your image into the `public` folder (for example `public/images/logo.png`) and set `HELPDESK_LOGO=images/logo.png` in `.env`. A logo about 30 pixels tall on a transparent background works best, because the bar is dark.
- **Browser tab icon:** replace `public/favicon.ico` with your own file (keep the same name), or put another file in `public` and set `HELPDESK_FAVICON=my-icon.png`.

After changing `.env`, run `php artisan config:clear` and refresh. If the tab still shows the old icon, hard-refresh with `Ctrl+F5` because browsers cache icons.

## Changing the colours and look

The whole interface takes its colours from one place: the `theme` section of `config/helpdesk.php`. The quickest way is a preset in `.env`:

```
HELPDESK_THEME=red
```

Presets: `blue` (default), `red`, `green`, `purple`, `orange`, `slate`. Run `php artisan config:clear` and refresh.

For your own colours, set any of these in `.env` (six-digit hex values; leave out any you do not want to change):

```
HELPDESK_PRIMARY=#C0392B      # buttons, links, highlights
HELPDESK_NAVBAR=#3B1210       # top bar
HELPDESK_BACKGROUND=#F8F5F5   # page background
```

To add a preset, add another line to `presets` in `config/helpdesk.php`. Pick a primary colour dark enough for white button text. The status badges (open, overdue, answered, closed) and the emails follow the theme too. The name shown in the top bar is `APP_NAME` in `.env`.

The theme works by writing three CSS variables into every page (`app/Support/Theme.php`), which `public/css/helpdesk.css` maps onto Bootstrap's own colour variables. To change spacing, fonts or anything else, edit `public/css/helpdesk.css`, or use any Bootstrap class in the views.

## Common edits

**Colours.** See "Changing the colours and look" above.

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

## Settings, departments, help topics and forms

**Settings** has five tabs, so you only see what you are editing: **Departments**, **Help topics**, **Forms**, **SLA plans** and **Business hours**.

**How a department connects to its forms.** A ticket takes this path:

1. The client picks a **help topic** (for example "Printer problem").
2. The topic belongs to one **department** (for example IT), so the ticket goes to IT and is auto-assigned to an agent ticked for IT on the Users page.
3. The client's form is built from three layers, in this order: fields for **all help topics**, fields for the topic's **department** (shown on every help topic of IT), and the **topic's own** fields.

So an IT department gets IT tickets by having at least one help topic, and you can give IT its own form either on the department (applies to all IT topics) or on a single topic. The Forms tab lists them all: "All help topics", then each department followed by its topics. Clicking one opens its edit page, and a dropdown there switches to another form. The Departments tab also shows each department's form and each topic's form with an "Edit form" link.

To set up a new IT department:

1. **Departments** tab: add `IT`.
2. **Help topics** tab: add a topic (for example "IT support") and choose IT as its department.
3. **Users**: tick IT for the agents who work in it.
4. **Forms** tab: open "IT department" (or the topic) and add fields.

## Knowledgebase

Open **Knowledgebase** in the top bar.

- **Everyone signed in** can browse by category, search, and read published articles. Clients see a "Still need help? Open a ticket" button on each article.
- **Staff (admins and agents)** also see **New article** and **Categories** buttons, and **Edit** / **Delete** on each article. Drafts (untick "Published") are visible only to staff and marked "Draft".
- Articles are written in **Markdown**: `## Heading`, `**bold**`, `- list`, `1. step`, `[text](https://link)`. Raw HTML and unsafe links are removed, so an article can never run a script.
- **Categories** group the list. Deleting a category keeps its articles; they move to "Other articles". Use the Sort number to order categories.
- Staff see how many times each article was viewed.
- **Attachments**: staff can attach up to 10 files to an article (same size and type limits as ticket files). Clients download them from the article. Files of a draft are visible only to staff. To remove a file, tick it on the edit form. Files are stored privately, and are deleted with the article.

On an existing install, load the starter articles and canned replies once with `php artisan db:seed --class=ExtrasSeeder` (it does nothing if you already have some).

## Dashboard, priority, history and more

- **Dashboard** (staff): agents see their departments' numbers, admins see everything plus **Agent workload**. Averages use tickets opened in the last 30 days. "First response" is the first reply sent to the client (internal notes do not count).
- **Priority**: Low, Normal, High or Urgent. Staff change it in the ticket's side panel and filter the queue by it. Clients cannot set it.
- **Activity** (staff ticket page): who created, assigned, transferred, closed, reopened or re-prioritised the ticket, and when. Automatic actions show as "System".
- **Transfer**: in the side panel choose another department. The ticket goes to that department's least busy agent. An agent who transfers a ticket out of their own departments is sent back to the queue, because they can no longer see it.
- **Canned replies**: the **Canned replies** page holds saved answers that all staff share. On a ticket, "Insert a canned reply" fills the reply box. Placeholders such as `{client_name}`, `{ticket_id}`, `{subject}`, `{department}` and `{agent_name}` are filled in for that ticket.
- **Ratings**: when a ticket is closed the client sees "How did we do?" (1 to 5 and an optional comment). Staff see it on the ticket, and the dashboard shows the average.
- **CSV export**: **Export CSV** on the ticket list downloads exactly the list you are looking at (same queue, department, priority and search). Agents only get tickets they may see. Cells that start with `=`, `+`, `-` or `@` are neutralised so a spreadsheet cannot run them as formulas.
- **Auto-close**: answered tickets the client has not replied to for `HELPDESK_AUTO_CLOSE_DAYS` days (default 7, `0` turns it off) are closed and the client is emailed. This needs a scheduled task, like the overdue emails:

```
php artisan helpdesk:auto-close
```

On Windows, run it once a day with the same `schtasks` pattern shown under "Email notifications", for example `/SC DAILY /ST 02:00 /TN "HelpDesk auto-close"` and `helpdesk:auto-close` at the end of the command.

## Organizations (companies and offices)

An organization is a company or an office. Open **Organizations** in the top bar (all staff) to add and edit them. Each organization has a page listing its clients, its staff and its tickets.

- **Clients**: set the organization when you add a client, or change it later on the **Clients** page (each row has a selector). You can filter the Clients page by organization.
- **Agents and admins**: an admin sets each staff member's office on the **Users** page. An agent belongs to one office.
- **Tickets**: the ticket list can be filtered by organization, the search box also finds organization names, the ticket page shows the client's organization, and the CSV export has an Organization column.
- **Auto-assignment prefers the same office**: when a client belongs to an organization, a new ticket goes to the least busy agent of that department who is in the **same organization**. If the department has no agent in that office, it goes to the least busy agent of the department as before. Turn this off with `HELPDESK_PREFER_SAME_OFFICE=false` in `.env`.
- **Office isolation (optional, off by default)**: set `HELPDESK_OFFICE_ISOLATION=true` in `.env`. Then an agent who belongs to an office only sees tickets of that office's clients (inside their departments), plus tickets assigned to them. Agents with no office, and admins, are not restricted. A client with no organization is not visible to an agent who has an office.
- Deleting an organization keeps its clients and staff; they simply have no organization afterwards.

## Merging tickets, transfers and what clients see

- **Merge** (staff ticket page, "Merge into ticket"): enter the number of another ticket **from the same client**. The duplicate's messages (and the files that came with them) move into that ticket in date order, the duplicate is closed and points at it, and both tickets get a line in their Activity. If the duplicate was still open, the target is reopened so it gets answered. Nobody can reply to a merged ticket; they are sent to the other one. You can only merge into tickets you are allowed to see.
- **Emails**: a merge emails the client ("your two tickets were combined") and the agent of the ticket that stays open. A **transfer** to another department emails the client and the agent who had the ticket, while the new agent gets the usual "assigned to you" email. The person who performs the action is never emailed about it.
- **Support hours for clients**: the client pages show the support hours from Settings > Business hours, whether you are open right now (or when you reopen), and the next holidays. The card is hidden if no day is open.
- **Expected reply time**: on the new-ticket form, choosing a help topic shows "We aim to reply by ..." worked out from that topic's SLA plan (using business hours if the plan counts them).

## Tests

The project includes automated tests for every feature above and for the earlier ones (sign-in and roles, ticket creation, auto-assignment, SLA and business hours, forms, email, uploads, and so on). Run them any time you change something:

```
php artisan test
```

They use a temporary in-memory SQLite database and never touch your real data. If they fail to start, enable `extension=pdo_sqlite` and `extension=sqlite3` in `php.ini`.

## Business-hours SLAs

Open **Settings** and choose the **Business hours** tab. Set which days are open and the opening and closing times (the default is Monday to Friday, 09:00 to 17:00), and add holidays. Then, on the **SLA plans** tab, use **Count business hours** on any plan.

A business-hours plan of 8 hours opened at 16:00 on Friday is due at 16:00 on Monday (1 hour on Friday plus 7 hours from 09:00 on Monday), because nights and weekends do not count. Plans set to "Every hour" count the clock around the clock. A ticket keeps the due time it got when it was created (or last reopened); changing a plan or the schedule only affects tickets created afterwards.

Times use `APP_TIMEZONE` from `.env`.

## Email notifications

| When | Who is emailed |
|------|----------------|
| A client opens a ticket | The client (confirmation). The assigned agent, or all admins if no agent is assigned |
| Staff post a reply | The client (internal notes are never emailed) |
| A client replies | The assigned agent, or all admins |
| A staff member assigns a ticket to someone else | The new assignee |
| A ticket becomes overdue | The assigned agent, or all admins (once per due time) |

**Where the emails go.** Out of the box `MAIL_MAILER=log` is set, so emails are not sent: they are written to `storage/logs/laravel.log`. This lets you test without a mail server. To send real email, edit `.env`, for example:

```
APP_URL=http://127.0.0.1:8000
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=your-smtp-username
MAIL_PASSWORD=your-smtp-password
MAIL_FROM_ADDRESS="helpdesk@yourcompany.com"
MAIL_FROM_NAME="HelpDesk"
```

Port 587 needs nothing more. For port 465 also add `MAIL_SCHEME=smtps`. Gmail needs an "app password" (not your normal password). [Mailtrap](https://mailtrap.io) is a free inbox for testing. `APP_URL` must be the address people use, because the emails contain links to tickets.

After changing `.env`, run `php artisan config:clear`, then check it works:

```
php artisan helpdesk:test-email you@example.com
```

A mail problem never breaks a ticket action: the error is written to `storage/logs/laravel.log` and the ticket still saves. Set `HELPDESK_EMAIL=false` in `.env` to turn all notifications off.

**Overdue emails need a scheduled task.** Nothing else notices that a ticket became overdue while nobody is using the site, so run this command every few minutes:

```
php artisan helpdesk:notify-overdue
```

On Windows, create a task that runs every 5 minutes (change both paths to yours; run this once in a Command Prompt):

```
schtasks /Create /SC MINUTE /MO 5 /TN "HelpDesk overdue" /TR "\"C:\xampp\php\php.exe\" \"C:\xampp\htdocs\helpdesk\artisan\" helpdesk:notify-overdue"
```

## Updating an existing install

This package contains **everything added since the version you uploaded**, so you can copy it over whether or not you applied the earlier update.

1. Copy this folder's contents over your project and overwrite. Your `.env` is not part of it, so your settings, theme and logo stay.
2. Delete these old files, which earlier updates replaced and nothing uses any more (if they exist):
   `resources/views/kb.blade.php`, `resources/views/forms.blade.php`, `resources/views/portal.blade.php`, `resources/views/register.blade.php`, `resources/views/settings.blade.php`, `resources/views/welcome.blade.php`.
3. Run the new migrations. They only add tables and columns, keep all your data, and fill in the new first-response and closed times for tickets you already have:
   ```
   php artisan migrate
   ```
4. Load the starter knowledgebase articles and canned replies (optional, safe to repeat):
   ```
   php artisan db:seed --class=ExtrasSeeder
   ```
5. Run `php artisan optimize:clear`, then refresh. Optionally run `php artisan test` to check everything.

Your existing clients and staff start with **no organization**. Create your offices on the Organizations page, then set each person's organization (clients on the Clients page, staff on the Users page).

## If the page looks small in a browser

If one browser looks smaller than another, its zoom is probably below 100%: press `Ctrl+0` to reset it.

## Use the helpdesk from a phone (same Wi-Fi)

The site runs on your PC, so a phone can reach it only while both are on the same Wi-Fi network.

1. **Find the PC's address.** Open Command Prompt and run `ipconfig`. Note the **IPv4 Address** of your Wi-Fi adapter, for example `192.168.1.23`.
2. **Let phones in through the firewall.** The first time Apache starts, Windows asks about access: tick **Private networks** and allow it. If it was blocked, add an inbound rule for TCP port 80 in Windows Defender Firewall.
3. **Set the address in `.env`.** This is required. Styles and scripts are loaded from `APP_URL`, so without this the phone would look for them on its own localhost and show an unstyled page.
   ```
   APP_URL=http://192.168.1.23/test/helpdesk/public
   ```
   Use your own PC address and project folder. Then run `php artisan config:clear`.
4. **Open it on the phone** (connected to the same Wi-Fi): `http://192.168.1.23/test/helpdesk/public/login`

If the PC's address changes (common with home Wi-Fi), update `APP_URL` again. To reserve the address, set a fixed IP for the PC in your router settings.

This is for use inside your network only. Do not expose it to the internet without HTTPS and a proper server.

## SLA plan per dropdown choice

A dropdown field can give each choice its own SLA plan, for example "Forgot Password" = Follow-up (3 hours) and "Other" = Manager (8 hours).

1. Open **Settings > Forms**, pick the help topic, and find the dropdown field.
2. Under its choices, pick the plan for each one. **Topic's plan** means the choice doesn't change the due time.
3. Save choice plans.

When a client picks a choice, the ticket uses that plan, and the Activity list says which choice set it. If a client's answers set several plans, the shortest one applies. Renaming a choice removes its plan, so set it again after renaming. The due time shown on the new-ticket form is still the topic's plan, because the form can't know the choice yet.

Run `php artisan migrate` after updating to create the table for this.

## Declining a request

A staff member can decline a ticket with **Decline request** on the ticket page. A reason is required.

- The reason is posted in the ticket thread and emailed to the client.
- The ticket gets the **Declined** status. It appears in the Declined queue, on the dashboard, and in the status filter.
- The client cannot reply to or reopen a declined ticket. Only staff can reopen it with **Reopen**, which moves it back to Open.

## Language (English / Bahasa Indonesia)

Use the **EN | ID** buttons in the top bar. The choice is kept for the browser session, and works on the sign-in page too.

Translated so far: the top bar, the sign-in page, the client's "My tickets" page, the staff ticket list and ticket page, and the status and priority labels. The other pages are still in English.

Translations live in `lang/en/` and `lang/id/` (`app.php` for shared text, `staff.php` for the staff ticket pages). To add a page, move its text into those files and call `__('app.section.key')` in the Blade view.

Ticket-level messages from validation (for example "The email field is required.") still use Laravel's English messages.

