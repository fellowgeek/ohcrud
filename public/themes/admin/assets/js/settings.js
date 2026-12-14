// Submit only switches the administrator changed, preserving other administrators' edits.
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('siteSettings');
    const button = form.querySelector('button');
    const message = document.getElementById('settingsMessage');
    const switches = Array.from(form.querySelectorAll('input[name]:enabled'));
    const changes = () => Object.fromEntries(switches
        .filter(input => input.checked !== input.defaultChecked)
        .map(input => [input.name, input.checked]));

    form.addEventListener('change', function () {
        const count = Object.keys(changes()).length;
        button.disabled = count === 0;
        message.textContent = count === 0 ? 'Changes apply site-wide.' : count === 1 ? '1 unsaved change' : count + ' unsaved changes';
    });

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (button.disabled === true) {
            return;
        }
        const settings = changes();
        if (settings.DEBUG_MODE === true && window.confirm('Debug mode can expose sensitive error details to visitors. Enable it site-wide?') === false) {
            return;
        }
        button.disabled = true;
        switches.forEach(input => input.disabled = true);
        message.textContent = 'Saving…';

        // Both HTTP and network errors leave the current edits available to retry.
        const showResult = async function (response) {
            const result = await response.json();
            if (response.ok === false || result.success !== true) {
                message.textContent = result.errors.join(' ');
                button.disabled = false;
                return;
            }
            switches.forEach(input => input.defaultChecked = input.checked);
            message.textContent = 'Settings saved.';
            if (result.data.signedOut === true) {
                window.location.assign('/login/');
            }
        };
        await httpRequest(__OHCRUD_BASE_API_ROUTE__ + '/admin/saveSettings/', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: {SETTINGS: settings}
        }, showResult, showResult);
        switches.forEach(input => input.disabled = false);
    });
});
