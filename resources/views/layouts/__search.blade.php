                            {{-- Search --}}
                            <div class="me-3 mt-2 d-none d-md-block position-relative">
                                <div class="input-icon">
                                    <input type="text" id="search" class="form-control" name="search" placeholder="{{ __('Search for the course') }}">
                                    <span class="input-icon-addon">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-search" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                            <path d="M10 10m-7 0a7 7 0 1 0 14 0a7 7 0 1 0 -14 0"></path>
                                            <path d="M21 21l-6 -6"></path>
                                        </svg>
                                    </span>
                                </div>
                                <div id="results" style="display: none; position: absolute; z-index: 1000; background: white; border: 1px solid #ccc; max-height: 200px; overflow-y: auto;"></div>
                            </div>

                            <script>
                                $(document).ready(function() {
                                    $('#search').on('input', function() {
                                        var query = $(this).val();

                                        if (query.length < 2) {
                                            $('#results').hide();
                                            return;
                                        }

                                        $.ajax({
                                            url: '{{ route("course.search") }}',
                                            type: 'POST',
                                            data: {
                                                _token: '{{ csrf_token() }}',
                                                search: query
                                            },
                                            success: function(data) {
                                                const results = $('#results').empty().show();

                                                if (data.length === 0) {
                                                    results.append($('<div class="result-item" style="padding: 10px;">').text(@json(__('No results found'))));
                                                    return;
                                                }

                                                $.each(data, function(index, course) {
                                                    const label = course.tags.length ? course.title + ' (' + course.tags.join(', ') + ')' : course.title;
                                                    const item = $('<div class="result-item" style="padding: 10px;">').text(label);

                                                    results.append($('<a style="text-decoration: none; color: inherit;">').attr('href', course.url).append(item));
                                                });
                                            },
                                            error: function() {
                                                $('#results').empty().show().append('<div class="result-item" style="padding: 10px;">Error retrieving data</div>');
                                            }
                                        });
                                        if (query.length === 0) {
                                            $('#results').hide();
                                        }
                                    });

                                    $(document).on('click', '.result-item', function() {
                                        $('#search').val($(this).text());
                                        $('#results').hide();
                                    });

                                    $(document).on('click', function(event) {
                                        if (!$(event.target).closest('#search').length) {
                                            $('#results').hide();
                                        }
                                    });
                                });
                            </script>

                            <style>
                                #results {
                                    display: none;
                                    position: absolute;
                                    z-index: 1000;
                                    background: white;
                                    border: 1px solid #ccc;
                                    max-height: 200px;
                                    max-width: 270px;
                                    min-width: 270px;
                                    overflow-y: auto;
                                    color: black
                                }
                                .result-item {
                                    padding: 10px;
                                    cursor: pointer;
                                }
                                .result-item:hover {
                                    background-color: #f0f0f0;
                                }
                            </style>
                            {{-- Search / End --}}
