<?php

namespace App\Http\Requests;

class UpdateListingRequest extends StoreListingRequest
{
    /**
     * Zelfde regels als aanbieden, maar een nieuwe foto is niet verplicht.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
