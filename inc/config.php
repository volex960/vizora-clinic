<?php
declare(strict_types=1);
/**
 * VIZORA Clinic — إعدادات التشغيل
 * غيّر القيم هنا أو عبر متغيرات البيئة VZ_DB_DRIVER / VZ_DB_PATH.
 */
return [
    // sqlite (الافتراضي، مناسب للتجربة والمواقع الصغيرة) أو mysql
    'db_driver' => getenv('VZ_DB_DRIVER') ?: 'sqlite',
    'db_path'   => getenv('VZ_DB_PATH') ?: __DIR__ . '/../db/data.sqlite',
    'mysql'     => [
        'host'    => getenv('VZ_DB_HOST') ?: '127.0.0.1',
        'port'    => getenv('VZ_DB_PORT') ?: '3306',
        'name'    => getenv('VZ_DB_NAME') ?: 'vizora_clinic',
        'user'    => getenv('VZ_DB_USER') ?: 'root',
        'pass'    => getenv('VZ_DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],
    'timezone' => 'Africa/Cairo',
    // مفتاح تشفير الجلسة (يُولَّد تلقائياً عند أول تشغيل)
    'app_name' => 'عيادة VIZORA',
];
