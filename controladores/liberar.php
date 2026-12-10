<?php
session_start();
require_once '../includes/conexion.php';

// página que se accede tras liberar
$paginaDestino = '../view/detalles_sala.php';

// sin sesión iniciada no se puede liberar un módulo, se manda al login
if (!isset($_SESSION['user'])) {
    header('Location: ../view/login.php');
    exit;
}

$idmodulo = $_GET['id_modulo'] ?? '';
$idOcupacion = $_GET['id_ocupacion'] ?? '';
$mensaje = '';
$tipo = 'error';

// validación del lado servidor del dato recibido
if (!is_numeric($idOcupacion)) {
    $mensaje = 'Datos no válidos, se necesita un módulo.';
} else {
    $idOcupacion = (int) $idOcupacion;

    try {
        // la sesión guarda el username, se busca su ID_Usuario para comparar con quien ocupó el módulo
        $consulta = $pdo->prepare('SELECT ID_Usuario FROM tbl_usuario WHERE Username = :username');
        $consulta->execute([':username' => $_SESSION['user']]);
        $idGamemaster = $consulta->fetchColumn();

        $consulta = $pdo->prepare('SELECT ID_Ocupacion, ID_Gamemaster, ID_Modulo, Nombre_Cliente
            FROM tbl_ocupacion
            WHERE ID_Ocupacion = :id_ocupacion
            AND Fecha_Fin IS NULL');

        $consulta->execute([':id_ocupacion' => $idOcupacion]);
        $ocupacion = $consulta->fetch(PDO::FETCH_ASSOC);

        // la ocupación abierta del módulo, es decir, la que no tiene fecha de fin
        // $consulta = $pdo->prepare('SELECT ID_Ocupacion, ID_Gamemaster FROM tbl_ocupacion WHERE ID_Modulo = :id_modulo AND Fecha_Fin IS NULL');
        // $consulta->execute([':id_modulo' => $idOcupacion]);
        // $ocupacion = $consulta->fetch(PDO::FETCH_ASSOC);

        if ($idGamemaster === false) {
            $mensaje = 'La sesión no es válida, hay que volver a iniciar sesión.';
        } elseif (!$ocupacion) {
            $mensaje = 'El módulo ya está libre.';
        } elseif ((int) $ocupacion['ID_Gamemaster'] !== (int) $idGamemaster) {
            // solo puede liberar el gamemaster que ocupó el módulo
            $mensaje = 'Solo el gamemaster que ocupó el módulo puede liberarlo.';
        } else {
            // se registra la fecha y hora de fin con la hora actual
            $consulta = $pdo->prepare('UPDATE tbl_ocupacion SET Fecha_Fin = NOW() WHERE ID_Ocupacion = :id_ocupacion AND Fecha_Fin IS NULL');
            $consulta->execute([':id_ocupacion' => $ocupacion['ID_Ocupacion']]);
            $mensaje = 'Módulo liberado correctamente.';
            $tipo = 'exito';
        }
    } catch (PDOException $e) {
        error_log('Error al liberar módulo: ' . $e->getMessage());
        $mensaje = 'Error al acceder a la base de datos.';
    }
}

// se guarda el mensaje en la sesión para mostrarlo en la vista
$_SESSION['mensaje'] = $mensaje;
$_SESSION['tipo_mensaje'] = $tipo;
header('Location: ' . $paginaDestino);
exit;