/**
 * SEO Article Generator - Admin Scripts
 */

(function($) {
    'use strict';

    /**
     * Initialize on document ready
     */
    $(document).ready(function() {
        // Auto-hide dismissible notices
        setTimeout(function() {
            $('.notice.is-dismissible').fadeOut();
        }, 5000);

        // Smooth scroll to notices
        if ($('.notice').length) {
            $('html, body').animate({
                scrollTop: $('.notice').first().offset().top - 100
            }, 500);
        }
    });

})(jQuery);
