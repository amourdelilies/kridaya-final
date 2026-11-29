<?php
/**
 * Salin file ini menjadi api/db_credentials.php saat deploy ke InfinityFree / Hosting,
 * lalu isi dengan data dari menu "MySQL Databases" di Control Panel InfinityFree.
 * (File db_credentials.php diabaikan oleh .gitignore agar password tidak ikut ke GitHub)
 */
return [
    'host' => 'sqlXXX.infinityfree.com',     // MySQL Hostname di InfinityFree
    'port' => '3306',
    'name' => 'if0_XXXXXXXX_kridaya_db',     // MySQL Database Name di InfinityFree
    'user' => 'if0_XXXXXXXX',                // MySQL Username di InfinityFree
    'pass' => 'ISI_PASSWORD_ACCOUNT_DISINI', // MySQL Password (sama dengan password akun hosting)
];
