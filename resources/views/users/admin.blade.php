<x-layout title="Administrar cuenta">
    <a href="{{ route('users.show', (string) $user['_id']) }}">← Volver a la ficha</a>
    <div class="page-heading"><div><p class="eyebrow">ADMINISTRACIÓN DE CUENTAS</p><h1>{{ ['delete' => 'Eliminar usuario', 'suspend' => 'Deshabilitar usuario', 'resume' => 'Reactivar usuario'][$action] }}</h1></div></div>
    <section class="panel filters">
        <h2>{{ trim(($user['first_name'] ?? '').' '.($user['last_name'] ?? '')) }}</h2><p>{{ $user['email'] }}</p>
        <p class="notice">
            @if($action === 'delete')
                La eliminación también afecta a todos los proyectos propios del usuario y al acceso de sus colaboradores. Los proyectos de otros propietarios no se eliminan. Revisa y respalda los proyectos antes de continuar.
            @elseif($action === 'suspend')
                Se bloquearán nuevos inicios de sesión y se revocarán sus sesiones web registradas. Sus proyectos se conservarán. Las conexiones de edición ya abiertas pueden necesitar reconectarse.
            @else
                Se permitirá de nuevo el acceso a la cuenta, conservando sus datos y proyectos.
            @endif
        </p>
        @if($errors->any())<p class="notice error" role="alert">{{ $errors->first() }}</p>@endif
        <form method="POST" action="{{ route('users.admin.execute', ['id' => (string) $user['_id'], 'action' => $action]) }}">
            @csrf <input type="hidden" name="confirmation" value="{{ $confirmation }}">
            <label for="target-email">Escribe el correo del usuario seleccionado: {{ $user['email'] }}</label>
            <input id="target-email" type="text" inputmode="email" name="email" value="{{ old('email') }}" required autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="254">
            <label for="admin-identity" style="margin-top:18px">Administrador que confirma la operación</label>
            <input id="admin-identity" type="text" name="admin_identity" value="{{ auth()->user()->email }}" autocomplete="username" readonly>
            <label for="admin-password" style="margin-top:18px">Tu contraseña de administrador</label><input id="admin-password" type="password" name="password" required autocomplete="current-password" maxlength="72">
            <div class="actions" style="margin-top:22px"><button class="button">{{ ['delete' => 'Eliminar cuenta y sus proyectos', 'suspend' => 'Deshabilitar cuenta', 'resume' => 'Reactivar cuenta'][$action] }}</button><a class="button secondary" href="{{ route('users.show', (string) $user['_id']) }}">Cancelar</a></div>
        </form>
    </section>
</x-layout>
