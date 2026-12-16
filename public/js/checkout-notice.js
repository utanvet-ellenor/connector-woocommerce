(function() {
    'use strict';

    function closeNotice(notice, restoreFocus) {
        notice.open = false;
        if (restoreFocus) {
            notice.querySelector('summary').focus();
        }
    }

    // Theme hooks may render the notice in a fragment replaced by checkout updates.
    document.documentElement.classList.add('uvb-checkout-notice-js');

    document.addEventListener('click', function(event) {
        document.querySelectorAll('.uvb-checkout-notice[open]').forEach(function(notice) {
            if (!notice.contains(event.target)) {
                closeNotice(notice, false);
                return;
            }

            if (event.target.closest('.uvb-checkout-notice__close')) {
                closeNotice(notice, true);
            }
        });
    });

    document.addEventListener('keydown', function(event) {
        if (event.key !== 'Escape') {
            return;
        }

        document.querySelectorAll('.uvb-checkout-notice[open]').forEach(function(notice) {
            closeNotice(notice, notice.contains(document.activeElement));
        });
    });
})();
