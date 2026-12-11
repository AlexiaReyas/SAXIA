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
        document.documentElement.lang = <?= json_encode($language ?? 'fr', JSON_THROW_ON_ERROR) ?>;
        var connectionStatus = document.createElement('p');
        connectionStatus.setAttribute('role', 'status');
        connectionStatus.setAttribute('aria-live', 'polite');
        connectionStatus.className = 'saxia-flash';
        connectionStatus.hidden = navigator.onLine;
        connectionStatus.textContent = 'Vous êtes hors ligne. Les formulaires seront conservés jusqu’au rétablissement du réseau.';
        var main = document.querySelector('main');
        if (main) main.parentNode.insertBefore(connectionStatus, main);
        window.addEventListener('offline', function () {
            connectionStatus.hidden = false;
        });
        window.addEventListener('online', function () {
            connectionStatus.hidden = true;
        });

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
            if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-network-retry')) return;
            event.preventDefault();
            if (form.dataset.networkSending === 'true') return;

            var submitButton = form.querySelector('button[type="submit"], input[type="submit"]');
            var status = form.querySelector('[data-network-status]');
            if (!status) {
                status = document.createElement('p');
                status.setAttribute('role', 'alert');
                status.setAttribute('aria-live', 'assertive');
                status.dataset.networkStatus = 'true';
                form.insertBefore(status, form.firstChild);
            }
            var retryButton = form.querySelector('[data-network-retry-button]');
            if (!retryButton) {
                retryButton = document.createElement('button');
                retryButton.type = 'button';
                retryButton.dataset.networkRetryButton = 'true';
                retryButton.textContent = 'Réessayer';
                retryButton.hidden = true;
                form.appendChild(retryButton);
                retryButton.addEventListener('click', function () {
                    form.dataset.submitting = 'false';
                    form.removeAttribute('aria-busy');
                    if (submitButton) submitButton.disabled = false;
                    form.requestSubmit();
                });
            }
            if (submitButton && !submitButton.dataset.originalText) {
                submitButton.dataset.originalText = submitButton instanceof HTMLInputElement
                    ? submitButton.value
                    : submitButton.textContent;
            }

            function enableRetry() {
                form.dataset.networkSending = 'false';
                form.dataset.submitting = 'false';
                form.removeAttribute('aria-busy');
                if (submitButton) {
                    submitButton.disabled = false;
                    if (submitButton instanceof HTMLInputElement) {
                        submitButton.value = submitButton.dataset.originalText || 'Envoyer';
                    } else {
                        submitButton.textContent = submitButton.dataset.originalText || 'Envoyer';
                    }
                }
                status.textContent = 'La requête n’a pas pu aboutir faute de réseau. Votre saisie est conservée; vérifiez la connexion puis réessayez.';
                retryButton.hidden = false;
            }

            if (!navigator.onLine) {
                enableRetry();
                return;
            }
            form.dataset.networkSending = 'true';
            retryButton.hidden = true;
            status.textContent = 'Envoi en cours…';
            fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin'
            }).then(function (response) {
                if (response.redirected) {
                    window.location.assign(response.url);
                    return;
                }
                return response.text().then(function (html) {
                    document.open();
                    document.write(html);
                    document.close();
                });
            }).catch(enableRetry);
        });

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
