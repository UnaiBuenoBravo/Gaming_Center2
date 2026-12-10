<?php

session_start();

require_once "../includes/conexion.php";

// COMPROBAMOS LA SESION
if (!isset($_SESSION['user'])) {
    header('Location: ../view/login.php');
    exit();
}

$nombre_usuario = $_SESSION['user'];

// RECIBIMOS EL ID DE LA SALA
// Si llega ?id= (desde la sala de control) se guarda en sesión.
// Si no llega (p. ej. tras ocupar un módulo) se usa el de la sesión.
if (isset($_GET['id'])) {
    $_SESSION['ID_SALA'] = $_GET['id'];
}

$id_sala = $_SESSION['ID_SALA'] ?? '';

if (!filter_var($id_sala, FILTER_VALIDATE_INT) || $id_sala < 1) {
    unset($_SESSION['ID_SALA']);
    header('Location: ../view/sala_control.php');
    exit();
}
$id_sala = (int) $id_sala;

// Mensaje que deja ocupar.php en la sesión: se muestra una vez y se borra
$mensaje = $_SESSION['mensaje'] ?? '';
$tipo_mensaje = $_SESSION['tipo_mensaje'] ?? '';
unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']);

try {
    // El estado se calcula con la ocupación abierta (Fecha_Fin IS NULL) o reserva activa en curso,
    // y se suman las personas de ocupaciones abiertas para saber cuántos puestos están ocupados.
    $sql = "SELECT m.ID_Modulo, s.ID_Sala, s.Nombre_Sala, m.Nombre_Modulo, ts.Tipo, mc.Capacitat,
            COALESCE(oc_abierta.total_jugadores, 0) AS jugadores_abiertos,
                ra.ID_Reserva,
                ra.Nombre_Cliente AS Reserva_Cliente,
                ra.Username_Gamemaster AS Reserva_GM,
                ra.Hora_Ini,
                ra.Hora_Fin,

            CASE
                WHEN oc_abierta.ID_Ocupacion_Activa IS NOT NULL THEN 'ocupado'
                WHEN ra.ID_Reserva IS NOT NULL THEN 'ocupado'
                ELSE 'libre'
            END AS estado,

            oc_abierta.Fecha_Ini,
            oc_abierta.Nombre_Cliente,
            COALESCE(g.Username, oc_abierta.Username_Gamemaster) AS Username

            FROM tbl_modulo m

            INNER JOIN tbl_sala s
                ON m.ID_Sala = s.ID_Sala

            INNER JOIN tbl_tipo_sala ts
                ON s.ID_Tipo_Sala = ts.ID_Tipo_Sala

            INNER JOIN tbl_modulo_capacitat mc
                ON m.ID_Capacitat = mc.ID_Capacitat

            LEFT JOIN (
                SELECT
                    o1.ID_Modulo,
                    MAX(o1.ID_Ocupacion) AS ID_Ocupacion_Activa,
                    SUM(o1.Cantidad_Personas) AS total_jugadores,
                    MIN(o1.Fecha_Ini) AS Fecha_Ini,

                    SUBSTRING_INDEX(
                        GROUP_CONCAT(
                            o1.Nombre_Cliente
                            ORDER BY o1.ID_Ocupacion DESC
                            SEPARATOR ' · '
                        ),
                        ' · ',
                        1
                    ) AS Nombre_Cliente,

                    CAST(
                        SUBSTRING_INDEX(
                            GROUP_CONCAT(
                                o1.ID_Gamemaster
                                ORDER BY o1.ID_Ocupacion ASC
                                SEPARATOR ','
                            ),
                            ',',
                            -1
                        ) AS UNSIGNED
                    ) AS ID_Gamemaster,

                    SUBSTRING_INDEX(
                        GROUP_CONCAT(
                            o1.Username_Gamemaster
                            ORDER BY o1.ID_Ocupacion ASC
                            SEPARATOR ','
                        ),
                        ',',
                        -1
                    ) AS Username_Gamemaster

                FROM tbl_ocupacion o1
                WHERE o1.Fecha_Fin IS NULL
                GROUP BY o1.ID_Modulo

            ) oc_abierta
                ON oc_abierta.ID_Modulo = m.ID_Modulo

            LEFT JOIN (
                SELECT
                    r.ID_Reserva,
                    r.ID_Modulo,
                    r.Nombre_Cliente,
                    r.Username_Gamemaster,
                    r.Hora_Ini,
                    r.Hora_Fin
                FROM tbl_reserva r
                WHERE r.Estado = 'Activa'
                AND r.Fecha = CURDATE()
                AND CURTIME() BETWEEN r.Hora_Ini AND r.Hora_Fin
            ) ra
                ON ra.ID_Modulo = m.ID_Modulo

            LEFT JOIN tbl_usuario g
                ON oc_abierta.ID_Gamemaster = g.ID_Usuario

            WHERE s.ID_Sala = :idSala

            ORDER BY m.ID_Modulo";


    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':idSala' => (int) $id_sala,
    ]);

    $modulos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // COMPROBAMOS QUE LA SALA EXISTA
    if (count($modulos) == 0) {
        header('Location: ../view/sala_control.php');
        exit();
    }

    // Obtenemos los puestos (PC-xxx, SIM-xxx, VIP-xxx) operativos de cada módulo de la sala
    $stmtPuestos = $pdo->prepare("
        SELECT lj.ID_Lugar, lj.ID_Modulo, lj.Codigo
        FROM tbl_lugar_juego lj
        INNER JOIN tbl_modulo m ON lj.ID_Modulo = m.ID_Modulo
        WHERE m.ID_Sala = :idSala AND lj.Estado = 'Operativo'
        ORDER BY lj.ID_Lugar ASC
    ");
    $stmtPuestos->execute([':idSala' => (int) $id_sala]);
    $filasPuestos = $stmtPuestos->fetchAll(PDO::FETCH_ASSOC);

    $puestosPorModulo = [];
    foreach ($filasPuestos as $fp) {
        $puestosPorModulo[(int) $fp['ID_Modulo']][] = $fp['Codigo'];
    }

    // DATOS DE LA SALA
    $tipo_sala = $modulos[0]['Tipo'];
    $nombre_sala = $modulos[0]['Nombre_Sala'];

} catch (PDOException $e) {

    error_log('Error en detalles_sala: ' . $e->getMessage());

    die('No se han podido cargar los datos de la sala.');
}

