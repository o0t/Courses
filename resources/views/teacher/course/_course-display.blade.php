@extends('layouts.app')
@section('title',__('Content display settings'))
@section('active.content.home','active')
@section('active.course.display.sections','active')
@section('content')

{{-- content --}}

<div class="page-wrapper">
    <!-- Page header -->
    @include('teacher.course._nav-course')
    <div class="container-xl mt-4">
                {{-- Nav / End --}}

                <br>
                {{-- Content --}}
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif


                <form action="{{ route('teacher.course.display.update',$Course->id) }}" method="POST" class="card" enctype="multipart/form-data">
                    @csrf
                    <div class="card-body">
                      <h3 class="card-title">{{ __('Course display information') }}</h3>
                      <br>
                        <div class="mb-3">
                            <div class="form-label">{{ __('Introductory video') }}</div>
                            <input type="file" name="introductory_video" class="form-control">
                        </div>
                      <br>
                      <label class="form-label">{{ __('Course information') }}</label>
                      <textarea id="tinymce-default" name="course_information">{{ $Course->AboutCourse->course_information ?? null}}</textarea>
                      @error('course_information')
                        <div class="form-text text-danger">{{ $errors->first('course_information') }}</div>
                      @enderror

                      <div class="hr-text"> <i class='bx bx-clipboard' ></i> </div>
                      <br><br>
                      <label class="form-label">{{ __('It is recommended to be familiar with these topics before starting the course') }}</label>
                      <textarea id="tinymce-default" name="recommended_course">{{ $Course->AboutCourse->recommended_course ?? null }}</textarea>
                        @error('recommended_course')
                            <div class="form-text text-danger">{{ $errors->first('recommended_course') }}</div>
                        @enderror



                        <div class="hr-text"> <i class='bx bx-clipboard' ></i> </div>
                        <br><br>
                        <label class="form-label">{{ __('You will learn in this course') }}</label>
                        <textarea id="tinymce-default" name="learn_course">{{ $Course->AboutCourse->learn_course ?? null }}</textarea>
                          @error('learn_course')
                              <div class="form-text text-danger">{{ $errors->first('learn_course') }}</div>
                          @enderror






                        <div class="hr-text"> <i class='bx bx-clipboard' ></i> </div>
                        <br><br>
                        <label class="form-label">{{ __('Who benefits from this course') }}</label>
                        <textarea id="tinymce-default" name="benefits_course">{{ $Course->AboutCourse->benefits_course ?? null}}</textarea>
                          @error('benefits_course')
                              <div class="form-text text-danger">{{ $errors->first('benefits_course') }}</div>
                          @enderror

                        <div class="hr-text"><i class='bx bx-rocket'></i></div>
                        <label class="form-label" for="practical-projects">{{ __('Practical projects') }}</label>
                        <textarea id="practical-projects" name="practical_projects" class="form-control" rows="4" placeholder="{{ __('One project per line: Title | short description') }}">{{ old('practical_projects', collect($Course->AboutCourse->practical_projects ?? [])->map(fn ($project) => trim($project['title'].' | '.$project['description'], ' |'))->implode("\n")) }}</textarea>
                        <div class="form-hint">{{ __('One project per line: Title | short description') }}</div>
                        @error('practical_projects')
                            <div class="form-text text-danger">{{ $message }}</div>
                        @enderror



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


                      </div>
                    </div>
                    <br>
                    <div class="card-footer text-center">
                      <button type="submit" class="btn btn-primary">{{ __('Course update') }}</button>
                    </div>
                </form>
                {{-- Content / End --}}


            </div>
    </div>
    {{-- content / End --}}





@endsection

