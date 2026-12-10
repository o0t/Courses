@php
    $user = Auth::user();
    $liked = $user->hasLiked($content->id);
    $archived = $user->hasArchive($content->id);
    $note = $user->hasNote($content->id) ? $user->ShowNote($content->id)->note : '';
@endphp

<div class="btn-list">
    <button type="button" class="btn btn-icon lesson-toggle {{ $liked ? 'text-red' : '' }}" data-url="{{ route('course.content.like', $content->token) }}" data-on="text-red" title="{{ __('Like') }}" data-bs-toggle="tooltip">
        <i class="bx {{ $liked ? 'bxs-heart' : 'bx-heart' }} fs-2" data-icon-on="bxs-heart" data-icon-off="bx-heart"></i>
    </button>
    <button type="button" class="btn btn-icon lesson-toggle {{ $archived ? 'text-purple' : '' }}" data-url="{{ route('course.content.archive', $content->token) }}" data-on="text-purple" title="{{ __('Save for later') }}" data-bs-toggle="tooltip">
        <i class="bx {{ $archived ? 'bxs-bookmark' : 'bx-bookmark' }} fs-2" data-icon-on="bxs-bookmark" data-icon-off="bx-bookmark"></i>
    </button>
    <button type="button" class="btn btn-icon {{ $note ? 'text-yellow' : '' }}" id="note-button" data-bs-toggle="modal" data-bs-target="#note-modal" title="{{ __('My notes') }}">
        <i class="bx {{ $note ? 'bxs-note' : 'bx-note' }} fs-2"></i>
    </button>
</div>

<div class="modal modal-blur fade" id="note-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('My notes') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
            </div>
            <div class="modal-body">
                <textarea id="note-text" class="form-control" rows="8" maxlength="5000" placeholder="{{ __('Write what you want to remember from this lesson…') }}">{{ $note }}</textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" data-bs-dismiss="modal">{{ __('close') }}</button>
                <button type="button" id="note-save" class="btn btn-primary ms-auto">{{ __('save') }}</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    $(function () {
        const csrf = $('meta[name="csrf-token"]').attr('content');

        $('.lesson-toggle').on('click', function () {
            const button = $(this);
            const icon = button.find('i');

            $.get(button.data('url')).done(function (response) {
                const on = /^create/.test(response.status);
                button.toggleClass(button.data('on'), on);
                icon.toggleClass(icon.data('icon-on'), on).toggleClass(icon.data('icon-off'), ! on);
            });
        });

        $('#note-save').on('click', function () {
            $.post(@json(route('course.content.note', $content->token)), { _token: csrf, note: $('#note-text').val() })
                .done(function (response) {
                    bootstrap.Modal.getInstance(document.getElementById('note-modal')).hide();
                    $('#note-button').addClass('text-yellow').find('i').removeClass('bx-note').addClass('bxs-note');
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: response.message, showConfirmButton: false, timer: 2000 });
                })
                .fail(function (xhr) {
                    Swal.fire({ icon: 'error', title: xhr.responseJSON?.message ?? @json(__('Data entry error')) });
                });
        });
    });
</script>
@endpush
