<x-layout title="Proyectos">
    <div class="page-heading"><div><p class="eyebrow">CATÁLOGO</p><h1>Proyectos de Overleaf</h1><p class="muted">{{ $projects->total() }} documentos en la colección actual.</p></div></div>
    @if(session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
    @if(config('overleaf.read_only'))<p class="data-note">La eliminación está deshabilitada por el modo de solo lectura.</p>@endif
    <section class="panel filters">
        <form method="GET" action="{{ route('projects') }}">
            <div class="filter-grid">
                <div class="search-field"><label for="project-user">Usuario</label><input id="project-user" name="user" value="{{ $filters['user'] ?? '' }}" maxlength="120" placeholder="Nombre, apellido, correo o ID del usuario"></div>
                <div><label for="membership">Relación con el usuario</label><select id="membership" name="membership"><option value="owner" @selected(($filters['membership'] ?? 'owner') === 'owner')>Propietario</option><option value="shared" @selected(($filters['membership'] ?? '') === 'shared')>Colaborador</option><option value="all" @selected(($filters['membership'] ?? '') === 'all')>Propietario o colaborador</option></select></div>
                <div class="actions" style="align-items:end"><button class="button">Filtrar</button><a class="button secondary" href="{{ route('projects') }}">Limpiar</a></div>
            </div>
        </form>
        @if($errors->any())<p class="notice error" role="alert">{{ $errors->first() }}</p>@endif
    </section>
    <section class="panel"><div class="table-scroll"><table>
        <thead><tr><th>Proyecto</th><th>ID del propietario</th><th>Papelera</th><th>Modificación</th><th>Última apertura</th><th>Acciones</th></tr></thead>
        <tbody>@forelse($projects as $project)<tr>
            <td><strong>{{ $project['name'] ?? 'Sin nombre' }}</strong><small>{{ $project['_id'] }}</small></td>
            <td>@if(isset($project['owner_ref']))<a href="{{ route('users.show', (string) $project['owner_ref']) }}">{{ (string) $project['owner_ref'] }}</a>@else No disponible @endif</td>
            <td><x-project-trash :project="$project" /></td>
            <td>{{ \App\Overleaf\Catalog::date($project['lastUpdated'] ?? null) }}</td>
            <td>{{ \App\Overleaf\Catalog::date($project['lastOpened'] ?? null) }}</td>
            <td>@if(app(\App\Overleaf\ProjectDeletion::class)->enabled())<a href="{{ route('projects.delete', (string) $project['_id']) }}">Eliminar</a>@else<span class="muted">Solo consulta</span>@endif</td>
        </tr>@empty<tr><td colspan="6">Sin proyectos</td></tr>@endforelse</tbody>
    </table></div><div class="pagination">{{ $projects->links() }}</div></section>
    <p class="data-note">La papelera es individual: un proyecto puede estar en la del propietario y seguir visible para colaboradores. Enviarlo a la papelera no equivale a eliminarlo para todos.</p>
</x-layout>
