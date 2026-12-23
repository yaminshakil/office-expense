# Ruvanta Office — Office Expense Tracker

Office-er khoroj hisab rakhar jonno Laravel 12 + MySQL app.

## Features (MVP)
- Login (public registration bondho; Admin user toiri kore)
- Role: **Admin** (shob kichu) / **Manager** (staff-er khoroj approve, bill, vendor, report; Money In o budget shudhu dekha) / **Staff** (nijer khoroj add & dekha)
- Expense entry: date, category, amount, payment method (Cash/Bank/bKash/Nagad/Card), paid to, description, receipt upload (jpg/png/pdf)
- Category management (khoroj thakle delete hoy na, deactivate kora jay)
- Fund (cash in) ar current balance
- Dashboard: today, this month, last month, this year, 12-month chart, category chart
- Report: date/category/user/payment filter, summary, **PDF & Excel export**
- User management (Admin)

## Phase 2
- **Approval workflow**: Staff-er khoroj *Pending* thake; Admin ba Manager approve / reject (karon shoho) / bulk approve kore.
  Admin-er nijer entry auto-approved. Balance, dashboard, report-e shudhu **approved** khoroj gona hoy.
  Manager-er nijer khoroj shudhu Admin approve korte pare.
  Reject hole staff edit kore abar submit korte pare; approved khoroj shudhu Admin change korte pare.
- **Monthly budget**: mash-wise overall + category-wise budget, "copy from last month".
  80% hole holud, 100% par hole lal; khoroj save korle budget alert dekhay.
- **Recurring expenses**: weekly / monthly / yearly bill. *Auto* bill due date-e nijei approved khoroj hoye jay;
  *Manual* bill dashboard-e "Bills Due" te ashe — *Pay now* ba *Skip*.

### Recurring bill automatic chalano
Command: `php artisan expenses:generate-recurring` (scheduler protidin 00:10-e chalay).
Windows Task Scheduler-e protidin ekbar (jekono shomoy) ei command chalan:

```
php E:\Ruvanta\office-expense\artisan expenses:generate-recurring
```

Task Scheduler set na korleo shomossa nei: din-er prothom login kora request-ei due auto bill gulo toiri hoye jay.

## Phase 3
- **Activity log** (Admin dropdown → Activity Log): ke kokhon ki create / edit / delete / approve / reject korlo,
  ager → notun value shoho. Login, logout ar vul password diye login-er chesta-o record hoy. Password kokhono log hoy na.
  Protiti expense-er details page-e "History" timeline.
- **Vendors**: "Paid To" ghore type korle saved vendor suggest kore; nam mille (choto/boro hater okkhor jai hok) vendor-er sathe link hoy.
  Vendor page-e phone, contact, mot payment, category-wise khoroj. Report-e vendor filter ar "Top Vendors".
  Purono khoroj theke vendor list automatic toiri hoyeche.
- **Notifications**: 🔔 bell-e app-er bhitore notification, ar chaile email:
  - Staff khoroj submit → Admin o Manager-ke (Manager submit korle shudhu Admin-ke)
  - Approve / Reject (karon shoho) → Staff-ke
  - Budget 100% par holo → Admin-ke (protibar par hobar shomoy ekbar)
  - Manual bill due → Admin o Manager-ke din-e ekbar
  Profile page theke protiti user email notification bondho korte pare.
  Budget alert Admin o Manager dekhe (staff office-er budget dekhte pay na).

### Email chalu kora (Gmail SMTP udahoron)
Ekhon `MAIL_MAILER=log`, mane email `storage/logs/laravel.log`-e lekha hoy, pathano hoy na.
Asol email-er jonno `.env`-e (Gmail-e 2-Step Verification on kore ekta *App Password* banan):

```
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_SCHEME=null
MAIL_USERNAME=your-office@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_FROM_ADDRESS=your-office@gmail.com
MAIL_FROM_NAME="Ruvanta Office"
```

Tarpor `php artisan config:clear`. Email fail korleo app thamena; 🔔 notification thik thake, error log-e jay.

## Setup
Requirements: PHP 8.2+, Composer, Node, MySQL/MariaDB (XAMPP).

```bash
composer install
npm install && npm run build
cp .env.example .env   # set DB_DATABASE=office_expense, DB_USERNAME, DB_PASSWORD
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve --port=8010
```

## Default logins (seeder)
| Role  | Email               | Password |
|-------|---------------------|----------|
| Admin | admin@office.test   | password |
| Manager | manager@office.test | password |
| Staff | staff@office.test   | password |

**Login-er por password change korben** (Profile page).

## Tests
Tests use a separate database `office_expense_test` (see `phpunit.xml`), create it first:

```bash
php artisan test
```
