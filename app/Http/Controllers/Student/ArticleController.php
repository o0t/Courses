<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Articles;
use App\Models\Courses;
use App\Models\Main_categories;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ArticleController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function CreateArticlePage()
    {

        $categories = Main_categories::all();
        $courses = Courses::all('title');

        return view('articles.create-article', compact('categories', 'courses'));
    }

    public function CreateArticle(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:100|min:3',
            'title' => 'required|string|max:100|min:3',
            'article' => 'max:500000',
            'image' => [config('app.demo_accounts') ? 'nullable' : 'required', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            'courses' => 'required|exists:courses,title',
        ]);

        if ($validator->fails()) {
            toast($validator->errors()->first(), 'error');

            return back()->withErrors($validator)->withInput();
        }

        $course = Courses::titled($request->courses)->first();
        $filename = 'articles.png';

        if ($request->hasFile('image')) {

            $file = $request->file('image');
            $filename = Str::uuid().'-'.time().'.'.$file->getClientOriginalExtension();
            if (config('app.storage_type_data') === 'S3') {
                Storage::disk('minio')->putFileAs('article_images/', $file, $filename);
            } else {
                $file->move(public_path('projects_img'), $filename);
            }

        }

        Articles::create([
            'user_id' => Auth::user()->id,
            'courses_id' => $course->id,
            'name' => $request->name,
            'title' => $request->title,
            'image' => $filename,
            'article' => $request->article,
            'token' => Str::random(10),
            'url' => 'https://example.com/article/'.Str::uuid().'-'.time().$request->name,
        ]);

        toast(__('The article was created successfully'), 'success');

        return back();

    }
}
