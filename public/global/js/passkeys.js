// Exchange WebAuthn options and credentials with the same-origin ohCRUD API.
const passkeyClient = {
    supported() {
        return window.isSecureContext === true && typeof window.PublicKeyCredential === 'function' &&
            typeof navigator.credentials?.get === 'function';
    },

    async request(controller, method, values = {}, signal) {
        const response = await fetch(__OHCRUD_BASE_API_ROUTE__ + '/' + controller + '/' + method + '/', {
            method: 'POST',
            credentials: 'same-origin',
            cache: 'no-store',
            signal,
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
        const divider = document.querySelector('#passkeyLogin .account-divider');
        const label = button.querySelector('span');
        const originalLabel = label.textContent;
        const originalDivider = divider.textContent;
        let offerAutofill = true;
        let active = null;
        let timer;
        document.getElementById('passkeyLogin').hidden = false;

        // Restore the form immediately, even if the browser takes time to dismiss its prompt.
        const reset = (notice = '') => {
            clearTimeout(timer);
            if (active !== null) {
                active.controller.abort();
                active = null;
            }
            button.disabled = false;
            passwordButton.disabled = false;
            label.textContent = originalLabel;
            divider.textContent = originalDivider;
            message.textContent = notice;
        };

        const signIn = async (conditional) => {
            const attempt = {controller: new AbortController(), conditional, loading: true};
            const {signal} = attempt.controller;
            active = attempt;
            let verifying = false;
            try {
                const options = await this.request('users', 'passkeyLoginOptions', {}, signal);
                if (signal.aborted === true) {
                    return;
                }
                attempt.loading = false;
                const request = attempt.conditional === true ? {mediation: 'conditional', signal} : {signal};
                const credential = await this.getCredential(options, false, request);
                if (signal.aborted === true) {
                    return;
                }

                // Only block competing submissions once we have a credential to verify.
                verifying = true;
                passwordButton.disabled = true;
                button.disabled = true;
                label.textContent = 'Signing in…';
                divider.textContent = originalDivider;
                clearTimeout(timer);
                timer = setTimeout(() => reset('Sign-in timed out. Please try again.'), 15000);
                const data = await this.request('users', 'loginPasskey', {
                    CREDENTIAL: credential, REDIRECT: document.getElementById('REDIRECT_FULL').value
                }, signal);
                if (signal.aborted === false) {
                    clearTimeout(timer);
                    window.location.href = data.REDIRECT;
                }
            } catch (error) {
                // A canceled attempt must never change the state of a later sign-in.
                if (signal.aborted === true) {
                    return;
                }
                if (attempt.conditional === true && verifying === false) {
                    active = null;
                    return;
                }
                reset(error.name === 'NotAllowedError' || error.name === 'AbortError'
                    ? 'No passkey was selected. Try again or sign in with your password.'
                    : this.message(error));
            }
        };

        passwordButton.form.addEventListener('submit', () => {
            if (passwordButton.disabled === false) {
                offerAutofill = false;
                reset();
            }
        });
        button.addEventListener('click', () => {
            offerAutofill = false;
            if (active?.conditional === false) {
                reset();
                return;
            }

            // Share a pending challenge with autofill, or dismiss its picker before starting a new one.
            if (active?.loading === true) {
                active.conditional = false;
            } else {
                reset();
                signIn(false);
            }
            // Keep both buttons in place while the browser waits for a selection.
            label.textContent = 'Cancel passkey sign-in';
            divider.textContent = 'Waiting for a passkey…';
            timer = setTimeout(() => reset('Passkey sign-in timed out. Try again or use your password.'), 60000);
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && active?.conditional === false && button.disabled === false) {
                reset();
            }
        });
        if (typeof PublicKeyCredential.isConditionalMediationAvailable === 'function') {
            PublicKeyCredential.isConditionalMediationAvailable().then(available => {
                if (available === true && offerAutofill === true) {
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

// Save the site policy without submitting settings to the CMS page.
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('passkeyPolicy');
    if (form === null) {
        return;
    }
    const message = document.getElementById('passkeyPolicyMessage');
    const button = form.querySelector('button');
    const checkbox = form.elements.ENABLED;
    checkbox.addEventListener('change', function () {
        message.textContent = '';
    });
    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        button.disabled = true;
        checkbox.disabled = true;
        message.textContent = 'Saving…';
        try {
            await passkeyClient.request('admin', 'setPasskeyPolicy', {ENABLED: checkbox.checked});
            message.textContent = 'Authentication settings saved.';
        } catch (error) {
            message.textContent = passkeyClient.message(error);
        } finally {
            button.disabled = false;
            checkbox.disabled = false;
        }
    });
});
