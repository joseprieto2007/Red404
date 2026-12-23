<x-admin-layout title="Roles y permisos">
    <p>Asigna a cada cuenta uno de los tres roles de Red404. Los permisos se aplican en el servidor y requieren una cuenta activa.</p>
    <div class="table-region" tabindex="0" role="region" aria-label="Permisos por rol">
        <table>
            <thead><tr><th scope="col">Permiso</th><th scope="col">Usuario</th><th scope="col">Moderador</th><th scope="col">Administrador</th></tr></thead>
            <tbody>
                <tr><th scope="row">Publicar, responder y comentar</th><td>Sí</td><td>Sí</td><td>Sí</td></tr>
                <tr><th scope="row">Gestionar contenido propio y elegir soluciones en sus preguntas</th><td>Sí</td><td>Sí</td><td>Sí</td></tr>
                <tr><th scope="row">Dar Me gusta, guardar y reportar</th><td>Sí</td><td>Sí</td><td>Sí</td></tr>
                <tr><th scope="row">Revisar reportes, moderar hilos y corregir clasificaciones</th><td>No</td><td>Sí</td><td>Sí</td></tr>
                <tr><th scope="row">Suspender temporalmente a usuarios</th><td>No</td><td>Solo usuarios regulares</td><td>Sí</td></tr>
                <tr><th scope="row">Asignar roles, cambiar acceso y gestionar catálogos</th><td>No</td><td>No</td><td>Sí</td></tr>
            </tbody>
        </table>
    </div>
    <p><a href="{{ route('admin.users') }}">Gestionar cuentas y asignaciones</a></p>
</x-admin-layout>
