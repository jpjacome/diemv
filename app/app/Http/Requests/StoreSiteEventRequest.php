<?php

namespace App\Http\Requests;

use App\Models\SiteEvent;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSiteEventRequest extends FormRequest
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
        return [
            'type' => ['required', Rule::in([SiteEvent::PLAY, SiteEvent::SHARE, SiteEvent::CLICK, SiteEvent::SPONSOR_VIEW, SiteEvent::SPONSOR_CLICK])],
            'voice_message_id' => ['nullable', 'integer', 'required_if:type,'.SiteEvent::PLAY],
            'subject' => ['nullable', 'required_if:type,'.SiteEvent::CLICK, Rule::in(array_keys(SiteEvent::CLICK_SUBJECTS))],
            'sponsor_id' => ['nullable', 'integer', 'required_if:type,'.SiteEvent::SPONSOR_VIEW, 'required_if:type,'.SiteEvent::SPONSOR_CLICK],
        ];
    }
}
