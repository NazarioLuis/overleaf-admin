<x-layout title="Invitar nuevo usuario">
    <a href="{{ route('users') }}">← Volver a usuarios</a>
    <div class="page-heading"><div><p class="eyebrow">REGISTRO DE CUENTAS</p><h1>Invitar nuevo usuario</h1></div></div>
    <section class="panel filters">
        <p><a class="button secondary" href="{{ route('users.import') }}">Importar desde Excel o Google Sheets</a></p>
        <p>Overleaf creará la cuenta y enviará un enlace para establecer su contraseña. El enlace caduca en siete días.</p>
        <p class="data-note">El correo saliente debe estar configurado en Overleaf. Si la cuenta ya existe, utiliza el registro nativo para reenviar su activación.</p>
        @if($errors->any())<p class="notice error" role="alert">{{ $errors->first() }}</p>@endif
        <form method="POST" action="{{ route('users.invite.store') }}">
            @csrf
            <label for="invite-email">Correo del nuevo usuario</label>
            <input id="invite-email" type="email" name="email" value="{{ old('email') }}" maxlength="254" required autocomplete="email" autocapitalize="none" spellcheck="false">
            <div class="actions" style="margin-top:22px"><button class="button">Enviar invitación</button><a class="button secondary" href="{{ route('users') }}">Cancelar</a></div>
        </form>
        <p><a href="{{ rtrim((string) config('overleaf.base_url'), '/') }}/admin/register" target="_blank" rel="noopener noreferrer">Abrir registro nativo de Overleaf ↗</a></p>
    </section>
</x-layout>
