<script>
    (function () {
        var loginUrl = @js($loginUrl);
        var loggingOut = false;

        function goToLogin() {
            window.location.replace(loginUrl);
        }

        document.addEventListener('submit', function (event) {
            var form = event.target;
            if (!(form instanceof HTMLFormElement)) {
                return;
            }

            var action = form.getAttribute('action') || '';
            if (action.indexOf('logout') !== -1) {
                loggingOut = true;
            }
        }, true);

        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });

        document.addEventListener('livewire:init', function () {
            Livewire.hook('request', function (payload) {
                payload.fail(function (failure) {
                    if (failure.status !== 419) {
                        return;
                    }

                    failure.preventDefault();

                    if (! loggingOut) {
                        goToLogin();
                    }
                });
            });
        });
    })();
</script>
