<?php
declare(strict_types=1);

return [
    'host' => getenv('NEMSU_DB_HOST') ?: '127.0.0.1',
    'port' => getenv('NEMSU_DB_PORT') ?: '3306',
    'name' => getenv('NEMSU_DB_NAME') ?: 'nemsu_manuscript_review',
    'user' => getenv('NEMSU_DB_USER') ?: 'root',
    'password' => getenv('NEMSU_DB_PASSWORD') ?: '',
    'upload_directory' => getenv('NEMSU_UPLOAD_DIR') ?: null,
    'smtp' => [
        'host' => getenv('NEMSU_SMTP_HOST') ?: 'smtp.gmail.com',
        'port' => (int)(getenv('NEMSU_SMTP_PORT') ?: 465),
        'username' => getenv('NEMSU_SMTP_USERNAME') ?: 'sairus143143@gmail.com',
        'password' => getenv('NEMSU_SMTP_PASSWORD') ?: '',
        'from_address' => getenv('NEMSU_SMTP_FROM_ADDRESS') ?: 'sairus143143@gmail.com',
        'from_name' => getenv('NEMSU_SMTP_FROM_NAME') ?: 'NEMSU Manuscript Review',
        'encryption' => strtolower(getenv('NEMSU_SMTP_ENCRYPTION') ?: 'ssl'),
    ],
];
