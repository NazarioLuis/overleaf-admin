<x-layout title="Activación de cuentas">
    <a href="{{ route('users') }}">← Volver a usuarios</a>
    <div class="page-heading"><div><p class="eyebrow">INVITACIONES</p><h1>Activación de cuentas</h1><p class="muted">{{ $users->total() }} usuarios coincidentes.</p></div></div>
    @if(session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
    <p class="data-note">La cuenta figura como «Activado» cuando Overleaf registra al menos un inicio de sesión o una fecha de último acceso. Enviar otro enlace no cambia ese estado. Sin evidencia de acceso se muestra «Sin activación confirmada», que no prueba que la cuenta nunca se haya activado.</p>
    <p class="data-note">El último enlace de contraseña/activación se muestra por separado. Ambos usan el mismo tipo de token: no siempre es posible distinguir una invitación de un restablecimiento de contraseña. «Usado o invalidado» no garantiza que se haya completado la activación. Los datos purgados o ausentes se muestran sin información.</p>
    <section class="panel filters"><form method="GET" action="{{ route('users.activations') }}">
        <div class="filter-grid"><div class="search-field"><label for="activation-search">Nombre o correo</label><input id="activation-search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="120"></div>
        <div><label for="activation-state">Último enlace</label><select id="activation-state" name="activation"><option value="">Todos</option><option value="unused" @selected(($filters['activation'] ?? '') === 'unused')>Todos sin uso registrado</option>@foreach(\App\Overleaf\ActivationCatalog::LABELS as $state => $label)<option value="{{ $state }}" @selected(($filters['activation'] ?? '') === $state)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="activation-account">Estado de activación</label><select id="activation-account" name="account"><option value="">Todos</option><option value="activated" @selected(($filters['account'] ?? '') === 'activated')>Activados</option><option value="unconfirmed" @selected(($filters['account'] ?? '') === 'unconfirmed')>Sin activación confirmada</option></select></div>
        <div class="actions" style="align-items:end"><button class="button">Filtrar</button><a class="button secondary" href="{{ route('users.activations') }}">Limpiar</a></div></div>
        @if($errors->any())<p class="notice error">{{ $errors->first() }}</p>@endif
    </form></section>
    <section class="panel"><div class="table-scroll"><table><thead><tr><th>Usuario</th><th>Estado de activación</th><th>Último enlace</th><th>Generado</th><th>Caduca</th><th>Consultas</th><th>Acceso a la cuenta</th><th>Acciones</th></tr></thead><tbody>
        @forelse($users as $user)
            <tr><td><x-user-identity :user="$user" /></td>
            <td><span class="pill {{ $user['_account_activated'] ? '' : 'neutral' }}">{{ $user['_account_activated'] ? 'Activado' : 'Sin activación confirmada' }}</span>@if(!empty($user['suspended']))<small>Cuenta suspendida</small>@endif</td>
            <td><span class="pill {{ in_array($user['_activation_state'], ['expired', 'blocked']) ? 'warning' : 'neutral' }}">{{ \App\Overleaf\ActivationCatalog::LABELS[$user['_activation_state']] }}</span></td>
            <td>{{ \App\Overleaf\Catalog::date($user['_activation']['createdAt'] ?? null) }}</td><td>{{ \App\Overleaf\Catalog::date($user['_activation']['expiresAt'] ?? null) }}</td>
            <td>{{ $user['_activation']['peekCount'] ?? 'No disponible' }}</td>
            <td>@if(($user['loginCount'] ?? 0) > 0 || ($user['lastLoggedIn'] ?? null) instanceof \MongoDB\BSON\UTCDateTime)Con acceso registrado<br>{{ \App\Overleaf\Catalog::date($user['lastLoggedIn'] ?? null) }}@elseif(array_key_exists('loginCount', $user) && $user['loginCount'] === 0)Sin inicios de sesión registrados @else Sin información de acceso @endif</td>
            <td>@if(app(\App\Overleaf\UserAdministration::class)->enabled() && empty($user['suspended']) && empty($user['holdingAccount']))<a class="button secondary" href="{{ route('users.activation.confirm', (string) $user['_id']) }}">Reenviar enlace</a>@endif</td></tr>
        @empty<tr><td colspan="8">Sin usuarios coincidentes</td></tr>@endforelse
    </tbody></table></div><div class="pagination">{{ $users->links() }}</div></section>
    <p class="data-note">Reenviar genera un enlace nuevo. Puedes elegir una vigencia de 7, 14 o 30 días; ampliar la vigencia no evita el límite de consultas de Overleaf.</p>
</x-layout>
