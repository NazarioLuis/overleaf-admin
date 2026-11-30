export function setupInvitationImport(panel) {
    const rows = [...panel.querySelectorAll('[data-import-row]')];
    const choices = [...panel.querySelectorAll('[data-invite-choice]')];
    const onlyNew = panel.querySelector('[data-only-new]');
    const start = panel.querySelector('[data-send-selected]');
    const stop = panel.querySelector('[data-stop]');
    const progress = panel.querySelector('[data-import-progress]');
    const labels = {pending: 'Nuevo: disponible para invitar', existing: 'Ya tiene cuenta', sent: 'Invitación enviada', failed: 'Envío sin confirmar', processing: 'En proceso / sin confirmar', invalid: 'Correo inválido', duplicate: 'Duplicado en la planilla'};
    const summary = panel.querySelector('[data-import-summary]');
    const summarize = () => {
        const counts = {};
        rows.forEach(row => { counts[row.dataset.state] = (counts[row.dataset.state] || 0) + 1; });
        if (summary) summary.textContent = Object.entries(counts).map(([state, count]) => `${labels[state]}: ${count}`).join(' · ');
    };
    let running = false;
    let stopping = false;
    const filter = () => rows.forEach(row => { row.hidden = onlyNew.checked && row.dataset.state !== 'pending'; });
    onlyNew.addEventListener('change', filter);
    filter();
    panel.querySelector('[data-select-all]').addEventListener('click', () => { if (!running) choices.forEach(choice => { if (!choice.disabled) choice.checked = true; }); });
    panel.querySelector('[data-select-none]').addEventListener('click', () => { if (!running) choices.forEach(choice => { choice.checked = false; }); });
    stop.addEventListener('click', () => { stopping = true; stop.disabled = true; });
    start.addEventListener('click', async () => {
        if (running) return;
        const selected = choices.filter(choice => choice.checked && !choice.disabled);
        if (!selected.length) { progress.textContent = 'Selecciona al menos un correo nuevo.'; return; }
        running = true;
        stopping = false;
        start.disabled = true;
        stop.disabled = false;
        let completed = 0;
        let sent = 0;
        let interrupted = false;
        try {
            for (const choice of selected) {
                if (stopping) break;
                const row = choice.closest('[data-import-row]');
                progress.textContent = `Procesando ${completed + 1} de ${selected.length}. Enviadas: ${sent}.`;
                // Never automatically retry a request whose result may have been lost.
                choice.disabled = true;
                row.dataset.state = 'processing';
                summarize();
                row.querySelector('[data-row-state]').textContent = labels.processing;
                const response = await fetch(choice.dataset.sendUrl, {
                    method: 'POST', credentials: 'same-origin',
                    headers: {Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
                });
                if (!response.ok || !response.headers.get('Content-Type')?.includes('application/json')) throw new Error('Request unconfirmed');
                const result = await response.json();
                if (!labels[result.state]) throw new Error('Unexpected result');
                row.dataset.state = result.state;
                summarize();
                row.querySelector('[data-row-state]').textContent = labels[result.state];
                row.querySelector('[data-row-message]').textContent = result.message || '';
                choice.checked = false;
                if (result.state === 'sent') sent++;
                if (result.state === 'failed' || result.state === 'processing') stopping = true;
                completed++;
                // Keep the result visible even when filtering new accounts.
                row.hidden = false;
                if (completed < selected.length && !stopping) await new Promise(resolve => setTimeout(resolve, 1100));
            }
        } catch {
            interrupted = true;
            progress.textContent = 'Envío detenido: no se pudo confirmar la última solicitud. Actualiza los resultados guardados y revisa la cuenta antes de reintentar.';
        } finally {
            running = false;
            stop.disabled = true;
            start.disabled = !choices.some(choice => !choice.disabled);
            if (!interrupted) progress.textContent = `${stopping ? 'Envío detenido' : 'Proceso terminado'}. Revisadas: ${completed} de ${selected.length}. Enviadas: ${sent}. Revisa los resultados de cada fila.`;
        }
    });
}

document.querySelectorAll('[data-invitation-import]').forEach(setupInvitationImport);
