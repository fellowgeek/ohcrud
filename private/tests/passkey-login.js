// Exercise the login controls with a browser that can return a credential after cancellation.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const button = new EventTarget();
button.disabled = false;
const form = new EventTarget();
const label = {textContent: 'Sign in with a passkey'};
const divider = {textContent: 'or'};
const message = {};
const password = {form, disabled: false};
const elements = {
    btnLogin: password, btnPasskeyLogin: button, passkeyLoginMessage: message,
    passkeyLogin: {}, REDIRECT_FULL: {value: '/'}
};
button.querySelector = () => label;
const document = new EventTarget();
document.getElementById = id => elements[id];
document.querySelector = () => divider;
let timeout;
const context = {
    document, AbortController, window: {location: {}},
    PublicKeyCredential: {isConditionalMediationAvailable: async () => true},
    setTimeout(callback) { timeout = callback; },
    clearTimeout() { timeout = null; }
};
vm.createContext(context);
const client = vm.runInContext(fs.readFileSync('public/global/js/passkeys.js', 'utf8') + '\npasskeyClient;', context);
const flush = () => new Promise(resolve => setImmediate(resolve));
const click = () => button.dispatchEvent(new Event('click'));

(async function () {
    let options;
    let requests = 0;
    let verifications = 0;
    const selections = [];
    client.request = async (controller, method) => {
        if (method === 'passkeyLoginOptions') {
            requests++;
            return new Promise(resolve => { options = resolve; });
        }
        verifications++;
        return {REDIRECT: '/account/'};
    };
    client.getCredential = (data, create, request) => new Promise((resolve, reject) => {
        selections.push({request, resolve, reject});
    });
    client.bindLogin();
    await flush();

    // Clicking while autofill loads should use the same challenge and keep password login available.
    click();
    assert.equal(requests, 1);
    options({});
    await flush();
    assert.equal(selections[0].request.mediation, undefined);
    assert.equal(password.disabled, false);
    assert.equal(button.disabled, false);
    assert.match(label.textContent, /Cancel/);
    click();
    assert.equal(selections[0].request.signal.aborted, true);
    assert.equal(label.textContent, 'Sign in with a passkey');

    // A stale credential must not sign in or disturb a new prompt.
    click();
    options({});
    selections[0].resolve({});
    await flush();
    assert.equal(verifications, 0);
    assert.match(label.textContent, /Cancel/);
    selections[1].reject({name: 'NotAllowedError'});
    await flush();
    assert.match(message.textContent, /password/);
    assert.equal(password.disabled, false);

    // A timeout also cancels a stalled options request.
    click();
    timeout();
    options({});
    await flush();
    assert.equal(selections.length, 2);
    assert.match(message.textContent, /timed out/);

    click();
    options({});
    await flush();
    form.dispatchEvent(new Event('submit'));
    assert.equal(selections[2].request.signal.aborted, true);
    selections[2].resolve({});
    await flush();
    assert.equal(verifications, 0);
    assert.equal(message.textContent, '');

    click();
    options({});
    await flush();
    selections[3].resolve({});
    await flush();
    assert.equal(verifications, 1);
    assert.equal(context.window.location.href, '/account/');
    console.log('Passkey cancellation, timeout, password fallback and retry passed.');
})().catch(error => { console.error(error); process.exitCode = 1; });
