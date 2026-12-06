/**
 * EmbedPress embed schedule (#381).
 *
 * The server prints each scheduled embed inside `.ep-embed-schedule` with its
 * start and end as Unix timestamps. The page may come from a cache, so the
 * phase the server printed can be stale: this script decides again with the
 * visitor's clock, and switches the phase when the start or the end passes
 * while the page is open.
 *
 *   before → the embed waits in <template class="ep-embed-schedule__embed">
 *   active → the embed is in <div class="ep-embed-schedule__embed">
 *   after  → the embed is removed
 *
 * Each switch fires `embedpress:schedule-change` on the wrapper (bubbles),
 * with `detail.phase`, so other scripts can initialise a revealed embed.
 * A message's <template class="ep-embed-schedule__deferred"> loads when the
 * message shows.
 */
(function () {
    'use strict';

    // setTimeout() overflows past ~24.8 days; re-check before that.
    var MAX_DELAY = 2147483000;

    function readTime(el, name) {
        var value = el.getAttribute(name);
        if (value === null || value === '') {
            return null;
        }
        var seconds = parseInt(value, 10);
        return isNaN(seconds) ? null : seconds * 1000;
    }

    function phaseAt(start, end, now) {
        if (start !== null && now < start) {
            return 'before';
        }
        if (end !== null && now >= end) {
            return 'after';
        }
        return 'active';
    }

    function embedNode(wrapper) {
        for (var i = 0; i < wrapper.children.length; i++) {
            if (wrapper.children[i].classList.contains('ep-embed-schedule__embed')) {
                return wrapper.children[i];
            }
        }
        return null;
    }

    function showMessage(wrapper, phase) {
        var messages = wrapper.querySelectorAll(':scope > .ep-embed-schedule__message');
        for (var i = 0; i < messages.length; i++) {
            var own = messages[i].classList.contains('ep-embed-schedule__message--' + phase);
            if (own) {
                messages[i].removeAttribute('hidden');
                revealDeferred(messages[i]);
            } else {
                messages[i].setAttribute('hidden', '');
            }
        }
    }

    // Heavy markup in a message (Pro's replacement embed) waits in
    // <template class="ep-embed-schedule__deferred"> until the message shows.
    function revealDeferred(message) {
        var templates = message.querySelectorAll('template.ep-embed-schedule__deferred');
        for (var i = 0; i < templates.length; i++) {
            var live = document.createElement('div');
            live.className = 'ep-embed-schedule__deferred-content';
            live.appendChild(document.importNode(templates[i].content, true));
            templates[i].parentNode.replaceChild(live, templates[i]);
            announce(message.parentNode, live);
        }
    }

    // <template> → live <div>: the embed loads now.
    function reveal(wrapper) {
        var node = embedNode(wrapper);
        if (!node || node.tagName !== 'TEMPLATE') {
            return;
        }
        var live = document.createElement('div');
        live.className = node.className;
        live.appendChild(document.importNode(node.content, true));
        node.parentNode.replaceChild(live, node);
        announce(wrapper, live);
    }

    // Embed scripts (front.js, the PDF lightbox and gallery, Pro's ads) set
    // up on DOMContentLoaded. A reveal before that needs nothing: they find
    // the embed on their own. A reveal after it (the start passed while the
    // page was open) reuses the event content protection fires after an
    // unlock, which those scripts already answer.
    var CONTEXTS = {
        shortcode: 'ep-shortcode-content',
        gutenberg: 'ep-gutenberg-content',
        elementor: 'ep-elementor-content'
    };

    function announce(wrapper, container) {
        if (document.readyState === 'loading') {
            return;
        }
        var detail = {
            clientId: '',
            context: CONTEXTS[wrapper.getAttribute('data-ep-schedule-context')] || 'ep-shortcode-content',
            container: container,
            wrapper: container,
            source: 'schedule'
        };
        var event;
        try {
            event = new CustomEvent('embedpress:content-unlocked', { detail: detail });
        } catch (e) {
            event = document.createEvent('CustomEvent');
            event.initCustomEvent('embedpress:content-unlocked', false, false, detail);
        }
        document.dispatchEvent(event);
    }

    // Live <div> → <template>: iframes and media inside stop.
    function stash(wrapper) {
        var node = embedNode(wrapper);
        if (!node || node.tagName === 'TEMPLATE') {
            return;
        }
        var template = document.createElement('template');
        template.className = node.className;
        while (node.firstChild) {
            template.content.appendChild(node.firstChild);
        }
        node.parentNode.replaceChild(template, node);
    }

    function remove(wrapper) {
        var node = embedNode(wrapper);
        if (node) {
            node.parentNode.removeChild(node);
        }
    }

    function apply(wrapper, phase) {
        if (phase === 'active') {
            reveal(wrapper);
        } else if (phase === 'before') {
            stash(wrapper);
        } else {
            remove(wrapper);
        }

        showMessage(wrapper, phase);

        if (wrapper.getAttribute('data-ep-schedule-phase') !== phase) {
            wrapper.setAttribute('data-ep-schedule-phase', phase);
            var event;
            try {
                event = new CustomEvent('embedpress:schedule-change', { bubbles: true, detail: { phase: phase } });
            } catch (e) {
                event = document.createEvent('CustomEvent');
                event.initCustomEvent('embedpress:schedule-change', true, false, { phase: phase });
            }
            wrapper.dispatchEvent(event);
        }
    }

    function update(wrapper) {
        if (wrapper._epScheduleTimer) {
            clearTimeout(wrapper._epScheduleTimer);
            wrapper._epScheduleTimer = null;
        }

        var start = readTime(wrapper, 'data-ep-schedule-start');
        var end = readTime(wrapper, 'data-ep-schedule-end');
        var now = Date.now();
        var phase = phaseAt(start, end, now);

        // A page printed after the end has no embed to bring back.
        if (phase !== 'after' && !embedNode(wrapper)) {
            phase = 'after';
        }

        apply(wrapper, phase);

        var next = null;
        if (phase === 'before') {
            next = start;
        } else if (phase === 'active' && end !== null) {
            next = end;
        }

        if (next !== null) {
            var delay = Math.min(Math.max(next - now, 0) + 50, MAX_DELAY);
            wrapper._epScheduleTimer = setTimeout(function () {
                update(wrapper);
            }, delay);
        }
    }

    function init(root) {
        var wrappers = (root || document).querySelectorAll('.ep-embed-schedule');
        for (var i = 0; i < wrappers.length; i++) {
            update(wrappers[i]);
        }
    }

    window.EmbedPressSchedule = { init: init, update: update };

    // Run now: this script prints in the footer, after every scheduled embed,
    // so a cached page reveals its embed before the other embed scripts set
    // up on DOMContentLoaded. Run again then in case it was printed earlier.
    init();
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            init();
        });
    }

    // A tab that slept past a boundary may have missed its timer.
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            init();
        }
    });
})();
