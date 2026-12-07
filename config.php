<?php
/**
 * Application settings.
 *
 * XAMPP defaults: MySQL on localhost, user "root", empty password.
 * Change these to match your server, or set them as environment variables.
 */
return [
    // "mysql" for XAMPP / production, "sqlite" for a quick test without MySQL
    'db_driver'   => getenv('DB_DRIVER') ?: 'mysql',
    'db_host'     => getenv('DB_HOST') ?: '127.0.0.1',
    'db_port'     => getenv('DB_PORT') ?: '3306',
    'db_name'     => getenv('DB_NAME') ?: 'hostel_db',
    'db_user'     => getenv('DB_USER') ?: 'root',
    'db_pass'     => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    'sqlite_path' => getenv('SQLITE_PATH') ?: __DIR__ . '/database/hostel.sqlite',

    'app_name'    => 'Smart Hostel',
    'timezone'    => 'Asia/Dhaka',
];
