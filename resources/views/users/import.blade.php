<x-layout title="Invitar desde Excel">
    <a href="{{ route('users.invite') }}">← Volver a invitaciones</a>
    <div class="page-heading"><div><p class="eyebrow">REGISTRO DE CUENTAS</p><h1>Invitar desde Excel</h1></div></div>
    <section class="panel filters">
        <p>Sube una planilla .xlsx o .xls con una columna <strong>Correo</strong> o <strong>Email</strong> en la primera fila. Solo se lee la primera hoja. Las demás columnas se ignoran.</p>
        <p class="data-note">Máximo 5 MB, 1.000 filas de datos y 50 columnas. No se evalúan fórmulas. Las celdas de correo vacías se omiten. El archivo no se conserva.</p>
        @if($errors->any())<p class="notice error" role="alert">{{ $errors->first() }}</p>@endif
        <form method="POST" action="{{ route('users.import.preview') }}" enctype="multipart/form-data">
            @csrf
            <label for="invitation-file">Planilla de usuarios</label>
            <input id="invitation-file" type="file" name="file" accept=".xlsx,.xls" required>
            <div class="actions" style="margin-top:22px"><button class="button">Analizar planilla</button></div>
        </form>
    </section>
    @isset($rows)
        @php
            $labels = ['pending' => 'Nuevo: disponible para invitar', 'existing' => 'Ya tiene cuenta', 'duplicate' => 'Duplicado en la planilla', 'invalid' => 'Correo inválido', 'processing' => 'En proceso / sin confirmar', 'sent' => 'Invitación enviada', 'failed' => 'Envío sin confirmar'];
            $counts = array_count_values(array_column($rows, 'state'));
        @endphp
        <section class="panel filters" data-invitation-import>
            <div class="panel-heading"><h2>Vista previa</h2><span>{{ count($rows) }} correos leídos</span></div>
            <p>Solo se pueden seleccionar correos nuevos. Se comprueba otra vez su existencia antes de invitar, incluyendo correos secundarios y cuentas deshabilitadas o de espera.</p>
            <p class="data-note">La vista previa caduca tras dos horas sin actividad. Mantén esta página abierta durante el envío. Puedes detenerte después de la invitación en curso. Un fallo detiene el lote para que revises el resultado; no se reintenta automáticamente.</p>
            <p data-import-summary>@foreach($counts as $state => $count)<span class="pill">{{ $labels[$state] }}: {{ $count }}</span> @endforeach</p>
            <div class="actions import-actions">
                <label><input type="checkbox" data-only-new checked> Mostrar solo nuevos</label>
                <button type="button" class="button secondary" data-select-all>Seleccionar nuevos</button>
                <button type="button" class="button secondary" data-select-none>Quitar selección</button>
                <button type="button" class="button" data-send-selected @disabled(empty($counts['pending']))>Enviar invitaciones seleccionadas</button>
                <button type="button" class="button secondary" data-stop disabled>Detener después de la actual</button>
            </div>
            <p data-import-progress role="status" aria-live="polite">Revisa la selección antes de enviar.</p>
            <noscript><p class="notice error">Activa JavaScript para seleccionar y enviar las invitaciones.</p></noscript>
            <div class="table-scroll"><table><thead><tr><th>Invitar</th><th>Fila Excel</th><th>Correo</th><th>Estado</th><th>Resultado</th></tr></thead><tbody>
                @foreach($rows as $index => $row)
                    <tr data-import-row data-state="{{ $row['state'] }}">
                        <td>@if($row['state'] === 'pending')<input type="checkbox" data-invite-choice data-send-url="{{ route('users.import.send', ['batch' => $batch, 'index' => $index]) }}" aria-label="Invitar a {{ $row['email'] }}" checked>@else — @endif</td>
                        <td>{{ $row['row'] }}</td><td>{{ $row['email'] }}</td><td data-row-state>{{ $labels[$row['state']] }}</td><td data-row-message>{{ $row['message'] }}</td>
                    </tr>
                @endforeach
            </tbody></table></div>
            <p><a href="{{ route('users.import.show', $batch) }}">Actualizar resultados guardados</a></p>
        </section>
    @endisset
</x-layout>
