<?php

namespace App\Http\Requests\SuperAdmin\Settings;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAiSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'ai_provider' => ['required', 'in:openai'],
            'openai_api_key' => ['nullable', 'string', 'max:500'],
            'openai_base_url' => ['required', 'url', 'max:255'],
            'ai_text_model' => ['required', 'string', 'max:120'],
            'ai_image_model' => ['required', 'string', 'max:120'],
            'ai_video_model' => ['required', 'string', 'max:120'],
            'ai_temperature' => ['required', 'numeric', 'min:0', 'max:1'],
        ];
    }
}
