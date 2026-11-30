@props(['user' => null, 'fallback' => 'Usuario no disponible'])
@if($user && isset($user['_id']))
    <a href="{{ route('users.show', (string) $user['_id']) }}">{{ \App\Overleaf\Catalog::userName($user) }}</a>
    @if(!empty($user['email']) && \App\Overleaf\Catalog::userName($user) !== $user['email'])
        <small>{{ $user['email'] }}</small>
    @endif
@else
    <span class="muted">{{ $fallback }}</span>
@endif
