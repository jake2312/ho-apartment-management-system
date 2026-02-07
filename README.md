# Ho Apartment Management System (Laravel + Vue SPA)

A production-oriented MVP for apartment/boarding-house operations:
- Tenant records and profile/history
- Units and lease management
- Invoice generation + rent tracking + payments
- Due-date reminders (in-app + optional email)
- Maintenance requests with comments/activity log
- Sanctum SPA authentication with role-based access

## 1) Folder Structure

```text
app/
  Console/
    Commands/SendDueDateAlerts.php
  Http/
    Controllers/Api/
      AuthController.php
      DashboardController.php
      TenantController.php
      UnitController.php
      LeaseController.php
      InvoiceController.php
      PaymentController.php
      MaintenanceRequestController.php
      MaintenanceCommentController.php
      NotificationController.php
    Requests/
      ApiFormRequest.php
      Auth/LoginRequest.php
      Tenant/*
      Unit/*
      Lease/*
      Invoice/*
      Payment/*
      Maintenance/*
    Middleware/RoleMiddleware.php
  Jobs/SendDueAlertNotificationJob.php
  Models/
    User.php, Tenant.php, Unit.php, Lease.php, Invoice.php, Payment.php
    MaintenanceRequest.php, MaintenanceComment.php, AlertLog.php
  Notifications/DueDateReminderNotification.php
  Policies/
    TenantPolicy.php, UnitPolicy.php, LeasePolicy.php
    InvoicePolicy.php, PaymentPolicy.php, MaintenanceRequestPolicy.php
  Services/
    InvoiceService.php
    DashboardService.php

config/
  alerts.php

database/
  migrations/
    *_create_tenants_table.php
    *_create_units_table.php
    *_create_leases_table.php
    *_create_invoices_table.php
    *_create_payments_table.php
    *_create_maintenance_requests_table.php
    *_create_maintenance_comments_table.php
    *_create_alert_logs_table.php
    *_create_notifications_table.php
    *_create_jobs_table.php
    *_add_role_to_users_table.php
  seeders/
    RoleAndUserSeeder.php
    UnitSeeder.php
    TenantSeeder.php
    LeaseSeeder.php
    InvoicePaymentSeeder.php

resources/
  js/
    main.js
    App.vue
    router/index.js
    stores/auth.js
    services/api.js
    composables/useToast.js
    layouts/AppLayout.vue
    components/
      DataTable.vue
      BaseModal.vue
      FormInput.vue
      ToastContainer.vue
    pages/
      LoginPage.vue
      DashboardPage.vue
      TenantsPage.vue
      TenantDetailPage.vue
      UnitsPage.vue
      LeasesPage.vue
      InvoicesPage.vue
      MaintenanceListPage.vue
      MaintenanceDetailPage.vue
      NotificationsPage.vue
  views/app.blade.php
  css/app.css

routes/
  api.php
  web.php
```

## 2) Laravel Backend

### Main modules implemented
- **Auth (Sanctum SPA)**
  - `POST /api/auth/login`
  - `POST /api/auth/logout`
  - `GET /api/auth/user`
- **Tenants**: `apiResource('tenants')`
- **Units**: `apiResource('units')`
- **Leases**: `apiResource('leases')` + `POST /api/leases/{lease}/move-out`
- **Invoices**: `apiResource('invoices')` +
  - `POST /api/invoices/generate-monthly`
  - `POST /api/invoices/{invoice}/mark-paid`
- **Payments**:
  - `GET /api/payments`
  - `POST /api/payments`
  - `DELETE /api/payments/{payment}`
- **Maintenance**:
  - `apiResource('maintenance-requests')`
  - `GET/POST /api/maintenance-requests/{maintenanceRequest}/comments`
- **Notifications**:
  - `GET /api/notifications`
  - `POST /api/notifications/{notificationId}/mark-read`
  - `POST /api/notifications/mark-all-read`
  - `GET /api/notifications/alert-logs/list`
- **Dashboard**:
  - `GET /api/dashboard?days=7|15|30`

### JSON response format
All API endpoints return envelope:
```json
{
  "success": true,
  "data": {},
  "message": "...",
  "errors": null
}
```
Validation/auth/authorization errors are normalized to the same structure.

### Roles and authorization
- `admin`: full access
- `staff`: maintenance management + read access
- `tenant`: own records + maintenance submission/view

Implemented via Policies + Sanctum guard + role-aware route logic.

### Scheduler + queued reminders
- Command: `php artisan alerts:send-due-date`
- Scheduled daily at 08:00 in `app/Console/Kernel.php`
- Job: `SendDueAlertNotificationJob`
- Notification: `DueDateReminderNotification`
- Logs table: `alert_logs` (sent/failed, channel, message, timestamps)

## 3) Vue Frontend (SPA)

### Stack
- Vue 3 + Vite
- Vue Router
- Pinia
- Axios

### Pages
- Login
- Dashboard
- Tenants list + tenant detail
- Units list
- Leases management
- Invoices / Rent page (with payment modal)
- Maintenance list + detail/comments
- Notifications panel + alert logs

### Reusable components
- `DataTable.vue`
- `BaseModal.vue`
- `FormInput.vue`
- `ToastContainer.vue`

## 4) Setup and Run Commands

## Prerequisites
- PHP 8.2+
- Composer
- Node.js 18+
- MySQL 8+

### Install
```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

### Configure `.env`
Set DB credentials and keep/adjust:
```env
QUEUE_CONNECTION=database
SESSION_DOMAIN=localhost
SANCTUM_STATEFUL_DOMAINS=localhost,localhost:8000,127.0.0.1,127.0.0.1:8000,localhost:5173,127.0.0.1:5173
CORS_ALLOWED_ORIGINS=http://localhost:5173,http://127.0.0.1:5173,http://localhost:8000,http://127.0.0.1:8000
ALERT_EMAIL_ENABLED=false
```

### Database + seed
```bash
php artisan migrate --seed
php artisan storage:link
```

### Start app
Terminal 1:
```bash
php artisan serve
```

Terminal 2:
```bash
npm run dev
```

Terminal 3 (queue worker):
```bash
php artisan queue:work
```

### Scheduler
Manual run:
```bash
php artisan schedule:run
```

Cron (Linux production):
```cron
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

## Seeded Accounts
- Admin: `admin@hoapartment.test` / `password123`
- Staff: `staff@hoapartment.test` / `password123`
- Tenant: `tenant.juan@hoapartment.test` / `password123`

## MVP Walkthrough
1. Login as admin.
2. Create tenant, unit, and lease from UI.
3. Go to invoices and click **Generate This Month**.
4. Use **Record Payment** in invoice row.
5. Verify paid/balance update in invoices and tenant detail.
6. Create maintenance request and update status/comments.
7. Run `php artisan alerts:send-due-date` and check notification + alert logs page.

## Validation checks used during build
- `php artisan route:list`
- `php artisan test`
- `npm run build`
- `php artisan migrate:fresh --seed` (verified using SQLite override)
