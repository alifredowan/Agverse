<?php

return [
    'admin_email' => env('CMS_ADMIN_EMAIL'),
    'admin_password' => env('CMS_ADMIN_PASSWORD'),

    // Where new audit requests and contact messages are announced. Falls back to the admin email.
    'notify_email' => env('CMS_NOTIFY_EMAIL', env('CMS_ADMIN_EMAIL')),

    // Optional: every new lead is POSTed here as JSON (Zapier, Make, HubSpot or Zoho webhooks).
    'lead_webhook' => env('LEAD_WEBHOOK_URL'),

    // The built React app. Laravel serves it with each page's SEO metadata already filled in.
    'spa_index' => env('SPA_INDEX', base_path('../client/dist/index.html')),

    // Daily database backups (php artisan cms:backup).
    'pg_dump' => env('PG_DUMP_PATH', 'pg_dump'),
    'backup_keep' => (int) env('BACKUP_KEEP', 14),

    // Discovery calls are booked in this timezone.
    'booking_timezone' => env('BOOKING_TIMEZONE', 'Asia/Dubai'),
    'booking_minutes' => (int) env('BOOKING_MINUTES', 30),
];
