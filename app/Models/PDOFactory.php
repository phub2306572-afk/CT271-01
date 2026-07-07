<?php

namespace App\Models;

use PDO;

class PDOFactory
{
    public function create(array $config): PDO
    {
        [
            'dbhost' => $dbhost,
            'dbname' => $dbname,
            'dbuser' => $dbuser,
            'dbpass' => $dbpass
        ] = $config;

        $dsn = "pgsql:host={$dbhost};dbname={$dbname};options='-c client_encoding=UTF8'";
        $pdo = new PDO($dsn, $dbuser, $dbpass);
        
        // Set UTF-8 encoding
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec("SET NAMES 'utf8'");
        
        return $pdo;
    }
}
