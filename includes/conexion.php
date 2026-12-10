<?php
// nos conectamos a la base de datos con PDO
$host = 'localhost';
$bd = 'Gaming_Center_2';
$usuario = 'root';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$bd;charset=utf8mb4", $usuario);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die('No se ha podido conectar con la base de datos.');
}
?>