<div class="position-relative w-100" style="max-width: 320px">
    <div class="input-icon">
        <span class="input-icon-addon"><i class="bx bx-search fs-3"></i></span>
        <input type="search" id="search" class="form-control" autocomplete="off" placeholder="{{ __('Search for the course') }}" aria-label="{{ __('Search for the course') }}">
    </div>
    <div id="results" class="dropdown-menu w-100 mt-1" style="max-height: 320px; overflow-y: auto;"></div>
</div>

<script>
    $(function () {
        const results = $('#results');
        let timer = null;

        $('#search').on('input', function () {
            const query = $(this).val().trim();
            clearTimeout(timer);

            if (query.length < 2) {
                results.removeClass('show').empty();
                return;
            }

            timer = setTimeout(function () {
                $.post('{{ route('course.search') }}', { _token: '{{ csrf_token() }}', search: query })
                    .done(function (data) {
                        results.empty().addClass('show');

                        if (data.length === 0) {
                            results.append($('<span class="dropdown-item text-secondary">').text(@json(__('No results found'))));
                            return;
                        }

                        $.each(data, function (index, course) {
                            const item = $('<a class="dropdown-item d-flex flex-column align-items-start">').attr('href', course.url);
                            item.append($('<span class="fw-medium">').text(course.title));
                            if (course.tags.length) {
                                item.append($('<small class="text-secondary">').text(course.tags.join(', ')));
                            }
                            results.append(item);
                        });
                    })
                    .fail(function () {
                        results.empty().addClass('show').append($('<span class="dropdown-item text-danger">').text(@json(__('Error retrieving data'))));
                    });
            }, 250);
        });

        $(document).on('click', function (event) {
            if (! $(event.target).closest('#search, #results').length) {
                results.removeClass('show');
            }
        });
    });
</script>
