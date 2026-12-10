@extends('layouts.app')
@section('title',__('Course settings'))
@section('active.content.home','active')
@section('active.course.settings','active')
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

                <form action="{{ route('teacher.course.settings.update',$Course->url) }}" method="POST" class="card" enctype="multipart/form-data">
                    @csrf
                    <div class="card-body">
                      <h3 class="card-title">{{ __('Course settings') }}</h3>
                      <hr>
                      <div class="row row-cards">
                        <div class="col-md-4">
                            <div class="row align-items-center">
                                <div class="col-auto"><span class="avatar avatar-xl bg-body-tertiary" style="background-image: url({{ asset($Course->photo) }}); background-size: contain; background-repeat: no-repeat;"></span>
                                </div>
                                <div class="col-auto">
                                    <div class="form-label">{{ __('Change Course image') }}</div>
                                        <input type="file" name="image" class="form-control">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                          <div class="mb-3">
                            <label class="form-label">{{ __('Course title') }}</label>
                            @if ($Course->title)
                                <input type="text" class="form-control" name="title" value="{{ $Course->title }}">
                            @else
                                <input type="text" class="form-control" name="title" placeholder="{{ __('There is no course title') }}">
                            @endif
                          </div>
                        </div>

                        <div class="col-sm-6 col-md-4">
                                <label class="form-label">{{ __('Course link') }}</label>
                                @if (app()->getLocale() == 'en')
                                    <div class="input-group input-group-flat">
                                    <span class="input-group-text">
                                        {{ url('course') }}/
                                    </span>
                                        <input type="text" class="form-control ps-0" name="course-url"  value="{{ $Course->url }}" autocomplete="off">
                                    </div>
                                    @error('course-url')
                                        <div class="form-text text-danger">{{ $errors->first('course-url') }}</div>
                                    @enderror
                                @elseif (app()->getLocale() == 'ar')

                                    <div class="mb-3">
                                        <div class="input-group input-group-flat">
                                        <input type="text" class="form-control text-end pe-0" name="course-url" value="{{ $Course->url }}" autocomplete="off">
                                        <span class="input-group-text">
                                            /{{ url('course') }}
                                        </span>
                                        </div>
                                    </div>

                                    @error('course-url')
                                        <div class="form-text text-danger">{{ $errors->first('course-url') }}</div>
                                    @enderror
                                @endif
                        </div>
                        <div class="col-sm-3 col-md-3">
                            <div class="mb-3">
                                <label class="form-label">{{ __('Course level') }}</label>
                                <select class="form-select" name="level">
                                    @foreach (['beginner', 'intermediate', 'professional', 'all'] as $level)
                                        <option value="{{ $level }}" {{ $Course->level == $level ? 'selected' : '' }}>
                                            {{ __($level) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-3 col-md-3">
                            <div class="mb-3">
                                <label class="form-label">{{ __('Subscriber status') }}</label>
                                <select class="form-select" name="subscribers_status" disabled>
                                    @if ($Course->subscribers_status == 'paid')
                                        <option value="paid" selected>{{ __('paid') }}</option>
                                        <option value="free">{{ __('free') }}</option>
                                    @elseif ($Course->subscribers_status == 'free')
                                        <option value="free" selected>{{ __('free') }}</option>
                                        <option value="paid">{{ __('paid') }}</option>
                                    @endif
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                          <div class="mb-2">
                            <label class="form-label">{{ __('Course category') }}</label>
                                <select class="form-select" name="course_category">
                                    @if ($Course->tags()->count() > 0)
                                        <option value="" selected>{{ __('Select a category') }}</option>
                                    @else
                                        <option value="" selected>{{ __('No category available') }}</option>
                                    @endif

                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" @if($Course->tags->contains($category->id)) selected @endif>
                                            {{ __($category->name) }}
                                        </option>
                                    @endforeach
                                </select>
                          </div>
                        </div>
                      </div>
                    </div>
                    <div class="card-footer text-center">
                      <button type="submit" class="btn btn-primary">{{ __('Course update') }}</button>
                    </div>
                </form>
                {{-- Content / End --}}


            </div>
    </div>
    {{-- content / End --}}





@endsection
