
<?php

session_start();

require_once '../includes/conexion.php';

// COMPROBAMOS QUE HAYA UN usuario CONECTADO
if (!isset($_SESSION['user']) || $_SESSION['user'] == '') {
    header('Location: ../view/login.php');
    exit;
}

try {

    // BUSCAMOS LOS DATOS DEL usuario
    $consulta_usuario = $pdo->prepare(
        "SELECT ID_Usuario, Username, Nombre, Apellido, ID_Rol
         FROM tbl_Usuario
         WHERE Username = ?"
    );

    $consulta_usuario->execute([$_SESSION['user']]);

    $usuario = $consulta_usuario->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        session_unset();
        session_destroy();

        header('Location: ../view/login.php');
        exit;
    }

    $id_usuario = $usuario['ID_Usuario'];

    // VALIDAMOS EL FILTRO
    $filtro = $_GET['tipo'] ?? 'TODAS';

    if (!in_array($filtro, ['TODAS', 'PC', 'SIM', 'VIP'])) {
        $filtro = 'TODAS';
    }

    // BUSCAMOS LAS SALAS
    if ($filtro == 'TODAS') {

        $consulta_salas = $pdo->query(
            "SELECT s.ID_Sala, s.Nombre_Sala, t.Tipo
             FROM tbl_sala s
             INNER JOIN tbl_tipo_sala t
             ON s.ID_Tipo_Sala = t.ID_Tipo_Sala
             ORDER BY s.ID_Sala"
        );

    } else {

        $consulta_salas = $pdo->prepare(
            "SELECT s.ID_Sala, s.Nombre_Sala, t.Tipo
             FROM tbl_sala s
             INNER JOIN tbl_tipo_sala t
             ON s.ID_Tipo_Sala = t.ID_Tipo_Sala
             WHERE t.Tipo = ?
             ORDER BY s.ID_Sala"
        );

        $consulta_salas->execute([$filtro]);
    }

    $salas = $consulta_salas->fetchAll(PDO::FETCH_ASSOC);

    // TOTAL DE SALAS
    $consulta_total = $pdo->query(
        "SELECT COUNT(*) FROM tbl_sala"
    );

    $total_salas = $consulta_total->fetchColumn();

    // BUSCAMOS TODOS LOS MODULOS
    // Solo consideramos ocupaciones que todavía no han terminado.
    $consulta_modulos = $pdo->query(
        "SELECT
            m.ID_Modulo,
            m.ID_Sala,
            m.Nombre_Modulo,
            c.Capacitat,
            o.ID_Ocupacion,
            o.Cantidad_Personas

         FROM tbl_modulo m

         INNER JOIN tbl_modulo_capacitat c
         ON m.ID_Capacitat = c.ID_Capacitat

         LEFT JOIN (
             SELECT
                ID_Modulo,
                MAX(ID_Ocupacion) AS ID_Ocupacion
             FROM tbl_ocupacion
             WHERE Fecha_Fin IS NULL
             GROUP BY ID_Modulo
         ) actual
         ON m.ID_Modulo = actual.ID_Modulo

         LEFT JOIN tbl_ocupacion o
         ON actual.ID_Ocupacion = o.ID_Ocupacion

         ORDER BY m.ID_Sala, m.ID_Modulo"
    );

    $modulos = $consulta_modulos->fetchAll(PDO::FETCH_ASSOC);

    // AGRUPAMOS LOS MODULOS POR SALA
    $modulos_por_sala = [];

    foreach ($modulos as $modulo) {

        $id_sala = $modulo['ID_Sala'];

        $modulos_por_sala[$id_sala][] = $modulo;
    }

    // ESTADISTICAS GENERALES
    $total_modulos = count($modulos);

    $modulos_libres = 0;
    $puestos_totales = 0;
    $puestos_ocupados = 0;

    foreach ($modulos as $modulo) {

        $puestos_totales += (int)$modulo['Capacitat'];

        if ($modulo['ID_Ocupacion'] === null) {

            $modulos_libres++;

        } else {

            $puestos_ocupados += (int)$modulo['Cantidad_Personas'];
        }
    }

    // PORCENTAJE GENERAL DE OCUPACION
    $porcentaje = 0;

    if ($puestos_totales > 0) {

        $porcentaje = round(
            ($puestos_ocupados / $puestos_totales) * 100
        );
    }

} catch (PDOException $e) {

    error_log('Error en Sala de control: ' . $e->getMessage());

    die('No se han podido cargar los datos de Sala de control.');
}

// LIMPIAMOS LOS DATOS ANTES DE MOSTRARLOS
function limpiar($dato) {

    return htmlspecialchars(
        (string)$dato,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>
