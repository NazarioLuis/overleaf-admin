<x-layout title="Eliminar proyecto">
    <a href="{{ route('projects') }}">← Volver a proyectos</a>
    <div class="page-heading"><div><p class="eyebrow">ADMINISTRACIÓN DE PROYECTOS</p><h1>Eliminar proyecto</h1><p class="muted">Esta acción afecta al propietario y a todos sus colaboradores.</p></div></div>
    <section class="panel filters">
        <h2>{{ $project['name'] ?? 'Sin nombre' }}</h2>
        <p>Propietario: {{ $owner['email'] ?? (string) ($project['owner_ref'] ?? 'No disponible') }}</p>
        <p>ID: <strong>{{ $project['_id'] }}</strong></p>
        <p class="notice">Se solicitará a Overleaf que elimine el proyecto mediante su procedimiento habitual. La conservación y posible recuperación de los datos dependen de la configuración de Overleaf.</p>
        @if($errors->any())<p class="notice error" role="alert">{{ $errors->first() }}</p>@endif
        <form method="POST" action="{{ route('projects.destroy', (string) $project['_id']) }}">
            @csrf @method('DELETE')
            <input type="hidden" name="confirmation" value="{{ $confirmation }}">
            <label for="project_id">Escribe el ID completo del proyecto para confirmar</label><input id="project_id" name="project_id" required minlength="24" maxlength="24" autocomplete="off">
            <label for="password" style="margin-top:18px">Tu contraseña de administrador de Overleaf</label><input id="password" name="password" type="password" required maxlength="72" autocomplete="current-password">
            <div class="actions" style="margin-top:22px"><button class="button">Eliminar proyecto</button><a class="button secondary" href="{{ route('projects') }}">Cancelar</a></div>
        </form>
    </section>
</x-layout>
