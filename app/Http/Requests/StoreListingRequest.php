<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreListingRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Titel is verplicht.',
            'description.required' => 'Omschrijving is verplicht.',
            'price.required' => 'Prijs is verplicht.',
            'price.min' => 'De prijs moet hoger zijn dan 0.',
            'photo.required' => 'Foto is verplicht.',
            'photo.image' => 'Alleen jpg, png of webp.',
            'photo.mimes' => 'Alleen jpg, png of webp.',
            'photo.max' => 'De foto mag maximaal 2 MB zijn.',
        ];
    }
}
