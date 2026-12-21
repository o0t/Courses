{{-- One button per demo account. --}}
<div class="row g-2">
    @foreach ([
        'student' => ['label' => 'Student', 'icon' => 'bx-book-reader', 'hint' => 'Sara: progress, streak, quizzes, projects'],
        'teacher' => ['label' => 'Teacher', 'icon' => 'bx-chalkboard', 'hint' => 'Omar: courses, students, reviews'],
        'assistant' => ['label' => 'Assistant', 'icon' => 'bx-support', 'hint' => 'Nora: answers questions, reviews projects'],
        'admin' => ['label' => 'Admin', 'icon' => 'bx-shield-quarter', 'hint' => 'Approve courses, users, reports'],
    ] as $account => $demo)
        <div class="col-6">
            <form action="{{ route('demo.login', $account) }}" method="POST" class="h-100" data-no-live>
                @csrf
                <button type="submit" class="btn w-100 h-100 flex-column py-3 demo-login" data-account="{{ $account }}">
                    <i class="bx {{ $demo['icon'] }} fs-2 mb-1 text-primary"></i>
                    <strong>{{ __($demo['label']) }}</strong>
                    <small class="text-secondary d-block text-wrap mt-1" style="white-space: normal">{{ __($demo['hint']) }}</small>
                </button>
            </form>
        </div>
    @endforeach
</div>
