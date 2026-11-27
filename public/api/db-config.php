<?php
/**
 * ==============================================================================
 * Abyssinian Tour Operator — Database Configuration (Optional MySQL Override)
 * Location: public/api/db-config.php
 * ==============================================================================
 * By default, Abyssinian Tour Operator uses high-performance SQLite via PDO,
 * requiring zero manual database creation or configuration on DirectAdmin/cPanel.
 * 
 * If you prefer to use MySQL/MariaDB on your hosting server, set DB_DRIVER to 'mysql'
 * and fill in your database credentials below:
 */

// 'sqlite' or 'mysql'
defined('DB_DRIVER')   || define('DB_DRIVER', 'sqlite');

// SQLite database file path
defined('DB_SQLITE_PATH') || define('DB_SQLITE_PATH', __DIR__ . '/data/abyssinian.sqlite');

// MySQL Configuration (used only if DB_DRIVER is 'mysql')
defined('DB_HOST')     || define('DB_HOST', 'localhost');
defined('DB_PORT')     || define('DB_PORT', 3306);
defined('DB_NAME')     || define('DB_NAME', 'abyssinian_db');
defined('DB_USER')     || define('DB_USER', 'abyssinian_user');
defined('DB_PASS')     || define('DB_PASS', '');
defined('DB_CHARSET')  || define('DB_CHARSET', 'utf8mb4');

