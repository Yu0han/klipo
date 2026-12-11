<?php

namespace App\Http\Requests;

use App\Services\Platform;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class MediaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'url' => [
                'required', 'url:http,https', 'max:2048',
                function (string $attribute, mixed $value, Closure $fail) {
                    if (Platform::detect((string) $value) === null) {
                        $fail('Saat ini Klipo hanya mendukung link TikTok, Instagram, dan YouTube.');
                    }
                },
            ],
            'format' => ['sometimes', 'in:mp4,mp3'],
            'resolution' => ['nullable', 'integer', 'between:144,4320'],
        ];
    }

    public function messages(): array
    {
        return [
            'url.required' => 'Tempel link videonya dulu.',
            'url.url' => 'Itu sepertinya bukan link yang valid.',
            'format.in' => 'Pilih format MP4 atau MP3.',
        ];
    }
}
