<x-layout title="Ficha de usuario">
    @if(session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
    @if(app(\App\Overleaf\UserAdministration::class)->enabled() && (string) $user['_id'] !== auth()->id())
        <div class="actions" style="margin-bottom:18px">
            <a class="button {{ !empty($user['suspended']) ? 'success' : 'warning' }}" href="{{ route('users.admin.confirm', ['id' => (string) $user['_id'], 'action' => !empty($user['suspended']) ? 'resume' : 'suspend']) }}">{{ !empty($user['suspended']) ? 'Reactivar usuario' : 'Deshabilitar usuario' }}</a>
            <a class="button danger" href="{{ route('users.admin.confirm', ['id' => (string) $user['_id'], 'action' => 'delete']) }}">Eliminar usuario</a>
        </div>
    @endif
    <p><a href="{{ route('projects', ['user' => (string) $user['_id'], 'membership' => 'owner']) }}">Ver proyectos de este usuario →</a></p>
    <p>Estado: <x-user-state :user="$user" /></p>
    <a href="{{ route('users') }}">← Volver a usuarios</a><div class="page-heading"><div><p class="eyebrow">FICHA DE USUARIO</p><h1>{{ trim(($user['first_name'] ?? '').' '.($user['last_name'] ?? '')) ?: 'Sin nombre' }}</h1><p class="muted">{{ $user['email'] ?? '' }}</p></div><span class="pill">{{ !empty($user['isAdmin']) ? 'Administrador' : 'Usuario' }}</span></div>
    <div class="stats-grid three"><article class="stat-card"><span>Fecha de registro</span><b>{{ \App\Overleaf\Catalog::date($user['signUpDate'] ?? null) }}</b></article><article class="stat-card"><span>Último acceso</span><b>{{ \App\Overleaf\Catalog::date($user['lastLoggedIn'] ?? null) }}</b></article><article class="stat-card"><span>Última actividad</span><b>{{ \App\Overleaf\Catalog::date($user['lastActive'] ?? null) }}</b></article></div>
    <section class="panel">
        <div class="panel-heading"><h2>Proyectos propios y compartidos</h2><span>{{ $projects->total() }} proyectos</span></div>
        <div class="table-scroll"><table>
            <thead><tr><th>Proyecto</th><th>Permiso observado</th><th>Papelera</th><th>Modificación</th></tr></thead>
            <tbody>
                @forelse($projects as $project)
                    <tr><td><a href="{{ route('projects.show', (string) $project['_id']) }}">{{ $project['name'] ?? 'Sin nombre' }}</a></td><td>{{ \App\Overleaf\Catalog::permissions($project, (string) $user['_id']) }}</td><td><x-project-trash :project="$project" :user-id="$user['_id']" /></td><td>{{ \App\Overleaf\Catalog::date($project['lastUpdated'] ?? null) }}</td></tr>
                @empty
                    <tr><td colspan="4">Sin proyectos asociados</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="pagination">{{ $projects->links() }}</div>
    </section>
    <section class="panel"><div class="panel-heading"><h2>Invitaciones vigentes</h2><span class="muted">Enviadas y recibidas · hasta 100 registros</span></div><div class="table-scroll"><table><thead><tr><th>ID de proyecto</th><th>Dirección</th><th>Destinatario</th><th>Permiso</th><th>Expira</th></tr></thead><tbody>@forelse($invitations as $invite)<tr><td>{{ (string) $invite['projectId'] }}</td><td>{{ (string) ($invite['sendingUserId'] ?? '') === (string) $user['_id'] ? 'Enviada' : 'Recibida' }}</td><td>{{ $invite['email'] ?? '' }}</td><td>{{ $invite['privileges'] ?? 'No disponible' }}</td><td>{{ \App\Overleaf\Catalog::date($invite['expires'] ?? null) }}</td></tr>@empty<tr><td colspan="5">Sin invitaciones vigentes</td></tr>@endforelse</tbody></table></div></section>
    <section class="panel"><div class="panel-heading"><h2>Auditoría de Overleaf</h2><span class="muted">Últimos 100 registros disponibles</span></div><table><thead><tr><th>Fecha</th><th>Operación</th><th>Iniciador</th><th>IP</th></tr></thead><tbody>@forelse($audit as $entry)<tr><td>{{ \App\Overleaf\Catalog::date($entry['timestamp'] ?? null) }}</td><td>{{ $entry['operation'] ?? '' }}</td><td>{{ (string) ($entry['initiatorId'] ?? '') }}</td><td>{{ $entry['ipAddress'] ?? '' }}</td></tr>@empty<tr><td colspan="4">Sin registros</td></tr>@endforelse</tbody></table></section>
</x-layout>
