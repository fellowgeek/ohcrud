// Manage the signed-in account from either /login/ or /security/.
document.addEventListener('DOMContentLoaded', function () {
    const account = document.querySelector('.account-security');
    if (account === null) {
        return;
    }
    const notice = document.getElementById('securityNotice');
    const authenticator = document.getElementById('securityForm');
    const enrollment = document.getElementById('securityConfirmForm');
    const passkeys = document.getElementById('passkeyManage');
    const signOut = document.getElementById('securityLogout');
    let enrollmentId = null;

    // Send only the fields used by the selected security operation.
    async function request(method, values = {}) {
        const response = await fetch(__OHCRUD_BASE_API_ROUTE__ + '/users/' + method + '/', {
            method: 'POST', credentials: 'same-origin', cache: 'no-store',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({...values, CSRF: __CSRF__})
        });
        if (response.status === 401) {
            window.location.href = '/login/?redirect=/security/';
            throw new Error('Sign in again to continue.');
        }
        const result = await response.json();
        if (response.ok === false || result.success !== true) {
            throw new Error((result.errors || ['Unable to update account security.']).join(' '));
        }
        return result.data;
    }

    // Clear the displayed secret immediately and discard only this pending setup on the server.
    function cancelEnrollment() {
        enrollment.hidden = true;
        authenticator.hidden = false;
        document.getElementById('securityQR').replaceChildren();
        document.getElementById('securityKey').value = '';
        if (enrollmentId !== null) {
            request('cancelTOTP', {ENROLLMENT_ID: enrollmentId}).catch(() => {
                notice.classList.remove('success');
                notice.textContent = 'Could not cancel setup on the server. The unused setup key expires within five minutes.';
            });
            enrollmentId = null;
        }
    }

    // Clear any entered credentials and pending setup details when a section closes.
    for (const section of account.querySelectorAll('details')) {
        section.addEventListener('toggle', function () {
            if (section.open === true) {
                for (const other of account.querySelectorAll('details[open]')) {
                    if (other !== section) {
                        other.open = false;
                    }
                }
                section.querySelector('.method-body').scrollIntoView({block: 'nearest'});
                return;
            }
            section.querySelectorAll('form').forEach(form => form.reset());
            section.querySelector('.account-message').textContent = '';
            if (section.id === 'authenticator') {
                cancelEnrollment();
            }
            if (section.id === 'passkeys') {
                preparePasskey();
            }
        });
        // The password and QR confirmation steps each have a Cancel button.
        for (const cancel of section.querySelectorAll('[data-cancel]')) {
            cancel.addEventListener('click', function () {
                section.open = false;
                section.querySelector('summary').focus();
            });
        }
    }

    // Name the key explicitly and require fresh credentials before removing it.
    function preparePasskey(remove = null) {
        const label = document.getElementById('passkeyLabel');
        const warning = document.getElementById('removeWarning');
        const submit = document.getElementById('passkeySubmit');
        const removing = remove !== null;
        passkeys.reset();
        passkeys.dataset.remove = remove?.dataset.removeKey ?? '';
        label.hidden = removing;
        passkeys.elements.LABEL.disabled = removing;
        warning.hidden = removing === false;
        submit.classList.toggle('color-red', removing);
        submit.textContent = removing === true ? 'Remove passkey' : 'Add passkey';
        passkeys.hidden = removing === false && (document.querySelector('[data-passkey-enrollment]') === null || passkeyClient.supported() === false);
        if (removing === true) {
            const name = remove.closest('.saved-passkey').querySelector('strong').textContent;
            warning.textContent = 'Remove “' + name + '” from your account? This ends sessions using that passkey.';
            passkeys.elements.PASSWORD.focus();
        }
    }

    if (passkeys !== null) {
        const supported = passkeyClient.supported();
        account.querySelectorAll('[data-passkey-enrollment]').forEach(item => item.hidden = supported === false);
        account.querySelectorAll('[data-passkey-unavailable]').forEach(item => item.hidden = supported === true);
        account.querySelectorAll('[data-remove-key]').forEach(button => {
            button.addEventListener('click', () => preparePasskey(button));
        });
        preparePasskey();
    }

    // Refresh the displayed methods after an update, retaining only a short success message.
    function complete(message) {
        try {
            sessionStorage.setItem('accountNotice', message);
        } catch (error) {
            // The account update also works when browser storage is unavailable.
        }
        window.location.reload();
    }
    try {
        const message = sessionStorage.getItem('accountNotice');
        sessionStorage.removeItem('accountNotice');
        if (message !== null) {
            notice.classList.add('success');
            notice.textContent = message;
        }
    } catch (error) {
        // No message to restore.
    }

    // Only one operation can rotate the current session or issue a challenge at a time.
    account.addEventListener('submit', async function (event) {
        event.preventDefault();
        const form = event.target;
        const section = form.closest('details');
        const message = section.querySelector('.account-message');
        const button = event.submitter || form.querySelector('button[type="submit"]');
        const label = button.textContent;
        const values = form.elements;
        const proof = {PASSWORD: values.PASSWORD?.value, TOTP: values.TOTP?.value};
        const operation = button.value;
        notice.textContent = '';
        message.textContent = '';
        if (form.id === 'passwordForm' && values.NEW_PASSWORD.value !== document.getElementById('confirmPassword').value) {
            message.textContent = 'The new passwords don’t match. Enter them again.';
            document.getElementById('confirmPassword').focus();
            return;
        }
        if (operation === 'disableTOTP' && window.confirm('Turn off two-step verification for password sign-in?') === false) {
            return;
        }

        const buttons = account.querySelectorAll('button');
        buttons.forEach(control => control.disabled = true);
        button.textContent = 'Working…';
        try {
            if (form === authenticator && operation === 'disableTOTP') {
                await request('disableTOTP', proof);
                complete('Two-step verification is off.');
            } else if (form === authenticator) {
                const data = await request('beginTOTP', proof);
                enrollmentId = data.ENROLLMENT_ID;
                if (section.open === false) {
                    cancelEnrollment();
                    return;
                }
                const uri = new URL(data.QR_CODE);
                const qr = new QRCode({content: data.QR_CODE, container: 'svg-viewbox', padding: 0, join: true});
                document.getElementById('securityKey').value = uri.searchParams.get('secret');
                document.getElementById('securityQR').innerHTML = qr.svg();
                authenticator.hidden = true;
                enrollment.hidden = false;
                document.getElementById('securityNewCode').focus();
            } else if (form === enrollment) {
                await request('confirmTOTP', proof);
                complete('Authenticator confirmed. Two-step verification is on.');
            } else if (form === passkeys && form.dataset.remove !== '') {
                await request('revokePasskey', {...proof, ID: form.dataset.remove});
                complete('Passkey removed.');
            } else if (form === passkeys) {
                const options = await request('passkeyRegistrationOptions', {...proof, LABEL: values.LABEL.value});
                const credential = await passkeyClient.getCredential(options, true);
                await request('registerPasskey', {CREDENTIAL: credential});
                complete('Passkey added. You can use it the next time you sign in.');
            } else if (form.id === 'passwordForm') {
                await request('changePassword', {...proof, NEW_PASSWORD: values.NEW_PASSWORD.value});
                complete('Password changed. Other sessions have ended.');
            }
        } catch (error) {
            message.textContent = form === passkeys ? passkeyClient.message(error) : error.message;
            message.scrollIntoView({block: 'nearest'});
        } finally {
            for (const field of form.querySelectorAll('input[type="password"], input[name="TOTP"]')) {
                field.value = '';
            }
            buttons.forEach(control => control.disabled = false);
            button.textContent = label;
        }
    });

    signOut.addEventListener('click', async function () {
        signOut.disabled = true;
        try {
            await request('logout');
            window.location.href = '/login/';
        } catch (error) {
            notice.classList.remove('success');
            notice.textContent = 'Unable to sign out. Please try again.';
            signOut.disabled = false;
        }
    });
});
