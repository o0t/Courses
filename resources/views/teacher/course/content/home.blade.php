@extends('layouts.app')
@section('title',__('Course Content'))
@section('active.content.home','active')
@section('active.course.contents','active')
@section('content')
 {{-- content --}}

 <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>


 <script src="{{ asset('assets/js/content.js') }}"></script>


 <div class="page-wrapper">
    <!-- Page header -->

    @include('teacher.course._nav-course')
    <div class="container-xl mt-4">
            {{-- Nav / End --}}
            <br>
            <div class="d-flex flex-wrap justify-content-end gap-2 mb-3">
                <a href="{{ route('teacher.course.interactive.create', [$Course->url, 'quiz']) }}" class="btn btn-outline-primary"><i class="bx bx-list-check me-1"></i>{{ __('Add quiz') }}</a>
                <a href="{{ route('teacher.course.interactive.create', [$Course->url, 'exercise']) }}" class="btn btn-outline-primary"><i class="bx bx-code-block me-1"></i>{{ __('Add coding exercise') }}</a>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-report"><i class="bx bx-plus me-1"></i>{{ __('Add lesson or section') }}</button>
            </div>


            <br><br><br>


            @if ($Course->content->isEmpty())
                <div class="col-12">
                    <div class="card card-md sticky-top">
                    <div class="card-body">
                        <div class="row align-items-center">
                        <div class="col-12 text-center">
                            <h3 class="h1">{{ __('You do not have content for your course') }}</h3>
                            <div class="markdown text-secondary">
                                {{ __('Create content and sections for your course now') }}
                            </div>
                        </div>
                        </div>
                    </div>
                    </div>
                </div>
            @else
                {{-- Table --}}
                <div class="card">
                    <div class="table-responsive">
                    <table class="table table-vcenter card-table table-hover">
                        <thead>
                        <tr>
                            <th> - </th>
                            <th>{{ __('Title') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('status') }}</th>
                            <th class="w-1"></th>
                            <th class="w-1"></th>
                            <th class="w-1"></th>
                            <th class="w-1"></th>
                        </tr>
                        </thead>
                        <tbody>
                                @foreach ($Course->content as $content)
                                <tr @class(['table-active fw-bold' => $content->isSection()])>
                                    <td>{{ $content->serial }}</td>
                                    <td>{{ $content->title }}</td>
                                    <td>@if ($content->isSection())<span class="badge bg-dark-lt">{{ __('Section') }}</span>@else<span class="badge bg-blue-lt"><i class="bx {{ \App\Models\Content::TYPE_ICONS[$content->type] ?? 'bx-book' }} me-1"></i>{{ __($content->type) }}</span>@endif</td>
                                    <td><span class="badge {{ $content->status === 'general' ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ __($content->status) }}</span></td>
                                    <td class="text-nowrap">
                                        <form action="{{ route('teacher.course.contents.move', [$content, 'up']) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-icon btn-outline-secondary" title="{{ __('Move up') }}" @disabled($loop->first)>
                                                <i class='bx bx-chevron-up'></i>
                                            </button>
                                        </form>
                                        <form action="{{ route('teacher.course.contents.move', [$content, 'down']) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-icon btn-outline-secondary" title="{{ __('Move down') }}" @disabled($loop->last)>
                                                <i class='bx bx-chevron-down'></i>
                                            </button>
                                        </form>
                                    </td>
                                    <td>
                                        @unless ($content->isSection())
                                            <a href="{{ route('course.content.get', ['title' => $Course->title, 'token' => $content->token]) }}" class="btn btn-primary w-100" title="{{ __('View') }}">
                                                <i class='bx bx-show-alt'></i>
                                            </a>
                                        @endunless
                                    </td>
                                    <td>
                                        <a href="{{ ($content->isQuiz() || $content->isExercise()) ? route('teacher.course.interactive.edit', $content) : route('teacher.course.contents.edit', $content) }}" class="btn btn-success w-100" title="{{ __('Edit') }}">
                                            <i class='bx bxs-edit'></i>
                                        </a>
                                    </td>
                                    <td>
                                        <form action="{{ route('teacher.course.contents.delete', $content) }}" method="POST"
                                              onsubmit="return confirm('{{ __('Delete this content? This cannot be undone.') }}');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger w-100" title="{{ __('Delete') }}">
                                                <i class='bx bxs-trash'></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                @endforeach
                        </tbody>
                    </table>
                    <br>

                    </div>
                </div>
                {{-- Table / End --}}
            @endif





            {{-- Model --}}
                <div class="modal modal-blur fade" id="modal-report" tabindex="-1" style="display: none;" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                      <form id="myForm" action="{{ route('teacher.course.contents.create',$Course->url) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="modal-content">
                          <div class="modal-header">
                            <h5 class="modal-title content-title">{{ __('Create content') }}</h5>
                            <h5 class="modal-title section-title" style="display: none;">{{ __('Create Section') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                          </div>
                          <div class="modal-body">
                            <label class="form-label">{{ __('Content Type') }}</label>
                            <div class="form-selectgroup-boxes row mb-3">
                              <div class="col-lg-6">
                                <label class="form-selectgroup-item">
                                  <input type="radio" name="content_type" value="writing" class="form-selectgroup-input report-type-radio" checked="">
                                  <span class="form-selectgroup-label d-flex align-items-center p-3">
                                    <span class="me-3">
                                      <span class="form-selectgroup-check"></span>
                                    </span>
                                    <span class="form-selectgroup-label-content">
                                      <span class="form-selectgroup-title strong mb-1">{{ __('Content writing') }}</span>
                                      <span class="d-block text-secondary">{{ __('To write text content only') }}</span>
                                    </span>
                                  </span>
                                </label>
                              </div>

                              <div class="col-lg-6">
                                <label class="form-selectgroup-item">
                                  <input type="radio" name="content_type" value="upload" class="form-selectgroup-input report-type-radio">
                                  <span class="form-selectgroup-label d-flex align-items-center p-3">
                                    <span class="me-3">
                                      <span class="form-selectgroup-check"></span>
                                    </span>
                                    <span class="form-selectgroup-label-content">
                                      <span class="form-selectgroup-title strong mb-1">{{ __('Upload content') }}</span>
                                      <span class="d-block text-secondary">{{ __('To upload your content') }}</span>
                                    </span>
                                  </span>
                                </label>
                              </div>

                              <div class="col-lg-6 mt-3">
                                <label class="form-selectgroup-item">
                                  <input type="radio" name="content_type" value="section" class="form-selectgroup-input report-type-radio" >
                                  <span class="form-selectgroup-label d-flex align-items-center p-3">
                                    <span class="me-3">
                                      <span class="form-selectgroup-check"></span>
                                    </span>
                                    <span class="form-selectgroup-label-content">
                                      <span class="form-selectgroup-title strong mb-1">{{ __('Create a section') }}</span>
                                      <span class="d-block text-secondary">{{ __('A special section is created for specific content of your course') }}</span>
                                    </span>
                                  </span>
                                </label>
                              </div>
                            </div>

                            <div class="mb-3 title-content">
                                <label class="form-label">{{ __('title') }}</label>
                                <input type="text" class="form-control" name="title" value="{{ old('title') }}" placeholder="{{ __('Content Title') }}">
                                @error('title')
                                  <div class="form-text text-danger">{{ $errors->first('title') }}</div>
                                @enderror
                            </div>

                            <div class="col-sm-12 col-md-12 input-texts">
                                <div class="mb-12">
                                    <div class="hr-text">
                                        <i class='bx bx-clipboard' ></i>
                                    </div>

                                    <label class="form-label">{{ __('Text content') }}</label>
                                    <textarea id="tinymce-default" value="{{ old('txt_content') }}" name="txt_content"></textarea>
                                    @error('txt_content')
                                        <div class="form-text text-danger">{{ $errors->first('txt_content') }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-sm-12 col-md-12 additional-inputs" style="display: none;">
                                <div class="mb-12">
                                    <div class="form-label">{{ __('upload a file') }}</div>
                                    <input type="file" name="file" class="form-control">
                                    @error('file')
                                        <div class="form-text text-danger">{{ $errors->first('file') }}</div>
                                    @enderror
                                </div>


                                    <div class="mb-12">
                                        <div class="hr-text">
                                            <i class='bx bx-clipboard' ></i>
                                        </div>

                                        <label class="form-label">{{ __('Description') }}</label>
                                        <textarea id="tinymce-default" value="{{ old('description') }}" name="description"></textarea>
                                        @error('description')
                                            <div class="form-text text-danger">{{ $errors->first('description') }}</div>
                                        @enderror
                                    </div>
                            </div>

                            {{-- section --}}
                            <div class="col-sm-12 col-md-12 input-section" style="display: none;">

                                <div class="mb-3">
                                    <label class="form-label">{{ __('Section Title') }}</label>
                                    <input type="text" class="form-control" name="title_section" value="{{ old('title_section') }}" placeholder="{{ __('Section Title') }}">
                                    @error('title_section')
                                      <div class="form-text text-danger">{{ $errors->first('title_section') }}</div>
                                    @enderror
                                </div>

                            </div>
                            {{-- section --}}

                                <br>
                                <div class="allow_comments">
                                    <label class="row">
                                    <span class="col">{{ __('Allow comments') }}</span>
                                    <span class="col-auto">
                                        <label class="form-check form-check-single form-switch">
                                        <input class="form-check-input" name="allow_comments" type="checkbox" checked="">
                                        </label>
                                    </span>
                                    </label>
                                </div>

                                <br>

                            <div class="modal-footer create-content">
                                <a href="#" class="btn btn-link link-secondary" data-bs-dismiss="modal">
                                {{ __('Cancel') }}
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                        <path d="M12 5l0 14"></path>
                                        <path d="M5 12l14 0"></path>
                                    </svg>
                                    {{ __('Create Content') }}
                                </button>
                            </div>


                            <div class="modal-footer create-section" style="display: none;">
                                <a href="#" class="btn btn-link link-secondary" data-bs-dismiss="modal">
                                {{ __('Cancel') }}
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                        <path d="M12 5l0 14"></path>
                                        <path d="M5 12l14 0"></path>
                                    </svg>
                                    {{ __('Create Section') }}
                                </button>
                            </div>
                        </div>
                        </div>
                      </form>
                    </div>
                  </div>
                </div>
            {{-- Model / End --}}
    {{-- content / End --}}

@endsection

@section('js')

        {{-- Model --}}
            {{-- jquery --}}
            <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>

            <script>
            $(document).ready(function() {

                $('.report-type-radio').on('change', function() {
                    if ($(this).val() === 'upload') {

                        $('.input-section').hide();
                        $('.create-section').hide();
                        $('.section-title').hide();
                        $('.input-texts').hide();

                        $('.additional-inputs').show();
                        $('.title-content').show();
                        $('.allow_comments').show();
                        $('.content-title').show();
                        $('.create-content').show();

                    } else if ($(this).val() === 'writing'){

                        $('.additional-inputs').hide();
                        $('.input-section').hide();
                        $('.create-section').hide();
                        $('.section-title').hide();

                        $('.input-texts').show();
                        $('.title-content').show();
                        $('.allow_comments').show();
                        $('.content-title').show();
                        $('.create-content').show();

                    }else {

                        $('.additional-inputs').hide();
                        $('.input-texts').hide();
                        $('.title-content').hide();
                        $('.create-content').hide();
                        $('.allow_comments').hide();
                        $('.content-title').hide();

                        $('.input-section').show();
                        $('.create-section').show();
                        $('.section-title').show();

                    }
                });

            });
            </script>
        {{-- Model / End --}}


        {{-- Txt Content --}}
        <script>
            document.addEventListener("DOMContentLoaded", function() {
            let options = {
                selector: '#tinymce-default',
                height: 250,
                menubar: false,
                statusbar: false,
                plugins: [
                'advlist autolink lists link image charmap print preview anchor',
                'searchreplace visualblocks code fullscreen',
                'insertdatetime media table paste code help wordcount'
                ],
                toolbar: 'undo redo | formatselect | ' +
                'bold italic backcolor | alignleft aligncenter ' +
                'alignright alignjustify | bullist numlist outdent indent | ' +
                'removeformat',
                content_style: 'body { font-family: -apple-system, BlinkMacSystemFont, San Francisco, Segoe UI, Roboto, Helvetica Neue, sans-serif; font-size: 14px; -webkit-font-smoothing: antialiased; }'
            }
            if (localStorage.getItem("tablerTheme") === 'dark') {
                options.skin = 'oxide-dark';
                options.content_css = 'dark';
            }
            tinyMCE.init(options);
            })
        </script>
        {{-- Txt Content --}}


@endsection
