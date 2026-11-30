import test from 'node:test';
import assert from 'node:assert/strict';

globalThis.document = {querySelectorAll: () => []};
const {setupUserAutocomplete} = await import('../../resources/js/user-autocomplete.js');
const pause = ms => new Promise(resolve => setTimeout(resolve, ms));

test('autocomplete preserves prefix, uses literal labels and ignores late responses', async () => {
    const listeners = {};
    const options = {children: [], replaceChildren(fragment) {this.children = fragment?.children || [];}};
    const status = {textContent: ''};
    globalThis.document = {
        getElementById: () => options,
        createDocumentFragment: () => ({children: [], append(option) {this.children.push(option);}}),
        createElement: () => ({}),
    };
    globalThis.window = {location: {href: 'https://example.test/manager/proyectos'}};
    const input = {
        value: 'A', dataset: {userAutocomplete: '/manager/usuarios/sugerencias'},
        getAttribute: () => 'options', parentElement: {querySelector: () => status},
        addEventListener(name, listener) {listeners[name] = listener;},
    };
    const calls = [];
    globalThis.fetch = (url, settings) => new Promise(resolve => calls.push({url, settings, resolve}));
    const response = users => ({ok: true, headers: new Headers({'Content-Type': 'application/json'}), json: async () => ({users})});
    setupUserAutocomplete(input);
    listeners.input();
    await pause(330);
    assert.equal(calls.length, 0);
    input.value = 'Ana'; listeners.input(); await pause(330);
    assert.equal(calls[0].url.pathname, '/manager/usuarios/sugerencias');
    assert.equal(calls[0].url.searchParams.get('q'), 'Ana');
    input.value = 'Juan'; listeners.input(); await pause(330);
    assert.equal(calls[0].settings.signal.aborted, true);
    calls[1].resolve(response([{email: 'juan@example.test', name: '<script>Juan</script>'}]));
    await pause(0);
    assert.deepEqual(options.children, [{value: 'juan@example.test', label: '<script>Juan</script>'}]);
    calls[0].resolve(response([{email: 'ana@example.test', name: 'Ana'}]));
    await pause(0);
    assert.equal(options.children[0].value, 'juan@example.test');
    input.value = ''; listeners.input();
    assert.equal(options.children.length, 0);
    assert.equal(status.textContent, '');
});
