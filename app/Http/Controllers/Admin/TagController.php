<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Tags\Tag;

/**
 * Course categories, stored as spatie tags with an image in public/images/Tags.
 */
class TagController extends Controller
{
    private const IMAGE_DIRECTORY = 'images/Tags';

    public function index(): View
    {
        $tags = Tag::ordered()->get();

        return view('admin.tags', compact('tags'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'img' => ['required', 'image', 'max:2048'],
        ]);

        $tag = Tag::findOrCreate($validated['name']);
        $tag->img = $this->saveImage($request->file('img'));
        $tag->save();

        toast(__('Category created'), 'success');

        return back();
    }

    public function update(Request $request, Tag $tag): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'img' => ['nullable', 'image', 'max:2048'],
        ]);

        $tag->setTranslation('name', app()->getLocale(), $validated['name']);

        if ($request->hasFile('img')) {
            $this->deleteImage($tag->img);
            $tag->img = $this->saveImage($request->file('img'));
        }

        $tag->save();

        toast(__('Category updated'), 'success');

        return back();
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        $this->deleteImage($tag->img);
        $tag->delete();

        toast(__('Category deleted'), 'success');

        return back();
    }

    private function saveImage(UploadedFile $image): string
    {
        $name = Str::random(20).'.'.$image->extension();
        $image->move(public_path(self::IMAGE_DIRECTORY), $name);

        return $name;
    }

    private function deleteImage(?string $name): void
    {
        $path = public_path(self::IMAGE_DIRECTORY.'/'.basename((string) $name));

        if ($name && is_file($path)) {
            unlink($path);
        }
    }
}
