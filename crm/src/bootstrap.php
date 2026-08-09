<?php
declare(strict_types=1);

use FRC\CRM\{App,Auth,Database,VicidialRepository};

spl_autoload_register(function (string $class): void {
    $prefix = 'FRC\\CRM\\';
    if (!str_starts_with($class, $prefix)) return;
    $file = __DIR__ . '/' . substr($class, strlen($prefix)) . '.php';
    if (is_file($file)) require $file;
});

$configFile = '/etc/frc-vicidial-crm.php';
if (!is_file($configFile)) {
    http_response_code(503);
    exit('CRM configuration is not installed.');
}
$config = require $configFile;
date_default_timezone_set($config['timezone'] ?? 'Asia/Dhaka');

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_secure', '1');
ini_set('session.cookie_samesite', 'Strict');
session_name('FRC_CRM_SESSION');
session_set_cookie_params(['lifetime' => 0, 'path' => $config['base_path'] ?? '/crm', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
session_start();

$db = new Database($config);
$auth = new Auth($db, $config);
$repository = new VicidialRepository($db->vici);
(new App($config, $db, $auth, $repository))->run();
