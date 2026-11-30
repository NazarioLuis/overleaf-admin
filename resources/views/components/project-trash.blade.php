@props(['project', 'userId' => null])
@php($trash = \App\Overleaf\Catalog::trashInfo($project, $userId !== null ? (string) $userId : null))
@if(!$trash['known'])
    <span class="muted">No disponible</span>
@else
    @if($userId !== null)
        <span class="pill {{ $trash['user'] ? 'warning' : 'neutral' }}">{{ $trash['user'] ? 'En papelera de este usuario' : 'Fuera de papelera de este usuario' }}</span>
    @else
        <span class="pill {{ $trash['owner'] ? 'warning' : 'neutral' }}">{{ $trash['owner'] === null ? 'Propietario no disponible' : ($trash['owner'] ? 'En papelera del propietario' : 'Fuera de papelera del propietario') }}</span>
    @endif
    @if($trash['count'] > 0)
        <small>En papelera de {{ $trash['count'] }} {{ $trash['count'] === 1 ? 'usuario' : 'usuarios' }}</small>
    @endif
@endif
