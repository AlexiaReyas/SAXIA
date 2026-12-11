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

        function showFormResponse(markup) {
            document.open();
            document.write(markup);
            document.close();
        }

        document.querySelectorAll('form[data-network-resilient]').forEach(function (form) {
            var submitButton = form.querySelector('button[type="submit"], input[type="submit"]');
            if (!submitButton) return;

            var originalLabel = submitButton instanceof HTMLInputElement
                ? submitButton.value
                : submitButton.textContent;
            var status = document.createElement('p');
            status.className = 'network-submit-status';
            status.setAttribute('role', 'status');
            status.setAttribute('aria-live', 'polite');
            status.hidden = true;
            var retry = document.createElement('button');
            retry.type = 'button';
            retry.className = 'button-secondary';
            retry.textContent = 'Réessayer l’envoi';
            retry.hidden = true;
            submitButton.insertAdjacentElement('afterend', status);
            status.insertAdjacentElement('afterend', retry);

            function setSubmitLabel(label) {
                if (submitButton instanceof HTMLInputElement) {
                    submitButton.value = label;
                } else {
                    submitButton.textContent = label;
                }
            }

            function showFailure(message) {
                form.dataset.requestInProgress = 'false';
                form.dataset.networkError = 'true';
                form.removeAttribute('aria-busy');
                submitButton.disabled = false;
                setSubmitLabel(originalLabel);
                status.textContent = message;
                status.hidden = false;
                retry.hidden = false;
            }

            form.addEventListener('submit', function (event) {
                event.preventDefault();
                if (form.dataset.requestInProgress === 'true') return;
                if (!navigator.onLine) {
                    showFailure('Vous êtes hors ligne. Votre saisie est conservée; réessayez lorsque la connexion sera rétablie.');
                    return;
                }

                form.dataset.requestInProgress = 'true';
                form.removeAttribute('data-network-error');
                form.setAttribute('aria-busy', 'true');
                status.textContent = 'Envoi en cours…';
                status.hidden = false;
                retry.hidden = true;
                submitButton.disabled = true;
                setSubmitLabel('Envoi en cours…');

                fetch(form.action, {
                    method: form.method.toUpperCase(),
                    body: new FormData(form),
                    credentials: 'same-origin',
                    redirect: 'follow'
                }).then(function (response) {
                    if (response.redirected) {
                        window.location.assign(response.url);
                        return;
                    }
                    return response.text().then(function (markup) {
                        if (response.ok || response.status < 500) {
                            showFormResponse(markup);
                            return;
                        }
                        showFailure('Le serveur n’a pas confirmé l’envoi. Vos données sont conservées; vous pouvez réessayer.');
                    });
                }).catch(function () {
                    showFailure(
                        navigator.onLine
                            ? 'La requête n’a pas reçu de confirmation. Vos données sont conservées; réessayez.'
                            : 'La connexion est interrompue. Votre saisie est conservée; réessayez lorsque vous serez en ligne.'
                    );
                });
            });

            retry.addEventListener('click', function () {
                form.requestSubmit();
            });
        });

        window.addEventListener('offline', function () {
            document.querySelectorAll('form[data-network-resilient]').forEach(function (form) {
                var status = form.querySelector('.network-submit-status');
                if (!status || form.dataset.networkError === 'true') return;
                status.textContent = 'Vous êtes hors ligne. Un envoi sera impossible jusqu’au rétablissement de la connexion.';
                status.hidden = false;
            });
        });
        window.addEventListener('online', function () {
            document.querySelectorAll('form[data-network-resilient]').forEach(function (form) {
                var status = form.querySelector('.network-submit-status');
                if (!status) return;
                if (form.dataset.networkError === 'true') {
                    status.textContent = 'Connexion rétablie. Vos données sont conservées; cliquez sur Réessayer.';
                } else {
                    status.hidden = true;
                }
            });
        });

        document.addEventListener('submit', function (event) {
            if (event.defaultPrevented) return;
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
