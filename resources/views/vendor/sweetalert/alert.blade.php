{{-- Flash alerts from toast()/alert(). The JSON is kept in the page so pages loaded without a reload can show it too. --}}
@if (Session::has('alert.config'))
    <script type="application/json" class="flash-alert">{!! Session::pull('alert.config') !!}</script>
@endif
<script>
    window.showFlashAlert = window.showFlashAlert || function (root) {
        (root || document).querySelectorAll('script.flash-alert').forEach(function (holder) {
            try {
                var data = JSON.parse(holder.textContent);
                if (window.Swal) {
                    Swal.fire(data.config || data);
                }
            } catch (error) {}
            holder.remove();
        });
    };
    window.showFlashAlert();
</script>
