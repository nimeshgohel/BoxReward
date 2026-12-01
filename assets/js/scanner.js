(() => {
    'use strict';

    const form = document.getElementById('claim-form');
    if (!form) return;

    const input = document.getElementById('code');
    const submit = form.querySelector('button');
    const errorLine = document.getElementById('claim-error');
    const dialog = document.getElementById('success');
    const startBtn = document.getElementById('start-camera');
    const stopBtn = document.getElementById('stop-camera');
    const fileInput = document.getElementById('qr-file');
    const idle = document.getElementById('idle');
    const toast = (m, t) => window.BoxReward.toast(m, t);
    let reader = null;
    let running = false;
    let busy = false;

    const showError = (message) => {
        errorLine.textContent = message;
        errorLine.hidden = !message;
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (busy) return;
        busy = true;
        showError('');
        submit.classList.add('is-loading');
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const data = await response.json();
            if (data.login) {
                window.location.href = data.login;
                return;
            }
            if (!data.ok) {
                showError(data.message);
                return;
            }
            document.getElementById('earned').textContent = data.points;
            document.getElementById('success-text').textContent = data.message;
            document.getElementById('new-balance').textContent = data.balance.toLocaleString('en-IN');
            document.querySelectorAll('[data-balance]').forEach((el) => { el.textContent = data.balance.toLocaleString('en-IN'); });
            input.value = '';
            dialog.showModal();
        } catch (e) {
            showError('Could not reach the server. Check your connection and your history before trying again.');
        } finally {
            busy = false;
            submit.classList.remove('is-loading');
        }
    });

    /** Takes the code out of a scanned value. The scanned address is never opened. */
    const extractCode = (text) => {
        try {
            const token = new URL(text).searchParams.get('t');
            if (token) return token;
        } catch (e) { /* plain text code */ }
        return /^\s*BXR[-\s]?[A-Z0-9\-\s]{12,18}$/i.test(text) ? text.trim() : null;
    };

    const handleScan = (text) => {
        const code = extractCode(text);
        if (!code) {
            toast('That QR code is not a BoxReward code.', 'error');
            return false;
        }
        input.value = code.toUpperCase();
        form.requestSubmit();
        return true;
    };

    const libraryReady = () => {
        if (window.Html5Qrcode) return true;
        toast('The scanner could not load. Check your internet connection or type the code.', 'error');
        return false;
    };

    const stop = async () => {
        if (reader && running) {
            running = false;
            await reader.stop();
            reader.clear();
        }
        idle.hidden = false;
        startBtn.hidden = false;
        stopBtn.hidden = true;
    };

    startBtn.addEventListener('click', async () => {
        if (!libraryReady()) return;
        startBtn.classList.add('is-loading');
        try {
            reader = reader || new window.Html5Qrcode('reader');
            idle.hidden = true;
            await reader.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 220, height: 220 } },
                async (text) => {
                    if (!running) return;
                    await stop();
                    handleScan(text);
                },
            );
            running = true;
            startBtn.hidden = true;
            stopBtn.hidden = false;
        } catch (e) {
            idle.hidden = false;
            toast('Camera not available. Allow camera access (on localhost or HTTPS), or upload a photo.', 'error');
        } finally {
            startBtn.classList.remove('is-loading');
        }
    });

    stopBtn.addEventListener('click', stop);

    fileInput.addEventListener('change', async () => {
        const file = fileInput.files[0];
        if (!file || !libraryReady()) return;
        await stop();
        reader = reader || new window.Html5Qrcode('reader');
        try {
            handleScan(await reader.scanFile(file, false));
        } catch (e) {
            toast('No QR code found in that photo. Try a sharper picture.', 'error');
        } finally {
            fileInput.value = '';
        }
    });
})();
