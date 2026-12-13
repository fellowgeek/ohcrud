// Exchange WebAuthn options and credentials with the same-origin ohCRUD API.
const passkeyClient = {
    supported() {
        return window.isSecureContext === true && typeof window.PublicKeyCredential === 'function' &&
            typeof navigator.credentials?.get === 'function';
    },

    async request(controller, method, values = {}) {
        const response = await fetch(__OHCRUD_BASE_API_ROUTE__ + '/' + controller + '/' + method + '/', {
            method: 'POST',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({...values, CSRF: __CSRF__})
        });
        const result = await response.json();
        if (response.ok === false || result.success !== true) {
            throw new Error((result.errors || ['Unable to complete the passkey request.']).join(' '));
        }
        return result.data;
    },

    // Convert the WebAuthn JSON wire format for browsers without the newer native JSON methods.
    fromBase64Url(value) {
        return Uint8Array.from(atob(value.replace(/-/g, '+').replace(/_/g, '/')), character => character.charCodeAt(0));
    },

    toBase64Url(value) {
        return btoa(Array.from(new Uint8Array(value), byte => String.fromCharCode(byte)).join(''))
            .replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    },

    async getCredential(options, create, request = {}) {
        const parse = create === true ? PublicKeyCredential.parseCreationOptionsFromJSON : PublicKeyCredential.parseRequestOptionsFromJSON;
        if (typeof parse === 'function') {
            options = parse.call(PublicKeyCredential, options);
        } else {
            options.challenge = this.fromBase64Url(options.challenge);
            if (create === true) {
                options.user.id = this.fromBase64Url(options.user.id);
            }
            const descriptors = create === true ? options.excludeCredentials : options.allowCredentials;
            for (const descriptor of descriptors || []) {
                descriptor.id = this.fromBase64Url(descriptor.id);
            }
        }
        const credential = create === true
            ? await navigator.credentials.create({publicKey: options})
            : await navigator.credentials.get({publicKey: options, ...request});
        if (credential === null) {
            throw new Error('The passkey request was canceled.');
        }
        if (typeof credential.toJSON === 'function') {
            return credential.toJSON();
        }

        const source = credential.response;
        const response = {clientDataJSON: this.toBase64Url(source.clientDataJSON)};
        if (create === true) {
            response.attestationObject = this.toBase64Url(source.attestationObject);
            response.transports = typeof source.getTransports === 'function' ? source.getTransports() : [];
        } else {
            response.authenticatorData = this.toBase64Url(source.authenticatorData);
            response.signature = this.toBase64Url(source.signature);
            response.userHandle = source.userHandle === null ? null : this.toBase64Url(source.userHandle);
        }
        return {id: credential.id, rawId: this.toBase64Url(credential.rawId), type: credential.type, response};
    },

    // Offer saved keys through the browser without looking up the username on the server.
    bindLogin() {
        const button = document.getElementById('btnPasskeyLogin');
        const passwordButton = document.getElementById('btnLogin');
        const message = document.getElementById('passkeyLoginMessage');
        const autofill = new AbortController();
        let pendingOptions = null;
        document.getElementById('passkeyLogin').hidden = false;

        const signIn = async (conditional) => {
            let verifying = false;
            try {
                // Reuse an in-flight options request if the user clicks before autofill is ready.
                pendingOptions ??= this.request('users', 'passkeyLoginOptions');
                const options = await pendingOptions;
                pendingOptions = null;
                if (conditional === true && autofill.signal.aborted === true) {
                    return;
                }
                const request = conditional === true ? {mediation: 'conditional', signal: autofill.signal} : {};
                const credential = await this.getCredential(options, false, request);
                verifying = true;
                passwordButton.disabled = true;
                button.disabled = true;
                const data = await this.request('users', 'loginPasskey', {
                    CREDENTIAL: credential, REDIRECT: document.getElementById('REDIRECT_FULL').value
                });
                window.location.href = data.REDIRECT;
            } catch (error) {
                // Unavailable or canceled autofill should leave the ordinary login form alone.
                if (conditional === false || verifying === true) {
                    message.textContent = this.message(error);
                    passwordButton.disabled = false;
                    button.disabled = false;
                }
                if (autofill.signal.aborted === false || conditional === false) {
                    pendingOptions = null;
                }
            }
        };

        passwordButton.addEventListener('click', () => autofill.abort());
        button.addEventListener('click', function () {
            autofill.abort();
            button.disabled = true;
            passwordButton.disabled = true;
            message.textContent = '';
            signIn(false);
        });
        if (typeof PublicKeyCredential.isConditionalMediationAvailable === 'function') {
            PublicKeyCredential.isConditionalMediationAvailable().then(available => {
                if (available === true && autofill.signal.aborted === false) {
                    signIn(true);
                }
            }).catch(() => {
                // The explicit button works even if the browser cannot check for autofill.
            });
        }
    },

    // Browser cancellation and lack of a matching credential use the same exception.
    message(error) {
        return error.name === 'NotAllowedError'
            ? 'The passkey request was canceled or no matching passkey was available.'
            : error.message;
    }
};

// Bind the account and administrator forms without exposing credential records to the browser.
document.addEventListener('DOMContentLoaded', function () {
    if (passkeyClient.supported() === true) {
        document.querySelectorAll('[data-passkey-enrollment]').forEach(control => control.hidden = false);
    }

    for (const formId of ['passkeyManage', 'passkeyPolicy']) {
        const form = document.getElementById(formId);
        if (form === null) {
            continue;
        }
        const message = document.getElementById(formId + 'Message');
        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            const operation = event.submitter?.value;
            if (formId === 'passkeyManage' && (operation === undefined ||
                (operation === 'register' && passkeyClient.supported() === false))) {
                return;
            }

            const password = form.elements.namedItem('PASSWORD');
            const totp = form.elements.namedItem('TOTP');
            const proof = {PASSWORD: password?.value, TOTP: totp?.value};
            const buttons = form.querySelectorAll('button');
            buttons.forEach(button => button.disabled = true);
            message.textContent = '';
            try {
                if (formId === 'passkeyPolicy') {
                    await passkeyClient.request('admin', 'setPasskeyPolicy', {ENABLED: form.elements.ENABLED.checked});
                } else if (operation === 'register') {
                    const options = await passkeyClient.request('users', 'passkeyRegistrationOptions', {...proof, LABEL: form.elements.LABEL.value});
                    const credential = await passkeyClient.getCredential(options, true);
                    await passkeyClient.request('users', 'registerPasskey', {CREDENTIAL: credential});
                } else {
                    await passkeyClient.request('users', 'revokePasskey', {...proof, ID: operation});
                }
                window.location.reload();
            } catch (error) {
                message.textContent = passkeyClient.message(error);
            } finally {
                if (password !== null) {
                    password.value = '';
                }
                if (totp !== null) {
                    totp.value = '';
                }
                buttons.forEach(button => button.disabled = false);
            }
        });
    }
});
