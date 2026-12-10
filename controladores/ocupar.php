<?php
session_start();
require_once '../includes/conexion.php';

if (!isset($_SESSION['user'])) {
    header('Location: ../view/login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../view/detalles_sala.php');
    exit();
}

$usernameSesion = $_SESSION['user'];

// La sesión guarda el Username; recuperamos el ID_Usuario numérico
$consulta = $pdo->prepare('SELECT ID_Usuario, Username FROM tbl_usuario WHERE Username = :username');
$consulta->execute([':username' => $usernameSesion]);
$usuario = $consulta->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    session_unset();
    session_destroy();
    header('Location: ../view/login.php');
    exit();
}

$idusuario     = (int) $usuario['ID_Usuario'];
$usernameGm    = (string) $usuario['Username'];
$idModulo      = $_POST['id_modulo'] ?? '';
$jugadores     = $_POST['jugadores'] ?? '';
$nombreCliente = isset($_POST['nombre_cliente']) ? trim($_POST['nombre_cliente']) : '';
$mensaje       = '';
$tipo          = 'error';

if (!is_numeric($idModulo) || !is_numeric($jugadores) || (int) $jugadores < 1) {
    $mensaje = 'Datos no válidos, se necesita un módulo y un número de personas mayor que 0.';
} elseif ($nombreCliente === '' || mb_strlen($nombreCliente) > 50) {
    $mensaje = 'Datos no válidos, se necesita el nombre del cliente (máximo 50 caracteres).';
} else {
    $idModulo  = (int) $idModulo;
    $jugadores = (int) $jugadores;

    try {
        $pdo->beginTransaction();

        $consulta = $pdo->prepare('
            SELECT m.Nombre_Modulo, c.Capacitat
            FROM tbl_modulo m
            INNER JOIN tbl_modulo_capacitat c ON m.ID_Capacitat = c.ID_Capacitat
            WHERE m.ID_Modulo = :id_modulo
            FOR UPDATE
        ');
        $consulta->execute([':id_modulo' => $idModulo]);
        $modulo = $consulta->fetch(PDO::FETCH_ASSOC);

        if (!$modulo) {
            $pdo->rollBack();
            $mensaje = 'El módulo seleccionado no existe.';
        } else {
            $capacidadTotal = (int) $modulo['Capacitat'];

            // Sumamos las personas de ocupaciones abiertas (Fecha_Fin IS NULL) en este módulo
            $consulta = $pdo->prepare('
                SELECT COALESCE(SUM(Cantidad_Personas), 0)
                FROM tbl_ocupacion
                WHERE ID_Modulo = :id_modulo AND Fecha_Fin IS NULL
                FOR UPDATE
            ');
            $consulta->execute([':id_modulo' => $idModulo]);
            $puestosOcupados = (int) $consulta->fetchColumn();
            $puestosLibres   = max(0, $capacidadTotal - $puestosOcupados);

            if ($puestosLibres <= 0) {
                $pdo->rollBack();
                $mensaje = 'El módulo ya tiene todos sus puestos ocupados.';
            } elseif ($jugadores > $puestosLibres) {
                $pdo->rollBack();
                $mensaje = 'Solo quedan ' . $puestosLibres . ' puesto(s) libre(s) en ' . $modulo['Nombre_Modulo'] . '.';
            } else {
                $consulta = $pdo->prepare('
                    INSERT INTO tbl_ocupacion (
                        ID_Modulo,
                        Nombre_Modulo,
                        ID_Gamemaster,
                        Username_Gamemaster,
                        Nombre_Cliente,
                        Cantidad_Personas,
                        Fecha_Ini
                    ) VALUES (
                        :id_modulo,
                        :nombre_modulo,
                        :id_gamemaster,
                        :username_gamemaster,
                        :nombre_cliente,
                        :jugadores,
                        NOW()
                    )
                ');
                $consulta->execute([
                    ':id_modulo'           => $idModulo,
                    ':nombre_modulo'       => $modulo['Nombre_Modulo'],
                    ':id_gamemaster'       => $idusuario,
                    ':username_gamemaster' => $usernameGm,
                    ':nombre_cliente'      => $nombreCliente,
                    ':jugadores'           => $jugadores,
                ]);

                $pdo->commit();
                $mensaje = 'Se han ocupado ' . $jugadores . ' puesto(s) en ' . $modulo['Nombre_Modulo'] . '.';
                $tipo    = 'exito';
            }
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Error al ocupar módulo: ' . $e->getMessage());
        $mensaje = 'Error al acceder a la base de datos.';
    }
}

$_SESSION['mensaje'] = $mensaje;
$_SESSION['tipo_mensaje'] = $tipo;
header('Location: ../view/detalles_sala.php');
exit();