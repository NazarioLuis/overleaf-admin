<x-layout title="Proyectos">
    <div class="page-heading"><div><p class="eyebrow">CATÁLOGO</p><h1>Proyectos de Overleaf</h1><p class="muted">{{ $projects->total() }} documentos en la colección actual.</p></div></div>
    @if(session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
    @if(config('overleaf.read_only'))<p class="data-note">La eliminación está deshabilitada por el modo de solo lectura.</p>@endif
    <section class="panel"><div class="table-scroll"><table>
        <thead><tr><th>Proyecto</th><th>ID del propietario</th><th>Modificación</th><th>Última apertura</th><th>Acciones</th></tr></thead>
        <tbody>@forelse($projects as $project)<tr>
            <td><strong>{{ $project['name'] ?? 'Sin nombre' }}</strong><small>{{ $project['_id'] }}</small></td>
            <td>{{ (string) ($project['owner_ref'] ?? '') }}</td>
            <td>{{ \App\Overleaf\Catalog::date($project['lastUpdated'] ?? null) }}</td>
            <td>{{ \App\Overleaf\Catalog::date($project['lastOpened'] ?? null) }}</td>
            <td>@if(app(\App\Overleaf\ProjectDeletion::class)->enabled())<a href="{{ route('projects.delete', (string) $project['_id']) }}">Eliminar</a>@else<span class="muted">Solo consulta</span>@endif</td>
        </tr>@empty<tr><td colspan="5">Sin proyectos</td></tr>@endforelse</tbody>
    </table></div><div class="pagination">{{ $projects->links() }}</div></section>
</x-layout>