// CALCULAMOS EL PORCENTAJE DE MODULOS OCUPADOS
$total = count($modulos);
$ocupados = 0;

foreach ($modulos as $m) {
    if ($m['estado'] === 'ocupado') {
        $ocupados++;
    }
}

$porcentaje = 0;

if ($total > 0) {
    $porcentaje = round(($ocupados / $total) * 100);
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gaming Center · Sala</title>
    <link rel="stylesheet" href="../css/css_control_style.css">
    <link rel="stylesheet" href="../css/detalles.css">
</head>
<body>
    <header class="header">
        <a href="../view/sala_control.php" class="logo">
            <span>GAMING</span> CENTER
        </a>

        <nav class="navegacion">
            <a href="../view/sala_control.php">
                Sala de control
            </a>

            <a href="../view/historial.php">
                Historial
            </a>
        </nav>

        <div class="usuario">
            <div class="datos-usuario">
                <small>usuario:</small>
                <strong>
                    <?= htmlspecialchars($nombre_usuario) ?>
                </strong>
            </div>

            <a href="../script/logout.php" class="boton-salir">
                SALIR
            </a>
        </div>
    </header>

    <main class="contenido">
        <a href="../view/sala_control.php"
           class="volver"
           id="volver"
           data-escala="1.1">
            &lt; - Sala de control
        </a>

        <div class="tipo-sala">
            <?= htmlspecialchars(strtoupper($tipo_sala)) ?>
        </div>

        <h1 class="nombre-sala">
            <?= htmlspecialchars($nombre_sala) ?>
        </h1>

        <div class="leyenda">
            <span class="l-libre">Libre</span>
            <span class="l-ocupado">Ocupado</span>
        </div>

        <section class="grid">
            <?php foreach ($modulos as $i => $m): ?>
                <?php
                    $idMod = (int) $m['ID_Modulo'];
                    $capacidad = (int) $m['Capacitat'];
                    $jugadoresOcupados = (int) $m['jugadores_abiertos'];
                    $puestosLibres = max(0, $capacidad - $jugadoresOcupados);
                    $tieneHuecosLibres = ($puestosLibres > 0);
                    $ocupado = ($m['estado'] === 'ocupado');

                    $codigosPuestos = $puestosPorModulo[$idMod] ?? [];
                    if (empty($codigosPuestos)) {
                        for ($p = 1; $p <= $capacidad; $p++) {
                            $codigosPuestos[] = (string) $p;
                        }
                    }
                ?>

                <article
                    class="evento modulo <?= $ocupado ? 'ocupado' : '' ?>"
                    id="modulo_<?= $i ?>"
                    data-escala="1.03">

                    <div class="modulo-top">
                        <span>
                            <?= htmlspecialchars(strtoupper($m['Tipo'])) ?>
                            · <?= $capacidad ?> PUESTOS
                        </span>

                        <span class="badge">
                            <?= $ocupado ? 'OCUPADO' : 'LIBRE' ?>
                        </span>
                    </div>

                    <h2 class="modulo-nombre">
                        <?= htmlspecialchars($m['Nombre_Modulo']) ?>
                    </h2>

                    <div class="puestos">
                        <?php foreach ($codigosPuestos as $idxPuesto => $codigoPuesto): ?>
                            <?php $puestoOcupado = ($idxPuesto < $jugadoresOcupados); ?>
                            <div class="puesto <?= $puestoOcupado ? 'puesto-ocupado' : 'puesto-libre' ?>">
                                <?= htmlspecialchars($codigoPuesto) ?>
                                <!-- <small><?= $puestoOcupado ? ' · OCUPADO' : ' · LIBRE' ?></small> -->
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($jugadoresOcupados > 0 && !empty($m['Fecha_Ini'])): ?>

                        <div class="info">
                            <?= $jugadoresOcupados ?> / <?= $capacidad ?> puestos ocupados · Desde las
                            <?= htmlspecialchars(date('H:i', strtotime($m['Fecha_Ini']))) ?>
                        </div>

                        <?php foreach($ocupacionesPorModulo[$idMod] ?? [] as $grupo): ?>

                        <div class="grupo-ocupacion">
                            <strong>
                                <?= htmlspecialchars($grupo['Nombre_Cliente']) ?>
                            </strong>
                            <span>
                                <?= $grupo['Cantidad_Personas'] ?> jugadores
                            </span>
                        </div>
                        <?php endforeach; ?>

                        <div class="info-extra">
                            GM:
                            <?= htmlspecialchars((string) $m['Username']) ?>
                        </div>

                        <!-- <button class="btn-modulo" type="button">
                            <a href="../controladores/liberar.php?id_modulo=<?= $idMod ?>">
                                LIBERAR POR <?= htmlspecialchars(strtoupper((string) $m['Username'])) ?>
                            </a>
                        </button> -->

                        <button class="btn-modulo liberar" type="button"data-modulo="<?= $idMod ?>">
                            LIBERAR POR <?= htmlspecialchars(strtoupper((string) $m['Username'])) ?>
                        </button>

                    <?php elseif ($ocupado): ?>

                        <div class="info">
                            0 / <?= $capacidad ?> puestos ocupados · Reserva en curso
                        </div>

                        <div class="info-extra">
                            Módulo bloqueado por reserva activa
                        </div>

                    <?php else: ?>

                        <div class="info"> 0 / <?= $capacidad ?> puestos ocupados · Disponible</div>

                        <div class="info-extra">
                            Listo para nuevos jugadores
                        </div>

                    <?php endif; ?>

                    <?php if ($tieneHuecosLibres && !($ocupado && $jugadoresOcupados === 0)): ?>
                        <button
                            class="ocupar btn-evento btn-modulo"
                            type="button"
                            data-modulo="<?= $idMod ?>"
                            data-capacidad="<?= $puestosLibres ?>">
                            <?= $jugadoresOcupados > 0 ? "OCUPAR MÁS ({$puestosLibres} LIBRES)" : "OCUPAR MÓDULO ({$puestosLibres} LIBRES)" ?>
                        </button>
                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

        </section>

        <section class="estado-sala" id="estado_sala">

            <div class="titulo">
                Estado de la sala
            </div>

            <div class="barra">

                <div
                    class="barra-relleno"
                    style="width: <?= $porcentaje ?>%">
                </div>

            </div>

            <div class="porcentaje">
                <?= $porcentaje ?>% de ocupación
            </div>

        </section>

    </main>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../js/sala_control_efectos.js"></script>
    <script src="../js/ocupar.js"></script>
    <script src="../js/liberar.js"></script>

    <?php if ($mensaje !== ''): ?>
    <script>
        // Resultado de la última operación (ocupar), mostrado una sola vez
        Swal.fire({
            icon: <?= json_encode($tipo_mensaje === 'exito' ? 'success' : 'error') ?>,
            title: <?= json_encode($mensaje) ?>,
            toast: true,
            position: "top-end",
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
    </script>
    <?php endif; ?>

</body>
</html>