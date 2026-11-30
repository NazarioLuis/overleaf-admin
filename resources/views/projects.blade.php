<x-layout title="Proyectos">
    <div class="page-heading"><div><p class="eyebrow">CATÁLOGO</p><h1>Proyectos de Overleaf</h1><p class="muted">{{ $projects->total() }} documentos en la colección actual.</p></div></div>
    @if(session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
    @if(config('overleaf.read_only'))<p class="data-note">La eliminación está deshabilitada por el modo de solo lectura.</p>@endif
    <section class="panel filters">
        <form method="GET" action="{{ route('projects') }}">
            <div class="filter-grid">
                <div class="search-field">
                    <label for="project-user">Usuario</label>
                    <input id="project-user" name="user" value="{{ $userInput ?? ($filters['user'] ?? '') }}" maxlength="254" placeholder="Nombre, apellido, correo o ID del usuario" list="project-user-options" autocomplete="off" data-user-autocomplete="{{ route('users.suggestions') }}" aria-describedby="project-user-status">
                    <datalist id="project-user-options"></datalist>
                    <small id="project-user-status" class="muted" data-autocomplete-status role="status" aria-live="polite"></small>
                </div>
                <div><label for="membership">Relación con el usuario</label><select id="membership" name="membership"><option value="owner" @selected(($filters['membership'] ?? 'owner') === 'owner')>Propietario</option><option value="shared" @selected(($filters['membership'] ?? '') === 'shared')>Colaborador</option><option value="all" @selected(($filters['membership'] ?? '') === 'all')>Propietario o colaborador</option></select></div>
                <div class="actions" style="align-items:end"><button class="button">Filtrar</button><a class="button secondary" href="{{ route('projects') }}">Limpiar</a></div>
            </div>
        </form>
        @if($errors->any())<p class="notice error" role="alert">{{ $errors->first() }}</p>@endif
    </section>
    <section class="panel"><div class="table-scroll"><table>
        <thead><tr><th>Proyecto</th><th>Propietario</th><th>Papelera</th><th>Modificación</th><th>Última apertura</th><th>Acciones</th></tr></thead>
        <tbody>@forelse($projects as $project)<tr>
            <td><a href="{{ route('projects.show', (string) $project['_id']) }}"><strong>{{ $project['name'] ?? 'Sin nombre' }}</strong></a></td>
            <td><x-user-identity :user="$project['_owner'] ?? null" fallback="Propietario no disponible" /></td>
            <td><x-project-trash :project="$project" /></td>
            <td>{{ \App\Overleaf\Catalog::date($project['lastUpdated'] ?? null) }}</td>
            <td>{{ \App\Overleaf\Catalog::date($project['lastOpened'] ?? null) }}</td>
            <td><a href="{{ route('projects.show', (string) $project['_id']) }}">Ver detalles</a>@if(app(\App\Overleaf\ProjectDeletion::class)->enabled())<br><a class="button danger compact" href="{{ route('projects.delete', (string) $project['_id']) }}">Eliminar</a>@endif</td>
        </tr>@empty<tr><td colspan="6">Sin proyectos</td></tr>@endforelse</tbody>
    </table></div><div class="pagination">{{ $projects->links() }}</div></section>
    <p class="data-note">La papelera es individual: un proyecto puede estar en la del propietario y seguir visible para colaboradores. Enviarlo a la papelera no equivale a eliminarlo para todos.</p>
</x-layout>
