<x-layout title="Pendientes de activación">
    <a href="{{ route('users') }}">← Volver a usuarios</a>
    <div class="page-heading"><div><p class="eyebrow">INVITACIONES</p><h1>Pendientes de activación</h1><p class="muted">{{ $users->total() }} usuarios pendientes coincidentes.</p></div><a class="button secondary" href="{{ route('users', ['state' => 'regular']) }}">Ver usuarios activos</a></div>
    @if(session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
    <p class="data-note">Solo se muestran cuentas sin inicios de sesión registrados, excluyendo suspendidas y cuentas de espera. Quienes ya tienen acceso registrado se consultan en Usuarios. La falta de registros no prueba por sí sola que nunca se haya completado una activación.</p>
    <p class="data-note">Se muestra el estado del enlace disponible para reenviar cuando sea necesario. «Usado o invalidado» no garantiza una activación completada. Los datos purgados o ausentes se muestran sin información.</p>
    <section class="panel filters"><form method="GET" action="{{ route('users.activations') }}">
        <div class="filter-grid"><div class="search-field"><label for="activation-search">Nombre o correo</label><input id="activation-search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="120"></div>
        <div><label for="activation-state">Estado del enlace</label><select id="activation-state" name="activation"><option value="">Todos los pendientes</option><option value="unused" @selected(($filters['activation'] ?? '') === 'unused')>Sin uso registrado</option>@foreach(\App\Overleaf\ActivationCatalog::LABELS as $state => $label)<option value="{{ $state }}" @selected(($filters['activation'] ?? '') === $state)>{{ $label }}</option>@endforeach</select></div>
        <div class="actions" style="align-items:end"><button class="button">Filtrar</button><a class="button secondary" href="{{ route('users.activations') }}">Limpiar</a></div></div>
        @if($errors->any())<p class="notice error">{{ $errors->first() }}</p>@endif
    </form></section>
    <section class="panel"><div class="table-scroll"><table><thead><tr><th>Usuario</th><th>Estado del enlace</th><th>Generado</th><th>Caduca</th><th>Consultas</th><th>Acciones</th></tr></thead><tbody>
        @forelse($users as $user)
            <tr><td><x-user-identity :user="$user" /></td>
            <td><span class="pill {{ $user['_activation_state'] === 'blocked' ? 'danger' : ($user['_activation_state'] === 'expired' ? 'warning' : 'info') }}">{{ \App\Overleaf\ActivationCatalog::LABELS[$user['_activation_state']] }}</span></td>
            <td>{{ \App\Overleaf\Catalog::date($user['_activation']['createdAt'] ?? null) }}</td><td>{{ \App\Overleaf\Catalog::date($user['_activation']['expiresAt'] ?? null) }}</td>
            <td>{{ $user['_activation']['peekCount'] ?? 'No disponible' }}</td>
            <td>@if(app(\App\Overleaf\UserAdministration::class)->enabled() && empty($user['suspended']) && empty($user['holdingAccount']))<a class="button secondary" href="{{ route('users.activation.confirm', (string) $user['_id']) }}">Reenviar enlace</a>@endif</td></tr>
        @empty<tr><td colspan="6">Sin usuarios coincidentes</td></tr>@endforelse
    </tbody></table></div><div class="pagination">{{ $users->links() }}</div></section>
    <p class="data-note">Reenviar genera un enlace nuevo. Puedes elegir una vigencia de 7, 14 o 30 días; ampliar la vigencia no evita el límite de consultas de Overleaf.</p>
</x-layout>
