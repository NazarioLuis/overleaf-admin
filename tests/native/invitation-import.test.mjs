import test from 'node:test';
import assert from 'node:assert/strict';

globalThis.document = {querySelectorAll: () => []};
const {setupInvitationImport} = await import('../../resources/js/invitation-import.js');

function fixture(count = 2) {
    const controls = {};
    for (const name of ['only-new', 'send-selected', 'stop', 'import-progress', 'select-all', 'select-none']) {
        controls[`[data-${name}]`] = {checked: false, disabled: false, textContent: '', listeners: {}, addEventListener(event, fn) {this.listeners[event] = fn;}};
    }
    const rows = Array.from({length: count}, () => ({dataset: {state: 'pending'}, hidden: false, cells: {}, querySelector(selector) {return this.cells[selector] ||= {textContent: ''};}}));
    const choices = rows.map((row, index) => ({checked: true, disabled: false, dataset: {sendUrl: `https://example.test/manager/usuarios/importar/batch/${index}`}, closest: () => row}));
    const panel = {querySelector: selector => controls[selector], querySelectorAll: selector => selector === '[data-import-row]' ? rows : choices};
    globalThis.document.querySelector = () => ({content: 'csrf-fixture'});
    setupInvitationImport(panel);
    return {rows, choices, controls, start: () => controls['[data-send-selected]'].listeners.click()};
}

test('selected imports send sequentially under prefix and completed rows cannot be sent twice', async () => {
    const f = fixture(2);
    const calls = [];
    globalThis.fetch = async (url, options) => {
        calls.push({url, options});
        return {ok: true, headers: new Headers({'Content-Type': 'application/json'}), json: async () => ({state: 'sent', message: '<sent>'})};
    };
    await f.start();
    assert.equal(calls.length, 2);
    assert.match(calls[0].url, /\/manager\/usuarios\/importar\//);
    assert.equal(calls[0].options.headers['X-CSRF-TOKEN'], 'csrf-fixture');
    assert.equal(calls[0].options.method, 'POST');
    assert.equal(f.rows[0].dataset.state, 'sent');
    assert.equal(f.rows[0].cells['[data-row-message]'].textContent, '<sent>');
    await f.start();
    assert.equal(calls.length, 2);
});

test('only selected rows are sent and partial failure stops the remaining batch', async () => {
    const f = fixture(3);
    f.choices[0].checked = false;
    let calls = 0;
    globalThis.fetch = async url => {
        calls++;
        assert.match(url, /\/1$/);
        return {ok: true, headers: new Headers({'Content-Type': 'application/json'}), json: async () => ({state: 'failed', message: 'SMTP failure'})};
    };
    await f.start();
    assert.equal(calls, 1);
    assert.equal(f.rows[1].dataset.state, 'failed');
    assert.equal(f.choices[2].disabled, false);
    assert.match(f.controls['[data-import-progress]'].textContent, /detenido/);
});

test('lost HTTP response leaves the attempted row disabled and stops further sends', async () => {
    const f = fixture();
    let calls = 0;
    globalThis.fetch = async () => {calls++; throw new Error('connection lost');};
    await f.start();
    assert.equal(calls, 1);
    assert.equal(f.choices[0].disabled, true);
    assert.equal(f.rows[0].dataset.state, 'processing');
    assert.equal(f.choices[1].disabled, false);
    assert.match(f.controls['[data-import-progress]'].textContent, /Actualiza los resultados guardados/);
});
