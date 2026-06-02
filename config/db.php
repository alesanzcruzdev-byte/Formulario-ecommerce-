<?php
date_default_timezone_set('Europe/Madrid');

$hostActual = $_SERVER['HTTP_HOST'] ?? 'localhost';

/*
|--------------------------------------------------------------------------
| Configuración por entorno
|--------------------------------------------------------------------------
| Local: XAMPP / localhost
| Producción: servidor web
*/

if (
    str_contains($hostActual, 'localhost') ||
    str_contains($hostActual, '127.0.0.1')
) {
    // LOCAL - XAMPP
    $host = 'localhost';
    $dbname = 'necom_pruebas';
    $user = 'root';
    $password = '';
} else {
    // PRODUCCIÓN - SERVIDOR
    $host = 'formpruebas.ecompruebas.org';
    $dbname = 'form_pruebas';
    $user = 'starsanz_528';
    $password = 'QEzwiSayXlPf4RBMV8V';
}


try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    $pdo->exec("SET time_zone = '+02:00'");
} catch (PDOException $e) {
    die('Error de conexión a la base de datos.');
}

