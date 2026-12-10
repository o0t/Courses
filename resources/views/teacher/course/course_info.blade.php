@extends('layouts.app')
@section('title', __('Course details'))
@section('content')
<div class="page-wrapper">
    @include('teacher.course._nav-course')

    <div class="page-body">
        <div class="container-xl">
            <div class="row row-cards mb-4">
                @foreach ($stats as $stat)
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

            <div class="row row-cards">
                <div class="col-lg-8">
                    <div class="card mb-3">
                        <div class="card-header"><h3 class="card-title">{{ __('New students per week') }}</h3></div>
                        <div class="card-body"><div id="chart-signups" style="min-height: 240px"></div></div>
                    </div>
                    <div class="card">
                        <div class="card-header"><h3 class="card-title">{{ __('Most viewed lessons') }}</h3></div>
                        <div class="list-group list-group-flush">
                            @forelse ($topLessons as $lesson)
                                <div class="list-group-item d-flex justify-content-between">
                                    <span>{{ $lesson->title }}</span>
                                    <span class="text-secondary"><i class="bx bx-show"></i> {{ number_format($lesson->views) }}</span>
                                </div>
                            @empty
                                <div class="list-group-item text-secondary">{{ __('No lessons yet') }}</div>
                            @endforelse
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header"><h3 class="card-title">{{ __('Recent students') }}</h3></div>
                        <div class="list-group list-group-flush">
                            @forelse ($recentStudents as $subscription)
                                <div class="list-group-item d-flex align-items-center gap-2">
                                    <x-avatar :user="$subscription->User" size="sm" />
                                    <div class="flex-fill">{{ $subscription->User?->first_name }} {{ $subscription->User?->last_name }}</div>
                                    <span class="text-secondary small">{{ $subscription->created_at?->diffForHumans() }}</span>
                                </div>
                            @empty
                                <div class="list-group-item text-secondary">{{ __('No students yet') }}</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        window.ApexCharts && new ApexCharts(document.getElementById('chart-signups'), {
            chart: { type: 'bar', height: 240, fontFamily: 'inherit', toolbar: { show: false }, parentHeightOffset: 0 },
            series: [{ name: @json(__('Students')), data: @json($chart['values']) }],
            xaxis: { categories: @json($chart['labels']) },
            yaxis: { labels: { formatter: (value) => Math.round(value) } },
            plotOptions: { bar: { columnWidth: '50%', borderRadius: 4 } },
            colors: [tabler.getColor('primary')],
            dataLabels: { enabled: false },
            grid: { strokeDashArray: 4 },
        }).render();
    });
</script>
@endpush
