@if (config('app.demo_accounts'))
    @php($nextReset = \App\Support\DemoSchedule::nextResetAt())
    <div class="demo-banner text-center small py-2 px-3 d-print-none" role="status"
         data-reset-at="{{ $nextReset->getTimestampMs() }}"
         data-label-now="{{ __('Resetting the demo data now…') }}">
        <i class="bx bx-refresh me-1"></i>
        {{ __('This is a demo: all data goes back to the start every :hours hours, and uploading files is turned off.', ['hours' => \App\Support\DemoSchedule::hours()]) }}
        <span class="demo-banner-next text-nowrap">{{ __('Next reset in') }} <strong class="demo-banner-clock" dir="ltr">--:--:--</strong></span>
    </div>
    <style>
        .demo-banner { background: rgba(247, 103, 7, .12); color: #b35309; border-bottom: 1px solid rgba(247, 103, 7, .25); }
        [data-bs-theme=dark] .demo-banner { color: #ffb168; }
    </style>
    <script>
        (function () {
            var banner = document.currentScript.previousElementSibling.previousElementSibling;
            var clock = banner.querySelector('.demo-banner-clock');
            var resetAt = Number(banner.dataset.resetAt);
            var pad = function (value) { return String(value).padStart(2, '0'); };
            var tick = function () {
                var left = Math.floor((resetAt - Date.now()) / 1000);

                if (left <= 0) {
                    banner.querySelector('.demo-banner-next').textContent = banner.dataset.labelNow;
                    clearInterval(timer);
                    return;
                }

                clock.textContent = pad(Math.floor(left / 3600)) + ':' + pad(Math.floor(left % 3600 / 60)) + ':' + pad(left % 60);
            };
            var timer = setInterval(tick, 1000);
            tick();
        })();
    </script>
@endif
