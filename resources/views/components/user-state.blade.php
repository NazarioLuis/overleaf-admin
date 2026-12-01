@props(['user'])
@php
    $state = \App\Overleaf\Catalog::userState($user);
@endphp
<span class="pill {{ \App\Overleaf\Catalog::STATE_COLORS[$state] }}">{{ \App\Overleaf\Catalog::STATE_LABELS[$state] }}</span>
