<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Administración' }} · Overleaf Manager</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">O<span>m</span></span><span>Overleaf <strong>Manager</strong></span></a>
        <p class="nav-caption">ADMINISTRACIÓN</p>
        <nav aria-label="Navegación principal">
            @foreach(['dashboard' => ['◫', 'Resumen'], 'users' => ['◎', 'Usuarios'], 'projects' => ['▤', 'Proyectos'], 'audit' => ['◷', 'Auditoría']] as $route => [$icon, $label])
                <a href="{{ route($route) }}" class="nav-link {{ request()->routeIs($route, $route.'.*') ? 'selected' : '' }}"><span aria-hidden="true">{{ $icon }}</span>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="sidebar-bottom"><span class="status-dot"></span> MongoDB · consulta<br><small>Overleaf CE {{ config('overleaf.version') ?: 'sin configurar' }}</small></div>
    </aside>
    <div class="workspace">
        <header class="topbar"><span>Consola de administración</span><div class="topbar-right"><span class="pill">{{ config('overleaf.read_only') ? 'Solo lectura' : 'Administración' }}</span><span>{{ auth()->user()?->name }}</span><form method="POST" action="{{ route('logout') }}">@csrf<button class="text-button">Salir ↗</button></form></div></header>
        <main id="main">{{ $slot }}</main>
        <footer>Overleaf Manager <span>Zona horaria: {{ config('app.timezone') }}</span></footer>
    </div>
</div>
@livewireScriptConfig
<script>
    window.livewireScriptConfig.uri = @js(url('/livewire/update'));
</script>
</body>
</html>
