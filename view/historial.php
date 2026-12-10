<?php
session_start();
include_once "../includes/conexion.php";

$nombre_usuario = $_SESSION['user'] ?? '';

$filtroTipo    = (isset($_GET['tipo']) && $_GET['tipo'] !== '') ? (int) $_GET['tipo'] : 0;
$filtroSala    = (isset($_GET['sala']) && $_GET['sala'] !== '') ? (int) $_GET['sala'] : 0;
$filtroModulo  = (isset($_GET['modulo']) && $_GET['modulo'] !== '') ? (int) $_GET['modulo'] : 0;
$filtrousuario = (isset($_GET['usuario']) && $_GET['usuario'] !== '') ? (int) $_GET['usuario'] : 0;

$filtro = [];
if ($filtroTipo > 0)    { $filtro[] = "ts.ID_Tipo_Sala = " . $filtroTipo; }
if ($filtroSala > 0)    { $filtro[] = "s.ID_Sala = " . $filtroSala; }
if ($filtroModulo > 0)  { $filtro[] = "m.ID_Modulo = " . $filtroModulo; }
if ($filtrousuario > 0) { $filtro[] = "o.ID_Gamemaster = " . $filtrousuario; }

try {
    $sql = "SELECT
                o.*,
                COALESCE(u.Username, o.Username_Gamemaster) AS Username,
                COALESCE(m.Nombre_Modulo, o.Nombre_Modulo) AS Nombre_Modulo,
                s.Nombre_Sala,
                ts.Tipo,
                mc.Capacitat
            FROM tbl_ocupacion o
            LEFT JOIN tbl_usuario u ON u.ID_Usuario = o.ID_Gamemaster
            LEFT JOIN tbl_modulo m ON m.ID_Modulo = o.ID_Modulo
            LEFT JOIN tbl_sala s ON s.ID_Sala = m.ID_Sala
            LEFT JOIN tbl_tipo_sala ts ON ts.ID_Tipo_Sala = s.ID_Tipo_Sala
            LEFT JOIN tbl_modulo_capacitat mc ON mc.ID_Capacitat = m.ID_Capacitat";

    if (!empty($filtro)) {
        $sql .= " WHERE " . implode(" AND ", $filtro);
    }

    $sql .= " ORDER BY o.Fecha_Ini DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $log = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Filtros
    $sql2 = "SELECT ID_Usuario, Username FROM tbl_usuario ORDER BY Username";
    $smtp2 = $pdo->prepare($sql2);
    $smtp2->execute();
    $user = $smtp2->fetchAll(PDO::FETCH_ASSOC);

    $sql5 = "SELECT ID_Tipo_Sala, Tipo FROM tbl_tipo_sala ORDER BY Tipo";
    $smtp5 = $pdo->prepare($sql5);
    $smtp5->execute();
    $tipo = $smtp5->fetchAll(PDO::FETCH_ASSOC);

    // Salas filtradas por tipo si se ha seleccionado un tipo
    $sql4 = "SELECT s.ID_Sala, s.Nombre_Sala
             FROM tbl_sala s
             INNER JOIN tbl_tipo_sala ts ON ts.ID_Tipo_Sala = s.ID_Tipo_Sala";
    if ($filtroTipo > 0) {
        $sql4 .= " WHERE s.ID_Tipo_Sala = " . $filtroTipo;
    }
    $sql4 .= " ORDER BY s.Nombre_Sala";
    $smtp4 = $pdo->prepare($sql4);
    $smtp4->execute();
    $sala = $smtp4->fetchAll(PDO::FETCH_ASSOC);

    // Módulos filtrados por sala y/o tipo si se han seleccionado
    $sql3 = "SELECT m.ID_Modulo, m.Nombre_Modulo
             FROM tbl_modulo m
             INNER JOIN tbl_sala s ON s.ID_Sala = m.ID_Sala
             INNER JOIN tbl_tipo_sala ts ON ts.ID_Tipo_Sala = s.ID_Tipo_Sala";
    $condMod = [];
    if ($filtroTipo > 0) { $condMod[] = "s.ID_Tipo_Sala = " . $filtroTipo; }
    if ($filtroSala > 0) { $condMod[] = "m.ID_Sala = " . $filtroSala; }
    if (!empty($condMod)) {
        $sql3 .= " WHERE " . implode(" AND ", $condMod);
    }
    $sql3 .= " ORDER BY m.Nombre_Modulo";
    $smtp3 = $pdo->prepare($sql3);
    $smtp3->execute();
    $modulo = $smtp3->fetchAll(PDO::FETCH_ASSOC);

    // Grafico
    $sql6 = "SELECT o.ID_Ocupacion, ts.Tipo FROM tbl_ocupacion o
            INNER JOIN tbl_modulo m ON o.ID_Modulo = m.ID_Modulo
            INNER JOIN tbl_sala s ON m.ID_Sala = s.ID_Sala
            INNER JOIN tbl_tipo_sala ts ON s.ID_Tipo_Sala = ts.ID_Tipo_Sala
            WHERE ts.Tipo = 'PC'
            ORDER BY o.ID_Ocupacion ASC";
    $smtp6 = $pdo->prepare($sql6);
    $smtp6->execute();
    $pc = $smtp6->fetchAll(PDO::FETCH_ASSOC);

    $sql7 = "SELECT o.ID_Ocupacion, ts.Tipo FROM tbl_ocupacion o
            INNER JOIN tbl_modulo m ON o.ID_Modulo = m.ID_Modulo
            INNER JOIN tbl_sala s ON m.ID_Sala = s.ID_Sala
            INNER JOIN tbl_tipo_sala ts ON s.ID_Tipo_Sala = ts.ID_Tipo_Sala
            WHERE ts.Tipo = 'SIM'
            ORDER BY o.ID_Ocupacion ASC";
    $smtp7 = $pdo->prepare($sql7);
    $smtp7->execute();
    $sim = $smtp7->fetchAll(PDO::FETCH_ASSOC);

    $sql8 = "SELECT o.ID_Ocupacion, ts.Tipo FROM tbl_ocupacion o
            INNER JOIN tbl_modulo m ON o.ID_Modulo = m.ID_Modulo
            INNER JOIN tbl_sala s ON m.ID_Sala = s.ID_Sala
            INNER JOIN tbl_tipo_sala ts ON s.ID_Tipo_Sala = ts.ID_Tipo_Sala
            WHERE ts.Tipo = 'VIP'
            ORDER BY o.ID_Ocupacion ASC";
    $smtp8 = $pdo->prepare($sql8);
    $smtp8->execute();
    $vip = $smtp8->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Error en detalles_sala: ' . $e->getMessage());
    die('No se han podido cargar los datos de la sala.');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de ocupaciones | Gaming Center</title>
    <link rel="stylesheet" href="../css/css_control_style.css">
    <link rel="stylesheet" href="../css/historial.css">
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

            <a href="../view/historial.php" class="activo">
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
    <main>
        <h1>Historial de ocupaciones</h1>
        <p class="subtitulo">Analiza el uso de cada sala y módulo para tomar decisiones de gerencia.</p>
            <section class="grafico-panel" aria-labelledby="titulo-grafico">
                <div>
                    <canvas id="myChart"></canvas>
                </div>
            </section>

            <form class="filtros" method="get" action="historial.php">
                <div class="campo">
                    <label for="filtro-tipo">Tipos</label>
                    <select id="filtro-tipo" name="tipo" onchange="this.form.submit()">
                        <option value="">Todos los Tipos</option>
                        <?php foreach ($tipo as $t): ?>
                            <option value="<?= $t['ID_Tipo_Sala'] ?>" <?= ($filtroTipo === (int) $t['ID_Tipo_Sala']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($t['Tipo']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="filtro-sala">Sala</label>
                    <select id="filtro-sala" name="sala" onchange="this.form.submit()">
                        <option value="">Todas las salas</option>
                        <?php foreach ($sala as $s): ?>
                            <option value="<?= $s['ID_Sala'] ?>" <?= ($filtroSala === (int) $s['ID_Sala']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s['Nombre_Sala']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="filtro-modulo">Módulo</label>
                    <select id="filtro-modulo" name="modulo" onchange="this.form.submit()">
                        <option value="">Todos los módulos</option>
                        <?php foreach ($modulo as $m): ?>
                            <option value="<?= $m['ID_Modulo'] ?>" <?= ($filtroModulo === (int) $m['ID_Modulo']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($m['Nombre_Modulo']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="filtro-usuario">usuario</label>
                    <select id="filtro-usuario" name="usuario" onchange="this.form.submit()">
                        <option value="">Todos los usuarios</option>
                        <?php foreach ($user as $usuario): ?>
                            <option value="<?= $usuario['ID_Usuario'] ?>" <?= ($filtrousuario === (int) $usuario['ID_Usuario']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($usuario['Username']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="boton boton-buscar" type="submit">BUSCAR</button>
                <a class="boton boton-limpiar" href="historial.php">LIMPIAR FILTROS</a>
            </form>
            <br>
            <div class="tabla-contenedor">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Sala</th>
                            <th scope="col">Módulo</th>
                            <th scope="col">Tipo Sala</th>
                            <th scope="col">Jugadores</th>
                            <th scope="col">Capacidad</th>
                            <th scope="col">usuario</th>
                            <th scope="col">Entrada</th>
                            <th scope="col">Salida</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$log): ?>
                            <tr>
                                <td class="sin-resultados" colspan="8">No hay ocupaciones para los filtros seleccionados.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($log as $ocupacion): ?>
                                <tr>
                                    <td class="sala-celda"><?= htmlspecialchars((string) $ocupacion['Nombre_Sala']) ?></td>
                                    <td><?= htmlspecialchars((string) $ocupacion['Nombre_Modulo']) ?></td>
                                    <td><?= htmlspecialchars((string) $ocupacion['Tipo']) ?></td>
                                    <td><?= (int) $ocupacion['Cantidad_Personas'] ?></td>
                                    <td><?= (int) $ocupacion['Capacitat'] ?></td>
                                    <td class="usuario"><?= htmlspecialchars((string) $ocupacion['Username']) ?></td>
                                    <td><?= date('d/m/Y · H:i', strtotime($ocupacion['Fecha_Ini'])) ?></td>
                                    <td>
                                        <?php if ($ocupacion['Fecha_Fin'] === null): ?>
                                            <span class="en-curso">En curso</span>
                                        <?php else: ?>
                                            <?= date('d/m/Y · H:i', strtotime($ocupacion['Fecha_Fin'])) ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  const ctx = document.getElementById('myChart');

  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: ['PC', 'SIM', 'VIP'],
      datasets: [{
        label: 'Cantidad de Ocupaciones',
        data: [<?= count($pc) ?>, <?= count($sim) ?>, <?= count($vip) ?>],
        borderWidth: 1
      }]
    },
    options: {
      scales: {
        y: {
          beginAtZero: true
        }
      }
    }
  });
</script>
</body>
</html>