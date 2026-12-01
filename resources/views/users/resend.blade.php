<x-layout title="Reenviar activación">
    <a href="{{ route('users.activations') }}">← Volver a activaciones</a>
    <div class="page-heading"><div><p class="eyebrow">INVITACIONES</p><h1>Reenviar enlace de activación</h1></div></div>
    <section class="panel filters"><h2>{{ \App\Overleaf\Catalog::userName($user) }}</h2><p>{{ $user['email'] }}</p>
        <p>Se enviará un enlace nuevo para establecer una contraseña. Generarlo no modifica la contraseña actual ni recrea la cuenta. No se invalidan los enlaces anteriores mediante este reenvío.</p>
        @if($errors->any())<p class="notice error" role="alert">{{ $errors->first() }}</p>@endif
        <form method="POST" action="{{ route('users.activation.resend', (string) $user['_id']) }}">
            @csrf
            <label for="resend-email">Confirma el correo del usuario</label><input id="resend-email" name="email" type="email" value="{{ old('email') }}" maxlength="254" required autocomplete="off">
            <label for="resend-days" style="margin-top:16px">Vigencia del enlace nuevo</label><select id="resend-days" name="days">@foreach([7, 14, 30] as $days)<option value="{{ $days }}" @selected((int) old('days', 7) === $days)>{{ $days }} días</option>@endforeach</select>
            <div class="actions" style="margin-top:22px"><button class="button">Reenviar enlace</button><a class="button secondary" href="{{ route('users.activations') }}">Cancelar</a></div>
        </form>
    </section>
</x-layout>
