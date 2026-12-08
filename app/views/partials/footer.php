</main>
<footer class="site-footer">
    <div class="site-footer-inner">
        <div>
            <h2>Saxia</h2>
            <p>Des sacs choisis avec soin pour accompagner ton quotidien.</p>
        </div>
        <div>
            <h2>À découvrir</h2>
            <ul>
                <li><a href="/catalog">Catalogue</a></li>
                <li><a href="/register">Créer un compte</a></li>
            </ul>
        </div>
        <div>
            <h2>Paiement</h2>
            <p>Mobile Money est simulé pour le TP. Aucune transaction réelle n’est envoyée.</p>
        </div>
        <small class="footer-copyright">© <?= date('Y') ?> Saxia. Tous droits réservés.</small>
    </div>
</footer>
<script>
    (function () {
        document.querySelectorAll('form[data-debounce-search]').forEach(function (form) {
            var search = form.querySelector('input[type="search"]');
            if (!search) return;

            var timer;
            search.addEventListener('input', function () {
                window.clearTimeout(timer);
                timer = window.setTimeout(function () {
                    form.requestSubmit();
                }, 300);
            });
            form.addEventListener('submit', function () {
                window.clearTimeout(timer);
            });
        });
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
