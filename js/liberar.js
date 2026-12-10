document.querySelectorAll('.liberar').forEach(btn => {

    btn.addEventListener('click', async () => {

        const modulo = btn.dataset.modulo;

        const response = await fetch(
            `../controladores/get_ocupaciones.php?id_modulo=${modulo}`
        );

        const grupos = await response.json();

        if (grupos.length === 0) {

            Swal.fire({
                icon: 'info',
                title: 'No hay grupos ocupando este módulo'
            });

            return;
        }

        const options = {};

        grupos.forEach(grupo => {

            options[grupo.ID_Ocupacion] =
                `${grupo.Nombre_Cliente} (${grupo.Cantidad_Personas} personas)`;

        });

        const result = await Swal.fire({
            title: 'Selecciona grupo',
            input: 'select',
            inputOptions: options,
            showCancelButton: true,
            confirmButtonText: 'Liberar'
        });

        if (!result.isConfirmed) return;

        window.location =
            `../controladores/liberar.php?id_ocupacion=${result.value}`;
    });

});