<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreContentRequest extends FormRequest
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
        $type = $this->input('content_type');

        return [
            'content_type' => ['required', Rule::in(['writing', 'upload', 'section'])],
            'title' => [Rule::requiredIf($type !== 'section'), 'nullable', 'string', 'min:2', 'max:200'],
            'title_section' => [Rule::requiredIf($type === 'section'), 'nullable', 'string', 'min:2', 'max:100'],
            'txt_content' => [Rule::requiredIf($type === 'writing'), 'nullable', 'string', 'min:10'],
            'description' => ['nullable', 'string', 'max:20000'],
            'file' => [
                Rule::requiredIf($type === 'upload'),
                'nullable',
                'file',
                'extensions:'.implode(',', [...config('content.video_extensions'), ...config('content.file_extensions')]),
                'max:'.config('content.max_video_kb'),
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
                $file = $this->file('file');

                if ($file && ! $this->isVideo() && $file->getSize() / 1024 > config('content.max_file_kb')) {
                    $validator->errors()->add('file', __('The file is too large.'));
                }
            },
        ];
    }

    public function isVideo(): bool
    {
        $extension = strtolower((string) $this->file('file')?->getClientOriginalExtension());

        return in_array($extension, config('content.video_extensions'), true);
    }
}
