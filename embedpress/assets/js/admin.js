/**
 * @package     EmbedPress
 * @author      EmbedPress <help@embedpress.com>
 * @copyright   Copyright (C) 2018 EmbedPress. All rights reserved.
 * @license     GPLv2 or later
 * @since       1.7.0
 */
(function ($) {
    'use strict';

    var __ = wp.i18n.__;
    $(document).on('click', '.embedpress-plugin-notice-dismissible.is-dismissible', function () {
        var data = {
            action: 'embedpress_notice_dismiss',
            security: EMBEDPRESS_ADMIN_PARAMS.nonce,
        };

        $.post(EMBEDPRESS_ADMIN_PARAMS.ajaxurl, data, function () {

        });
    });


})(jQuery);




// leon js 

const rengeControls = document.querySelectorAll('.range-control');
const adToggleSwitch = document.querySelector('.sponsored-active_btn');
const videoBtn = document.querySelector('.btn-video');
const imgBtn = document.querySelector('.btn-img');
const videoBtnBody = document.querySelector('.video-body');
const imgBtnBody = document.querySelector('.img-body');
const videoPlayBtn = document.querySelector('.video-play_btn');
const videoPopPup = document.querySelector('.popup-video-wrap');
const closePopPup = document.querySelector('.close-video_btn');
const slideLink = document.querySelector('.sponsored-floating_quick-links_wrapper');
const floatingQuckLinks = document.querySelector('.sponsored-floating_quick-links');
const activeIcon = document.querySelector('.active-icon');
const closeIcon = document.querySelector('.close-icon');

rengeControls?.forEach((rangeControl) => {
    const minus = rangeControl.querySelector('.range_negative');
    const plus = rangeControl.querySelector('.range_positive');
    const input = rangeControl.querySelector('.range__value');


    minus.addEventListener('click', function () {
        let v = parseInt(input.value);

        if (v > 0) {
            input.value = v - 1;
        }
    })

    plus.addEventListener('click', function () {
        input.value = parseInt(input.value) + 1;
    })
})

videoBtn?.addEventListener('click', function () {

    if (adToggleSwitch) {
        this.classList.add('sponsored-active_btn');
        imgBtn.classList.remove('sponsored-active_btn');
        videoBtnBody.classList.add('toggle-active');
        imgBtnBody.classList.remove('toggle-active');
    }
});

imgBtn?.addEventListener('click', function () {
    if (adToggleSwitch) {
        this.classList.add('sponsored-active_btn');
        videoBtn.classList.remove('sponsored-active_btn');
        imgBtnBody.classList.add('toggle-active');
        videoBtnBody.classList.remove('toggle-active');

    }
});

// Custom Ads tabs are divs: let Enter and Space switch them too.
document.querySelectorAll('.sponsored-toggle_btn[role="button"]').forEach(function (btn) {
    btn.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            btn.click();
        }
    });
});

videoPlayBtn?.addEventListener('click', function () {
    videoPopPup.classList.add('popup-active');
})

closePopPup?.addEventListener('click', function () {
    videoPopPup.classList.remove('popup-active');
})

activeIcon?.addEventListener('click', function(){
    slideLink.classList.add('sponsored-link_active');
    this.classList.remove('sponsored-link_active');
    closeIcon.classList.add('sponsored-link_active')
})
closeIcon?.addEventListener('click', function(){
    slideLink.classList.remove('sponsored-link_active');
    this.classList.remove('sponsored-link_active');
    activeIcon.classList.add('sponsored-link_active')
})
floatingQuckLinks?.addEventListener('click', function(){
    slideLink.classList.remove('sponsored-link_active');
    activeIcon.classList.add('sponsored-link_active');
    closeIcon.classList.remove('sponsored-link_active')
})

