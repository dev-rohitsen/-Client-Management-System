<?php
require_once __DIR__ . '/d1_pdo.php';

cms_load_dotenv();

$cfAccountId = cms_env('CLOUDFLARE_ACCOUNT_ID', cms_env('D1_ACCOUNT_ID'));
$cfDatabaseId = cms_env('CLOUDFLARE_D1_DATABASE_ID', cms_env('D1_DATABASE_ID'));
$cfApiToken = cms_env('CLOUDFLARE_API_TOKEN', cms_env('D1_API_TOKEN'));

try {
    if ($cfAccountId !== '' && $cfDatabaseId !== '' && $cfApiToken !== '') {
        $dbh = new D1PDO($cfAccountId, $cfDatabaseId, $cfApiToken);
    } elseif (cms_env('DB_HOST') !== '') {
        define('DB_HOST', cms_env('DB_HOST', 'localhost'));
        define('DB_USER', cms_env('DB_USER', 'root'));
        define('DB_PASS', cms_env('DB_PASS', ''));
        define('DB_NAME', cms_env('DB_NAME', 'clientmsdb'));
        $dbh = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
            DB_USER,
            DB_PASS,
            [PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES 'utf8'"]
        );
    } else {
        throw new PDOException(
            'Database configuration missing. Set CLOUDFLARE_ACCOUNT_ID, CLOUDFLARE_D1_DATABASE_ID, and CLOUDFLARE_API_TOKEN.'
        );
    }
} catch (PDOException $e) {
    exit("Error: " . $e->getMessage());
}
