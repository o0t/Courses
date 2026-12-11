<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Certificate') }} · {{ $certificate->course?->title }} · {{ __('Raqeeb Courses') }}</title>
    <meta name="description" content="{{ __(':name completed :course on Raqeeb Courses', ['name' => $certificate->user?->first_name.' '.$certificate->user?->last_name, 'course' => $certificate->course?->title]) }}">
    <link href="{{ asset('assets/css/tabler'.(app()->getLocale() === 'ar' ? '.rtl' : '').'.min.css?1684106062') }}" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <style>
        body { background: #f1f5f9; }
        .certificate {
            max-width: 1000px; aspect-ratio: 1.414 / 1; margin: 2rem auto; background: #fff; position: relative;
            border: 14px solid #1e293b; outline: 3px solid #eab308; outline-offset: -26px;
            display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 4rem;
        }
        .certificate .name { font-size: clamp(1.8rem, 4vw, 3rem); font-weight: 700; color: #1e293b; border-bottom: 2px solid #eab308; padding: 0 2rem .5rem; }
        .certificate .course { font-size: clamp(1.2rem, 2.6vw, 2rem); font-weight: 600; color: #206bc4; }
        .certificate .seal { position: absolute; bottom: 3.2rem; inset-inline-end: 3.5rem; width: 96px; height: 96px; border-radius: 50%; background: #eab308; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 3rem; }
        @media print {
            @page { size: A4 landscape; margin: 0; }
            body { background: #fff; }
            .no-print { display: none !important; }
            .certificate { margin: 0; max-width: none; width: 100vw; height: 100vh; aspect-ratio: auto; }
        }
    </style>
</head>
<body>
    <div class="container no-print pt-4">
        <div class="alert alert-success d-flex flex-wrap align-items-center gap-2 mb-0">
            <i class="bx bxs-badge-check fs-1"></i>
            <div class="flex-fill">
                <strong>{{ __('Verified certificate') }}</strong>
                <div>{{ __('This certificate was issued by Raqeeb Courses. Code: :code', ['code' => $certificate->code]) }}</div>
            </div>
            @php($teacherName = trim($certificate->course?->User?->first_name.' '.$certificate->course?->User?->last_name))
            <button type="button" class="btn btn-primary" data-certificate-pdf="{{ json_encode([
                'code' => $certificate->code,
                'logo' => asset('images/logo.png'),
                'heading' => __('Certificate of completion'),
                'certifies' => __('This certifies that'),
                'name' => trim($certificate->user?->first_name.' '.$certificate->user?->last_name),
                'completed' => __('has successfully completed the course'),
                'course' => (string) $certificate->course?->title,
                'columns' => [
                    ['label' => __('Teacher'), 'value' => $teacherName],
                    ['label' => __('Date'), 'value' => $certificate->issued_at->translatedFormat('j F Y')],
                    ['label' => __('Certificate ID'), 'value' => $certificate->code],
                ],
                'verify' => __('Verify at').' '.route('certificates.show', $certificate),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"><i class="bx bx-download me-1"></i>{{ __('Download PDF') }}</button>
            <button type="button" class="btn" onclick="window.print()"><i class="bx bx-printer me-1"></i>{{ __('Print') }}</button>
            <a href="{{ route('index') }}" class="btn">{{ __('Raqeeb Courses') }}</a>
        </div>
    </div>

    <main class="certificate shadow">
        <img src="{{ asset('images/logo.png') }}" alt="{{ __('Raqeeb Courses') }}" style="height: 56px" class="mb-3" onerror="this.remove()">
        <div class="text-uppercase text-secondary fw-bold mb-2" style="letter-spacing: .25em">{{ __('Certificate of completion') }}</div>
        <div class="text-secondary mb-3">{{ __('This certifies that') }}</div>
        <div class="name mb-3">{{ $certificate->user?->first_name }} {{ $certificate->user?->last_name }}</div>
        <div class="text-secondary mb-2">{{ __('has successfully completed the course') }}</div>
        <div class="course mb-4">{{ $certificate->course?->title }}</div>
        <div class="d-flex flex-wrap justify-content-center gap-5 mt-2">
            <div>
                <div class="fw-bold">{{ $certificate->course?->User?->first_name }} {{ $certificate->course?->User?->last_name }}</div>
                <div class="text-secondary small border-top pt-1">{{ __('Teacher') }}</div>
            </div>
            <div>
                <div class="fw-bold">{{ $certificate->issued_at->translatedFormat('j F Y') }}</div>
                <div class="text-secondary small border-top pt-1">{{ __('Date') }}</div>
            </div>
            <div>
                <div class="fw-bold" dir="ltr">{{ $certificate->code }}</div>
                <div class="text-secondary small border-top pt-1">{{ __('Certificate ID') }}</div>
            </div>
        </div>
        <div class="text-secondary small mt-4" dir="ltr">{{ __('Verify at') }} {{ route('certificates.show', $certificate) }}</div>
        <div class="seal" aria-hidden="true"><i class="bx bxs-award"></i></div>
    </main>
    <script src="{{ asset('js/certificate-pdf.js?v=1') }}"></script>
</body>
</html>
