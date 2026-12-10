<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public certificate pages: anyone with the code can verify it.
 */
class CertificateController extends Controller
{
    public function show(Certificate $certificate): View
    {
        $certificate->load(['user', 'course.User']);

        return view('certificates.show', compact('certificate'));
    }

    /**
     * The "verify a certificate" form: look up a code someone gave you.
     */
    public function verify(Request $request): View|RedirectResponse
    {
        $code = strtoupper(trim((string) $request->query('code')));

        if ($code === '') {
            return view('certificates.verify', ['notFound' => false]);
        }

        $certificate = Certificate::where('code', $code)->first();

        return $certificate
            ? redirect()->route('certificates.show', $certificate)
            : view('certificates.verify', ['notFound' => true, 'code' => $code]);
    }
}
