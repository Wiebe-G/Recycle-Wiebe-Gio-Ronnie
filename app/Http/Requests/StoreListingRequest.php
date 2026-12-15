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
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:1000000'],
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
            'description.max' => 'De omschrijving mag maximaal 5000 tekens zijn.',
            'price.max' => 'De prijs mag maximaal 1.000.000 zijn.',
            'price.required' => 'Prijs is verplicht.',
            'price.min' => 'De prijs moet hoger zijn dan 0.',
            'photo.required' => 'Foto is verplicht.',
            'photo.image' => 'Alleen jpg, png of webp.',
            'photo.mimes' => 'Alleen jpg, png of webp.',
            'photo.max' => 'De foto mag maximaal 2 MB zijn.',
        ];
    }
}
