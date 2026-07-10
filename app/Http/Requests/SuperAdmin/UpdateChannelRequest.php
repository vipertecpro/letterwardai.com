<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateChannelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $channel = $this->route('channel');

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('channels', 'slug')->ignore($channel)],
            'logo_path' => ['nullable', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'max:20'],
            'character_limit' => ['nullable', 'integer', 'min:1'],
            'caption_limit' => ['nullable', 'integer', 'min:1'],
            'recommended_hashtags' => ['nullable', 'array'],
            'recommended_hashtags.*' => ['string', 'max:80'],
            'recommended_image_count' => ['nullable', 'integer', 'min:0', 'max:20'],
            'recommended_video_duration_seconds' => ['nullable', 'integer', 'min:0', 'max:36000'],
            'recommended_tone' => ['nullable', 'string', 'max:255'],
            'aspect_ratio' => ['nullable', 'string', 'max:20'],
            'description_limit' => ['nullable', 'integer', 'min:1'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', 'string', Rule::in(['active', 'inactive'])],
            'future_api_credentials_enabled' => ['boolean'],
            'future_oauth_enabled' => ['boolean'],
            'future_auto_publishing_enabled' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $hashtags = $this->input('recommended_hashtags');

        if (is_string($hashtags)) {
            $hashtags = preg_split('/[\s,]+/', $hashtags, -1, PREG_SPLIT_NO_EMPTY);
        }

        $this->merge([
            'slug' => Str::slug((string) $this->input('slug', $this->input('name'))),
            'recommended_hashtags' => is_array($hashtags) ? array_values($hashtags) : [],
            'status' => $this->input('status', 'active'),
        ]);
    }
}
