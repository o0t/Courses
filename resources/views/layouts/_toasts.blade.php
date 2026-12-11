{{-- Messages from toast(). The JSON stays in the page so pages loaded without a reload can show it too. --}}
@if (session()->has('toast'))
    <script type="application/json" class="flash-alert">@json(session()->pull('toast'))</script>
@endif
<div class="app-toasts" aria-live="polite"></div>
<style>
    .app-toasts { position: fixed; top: 1rem; inset-inline-end: 1rem; z-index: 1090; display: flex; flex-direction: column; gap: .5rem; width: min(360px, calc(100vw - 2rem)); pointer-events: none; }
    .app-toast { pointer-events: auto; display: flex; align-items: flex-start; gap: .6rem; padding: .75rem .9rem; border-radius: 8px; background: var(--tblr-bg-surface, #fff); color: var(--tblr-body-color, #1e293b); box-shadow: 0 8px 24px rgba(15, 23, 42, .16); border-inline-start: 4px solid var(--app-toast-color); position: relative; overflow: hidden; animation: app-toast-in .2s ease-out; }
    .app-toast.is-leaving { animation: app-toast-out .2s ease-in forwards; }
    .app-toast .bx { font-size: 1.35rem; color: var(--app-toast-color); flex-shrink: 0; }
    .app-toast-text { flex: 1; font-size: .875rem; line-height: 1.4; padding-top: .1rem; }
    .app-toast-close { border: 0; background: none; color: inherit; opacity: .5; padding: 0; font-size: 1.1rem; line-height: 1; }
    .app-toast-close:hover { opacity: 1; }
    .app-toast-bar { position: absolute; inset-inline-start: 0; bottom: 0; height: 3px; background: var(--app-toast-color); opacity: .35; animation: app-toast-bar linear forwards; }
    @keyframes app-toast-in { from { opacity: 0; transform: translateY(-8px); } }
    @keyframes app-toast-out { to { opacity: 0; transform: translateY(-8px); } }
    @keyframes app-toast-bar { from { width: 100%; } to { width: 0; } }
</style>
<script src="{{ asset('js/toast.js?v=1') }}"></script>
