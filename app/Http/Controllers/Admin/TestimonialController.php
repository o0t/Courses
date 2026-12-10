<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Chooses which student testimonials appear on the home page.
 */
class TestimonialController extends Controller
{
    public function index(): View
    {
        $testimonials = Testimonial::with(['user', 'course'])->orderByDesc('is_featured')->latest()->paginate(20);

        return view('admin.testimonials', compact('testimonials'));
    }

    public function toggle(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->update(['is_featured' => ! $testimonial->is_featured]);
        toast($testimonial->is_featured ? __('Shown on the home page') : __('Hidden from the home page'), 'success');

        return back();
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->delete();
        toast(__('Testimonial deleted'), 'success');

        return back();
    }
}
