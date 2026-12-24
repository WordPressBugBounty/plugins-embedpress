/**
 * EmbedPress: loads the YouTube player API (js/vendor/ytiframeapi.js) only
 * after the visitor gives marketing consent, when a consent manager uses the
 * WP Consent API (#498). The loader requests www-widgetapi.js from
 * www.youtube.com as soon as it runs, so it must not run before consent.
 *
 * Enqueued by AssetManager::defer_youtube_api_until_consent() in place of
 * the loader, only when the WP Consent API script is on the page.
 */
(function () {
    'use strict';

    var config = window.embedpressYtApi || {};
    if (!config.src) {
        return;
    }

    var loaded = false;

    function hasConsentApi() {
        return typeof window.wp_has_consent === 'function';
    }

    // A consent manager that sets the consent type in JavaScript asks plugins
    // to wait for its wp_consent_type_defined event.
    function isConsentTypePending() {
        return hasConsentApi() && Boolean(window.waitfor_consent_hook) &&
            typeof window.wp_consent_type === 'undefined';
    }

    function hasMarketingConsent() {
        // The API script was removed after the page was built: behave as
        // before and load the API.
        if (!hasConsentApi()) return true;
        if (isConsentTypePending()) return false;
        return Boolean(window.wp_has_consent('marketing'));
    }

    function loadApi() {
        if (loaded || !hasMarketingConsent()) return;
        loaded = true;

        var script = document.createElement('script');
        script.id = 'embedpress-ytiframeapi-js';
        script.src = config.src;
        document.body.appendChild(script);
    }

    document.addEventListener('wp_consent_type_defined', loadApi);
    document.addEventListener('wp_listen_for_consent_change', function (e) {
        var changed = e.detail || {};
        if (Object.prototype.hasOwnProperty.call(changed, 'marketing')) {
            loadApi();
        }
    });

    loadApi();
})();
