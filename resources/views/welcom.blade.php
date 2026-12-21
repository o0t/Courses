@extends('layouts.app')
@section('title', __('Home'))
@section('content')
<div class="page-wrapper">
    {{-- Hero --}}
    <div class="page-header page-hero d-print-none" data-bs-theme="dark">
        <div class="container-xl">
            <div class="row align-items-center py-3 py-lg-4">
                <div class="col-lg-7">
                    <h1 class="display-6 fw-bold mb-2 text-white">{{ __('what do you want to learn ?') }}</h1>
                    <p class="fs-3 mb-4" style="color: rgba(255,255,255,.7)">{{ __('Free courses in programming, security, data and more — taught by practitioners, built around real projects.') }}</p>
                    <div class="mb-3">@include('layouts.__search', ['large' => true])</div>
                    <div class="btn-list">
                        <a href="{{ route('courses.catalog') }}" class="btn btn-primary">{{ __('Browse courses') }}</a>
                        <a href="{{ route('paths.index') }}" class="btn btn-outline-light"><i class="bx bx-git-branch me-1"></i>{{ __('Learning paths') }}</a>
                        @guest
                            @if (config('app.demo_accounts'))
                                <a href="{{ route('login') }}" class="btn btn-outline-light"><i class="bx bx-play-circle me-1"></i>{{ __('Try the demo') }}</a>
                            @endif
                        @endguest
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            {{-- Stats --}}
            <div class="row row-cards mb-5">
                @foreach ([
                    ['value' => $Information->courses, 'label' => 'Courses', 'icon' => 'bx-book-content', 'color' => 'blue'],
                    ['value' => $Information->Lessons, 'label' => 'Lessons', 'icon' => 'bx-play-circle', 'color' => 'green'],
                    ['value' => $Information->students, 'label' => 'Students', 'icon' => 'bx-group', 'color' => 'orange'],
                    ['value' => $Information->teachers, 'label' => 'Teachers', 'icon' => 'bx-chalkboard', 'color' => 'purple'],
                ] as $stat)
                    <div class="col-6 col-lg-3">
                        <div class="card card-sm">
                            <div class="card-body d-flex align-items-center gap-3">
                                <span class="avatar avatar-md bg-{{ $stat['color'] }}-lt"><i class="bx {{ $stat['icon'] }} fs-1"></i></span>
                                <div>
                                    <div class="h2 mb-0">{{ number_format($stat['value']) }}</div>
                                    <div class="text-secondary">{{ __($stat['label']) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Learning paths --}}
            @if ($paths->isNotEmpty())
                <div class="d-flex align-items-end justify-content-between mb-3">
                    <div>
                        <h2 class="mb-1">{{ __('Learning paths') }}</h2>
                        <div class="text-secondary">{{ __('Courses arranged in the right order for one goal') }}</div>
                    </div>
                    <a href="{{ route('paths.index') }}" class="btn btn-ghost-primary">{{ __('View all') }}</a>
                </div>
                <div class="row row-cards mb-5">
                    @foreach ($paths as $path)
                        <div class="col-md-4">
                            <a href="{{ route('paths.show', $path) }}" class="card card-link card-link-pop h-100 text-reset text-decoration-none">
                                <div class="card-status-top bg-{{ $path->color }}"></div>
                                <div class="card-body">
                                    <div class="d-flex align-items-center gap-3 mb-2">
                                        <span class="avatar bg-{{ $path->color }}-lt"><i class="bx {{ $path->icon }} fs-2"></i></span>
                                        <h3 class="card-title mb-0">{{ __($path->title) }}</h3>
                                    </div>
                                    <p class="text-secondary line-clamp-2 mb-3">{{ __($path->summary) }}</p>
                                    <div class="d-flex flex-wrap align-items-center gap-1">
                                        @foreach ($path->courses as $course)
                                            <span class="badge bg-body-tertiary text-body">{{ $course->title }}</span>
                                            @unless ($loop->last)<i class="bx bx-chevron-right text-secondary rtl-flip"></i>@endunless
                                        @endforeach
                                    </div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Popular courses --}}
            <div id="popular" class="d-flex align-items-end justify-content-between mb-3">
                <div>
                    <h2 class="mb-1">{{ __('Popular courses') }}</h2>
                    <div class="text-secondary">{{ __('The courses students join the most') }}</div>
                </div>
            </div>
            <div class="row row-cards mb-5">
                @forelse ($popularCourses as $course)
                    <div class="col-sm-6 col-lg-3">@include('course._card')</div>
                @empty
                    <div class="col-12"><div class="empty"><p class="empty-title">{{ __('No courses yet') }}</p></div></div>
                @endforelse
            </div>

            {{-- How you learn --}}
            <h2 class="mb-1">{{ __('How you learn on Raqeeb') }}</h2>
            <div class="text-secondary mb-3">{{ __('Hands-on training: you write code in every lesson') }}</div>
            <div class="row row-cards mb-5">
                @foreach ([
                    ['bx-play-circle', 'blue', 'Watch a short lesson', 'Focused videos and articles that explain one idea at a time.'],
                    ['bx-code-block', 'green', 'Practice in the code lab', 'Write and run code next to the lesson and check your solution.'],
                    ['bx-rocket', 'orange', 'Build real projects', 'Every course ends with a project you can add to your portfolio.'],
                    ['bx-certification', 'purple', 'Get feedback and a certificate', 'Teachers review your work and you earn a certificate you can share.'],
                ] as [$icon, $color, $stepTitle, $stepText])
                    <div class="col-sm-6 col-lg-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="avatar bg-{{ $color }}-lt"><i class="bx {{ $icon }} fs-2"></i></span>
                                    <span class="text-secondary fw-bold">{{ $loop->iteration }}</span>
                                </div>
                                <h3 class="card-title mb-1">{{ __($stepTitle) }}</h3>
                                <p class="text-secondary mb-0">{{ __($stepText) }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Categories --}}
            <h2 class="mb-1">{{ __('Course Categories') }}</h2>
            <div class="text-secondary mb-3">{{ __('Pick a field and start learning') }}</div>
            <div class="row row-cards mb-5">
                @foreach ($categories as $category)
                    <div class="col-6 col-md-4 col-lg-2">
                        <a href="{{ route('category', $category->name) }}" class="card card-link card-link-pop text-center h-100">
                            <div class="card-body">
                                <img src="{{ asset('images/Tags/'.$category->img) }}" alt="" style="height: 72px; object-fit: contain;" class="mb-3" loading="lazy">
                                <div class="fw-medium">{{ __($category->name) }}</div>
                                <div class="text-secondary small">{{ trans_choice(':count course|:count courses', $courseCounts[$category->id] ?? 0) }}</div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>

            <div class="row row-cards">
                {{-- Latest projects --}}
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header">
                            <h3 class="card-title"><i class="bx bx-rocket me-2"></i>{{ __('Student projects') }}</h3>
                            <div class="card-actions"><a href="{{ route('projects.home') }}">{{ __('View all') }}</a></div>
                        </div>
                        <div class="list-group list-group-flush">
                            @forelse ($latestProjects as $project)
                                <a href="{{ route('projects.details', $project->token) }}" class="list-group-item list-group-item-action d-flex gap-3 align-items-center">
                                    <x-avatar :user="$project->user" />
                                    <div class="flex-fill">
                                        <div class="fw-medium">{{ $project->name }}</div>
                                        <div class="text-secondary small">{{ $project->technologies }}</div>
                                    </div>
                                    <span class="text-secondary small"><i class="bx bx-heart"></i> {{ $project->likes }}</span>
                                </a>
                            @empty
                                <div class="list-group-item text-secondary">{{ __('No projects yet') }}</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Latest articles --}}
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header">
                            <h3 class="card-title"><i class="bx bx-news me-2"></i>{{ __('Latest articles') }}</h3>
                            <div class="card-actions"><a href="{{ route('articles.home') }}">{{ __('View all') }}</a></div>
                        </div>
                        <div class="list-group list-group-flush">
                            @forelse ($latestArticles as $article)
                                <a href="{{ route('articles.details', $article->token) }}" class="list-group-item list-group-item-action d-flex gap-3 align-items-center">
                                    <x-avatar :user="$article->user" />
                                    <div class="flex-fill">
                                        <div class="fw-medium">{{ $article->title }}</div>
                                        <div class="text-secondary small">{{ $article->name }} · {{ $article->created_at?->diffForHumans() }}</div>
                                    </div>
                                </a>
                            @empty
                                <div class="list-group-item text-secondary">{{ __('No articles yet') }}</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
            {{-- Testimonials --}}
            @if ($testimonials->isNotEmpty())
                <h2 class="mt-5 mb-1">{{ __('What our students say') }}</h2>
                <div class="text-secondary mb-3">{{ __('Real feedback from people learning on Raqeeb') }}</div>
                <div class="row row-cards mb-5">
                    @foreach ($testimonials as $testimonial)
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100">
                                <div class="card-body d-flex flex-column">
                                    <div class="text-yellow mb-2" aria-label="{{ __(':rating out of 5', ['rating' => $testimonial->rating]) }}">
                                        @for ($star = 1; $star <= 5; $star++)
                                            <i class="bx {{ $star <= $testimonial->rating ? 'bxs-star' : 'bx-star' }}"></i>
                                        @endfor
                                    </div>
                                    <p class="mb-3">“{{ $testimonial->body }}”</p>
                                    <div class="mt-auto d-flex align-items-center gap-2">
                                        <x-avatar :user="$testimonial->user" size="sm" />
                                        <div>
                                            <div class="fw-medium">{{ $testimonial->user->first_name }} {{ $testimonial->user->last_name }}</div>
                                            @if ($testimonial->course)
                                                <div class="text-secondary small">{{ $testimonial->course->title }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- FAQ --}}
            <div class="row g-3 g-lg-4 mb-4">
                <div class="col-lg-4">
                    <h2 class="mb-1">{{ __('Frequently asked questions') }}</h2>
                    <div class="text-secondary mb-3">{{ __('Still have a question? Send us a message from the support page.') }}</div>
                </div>
                <div class="col-lg-8">
                    <div class="accordion" id="faq">
                        @php($customFaq = collect(\App\Models\Setting::get('faq', [])[app()->getLocale()] ?? [])->map(fn ($item) => [$item['question'], $item['answer']]))
                        @foreach ($customFaq->isNotEmpty() ? $customFaq : [
                            ['Do I need experience before I start?', 'No. Beginner courses and paths start from zero. Each course page lists its requirements.'],
                            ['Are the courses free?', 'Most courses are free. Paid courses show their price, and on this demo site the payment is simulated.'],
                            ['How do learning paths work?', 'A path is a list of courses in the right order for one goal. Join the courses one by one and track your progress on the path page.'],
                            ['Can I ask the teacher questions?', 'Yes. Every lesson has a questions section where the teacher and teaching assistants reply.'],
                            ['Will I get a certificate?', 'Yes. When you finish a course you receive a certificate with a public link anyone can verify.'],
                            ['Can I learn on my phone?', 'Yes. The site works on phones, tablets and computers, and remembers where you stopped.'],
                        ] as [$question, $answer])
                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button @unless ($loop->first) collapsed @endunless" type="button" data-bs-toggle="collapse" data-bs-target="#faq-{{ $loop->index }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}">
                                        {{ __($question) }}
                                    </button>
                                </h3>
                                <div id="faq-{{ $loop->index }}" class="accordion-collapse collapse @if ($loop->first) show @endif" data-bs-parent="#faq">
                                    <div class="accordion-body text-secondary">{{ __($answer) }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
