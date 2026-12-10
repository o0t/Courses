<?php

namespace App\Http\Requests;

use App\Models\Content;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Content $content */
        $content = $this->route('content');

        return [
            'title' => ['required', 'string', 'min:2', 'max:'.($content->isSection() ? 100 : 200)],
            'txt_content' => [Rule::requiredIf($content->type === 'txt'), 'nullable', 'string', 'min:10'],
            'description' => ['nullable', 'string', 'max:20000'],
            'file' => [
                'nullable',
                'file',
                'extensions:'.implode(',', $content->type === 'video' ? config('content.video_extensions') : config('content.file_extensions')),
                'max:'.($content->type === 'video' ? config('content.max_video_kb') : config('content.max_file_kb')),
            ],
            'allow_comments' => ['nullable'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Content $content */
                $content = $this->route('content');

                if ($this->hasFile('file') && ! $content->hasFile()) {
                    $validator->errors()->add('file', __('This content does not take a file.'));
                }
            },
        ];
    }
}
