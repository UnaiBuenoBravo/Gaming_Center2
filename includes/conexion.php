<?php
// nos conectamos a la base de datos con PDO
$host = 'localhost';
$bd = 'Gaming_Center_2';
$usuario = 'root';

// Misma hora en PHP y en MySQL (si no, las reservas "en curso" no cuadran)
date_default_timezone_set('Europe/Madrid');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$bd;charset=utf8mb4", $usuario);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET time_zone = '" . date('P') . "'");
} catch (PDOException $e) {
    die('No se ha podido conectar con la base de datos.');
}
?>