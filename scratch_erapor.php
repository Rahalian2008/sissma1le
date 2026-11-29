<?php
define('FCPATH', 'C:/appraporsmaref25/wwwroot/public/');
chdir(FCPATH);
require FCPATH . '../app/Config/Paths.php';
$paths = new Config\Paths();
require $paths->systemDirectory . '/Boot.php';

\CodeIgniter\Boot::definePathConstants($paths);
\CodeIgniter\Boot::loadCommonFunctions();
\CodeIgniter\Boot::loadAutoloader();
\CodeIgniter\Boot::setEnvironment();
\CodeIgniter\Boot::loadEnvironmentBootstrap($paths);
\CodeIgniter\Boot::loadConstants();

$db = \Config\Database::connect();
echo "CONNECTED DB: " . $db->getDatabase() . "\n";
echo "HOST: " . $db->hostname . " PORT: " . $db->port . "\n";
echo "USER: " . $db->username . " PASS: " . $db->password . "\n";
$tables = $db->listTables();
echo "TABLES COUNT: " . count($tables) . "\n";
foreach ($tables as $t) {
    echo "$t\n";
}
