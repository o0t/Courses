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
                                <label class="form-label" for="course-language">{{ __('Programming language') }}</label>
                                <input type="text" id="course-language" name="language" class="form-control" value="{{ old('language', $Course->language) }}" placeholder="JavaScript, Python, PHP…" maxlength="50" list="language-options">
                                <datalist id="language-options">
                                    @foreach (['HTML', 'CSS', 'JavaScript', 'TypeScript', 'PHP', 'Python', 'Dart', 'Kotlin', 'Swift', 'Java', 'C#', 'Go', 'SQL', 'Bash'] as $languageOption)
                                        <option value="{{ $languageOption }}">
                                    @endforeach
                                </datalist>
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

                <form action="{{ route('teacher.course.pricing', $Course->url) }}" method="POST" class="card mt-4" id="pricing">
                    @csrf
                    @method('PUT')
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">{{ __('Price') }}</h3>
                            <div class="text-secondary small">{{ __('Payments are simulated on this demo site. You receive :percent% of each sale.', ['percent' => 100 - \App\Models\Order::PLATFORM_FEE_PERCENT]) }}</div>
                        </div>
                    </div>
                    <div class="card-body row g-3 align-items-end">
                        <div class="col-sm-4">
                            <label class="form-label" for="pricing-status">{{ __('Access') }}</label>
                            <select id="pricing-status" name="subscribers_status" class="form-select">
                                <option value="free" @selected(! $Course->isPaid())>{{ __('Free') }}</option>
                                <option value="paid" @selected($Course->isPaid())>{{ __('Paid') }}</option>
                            </select>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label" for="pricing-price">{{ __('Price in riyals') }}</label>
                            <input id="pricing-price" type="number" name="price" min="0" max="5000" step="1" value="{{ old('price', (int) $Course->price) }}" class="form-control @error('price') is-invalid @enderror">
                            @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-4">
                            <button type="submit" class="btn btn-primary w-100">{{ __('Save price') }}</button>
                        </div>
                    </div>
                </form>

                <div class="card mt-4 mb-4" id="assistants">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">{{ __('Teaching assistants') }}</h3>
                            <div class="text-secondary small">{{ __('Assistants can open the lessons, answer questions and review projects. They cannot edit the curriculum or see earnings.') }}</div>
                        </div>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('teacher.course.assistants.store', $Course->url) }}" method="POST" class="d-flex gap-2 mb-3">
                            @csrf
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" placeholder="{{ __('Assistant email address') }}" required aria-label="{{ __('Assistant email address') }}">
                            <button class="btn btn-primary text-nowrap"><i class="bx bx-user-plus me-1"></i>{{ __('Add assistant') }}</button>
                        </form>
                        @error('email')
                            <div class="text-danger small mb-3">{{ $message }}</div>
                        @enderror
                        <div class="list-group">
                            @forelse ($Course->assistants as $assistant)
                                <div class="list-group-item d-flex align-items-center gap-2">
                                    <x-avatar :user="$assistant" size="sm" />
                                    <div class="flex-fill">
                                        <div>{{ $assistant->first_name }} {{ $assistant->last_name }}</div>
                                        <div class="text-secondary small">{{ $assistant->email }}</div>
                                    </div>
                                    <form action="{{ route('teacher.course.assistants.destroy', [$Course->url, $assistant]) }}" method="POST" onsubmit="return confirm(@json(__('Remove this assistant?')));">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">{{ __('Remove') }}</button>
                                    </form>
                                </div>
                            @empty
                                <div class="text-secondary">{{ __('No assistants yet') }}</div>
                            @endforelse
                        </div>
                    </div>
                </div>


            </div>
    </div>
    {{-- content / End --}}





@endsection