// Introduction Tab Functionality
document.addEventListener('DOMContentLoaded', function() {
    const tabButtons = document.querySelectorAll('.embedpress-intro-tab-btn');
    const tabPanels = document.querySelectorAll('.embedpress-intro-tab-panel');

    tabButtons.forEach(function(button) {
        button.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');

            // Remove active class from all buttons and panels
            tabButtons.forEach(function(btn) {
                btn.classList.remove('active');
            });
            tabPanels.forEach(function(panel) {
                panel.classList.remove('active');
            });

            // Add active class to clicked button
            this.classList.add('active');

            // Show corresponding panel
            const targetPanel = document.getElementById(targetTab + '-tab');
            if (targetPanel) {
                targetPanel.classList.add('active');
            }
        });
    });

    // Video Popup Functionality
    var videoTrigger = document.querySelector('.embedpress-video-trigger');
    var videoOverlay = document.querySelector('.embedpress-video-popup-overlay');

    if (videoOverlay) {
        var videoIframe = videoOverlay.querySelector('iframe');
        var videoClose = videoOverlay.querySelector('.embedpress-video-popup-close');

        if (videoTrigger) {
            var videoUrl = videoTrigger.getAttribute('data-video-url');

            videoTrigger.addEventListener('click', function () {
                videoIframe.setAttribute('src', videoUrl);
                videoOverlay.style.display = 'flex';
            });

            videoTrigger.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    videoTrigger.click();
                }
            });
        }

        // The close button and backdrop work for every trigger, including the
        // Getting started card's video button.
        videoClose.addEventListener('click', function () {
            videoOverlay.style.display = 'none';
            videoIframe.setAttribute('src', '');
        });

        videoOverlay.addEventListener('click', function (e) {
            if (e.target === videoOverlay) {
                videoOverlay.style.display = 'none';
                videoIframe.setAttribute('src', '');
            }
        });
    }
});





// Dashboard "Getting started" card: editor tabs and the video guide.
document.addEventListener('DOMContentLoaded', function () {
    var card = document.querySelector('.ep-start');
    if (!card) {
        return;
    }

    var tabs = Array.prototype.slice.call(card.querySelectorAll('.ep-start__tab'));

    function select(tab) {
        tabs.forEach(function (t) {
            var on = t === tab;
            var panel = document.getElementById(t.getAttribute('aria-controls'));
            t.classList.toggle('is-active', on);
            t.setAttribute('aria-selected', on ? 'true' : 'false');
            t.setAttribute('tabindex', on ? '0' : '-1');
            if (panel) {
                panel.hidden = !on;
            }
        });
    }

    tabs.forEach(function (tab, i) {
        tab.addEventListener('click', function () {
            select(tab);
        });
        tab.addEventListener('keydown', function (e) {
            var next = null;
            if (e.key === 'ArrowRight') {
                next = tabs[(i + 1) % tabs.length];
            } else if (e.key === 'ArrowLeft') {
                next = tabs[(i - 1 + tabs.length) % tabs.length];
            } else if (e.key === 'Home') {
                next = tabs[0];
            } else if (e.key === 'End') {
                next = tabs[tabs.length - 1];
            }
            if (next) {
                e.preventDefault();
                select(next);
                next.focus();
            }
        });
    });

    var video = card.querySelector('.ep-start__video');
    var overlay = document.querySelector('.embedpress-video-popup-overlay');
    if (video && overlay) {
        video.addEventListener('click', function () {
            var iframe = overlay.querySelector('iframe');
            if (iframe) {
                iframe.setAttribute('src', video.getAttribute('data-video-url'));
            }
            overlay.style.display = 'flex';
        });
    }
});

