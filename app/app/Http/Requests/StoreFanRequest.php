<?php

namespace App\Http\Requests;

use App\Models\City;
use App\Support\Countries;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * «¿Quieres ser de los primeros en enterarte si llevamos el show a tu ciudad?»: email + the place on the map + consent.
 */
class StoreFanRequest extends FormRequest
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
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            // a city from the search, or (when the fan picked a whole country) just the country
            'city_id' => ['nullable', 'integer', Rule::exists('cities', 'id')],
            'country_code' => ['required_without:city_id', 'nullable', 'string', Rule::in(array_keys(Countries::all()))],
            'consent' => ['accepted'],
            'website' => ['prohibited'],   // honeypot: people never see it, bots fill it
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Escribe tu email.',
            'email.email' => 'Revisa tu email.',
            'country_code.required_without' => 'Elige tu ciudad en el mapa.',
            'consent.accepted' => 'Marca la casilla para que podamos escribirte.',
            'website.prohibited' => 'No pudimos guardar tus datos.',
        ];
    }

    public function city(): ?City
    {
        return $this->filled('city_id') ? City::find($this->integer('city_id')) : null;
    }
}
