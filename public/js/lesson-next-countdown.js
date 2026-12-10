/**
 * When a lesson video ends, shows a 5-second countdown over the video and then
 * opens the next lesson. The student can go at once or stay on this lesson.
 */
(function () {
    'use strict';

    var marker = document.getElementById('next-lesson');
    var video = document.querySelector('.card video');

    if (!marker || !video) {
        return;
    }

    var SECONDS = 5;
    var timer = null;
    var overlay = null;

    function label(name) {
        return marker.dataset[name] || '';
    }

    function goNext() {
        window.clearInterval(timer);
        window.location.href = marker.dataset.nextUrl;
    }

    function cancel() {
        window.clearInterval(timer);
        if (overlay) {
            overlay.remove();
            overlay = null;
        }
    }

    function show() {
        if (overlay) {
            return;
        }

        // Cover only the video, not the rest of the lesson card.
        var holder = video.parentElement;
        if (!holder.classList.contains('lesson-video-frame')) {
            holder = document.createElement('div');
            holder.className = 'lesson-video-frame';
            holder.style.position = 'relative';
            video.replaceWith(holder);
            holder.appendChild(video);
        }

        overlay = document.createElement('div');
        overlay.className = 'lesson-countdown';
        overlay.setAttribute('role', 'status');
        overlay.style.cssText = 'position:absolute;inset:0;z-index:5;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.75rem;'
            + 'background:rgba(15,26,38,.85);color:#fff;text-align:center;padding:1rem';

        var circle = document.createElement('div');
        circle.style.cssText = 'width:5rem;height:5rem;border-radius:50%;border:4px solid #2fb344;display:flex;align-items:center;justify-content:center;font-size:2rem;font-weight:700';

        var heading = document.createElement('div');
        heading.className = 'small text-uppercase';
        heading.style.opacity = '.7';
        heading.textContent = label('labelNext');

        var title = document.createElement('div');
        title.className = 'h3 mb-0 text-white';
        title.textContent = marker.dataset.nextTitle;

        var hint = document.createElement('div');
        hint.className = 'small';
        hint.style.opacity = '.8';

        var buttons = document.createElement('div');
        buttons.className = 'd-flex gap-2 mt-1';

        var go = document.createElement('button');
        go.type = 'button';
        go.className = 'btn btn-success';
        go.textContent = label('labelGo');
        go.addEventListener('click', goNext);

        var stay = document.createElement('button');
        stay.type = 'button';
        stay.className = 'btn btn-outline-light';
        stay.textContent = label('labelCancel');
        stay.addEventListener('click', cancel);

        buttons.append(go, stay);
        overlay.append(heading, circle, title, hint, buttons);
        holder.appendChild(overlay);

        var left = SECONDS;
        var tick = function () {
            circle.textContent = String(left);
            hint.textContent = label('labelIn').replace('__S__', String(left));
            if (left <= 0) {
                goNext();
            }
            left -= 1;
        };
        tick();
        timer = window.setInterval(tick, 1000);
        go.focus();
    }

    video.addEventListener('ended', show);
    video.addEventListener('play', cancel);
})();
