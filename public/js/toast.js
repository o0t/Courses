/**
 * Small toast messages in the template's own style: Toast.show('Saved', 'success').
 * Also shows messages that PHP's toast() left in the page as <script class="flash-alert">.
 */
(function () {
    var styles = {
        success: { color: '#2fb344', icon: 'bx-check-circle' },
        error: { color: '#d63939', icon: 'bx-error-circle' },
        warning: { color: '#f59f00', icon: 'bx-error' },
        info: { color: '#4299e1', icon: 'bx-info-circle' }
    };

    function container() {
        var box = document.querySelector('.app-toasts');

        if (!box) {
            box = document.createElement('div');
            box.className = 'app-toasts';
            document.body.appendChild(box);
        }

        return box;
    }

    function close(toast) {
        if (toast.classList.contains('is-leaving')) { return; }
        toast.classList.add('is-leaving');
        setTimeout(function () { toast.remove(); }, 200);
    }

    function show(message, type, timeout) {
        if (!message) { return; }

        var style = styles[type] || styles.success;
        var duration = timeout || (type === 'error' ? 6000 : 4000);
        var toast = document.createElement('div');
        var closeLabel = document.documentElement.lang === 'ar' ? 'إغلاق' : 'Close';

        toast.className = 'app-toast';
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
        toast.style.setProperty('--app-toast-color', style.color);
        toast.innerHTML = '<i class="bx ' + style.icon + '"></i><div class="app-toast-text"></div>'
            + '<button type="button" class="app-toast-close" aria-label="' + closeLabel + '">&times;</button>'
            + '<span class="app-toast-bar" style="animation-duration:' + duration + 'ms"></span>';
        toast.querySelector('.app-toast-text').textContent = message;
        toast.querySelector('.app-toast-close').addEventListener('click', function () { close(toast); });

        container().appendChild(toast);

        var timer = setTimeout(function () { close(toast); }, duration);
        toast.addEventListener('mouseenter', function () { clearTimeout(timer); toast.querySelector('.app-toast-bar').style.animationPlayState = 'paused'; });
        toast.addEventListener('mouseleave', function () { timer = setTimeout(function () { close(toast); }, 1500); });
    }

    function showFlash(root) {
        (root || document).querySelectorAll('script.flash-alert').forEach(function (holder) {
            try {
                var data = JSON.parse(holder.textContent);
                show(data.message, data.type);
            } catch (error) {}
            holder.remove();
        });
    }

    window.Toast = { show: show };
    window.showFlashAlert = showFlash;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { showFlash(); });
    } else {
        showFlash();
    }
})();
