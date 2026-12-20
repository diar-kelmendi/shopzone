// The AI assistant chat box. Answers are added as plain text (textContent), never as HTML.
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('assistant-toggle');
    const panel = document.getElementById('assistant-panel');
    if (!toggle || !panel) return;

    const closeBtn = document.getElementById('assistant-close');
    const log = document.getElementById('assistant-log');
    const status = document.getElementById('assistant-status');
    const form = document.getElementById('assistant-form');
    const input = document.getElementById('assistant-message');
    const send = document.getElementById('assistant-send');
    const clear = document.getElementById('assistant-clear');
    let busy = false;

    toggle.hidden = false; // without JavaScript the chat can't work, so the button stays hidden

    function setOpen(open) {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.classList.toggle('is-open', open);
        if (open) {
            log.scrollTop = log.scrollHeight;
            input.focus();
        } else {
            toggle.focus();
        }
    }

    toggle.addEventListener('click', () => setOpen(panel.hidden));
    closeBtn.addEventListener('click', () => setOpen(false));
    // Escape closes the open panel, wherever the focus is, and focus goes back to the button
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !panel.hidden) setOpen(false);
    });

    function addMessage(role, text, isError = false) {
        const p = document.createElement('p');
        p.className = 'assistant-msg assistant-' + role + (isError ? ' assistant-error' : '');
        const who = document.createElement('span');
        who.className = 'visually-hidden';
        who.textContent = role === 'user' ? 'You: ' : 'Assistant: ';
        p.append(who, document.createTextNode(text));
        log.append(p);
        log.scrollTop = log.scrollHeight;
    }

    async function post(data) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 30000);
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            let json = null;
            try {
                json = await response.json();
            } catch {
                json = null;
            }
            return json || { error: 'Sorry, something went wrong. Please try again.' };
        } catch {
            return { error: 'Sorry, the assistant could not be reached. Please try again.' };
        } finally {
            clearTimeout(timer);
        }
    }

    function setBusy(value) {
        busy = value;
        send.setAttribute('aria-disabled', value ? 'true' : 'false');
        status.textContent = value ? 'The assistant is writing an answer…' : '';
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy) return;
        const text = input.value.trim();
        if (text === '') {
            status.textContent = 'Please type a question.';
            input.focus();
            return;
        }
        const data = new FormData(form);
        data.set('message', text);
        setBusy(true);
        const result = await post(data);
        setBusy(false);
        if (result.answer !== undefined) {
            addMessage('user', result.question);
            addMessage('bot', result.answer);
            input.value = '';
        } else {
            addMessage('bot', result.error, true);
        }
        input.focus();
    });

    // Enter sends, Shift+Enter makes a new line
    input.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    clear.addEventListener('click', async () => {
        if (busy) return;
        const data = new FormData(form);
        data.set('action', 'clear');
        data.delete('message');
        const result = await post(data);
        if (result.cleared) {
            log.replaceChildren();
            status.textContent = 'The chat was cleared.';
        } else {
            addMessage('bot', result.error, true);
        }
        input.focus();
    });
});
