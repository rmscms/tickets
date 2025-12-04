# 🚀 راهنمای نصب RMS Tickets Package

## 📋 پیش‌نیازها

- PHP >= 8.1
- Laravel >= 11.0
- RMS Core >= 1.0
- پروژه RMS نصب شده

## 📦 مرحله 1: نصب پکیج

### روش 1: از طریق Local Path (توسعه محلی)

در فایل `composer.json` پروژه خود:

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "../rms2-packages/packages/rms/tickets"
        }
    ],
    "require": {
        "rms/tickets": "@dev"
    }
}
```

سپس:

```bash
composer update rms/tickets
```

### روش 2: از طریق Git (استفاده در پروداکشن)

```bash
composer require rms/tickets
```

## ⚙️ مرحله 2: Publish فایل‌ها

### 2.1 انتشار Config

```bash
php artisan vendor:publish --tag=tickets-config
```

این کار فایل `config/tickets.php` را ایجاد می‌کند.

### 2.2 انتشار Migrations

```bash
php artisan vendor:publish --tag=tickets-migrations
```

### 2.3 انتشار Assets (اختیاری)

```bash
php artisan vendor:publish --tag=tickets-assets
```

این کار فایل‌های CSS و JS را به `public/admin` و `public/panel` کپی می‌کند.

### 2.4 انتشار Views (اختیاری - برای سفارشی‌سازی)

```bash
php artisan vendor:publish --tag=tickets-views
```

## 🗄️ مرحله 3: اجرای Migration

```bash
php artisan migrate
```

این کار 3 جدول ایجاد می‌کند:
- `ticket_status` (با 4 وضعیت پیش‌فرض)
- `tickets`
- `ticket_details`

## 🔧 مرحله 4: تنظیمات Config

ویرایش `config/tickets.php`:

```php
return [
    // مدل‌های پروژه خودتان
    'models' => [
        'ticket' => \App\Models\Ticket::class,
        'ticket_detail' => \App\Models\TicketDetail::class,
        'ticket_status' => \App\Models\TicketStatus::class,
        'department' => \App\Models\Department::class,
        'admin' => \App\Models\Admin::class,
        'user' => \App\Models\User::class,
    ],

    // namespace رویدادها
    'event_namespace' => 'App\\Events\\Ticket',

    // تنظیمات آپلود
    'upload' => [
        'max_size' => 10240, // 10MB
        'allowed_types' => ['jpg', 'jpeg', 'png', 'pdf', 'zip'],
    ],
];
```

## 📝 مرحله 5: ایجاد مدل‌های پروژه

### 5.1 ایجاد Ticket Model

```php
<?php

namespace App\Models;

use RMS\Tickets\Models\Ticket as BaseTicket;

class Ticket extends BaseTicket
{
    // می‌توانید متدهای اضافی بنویسید
}
```

### 5.2 ایجاد TicketDetail Model

```php
<?php

namespace App\Models;

use RMS\Tickets\Models\TicketDetail as BaseTicketDetail;

class TicketDetail extends BaseTicketDetail
{
    //
}
```

### 5.3 ایجاد TicketStatus Model

```php
<?php

namespace App\Models;

use RMS\Tickets\Models\TicketStatus as BaseTicketStatus;

class TicketStatus extends BaseTicketStatus
{
    //
}
```

## 🛣️ مرحله 6: ثبت روت‌ها

### 6.1 روت‌های ادمین

در `routes/admin.php`:

```php
use RMS\Tickets\Controllers\Admin\TicketsController;
use RMS\Core\Helpers\RouteHelper;

// روت‌های استاندارد CRUD
RouteHelper::adminResource(TicketsController::class, 'tickets');

// روت‌های اضافی
Route::prefix('tickets')->name('tickets.')->group(function () {
    Route::post('{id}/reply', [TicketsController::class, 'reply'])->name('reply');
    Route::post('{id}/upload-attachment', [TicketsController::class, 'uploadAttachment'])->name('upload-attachment');
    Route::post('{id}/update-status', [TicketsController::class, 'updateStatus'])->name('update-status');
    Route::post('{id}/assign', [TicketsController::class, 'assign'])->name('assign');
    Route::post('{id}/close', [TicketsController::class, 'close'])->name('close');
    Route::post('{id}/reopen', [TicketsController::class, 'reopen'])->name('reopen');
    Route::get('attachment/{filename}', [TicketsController::class, 'serveAttachment'])->name('attachment');
});
```

### 6.2 روت‌های پنل کاربری

در `routes/panel.php`:

```php
use RMS\Tickets\Controllers\Panel\TicketsController;
use RMS\Core\Helpers\RouteHelper;

