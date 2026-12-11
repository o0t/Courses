<?php

namespace App\Http\Controllers\Teacher\Course;

use App\Http\Controllers\Controller;
use App\Models\AboutCourse;
use App\Models\Content;
use App\Models\Courses;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Lets the teacher write the Arabic version of a course next to the original text.
 */
class TranslationController extends Controller
{
    /** The language translations are written in; the original text is English. */
    public const LOCALE = 'ar';

    /** About-course sections the teacher can translate. */
    public const ABOUT_FIELDS = ['course_information', 'learn_course', 'benefits_course', 'recommended_course'];

    public function edit(string $url): View
    {
        $Course = $this->course($url);
        $items = $this->items($Course);

        $translated = $items->filter(fn (Content $item) => filled($item->translation('title', self::LOCALE)))->count();

        return view('teacher.course.translations', [
            'Course' => $Course,
            'items' => $items,
            'locale' => self::LOCALE,
            'aboutFields' => self::ABOUT_FIELDS,
            'progress' => ['done' => $translated, 'total' => $items->count()],
        ]);
    }

    public function update(Request $request, string $url): RedirectResponse
    {
        $course = $this->course($url);

        $request->validate([
            'course.title' => ['nullable', 'string', 'max:255'],
            'about' => ['nullable', 'array'],
            'about.*' => ['nullable', 'string', 'max:5000'],
            'items' => ['nullable', 'array'],
            'items.*.title' => ['nullable', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string', 'max:5000'],
            'items.*.content' => ['nullable', 'string', 'max:100000'],
        ]);

        $this->apply($course, ['title' => $request->input('course.title')]);
        $course->save();

        if ($course->AboutCourse) {
            $this->apply($course->AboutCourse, collect($request->input('about', []))->only(self::ABOUT_FIELDS)->all());
            $course->AboutCourse->save();
        }

        $this->items($course)->each(function (Content $item) use ($request): void {
            $values = (array) $request->input('items.'.$item->id, []);
            $allowed = $item->is_section === 'yes' ? ['title'] : ($item->type === 'txt' ? ['title', 'description', 'content'] : ['title', 'description']);

            $this->apply($item, collect($values)->only($allowed)->all());
            $item->save();
        });

        toast(__('Translations saved'), 'success');

        return redirect()->route('teacher.course.translations', $course->url);
    }

    private function course(string $url): Courses
    {
        return Courses::with('AboutCourse')->where('url', $url)->where('user_id', Auth::id())->firstOrFail();
    }

    /**
     * Sections and lessons in course order.
     *
     * @return Collection<int, Content>
     */
    private function items(Courses $course): Collection
    {
        return Content::where('courses_id', $course->id)->orderBy('serial')->get();
    }

    /**
     * Saves each filled value as the translation and removes the ones left empty.
     *
     * @param  array<string, mixed>  $values
     */
    private function apply(Courses|Content|AboutCourse $model, array $values): void
    {
        foreach ($values as $key => $value) {
            $value = trim((string) $value);

            $value === ''
                ? $model->forgetTranslation(self::LOCALE, $key)
                : $model->setTranslation(self::LOCALE, $key, $value);
        }
    }
}
