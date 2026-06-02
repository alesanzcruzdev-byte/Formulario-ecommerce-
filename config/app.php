<?php

$hostActual = $_SERVER['HTTP_HOST'] ?? 'localhost';

if (
    str_contains($hostActual, 'localhost') ||
    str_contains($hostActual, '127.0.0.1')
) {
    define('BASE_URL', 'http://localhost/ecompruebas/');
} else {
    define('BASE_URL', 'https://ecompruebas.org/proyectos/ecompruebas/');
}