// روت‌های استاندارد CRUD
RouteHelper::panelResource(TicketsController::class, 'tickets');

// روت‌های اضافی
Route::prefix('tickets')->name('tickets.')->group(function () {
    Route::post('ajax-store', [TicketsController::class, 'ajaxStore'])->name('ajax-store');
    Route::post('{id}/reply', [TicketsController::class, 'reply'])->name('reply');
    Route::post('{id}/upload-attachment', [TicketsController::class, 'uploadAttachment'])->name('upload-attachment');
    Route::get('attachment/{filename}', [TicketsController::class, 'serveAttachment'])->name('attachment');
});
```

## 🎨 مرحله 7: اضافه کردن به منو

### 7.1 منوی ادمین

در فایل تنظیمات منو یا sidebar:

```php
[
    'title' => 'تیکت‌ها',
    'icon' => 'ph-chats-circle',
    'route' => 'admin.tickets.index',
    'badge' => function() {
        return \App\Models\Ticket::where('open', true)->count();
    }
]
```

### 7.2 منوی پنل کاربری

```php
[
    'title' => 'تیکت‌های من',
    'icon' => 'ph-chat-circle-text',
    'route' => 'panel.tickets.index',
    'badge' => function() {
        return \App\Models\Ticket::where('user_id', auth('user')->id())
            ->where('open', true)
            ->count();
    }
]
```

## ✅ تست نصب

### تست در Console

```bash
php artisan tinker
```

```php
// تست مدل Ticket
$ticket = App\Models\Ticket::first();

// تست وضعیت‌ها
$statuses = App\Models\TicketStatus::active()->get();
```

### تست در مرورگر

1. **ادمین:**
   - برو به `/admin/tickets`
   - باید لیست تیکت‌ها رو ببینی

2. **پنل:**
   - برو به `/panel/tickets`
   - باید لیست تیکت‌های خودت رو ببینی
   - برو به `/panel/tickets/create`
   - یه تیکت جدید بساز

## 🔒 تنظیمات امنیتی

### ساخت دایرکتوری Private Storage

```bash
mkdir -p storage/app/private/tickets
chmod 755 storage/app/private/tickets
```

### تنظیم Filesystem

در `config/filesystems.php`:

```php
'disks' => [
    'local' => [
        'driver' => 'local',
        'root' => storage_path('app/private'),
        'visibility' => 'private',
    ],
],
```

## 🎯 تنظیمات اختیاری

### فعال‌سازی نوتیفیکیشن

1. ایجاد Event Listeners در `EventServiceProvider`:

```php
protected $listen = [
    'App\Events\Ticket\TicketCreatedEvent' => [
        'App\Listeners\Ticket\SendTicketCreatedNotification',
    ],
    'App\Events\Ticket\AdminReplyEvent' => [
        'App\Listeners\Ticket\SendAdminReplyNotification',
    ],
    // و غیره...
];
```

2. ایجاد Listener ها:

```bash
php artisan make:listener SendTicketCreatedNotification --event=TicketCreatedEvent
```

## 🐛 رفع مشکلات رایج

### خطا: Class not found

```bash
composer dump-autoload
php artisan config:clear
php artisan cache:clear
```

### خطا: View not found

```bash
php artisan view:clear
php artisan vendor:publish --tag=tickets-views --force
```

### خطا: Migration already exists

اگر migration ها قبلاً اجرا شده‌اند، نیازی به publish مجدد نیست.

### خطا: Route not found

مطمئن شوید که:
- RouteHelper کامل لود شده
- Namespace کنترلرها درست است
- middleware ها صحیح تنظیم شده‌اند

## 📚 مستندات بیشتر

- [README.md](README.md) - مستندات کامل
- [PACKAGE_SUMMARY.md](PACKAGE_SUMMARY.md) - خلاصه پکیج
- [composer.json](composer.json) - تنظیمات پکیج

## 🎉 نصب کامل شد!

حالا پکیج RMS Tickets آماده استفاده است! 🚀

برای سوالات و مشکلات:
- **Email:** msharif.ahrari@gmail.com
- **GitHub Issues:** (در صورت نیاز)
