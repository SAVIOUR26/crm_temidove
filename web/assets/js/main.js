// Temidove CRM — small progressive-enhancement helpers

document.addEventListener('DOMContentLoaded', function () {
    // Simple client-side confirm for destructive actions
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(el.getAttribute('data-confirm'))) {
                e.preventDefault();
            }
        });
    });
});
