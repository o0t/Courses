@extends('layouts.app')
@section('title', __('Lesson analytics'))
@section('content')
<div class="page-wrapper">
    @include('teacher.course._nav-course')

    <div class="page-body">
        <div class="container-xl">
            <div class="row row-cards mb-3">
                @foreach ([
                    ['Students', $students, 'bx-group', 'green'],
                    ['Finished the course', $finishedCourse, 'bx-certification', 'yellow'],
                    ['Lessons', $rows->count(), 'bx-list-ul', 'blue'],
                ] as [$label, $value, $icon, $color])
                    <div class="col-sm-4">
                        <div class="card card-sm">
                            <div class="card-body d-flex align-items-center gap-3">
                                <span class="avatar bg-{{ $color }}-lt"><i class="bx {{ $icon }} fs-2"></i></span>
                                <div>
                                    <div class="h2 mb-0">{{ number_format($value) }}</div>
                                    <div class="text-secondary">{{ __($label) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($biggestDrop)
                <div class="alert alert-warning">
                    <i class="bx bx-error me-1"></i>
                    {{ __('Most students stop before ":lesson": :count fewer finish it than the lesson before.', ['lesson' => $biggestDrop->lesson->title, 'count' => $biggestDrop->dropped]) }}
                </div>
            @endif

            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ __('Students who finished each lesson') }}</h3></div>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('Lesson') }}</th>
                                <th class="w-25">{{ __('Finished') }}</th>
                                <th>{{ __('Stopped here') }}</th>
                                <th>{{ __('Quiz results') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $row)
                                <tr @class(['table-warning' => $biggestDrop && $row->lesson->is($biggestDrop->lesson)])>
                                    <td class="text-secondary">{{ $loop->iteration }}</td>
                                    <td>
                                        <div>{{ $row->lesson->title }}</div>
                                        <div class="text-secondary small">{{ __(ucfirst($row->lesson->type ?? 'lesson')) }}</div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress progress-sm flex-fill" role="progressbar" aria-valuenow="{{ $row->percent }}" aria-valuemin="0" aria-valuemax="100">
                                                <div class="progress-bar bg-green" style="width: {{ $row->percent }}%"></div>
                                            </div>
                                            <span class="text-nowrap small">{{ $row->finished }} · {{ $row->percent }}%</span>
                                        </div>
                                    </td>
                                    <td>
                                        @if ($row->dropped > 0)
                                            <span class="text-red"><i class="bx bx-down-arrow-alt"></i>{{ $row->dropped }}</span>
                                        @else
                                            <span class="text-secondary">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($row->quiz)
                                            <span class="badge {{ $row->quiz->average >= 70 ? 'bg-green-lt' : ($row->quiz->average >= 50 ? 'bg-yellow-lt' : 'bg-red-lt') }}">{{ __('Average :score%', ['score' => (int) round($row->quiz->average)]) }}</span>
                                            <div class="text-secondary small">{{ __(':students students, :attempts attempts', ['students' => $row->quiz->students, 'attempts' => $row->quiz->attempts]) }}</div>
                                        @elseif ($row->lesson->type === 'quiz')
                                            <span class="text-secondary small">{{ __('No attempts yet') }}</span>
                                        @else
                                            <span class="text-secondary">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-secondary">{{ __('This course has no lessons yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
