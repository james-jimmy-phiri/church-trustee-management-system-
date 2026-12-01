<?php

return [
    'name' => env('CHURCH_NAME', 'Eagles Nest'),
    'currency' => 'MWK',
    'expense_approval_limit' => (float) env('CHURCH_EXPENSE_APPROVAL_LIMIT', 200000),
    'receipt_prefix' => env('CHURCH_RECEIPT_PREFIX', 'EN-PLG'),
    'offering_confirm_hours' => 24,
    'backup_path' => env('CHURCH_BACKUP_PATH', storage_path('app/private/backups')),
    'backup_retention_days' => (int) env('CHURCH_BACKUP_RETENTION_DAYS', 30),
];
