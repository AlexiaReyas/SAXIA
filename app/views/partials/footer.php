</main>
<script>
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }
        form.dataset.submitting = 'true';
        var button = form.querySelector('button[type="submit"], input[type="submit"]');
        if (!button) return;
        button.disabled = true;
        if (button instanceof HTMLInputElement) {
            button.value = 'Envoi en cours…';
        } else {
            button.textContent = 'Envoi en cours…';
        }
        button.setAttribute('aria-busy', 'true');
    });
</script>
