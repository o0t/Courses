/**
 * Completes a video, text or file lesson on its own, without a button:
 *  - a video counts as done when it ends or 90% of it has played;
 *  - any other lesson counts as done when the student reaches its end
 *    after spending a few seconds on it.
 * Then the progress bar, the lesson list and the lesson actions are refreshed
 * in place, without reloading the page.
 */
(function () {
    'use strict';

    var marker = document.getElementById('lesson-end');
    if (!marker) {
        return;
    }

    var url = marker.dataset.completeUrl;
    var token = document.querySelector('meta[name="csrf-token"]');
    var MIN_SECONDS_ON_PAGE = 8;
    var openedAt = Date.now();
    var sent = false;

    function refreshRegions() {
        return fetch(window.location.href, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (response) { return response.text(); })
            .then(function (html) {
                var page = new DOMParser().parseFromString(html, 'text/html');
                ['#lesson-progress', '#lesson-sidebar', '#lesson-actions'].forEach(function (selector) {
                    var fresh = page.querySelector(selector);
                    var current = document.querySelector(selector);
                    if (fresh && current) {
                        current.replaceWith(fresh);
                    }
                });
            });
    }

    function complete() {
        if (sent) {
            return;
        }
        sent = true;

        fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': token ? token.content : ''
            }
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            })
            .then(function (data) {
                if (data.new && window.Swal) {
                    window.Swal.fire({
                        toast: true, position: 'top-end', icon: 'success', timer: 2500, showConfirmButton: false,
                        title: document.documentElement.lang === 'ar' ? 'أكملت الدرس' : 'Lesson completed'
                    });
                }
                return refreshRegions();
            })
            .catch(function () {
                sent = false;
            });
    }

    var video = document.querySelector('.card video');

    if (marker.dataset.type === 'video' && video) {
        video.addEventListener('ended', complete);
        video.addEventListener('timeupdate', function () {
            if (video.duration && video.currentTime / video.duration >= 0.9) {
                complete();
            }
        });
        return;
    }

    function tryWhenSeen() {
        var waited = (Date.now() - openedAt) / 1000;
        if (waited >= MIN_SECONDS_ON_PAGE) {
            complete();
        } else {
            window.setTimeout(tryWhenSeen, (MIN_SECONDS_ON_PAGE - waited) * 1000);
        }
    }

    if ('IntersectionObserver' in window) {
        var observer = new IntersectionObserver(function (entries) {
            if (entries.some(function (entry) { return entry.isIntersecting; })) {
                observer.disconnect();
                tryWhenSeen();
            }
        });
        observer.observe(marker);
    } else {
        tryWhenSeen();
    }
})();
