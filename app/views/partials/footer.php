</main>
<footer class="site-footer">
    <div class="site-footer-inner">
        <p><strong>Saxia</strong> · Des sacs pensés pour le quotidien.</p>
        <p>Paiement confirmé manuellement · <a href="/catalog">Voir le catalogue</a></p>
    </div>
</footer>
<script>
    (function () {
        var toggle = document.getElementById('menu-toggle');
        var navigation = document.getElementById('primary-navigation');
        if (toggle && navigation) {
            toggle.addEventListener('click', function () {
                var open = toggle.getAttribute('aria-expanded') === 'true';
                toggle.setAttribute('aria-expanded', open ? 'false' : 'true');
                toggle.setAttribute('aria-label', open ? 'Ouvrir le menu' : 'Fermer le menu');
                navigation.classList.toggle('is-open', !open);
            });
        }

        document.addEventListener('submit', function (event) {
            var form = event.target;
            if (!(form instanceof HTMLFormElement)) return;
            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }
            var button = form.querySelector('button[type="submit"], input[type="submit"]');
            if (!button) return;
            form.dataset.submitting = 'true';
            form.setAttribute('aria-busy', 'true');
            button.disabled = true;
            if (button instanceof HTMLInputElement) {
                button.value = 'Envoi en cours…';
            } else {
                button.textContent = 'Envoi en cours…';
            }
        });
    }());
</script>