// Elements page: Gutenberg / Elementor / Classic Editor tabs.
// The last tab opened is kept for the browser session.
document.addEventListener('DOMContentLoaded', function () {
    var wrap = document.querySelector('.ep-elements-tabs');
    if (!wrap) {
        return;
    }

    var tabs = Array.prototype.slice.call(wrap.querySelectorAll('.ep-elements-tabs__tab'));
    var storeKey = 'embedpress-elements-tab';

    function select(tab, focus) {
        tabs.forEach(function (t) {
            var on = t === tab;
            var panel = document.getElementById(t.getAttribute('aria-controls'));
            t.classList.toggle('is-active', on);
            t.setAttribute('aria-selected', on ? 'true' : 'false');
            t.setAttribute('tabindex', on ? '0' : '-1');
            if (panel) {
                panel.hidden = !on;
            }
        });
        if (focus) {
            tab.focus();
        }
        try {
            window.sessionStorage.setItem(storeKey, tab.getAttribute('data-tab'));
        } catch (e) {}
    }

    tabs.forEach(function (tab, i) {
        tab.addEventListener('click', function () {
            select(tab, false);
        });
        tab.addEventListener('keydown', function (e) {
            var next = null;
            if (e.key === 'ArrowRight') {
                next = tabs[(i + 1) % tabs.length];
            } else if (e.key === 'ArrowLeft') {
                next = tabs[(i - 1 + tabs.length) % tabs.length];
            } else if (e.key === 'Home') {
                next = tabs[0];
            } else if (e.key === 'End') {
                next = tabs[tabs.length - 1];
            }
            if (next) {
                e.preventDefault();
                select(next, true);
            }
        });
    });

    var saved = null;
    try {
        saved = window.sessionStorage.getItem(storeKey);
    } catch (e) {}
    var savedTab = saved && wrap.querySelector('.ep-elements-tabs__tab[data-tab="' + saved + '"]');
    if (savedTab) {
        select(savedTab, false);
    }
});

// Settings > PDF Custom Color: show the picked color as a hex code and in the toolbar preview.
document.addEventListener('DOMContentLoaded', function () {
    var input = document.getElementById('embedpress_pdf_global_custom_color');
    var box = input && input.closest('.ep-pdf-color');
    if (!box) {
        return;
    }
    var hex = box.querySelector('.ep-pdf-color__hex');
    var preview = box.querySelector('.ep-pdf-color__preview');

    function sync() {
        if (hex) {
            hex.textContent = String(input.value).toUpperCase();
        }
        if (preview) {
            preview.style.setProperty('--ep-pdf-toolbar', input.value);
        }
    }

    input.addEventListener('input', sync);
    input.addEventListener('change', sync);
});

// Sidebar: Sources dropdown.
// Clicking "Sources" always lands on "All":
// - On any other page it opens the Sources page, which shows All with the
//   category list open.
// - On the Sources page it opens the list and selects All (category and
//   status filter). When All is already selected, it closes the list.
// A category filters the list in place on the Sources page (see
// templates/sources.php); on any other page it opens the Sources page with
// that category selected (?source_tab=<category>).
document.addEventListener('DOMContentLoaded', function () {
    var item = document.querySelector('.embedpress-sidebar .sidebar__item.sources-item');
    var link = item && item.querySelector('.sidebar__link.sources');
    var menu = item && item.querySelector('.tab-button-section');
    if (!link || !menu) {
        return;
    }

    var onSourcesPage = link.classList.contains('active');

    menu.id = menu.id || 'embedpress-sources-menu';
    link.setAttribute('aria-controls', menu.id);
    item.setAttribute('data-dropdown', '');
    setOpen(item.classList.contains('show'));

    function setOpen(open) {
        item.classList.toggle('is-open', open);
        link.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    if (onSourcesPage) {
        link.addEventListener('click', function (event) {
            event.preventDefault();

            var allTab = menu.querySelector('.tab-button[data-tab="all"]');
            var allStatus = document.querySelector('.source-filter-chip[data-status="all"]');
            var allSelected = (!allTab || allTab.classList.contains('active')) &&
                (!allStatus || allStatus.classList.contains('is-active'));

            if (item.classList.contains('is-open') && allSelected) {
                setOpen(false);
                return;
            }

            setOpen(true);
            if (allTab) {
                allTab.click();
            }
            if (allStatus) {
                allStatus.click();
            }

            // Drop ?source_tab so a reload keeps showing All.
            var url = new URL(window.location.href);
            if (url.searchParams.has('source_tab')) {
                url.searchParams.delete('source_tab');
                window.history.replaceState(null, '', url.toString());
            }
        });
        return;
    }

    menu.querySelectorAll('.tab-button').forEach(function (button) {
        button.setAttribute('role', 'link');
        button.setAttribute('tabindex', '0');

        function openCategory() {
            var url = new URL(link.href, window.location.href);
            url.searchParams.set('source_tab', button.getAttribute('data-tab'));
            window.location.href = url.toString();
        }

        button.addEventListener('click', openCategory);
        button.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                openCategory();
            }
        });
    });
});
