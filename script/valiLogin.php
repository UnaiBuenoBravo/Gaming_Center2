<?php
session_start();
include_once "../includes/conexion.php";


if($_SERVER['REQUEST_METHOD'] !== "POST"){
    header("Location: ../view/login.php?method");
    exit();
}

// if(!(isset($_POST['user']) && isset($_POST['con']))) {header("Location: ./login.php?vacio"); exit();}

$name = $_POST['user'] ?? "";
$con = $_POST['con'] ?? "";

if($name == "") {header("Location: ../view/login.php?vacio=user"); exit();}
if($con == "") {header("Location: ../view/login.php?vacio=con"); exit();}

try{

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $sql = "SELECT Username, Pass_Hash FROM tbl_usuario WHERE Username = :name";

    $smtp = $pdo->prepare($sql);
    $smtp ->execute([':name' => $name]);

    $u = $smtp->fetch(PDO::FETCH_ASSOC);

    if ($u && password_verify($con, $u['Pass_Hash'])) {

    $_SESSION['user'] = $u['Username'];
    $_SESSION['primer_login']   = true;

    header('Location: ../view/sala_control.php');
    exit();
    }

    header("Location: ../view/login.php?err=user_contra");
    exit();

} catch (PDOException $e) {
    // En producción: guarda el error en un log en vez de mostrarlo
    error_log('Error login: ' . $e->getMessage());
    header('Location: ../view/login.php?err=servidor');
    exit();
}

?>