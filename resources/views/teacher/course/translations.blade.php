@extends('layouts.app')
@section('title', __('Translations'))
@section('content')
<div class="page-wrapper">
    @include('teacher.course._nav-course')

    <div class="page-body">
        <div class="container-xl">
            <form action="{{ route('teacher.course.translations.update', $Course->url) }}" method="POST" data-no-live>
                @csrf
                @method('PUT')

                <div class="card mb-3">
                    <div class="card-body d-flex flex-wrap align-items-center gap-3">
                        <span class="avatar bg-azure-lt"><i class="bx bx-globe fs-2"></i></span>
                        <div class="flex-fill">
                            <h3 class="card-title mb-1">{{ __('Arabic version of this course') }}</h3>
                            <div class="text-secondary">{{ __('Write the Arabic text next to the original. Students who use the site in Arabic see it; anything left empty shows the original.') }}</div>
                        </div>
                        <div class="text-end" style="min-width: 180px">
                            <div class="small text-secondary mb-1">{{ __(':done of :total lesson titles translated', $progress) }}</div>
                            <div class="progress progress-sm">
                                <div class="progress-bar bg-green" style="width: {{ $progress['total'] ? round($progress['done'] / $progress['total'] * 100) : 0 }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif

                <div class="card mb-3">
                    <div class="card-header"><h3 class="card-title"><i class="bx bx-book-open me-1"></i>{{ __('Course information') }}</h3></div>
                    <div class="card-body">
                        @include('teacher.course._translation-field', [
                            'label' => __('Course title'),
                            'name' => 'course[title]',
                            'original' => $Course->original('title'),
                            'value' => old('course.title', $Course->translation('title', $locale)),
                        ])

                        @if ($Course->AboutCourse)
                            @foreach ($aboutFields as $field)
                                @include('teacher.course._translation-field', [
                                    'label' => __(['course_information' => 'Course Information', 'learn_course' => 'What you will learn', 'benefits_course' => 'Course benefits', 'recommended_course' => 'Requirements'][$field]),
                                    'name' => "about[{$field}]",
                                    'original' => $Course->AboutCourse->original($field),
                                    'value' => old("about.{$field}", $Course->AboutCourse->translation($field, $locale)),
                                    'rich' => true,
                                ])
                            @endforeach
                        @endif
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header"><h3 class="card-title"><i class="bx bx-list-ul me-1"></i>{{ __('Sections and lessons') }}</h3></div>
                    <div class="list-group list-group-flush">
                        @forelse ($items as $item)
                            @php($isSection = $item->is_section === 'yes')
                            @php($done = filled($item->translation('title', $locale)))
                            <details class="list-group-item" @if ($errors->has("items.{$item->id}.*")) open @endif>
                                <summary class="d-flex align-items-center gap-2" style="cursor: pointer">
                                    <i class="bx {{ $isSection ? 'bx-folder' : ['video' => 'bx-play-circle', 'file' => 'bx-file', 'txt' => 'bx-text', 'quiz' => 'bx-help-circle', 'exercise' => 'bx-code-alt'][$item->type] ?? 'bx-book' }} text-secondary"></i>
                                    <span @class(['flex-fill', 'fw-bold' => $isSection])>{{ $item->original('title') }}</span>
                                    <span @class(['badge', 'bg-green-lt' => $done, 'bg-yellow-lt' => ! $done])>{{ $done ? __('Translated') : __('Not translated') }}</span>
                                </summary>
                                <div class="pt-3">
                                    @include('teacher.course._translation-field', [
                                        'label' => $isSection ? __('Section title') : __('Lesson title'),
                                        'name' => "items[{$item->id}][title]",
                                        'original' => $item->original('title'),
                                        'value' => old("items.{$item->id}.title", $item->translation('title', $locale)),
                                    ])
                                    @unless ($isSection)
                                        @include('teacher.course._translation-field', [
                                            'label' => __('Description'),
                                            'name' => "items[{$item->id}][description]",
                                            'original' => $item->original('description'),
                                            'value' => old("items.{$item->id}.description", $item->translation('description', $locale)),
                                            'rich' => true,
                                        ])
                                        @if ($item->type === 'txt')
                                            @include('teacher.course._translation-field', [
                                                'label' => __('Lesson text'),
                                                'name' => "items[{$item->id}][content]",
                                                'original' => $item->original('content'),
                                                'value' => old("items.{$item->id}.content", $item->translation('content', $locale)),
                                                'rich' => true,
                                            ])
                                        @endif
                                    @endunless
                                </div>
                            </details>
                        @empty
                            <div class="list-group-item text-secondary">{{ __('This course has no lessons yet.') }}</div>
                        @endforelse
                    </div>
                </div>

                <div class="sticky-bottom bg-body py-3 border-top text-end">
                    <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i>{{ __('Save translations') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var started = new WeakSet();

        function startEditors(root) {
            if (!window.tinyMCE) { return; }
            root.querySelectorAll('textarea.translation-rich').forEach(function (textarea) {
                var closed = textarea.closest('details:not([open])');
                if (started.has(textarea) || closed) { return; }
                started.add(textarea);
                var options = {
                    target: textarea, height: 200, menubar: false, statusbar: false, directionality: 'rtl',
                    plugins: 'lists link code',
                    toolbar: 'undo redo | bold italic | bullist numlist | link | code',
                    setup: function (editor) { editor.on('change', function () { editor.save(); }); }
                };
                if (localStorage.getItem('tablerTheme') === 'dark') { options.skin = 'oxide-dark'; options.content_css = 'dark'; }
                tinyMCE.init(options);
            });
        }

        // Editors start when a lesson is opened, so long courses stay fast.
        startEditors(document);
        document.querySelectorAll('details').forEach(function (details) {
            details.addEventListener('toggle', function () { if (details.open) { startEditors(details); } });
            if (details.open) { startEditors(details); }
        });
        document.querySelector('form[action*="translations"]').addEventListener('submit', function () { window.tinyMCE && tinyMCE.triggerSave(); });
    });
</script>
@endsection
