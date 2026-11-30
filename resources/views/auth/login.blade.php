<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Acceso · Overleaf Manager</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="login-body"><main class="login-card">
    <span class="brand-mark">O<span>m</span></span><p class="eyebrow">OVERLEAF MANAGER</p>
    <h1>Tu espacio de administración</h1><p class="muted">Accede con tu cuenta administradora de Overleaf.</p>
    @unless($ready)<div class="notice" role="status">El acceso está cerrado hasta verificar la versión y la configuración de autenticación local de Overleaf.</div>@endunless
    @if($errors->any())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ url('/login') }}">@csrf
        <label for="email">Correo electrónico</label><input id="email" name="email" type="email" required maxlength="254" autocomplete="username" value="{{ old('email') }}" autofocus>
        <label for="password">Contraseña</label><input id="password" name="password" type="password" required maxlength="72" autocomplete="current-password">
        <button class="button full" @disabled(!$ready)>Iniciar sesión <span>→</span></button>
    </form><p class="login-note">Acceso exclusivo para administradores activos.<br>La sesión del Manager es independiente de Overleaf.</p>
</main></body></html>
