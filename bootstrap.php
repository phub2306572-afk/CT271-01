<?php

define('ROOTDIR', __DIR__ . DIRECTORY_SEPARATOR);

require_once ROOTDIR . 'vendor/autoload.php';
require_once ROOTDIR . 'app/functions.php';

$dotenv = Dotenv\Dotenv::createImmutable(ROOTDIR);
$dotenv->load();
session_start();

if (!isset($_SESSION['csrf']) || !is_string($_SESSION['csrf']) || $_SESSION['csrf'] === '') {
  $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

try {
  $PDO = (new App\Models\PDOFactory())->create([
    'dbhost' => $_ENV['DB_HOST'],
    'dbname' => $_ENV['DB_NAME'],
    'dbuser' => $_ENV['DB_USER'],
    'dbpass' => $_ENV['DB_PASS'],
  ]);
} catch (Exception $ex) {
  echo 'Không thể kết nối đến PostgreSQL,
		kiểm tra lại username/password đến PostgreSQL.<br>';
  dd($ex);
}

$AUTHGUARD = new App\SessionGuard($PDO);
function AUTHGUARD() {
    global $AUTHGUARD;
    return $AUTHGUARD;
}
function DB() {
    global $PDO;
    return $PDO;
}
function redirect($path, $data = [])
{
    if (!empty($data)) {
        $_SESSION = array_merge($_SESSION, $data);
    }

    header("Location: " . $path);
    exit;
}