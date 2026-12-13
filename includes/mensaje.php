<?php
// MENSAJE DE LA ÚLTIMA OPERACIÓN
// Los controladores dejan el mensaje en la sesión; aquí se enseña una vez con SweetAlert y se borra.
// Se incluye DESPUÉS del <script> de SweetAlert.
$mensaje = $_SESSION['mensaje'] ?? '';
$tipo_mensaje = $_SESSION['tipo_mensaje'] ?? '';
unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']);
?>
<?php if ($mensaje !== ''): ?>
<script>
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
