@extends('layouts.app')
@php
    $isQuiz = $Content->type === 'quiz';
    $isNew = ! $Content->exists;
    $questions = old('questions', $isQuiz && ! $isNew ? $Content->quizQuestions() : [['question' => '', 'options' => ['', ''], 'answer' => 0]]);
    $exercise = $Content->exercise();
    $tests = old('tests', $exercise['tests'] ?: [['name' => '', 'code' => '']]);
    $pageTitle = $isNew ? ($isQuiz ? __('Add quiz') : __('Add coding exercise')) : __('Edit').' '.$Content->title;
@endphp
@section('title', $pageTitle)
@section('active.course.contents', 'active')
@section('content')
<div class="page-wrapper">
    @include('teacher.course._nav-course')

    <div class="page-body">
        <div class="container-xl">
            <form method="POST" action="{{ $isNew ? route('teacher.course.interactive.store', [$Course->url, $Content->type]) : route('teacher.course.interactive.update', $Content) }}" class="card">
                @csrf
                @unless ($isNew) @method('PUT') @endunless

                <div class="card-header">
                    <h3 class="card-title"><i class="bx {{ $isQuiz ? 'bx-list-check' : 'bx-code-block' }} me-1"></i>{{ $pageTitle }}</h3>
                </div>

                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif

                    <div class="mb-4">
                        <label class="form-label required" for="lesson-title">{{ __('Title') }}</label>
                        <input type="text" id="lesson-title" name="title" class="form-control" value="{{ old('title', $Content->title) }}" required minlength="3" maxlength="255">
                    </div>

                    @if ($isQuiz)
                        <div class="text-secondary mb-3">{{ __('Students need :pass% to pass. Choose the correct answer with the radio button next to it.', ['pass' => \App\Models\Content::QUIZ_PASS_PERCENT]) }}</div>
                        <div id="questions">
                            @foreach ($questions as $index => $question)
                                <div class="card card-sm mb-3 question" data-index="{{ $index }}">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center mb-2">
                                            <strong class="question-number">{{ __('Question') }} {{ $loop->iteration }}</strong>
                                            <button type="button" class="btn btn-sm btn-ghost-danger ms-auto remove-question">{{ __('Remove') }}</button>
                                        </div>
                                        <input type="text" name="questions[{{ $index }}][question]" class="form-control mb-2" value="{{ $question['question'] ?? '' }}" placeholder="{{ __('Question text') }}" required>
                                        <div class="options">
                                            @foreach ($question['options'] ?? ['', ''] as $optionIndex => $option)
                                                <div class="input-group mb-2 option">
                                                    <span class="input-group-text">
                                                        <input class="form-check-input m-0" type="radio" name="questions[{{ $index }}][answer]" value="{{ $optionIndex }}" @checked((int) ($question['answer'] ?? 0) === $optionIndex) aria-label="{{ __('Correct answer') }}">
                                                    </span>
                                                    <input type="text" name="questions[{{ $index }}][options][]" class="form-control" value="{{ $option }}" placeholder="{{ __('Answer') }}" required>
                                                    <button type="button" class="btn btn-icon remove-option" aria-label="{{ __('Remove') }}"><i class="bx bx-x"></i></button>
                                                </div>
                                            @endforeach
                                        </div>
                                        <button type="button" class="btn btn-sm btn-ghost-primary add-option"><i class="bx bx-plus"></i> {{ __('Add answer') }}</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" class="btn btn-outline-primary" id="add-question"><i class="bx bx-plus me-1"></i>{{ __('Add question') }}</button>
                    @else
                        <div class="mb-3">
                            <label class="form-label required" for="instructions">{{ __('Instructions') }}</label>
                            <textarea id="instructions" name="instructions" class="form-control" rows="4" required placeholder="{{ __('Write a function sum(a, b) that returns the sum of two numbers.') }}">{{ old('instructions', $exercise['instructions']) }}</textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="starter">{{ __('Starter code') }} <span class="text-secondary">(JavaScript)</span></label>
                            <textarea id="starter" name="starter" class="form-control font-monospace" rows="8" dir="ltr" spellcheck="false">{{ old('starter', $exercise['starter']) }}</textarea>
                        </div>
                        <div class="form-label required">{{ __('Tests') }}</div>
                        <div class="text-secondary mb-2">{{ __('Each test is a JavaScript expression that must be true, for example: sum(2, 3) === 5') }}</div>
                        <div id="tests">
                            @foreach ($tests as $index => $test)
                                <div class="row g-2 mb-2 test">
                                    <div class="col-md-4"><input type="text" name="tests[{{ $index }}][name]" class="form-control" value="{{ $test['name'] ?? '' }}" placeholder="{{ __('Test name') }}" required></div>
                                    <div class="col"><input type="text" name="tests[{{ $index }}][code]" class="form-control font-monospace" dir="ltr" value="{{ $test['code'] ?? '' }}" placeholder="sum(2, 3) === 5" required></div>
                                    <div class="col-auto"><button type="button" class="btn btn-icon remove-test" aria-label="{{ __('Remove') }}"><i class="bx bx-x"></i></button></div>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" class="btn btn-outline-primary" id="add-test"><i class="bx bx-plus me-1"></i>{{ __('Add test') }}</button>
                    @endif
                </div>

                <div class="card-footer d-flex gap-2">
                    <a href="{{ route('teacher.course.contents.home', $Course->url) }}" class="btn btn-link">{{ __('Cancel') }}</a>
                    <button type="submit" class="btn btn-primary ms-auto">{{ __('Save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const labels = {
        question: @json(__('Question')),
        questionText: @json(__('Question text')),
        answer: @json(__('Answer')),
        remove: @json(__('Remove')),
        addAnswer: @json(__('Add answer')),
        correct: @json(__('Correct answer')),
        testName: @json(__('Test name')),
    };

    function el(html) {
        const template = document.createElement('template');
        template.innerHTML = html.trim();
        return template.content.firstChild;
    }

    function optionRow(questionIndex, optionIndex) {
        return el(`<div class="input-group mb-2 option">
            <span class="input-group-text"><input class="form-check-input m-0" type="radio" name="questions[${questionIndex}][answer]" value="${optionIndex}" aria-label="${labels.correct}"></span>
            <input type="text" name="questions[${questionIndex}][options][]" class="form-control" placeholder="${labels.answer}" required>
            <button type="button" class="btn btn-icon remove-option" aria-label="${labels.remove}"><i class="bx bx-x"></i></button>
        </div>`);
    }

    function renumberOptions(question) {
        question.querySelectorAll('.option input[type=radio]').forEach((radio, index) => { radio.value = index; });
    }

    const questions = document.getElementById('questions');
    if (questions) {
        let nextIndex = questions.querySelectorAll('.question').length;

        document.getElementById('add-question').addEventListener('click', function () {
            const index = nextIndex++;
            const card = el(`<div class="card card-sm mb-3 question" data-index="${index}"><div class="card-body">
                <div class="d-flex align-items-center mb-2"><strong class="question-number"></strong>
                <button type="button" class="btn btn-sm btn-ghost-danger ms-auto remove-question">${labels.remove}</button></div>
                <input type="text" name="questions[${index}][question]" class="form-control mb-2" placeholder="${labels.questionText}" required>
                <div class="options"></div>
                <button type="button" class="btn btn-sm btn-ghost-primary add-option"><i class="bx bx-plus"></i> ${labels.addAnswer}</button>
            </div></div>`);
            const options = card.querySelector('.options');
            options.append(optionRow(index, 0), optionRow(index, 1));
            options.querySelector('input[type=radio]').checked = true;
            questions.append(card);
            renumberQuestions();
        });

        questions.addEventListener('click', function (event) {
            const question = event.target.closest('.question');
            if (event.target.closest('.add-option')) {
                question.querySelector('.options').append(optionRow(question.dataset.index, question.querySelectorAll('.option').length));
            } else if (event.target.closest('.remove-option') && question.querySelectorAll('.option').length > 2) {
                event.target.closest('.option').remove();
                renumberOptions(question);
            } else if (event.target.closest('.remove-question') && questions.querySelectorAll('.question').length > 1) {
                question.remove();
                renumberQuestions();
            }
        });

        function renumberQuestions() {
            questions.querySelectorAll('.question-number').forEach((label, index) => { label.textContent = labels.question + ' ' + (index + 1); });
        }
    }

    const tests = document.getElementById('tests');
    if (tests) {
        let nextIndex = tests.querySelectorAll('.test').length;

        document.getElementById('add-test').addEventListener('click', function () {
            const index = nextIndex++;
            tests.append(el(`<div class="row g-2 mb-2 test">
                <div class="col-md-4"><input type="text" name="tests[${index}][name]" class="form-control" placeholder="${labels.testName}" required></div>
                <div class="col"><input type="text" name="tests[${index}][code]" class="form-control font-monospace" dir="ltr" placeholder="sum(2, 3) === 5" required></div>
                <div class="col-auto"><button type="button" class="btn btn-icon remove-test" aria-label="${labels.remove}"><i class="bx bx-x"></i></button></div>
            </div>`));
        });

        tests.addEventListener('click', function (event) {
            if (event.target.closest('.remove-test') && tests.querySelectorAll('.test').length > 1) {
                event.target.closest('.test').remove();
            }
        });
    }
})();
</script>
@endpush
