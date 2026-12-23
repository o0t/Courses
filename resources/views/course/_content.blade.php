@php
    $fileUrl = route('course.content.file', ['title' => $course->title, 'token' => $content->token]);
    $videoType = match ($content->extension) {
        'mov' => 'video/quicktime',
        'mkv' => 'video/x-matroska',
        'webm' => 'video/webm',
        default => 'video/mp4',
    };
@endphp

@if ($content->type === 'video')
    <video controls preload="metadata" class="card-img-top bg-dark w-100" controlsList="nodownload" style="max-height: 480px">
        <source src="{{ $fileUrl }}" type="{{ $videoType }}">
        {{ __('Your browser does not support the video tag.') }}
    </video>
@elseif ($content->type === 'txt')
    <div class="card-body markdown">{!! clean($content->content) !!}</div>
@elseif ($content->type === 'file')
    @if ($content->extension === 'pdf')
        <iframe src="{{ $fileUrl }}" class="card-img-top border-0" style="height: 600px" title="{{ $content->title }}"></iframe>
    @endif
    <div class="card-body">
        <a href="{{ $fileUrl }}" class="btn btn-outline-primary" target="_blank" rel="noopener"><i class="bx bx-download me-2"></i>{{ __('Open file') }}</a>
    </div>
@endif

@if ($content->isQuiz())
    @php $questions = $content->quizQuestions(); @endphp
    <div class="card-body" id="quiz" data-live-region>
        @if ($lastAttempt)
            <div @class(['alert mb-4', 'alert-success' => $lastAttempt->passed(), 'alert-warning' => ! $lastAttempt->passed()])>
                <div class="d-flex align-items-center gap-2">
                    <i class="bx {{ $lastAttempt->passed() ? 'bx-trophy' : 'bx-revision' }} fs-1"></i>
                    <div>
                        <strong>{{ __('Your last score: :score of :total (:percent%)', ['score' => $lastAttempt->score, 'total' => $lastAttempt->total, 'percent' => $lastAttempt->percentage()]) }}</strong>
                        <div>{{ $lastAttempt->passed() ? __('You passed this quiz.') : __('You need :pass% to pass. Try again!', ['pass' => \App\Models\Content::QUIZ_PASS_PERCENT]) }}</div>
                    </div>
                </div>
            </div>
        @endif

        @if (empty($questions))
            <div class="text-secondary">{{ __('This quiz has no questions yet.') }}</div>
        @else
            <form method="POST" action="{{ route('course.content.quiz', ['title' => $course->title, 'token' => $content->token]) }}" data-live-target="#quiz,#lesson-actions,#lesson-sidebar,#lesson-progress">
                @csrf
                @error('answers')
                    <div class="alert alert-danger">{{ $message }}</div>
                @enderror
                @foreach ($questions as $index => $question)
                    @php $previous = $lastAttempt?->answers[$index] ?? null; @endphp
                    <fieldset class="mb-4">
                        <legend class="fs-3 fw-medium mb-2">{{ $loop->iteration }}. {{ $question['question'] }}</legend>
                        @foreach ($question['options'] as $optionIndex => $option)
                            @php $wasChosen = $previous === $optionIndex; @endphp
                            <label @class([
                                'form-selectgroup-item d-block mb-2 border rounded p-2',
                                'border-green bg-green-lt' => $lastAttempt?->passed() && $optionIndex === (int) $question['answer'],
                                'border-red' => $lastAttempt?->passed() && $wasChosen && $optionIndex !== (int) $question['answer'],
                            ])>
                                <input type="radio" class="form-check-input me-2" name="answers[{{ $index }}]" value="{{ $optionIndex }}" @checked((string) old("answers.$index", $previous) === (string) $optionIndex) required>
                                {{ $option }}
                            </label>
                        @endforeach
                    </fieldset>
                @endforeach
                <button type="submit" class="btn btn-primary"><i class="bx bx-send me-1"></i>{{ $lastAttempt ? __('Submit again') : __('Submit answers') }}</button>
            </form>
        @endif
    </div>
@elseif ($content->isExercise())
    @php
        $exercise = $content->exercise();
        $labLabels = [
            'running' => __('Running…'),
            'timeout' => __('Your code took more than 3 seconds. Check for an endless loop.'),
            'error' => __('Your code has an error.'),
            'noOutput' => __('(no output)'),
            'summary' => __(':passed of :total tests passed'),
            'resetConfirm' => __('Replace your code with the starter code?'),
        ];
    @endphp
    <div class="card-body"
         data-code-lab
         data-lesson="{{ $content->token }}"
         data-completed="{{ $completedIds->contains($content->id) ? '1' : '0' }}"
         data-solve-url="{{ route('course.content.exercise', ['title' => $course->title, 'token' => $content->token]) }}"
         data-tests='@json($exercise['tests'])'
         data-labels='@json($labLabels)'>
        <div class="d-flex align-items-start gap-2 mb-3">
            <span class="avatar bg-green-lt"><i class="bx bx-code-block fs-2"></i></span>
            <div class="flex-fill">
                <h3 class="mb-1">{{ __('Code lab') }} <span class="badge bg-yellow-lt ms-1">JavaScript</span></h3>
                <div class="text-secondary" style="white-space: pre-line">{{ $exercise['instructions'] }}</div>
            </div>
            <span data-lab-solved @class(['badge bg-green fs-5', 'd-none' => ! $completedIds->contains($content->id)])><i class="bx bx-check-double"></i> {{ __('Solved') }}</span>
        </div>

        <div class="row g-3">
            <div class="col-xl-7">
                <label class="form-label" for="lab-editor-{{ $content->id }}">{{ __('Your code') }}</label>
                <textarea id="lab-editor-{{ $content->id }}" data-lab-editor class="form-control font-monospace bg-dark text-white" rows="14" dir="ltr" spellcheck="false" autocapitalize="off" autocomplete="off" style="tab-size: 4;">{{ $exercise['starter'] }}</textarea>
                <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                    <button type="button" data-lab-run class="btn btn-success"><i class="bx bx-play me-1"></i>{{ __('Run and test') }}</button>
                    <button type="button" data-lab-reset class="btn btn-ghost-secondary"><i class="bx bx-reset me-1"></i>{{ __('Reset') }}</button>
                    <span class="text-secondary small d-none d-md-inline">Ctrl + Enter</span>
                    <span data-lab-status class="ms-auto" role="status" aria-live="polite"></span>
                </div>
            </div>
            <div class="col-xl-5">
                <div class="form-label">{{ __('Tests') }}</div>
                <ul class="list-unstyled mb-3" data-lab-tests>
                    @foreach ($exercise['tests'] as $testIndex => $test)
                        <li class="d-flex align-items-start gap-2 mb-1" data-test-index="{{ $testIndex }}">
                            <i class="bx bx-circle text-secondary fs-2"></i>
                            <div>
                                <div>{{ $test['name'] }}</div>
                                <code class="small" dir="ltr">{{ $test['code'] }}</code>
                                <div class="text-red small" data-test-error></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <div class="form-label">{{ __('Output') }}</div>
                <pre data-lab-output class="bg-body-tertiary text-body rounded p-2 small mb-0" dir="ltr" style="min-height: 90px; max-height: 220px; overflow: auto; white-space: pre-wrap;"></pre>
            </div>
        </div>
    </div>
    @push('scripts')
        <script src="{{ asset('js/code-lab.js') }}?v=1" defer></script>
    @endpush
@endif
