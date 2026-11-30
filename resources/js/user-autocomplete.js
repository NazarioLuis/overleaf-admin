export function setupUserAutocomplete(input) {
    const options = document.getElementById(input.getAttribute('list'));
    const status = input.parentElement.querySelector('[data-autocomplete-status]');
    if (!options || !status) return;
    let timer;
    let controller;
    let version = 0;
    const schedule = () => {
        clearTimeout(timer);
        controller?.abort();
        const current = ++version;
        options.replaceChildren();
        const query = input.value.trim();
        if (query.length < 2) {
            status.textContent = query ? 'Escribe al menos 2 caracteres.' : '';
            return;
        }
        status.textContent = 'Buscando usuarios…';
        timer = setTimeout(async () => {
            controller = new AbortController();
            try {
                const url = new URL(input.dataset.userAutocomplete, window.location.href);
                url.searchParams.set('q', query.slice(0, 120));
                const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: controller.signal });
                if (!response.ok || !response.headers.get('Content-Type')?.includes('application/json')) throw new Error('Users unavailable');
                const result = await response.json();
                if (current !== version) return;
                const fragment = document.createDocumentFragment();
                const users = (Array.isArray(result.users) ? result.users : []).slice(0, 10);
                for (const user of users) {
                    if (typeof user.email !== 'string' || !user.email) continue;
                    const option = document.createElement('option');
                    option.value = user.email;
                    option.label = user.name || user.email;
                    fragment.append(option);
                }
                options.replaceChildren(fragment);
                status.textContent = options.children.length ? `${options.children.length} sugerencias. Selecciona un usuario y pulsa Filtrar.` : 'No se encontraron usuarios.';
            } catch (error) {
                if (current === version && error.name !== 'AbortError') status.textContent = 'No se pudieron cargar las sugerencias. Revisa tu conexión o sesión.';
            }
        }, 300);
    };
    input.addEventListener('input', schedule);
    input.addEventListener('focus', schedule);
}

document.querySelectorAll('[data-user-autocomplete]').forEach(setupUserAutocomplete);
