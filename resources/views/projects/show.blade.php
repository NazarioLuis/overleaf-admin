<x-layout title="Ficha del proyecto">
    <a href="{{ route('projects') }}">← Volver a proyectos</a>
    <div class="page-heading">
        <div><p class="eyebrow">FICHA DEL PROYECTO</p><h1>{{ $project['name'] ?? 'Sin nombre' }}</h1><p class="muted">ID: {{ $project['_id'] }}</p></div>
        <div class="actions">
            @if(config('overleaf.base_url'))<a class="button secondary" href="{{ rtrim(config('overleaf.base_url'), '/') }}/project/{{ $project['_id'] }}" target="_blank" rel="noopener noreferrer">Abrir en Overleaf ↗</a>@endif
            @if(app(\App\Overleaf\ProjectDeletion::class)->enabled())<a class="button secondary" href="{{ route('projects.delete', (string) $project['_id']) }}">Eliminar proyecto</a>@endif
        </div>
    </div>
    <div class="stats-grid three">
        <article class="stat-card"><span>Última modificación</span><b>{{ \App\Overleaf\Catalog::date($project['lastUpdated'] ?? null) }}</b></article>
        <article class="stat-card"><span>Última apertura</span><b>{{ \App\Overleaf\Catalog::date($project['lastOpened'] ?? null) }}</b></article>
        <article class="stat-card"><span>Colaboradores únicos</span><strong>{{ $members->total() }}</strong></article>
    </div>
    <section class="panel"><div class="panel-heading"><h2>Información general</h2></div><div class="table-scroll"><table><tbody>
        <tr><th>Propietario</th><td><x-user-identity :user="$owner" fallback="Propietario no disponible" /></td></tr>
        <tr><th>Descripción</th><td>{{ $project['description'] ?? 'Sin descripción registrada' }}</td></tr>
        <tr><th>Papelera</th><td><x-project-trash :project="$project" /></td></tr>
        <tr><th>Compilador</th><td>{{ $project['compiler'] ?? 'No disponible' }}</td></tr>
        <tr><th>Idioma de corrección</th><td>{{ $project['spellCheckLanguage'] ?? 'No disponible' }}</td></tr>
        <tr><th>Solo lectura</th><td>{{ array_key_exists('readOnly', $project) ? ($project['readOnly'] ? 'Sí' : 'No') : 'No disponible' }}</td></tr>
        <tr><th>Última modificación por</th><td><x-user-identity :user="$people[(string) ($project['lastUpdatedBy'] ?? '')] ?? null" /></td></tr>
    </tbody></table></div></section>
    <section class="panel"><div class="panel-heading"><h2>Colaboradores y permisos</h2><span class="muted">{{ $members->total() }} colaboradores</span></div>
        <div class="table-scroll"><table><thead><tr><th>Usuario</th><th>Permisos observados</th></tr></thead><tbody>
            @forelse($members as $member)<tr><td><x-user-identity :user="$member['user']" /></td><td>{{ $member['permissions'] }}</td></tr>
            @empty<tr><td colspan="2">Sin colaboradores registrados</td></tr>@endforelse
        </tbody></table></div><div class="pagination">{{ $members->links() }}</div>
    </section>
    <section class="panel"><div class="panel-heading"><h2>Invitaciones vigentes</h2><span class="muted">{{ $invitations->total() }} invitaciones</span></div>
        <div class="table-scroll"><table><thead><tr><th>Destinatario</th><th>Permiso</th><th>Enviada por</th><th>Creación</th><th>Expira</th></tr></thead><tbody>
            @forelse($invitations as $invite)<tr><td>{{ $invite['email'] ?? '' }}</td><td>{{ $invite['privileges'] ?? 'No disponible' }}</td><td><x-user-identity :user="$people[(string) ($invite['sendingUserId'] ?? '')] ?? null" /></td><td>{{ \App\Overleaf\Catalog::date($invite['createdAt'] ?? null) }}</td><td>{{ \App\Overleaf\Catalog::date($invite['expires'] ?? null) }}</td></tr>
            @empty<tr><td colspan="5">Sin invitaciones vigentes</td></tr>@endforelse
        </tbody></table></div><div class="pagination">{{ $invitations->links() }}</div>
    </section>
    <section class="panel"><div class="panel-heading"><h2>Auditoría del proyecto</h2><span class="muted">{{ $audit->total() }} registros disponibles</span></div>
        <div class="table-scroll"><table><thead><tr><th>Fecha</th><th>Operación</th><th>Iniciador</th><th>Colaborador afectado</th><th>IP</th></tr></thead><tbody>
            @forelse($audit as $entry)<tr><td>{{ \App\Overleaf\Catalog::date($entry['timestamp'] ?? null) }}</td><td>{{ $entry['operation'] ?? '' }}</td><td><x-user-identity :user="$people[(string) ($entry['initiatorId'] ?? '')] ?? null" /></td><td>{{ $entry['info']['collaboratorEmail'] ?? '—' }}</td><td>{{ $entry['ipAddress'] ?? '' }}</td></tr>
            @empty<tr><td colspan="5">Sin eventos registrados</td></tr>@endforelse
        </tbody></table></div><div class="pagination">{{ $audit->links() }}</div>
    </section>
    <p class="data-note">La auditoría de Overleaf tiene retención limitada; los eventos disponibles no constituyen necesariamente un historial completo. Los permisos reflejan las pertenencias registradas.</p>
</x-layout>
