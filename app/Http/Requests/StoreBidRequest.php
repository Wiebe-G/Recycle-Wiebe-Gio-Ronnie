<?php

namespace App\Http\Requests;

use App\Models\Listing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBidRequest extends FormRequest
{
    /**
     * Alleen hele Recy's, want het saldo (wallet.amount) is ook een heel getal.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'price' => ['bail', 'required', 'integer', 'min:1', 'max:'.$this->user()->balance()],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $listing = $this->route('listing');

                if (! $listing instanceof Listing) {
                    return;
                }

                if ($listing->owner_id === $this->user()->id) {
                    $validator->errors()->add('price', 'Je kunt niet op je eigen artikel bieden.');
                }

                if ($listing->isSold()) {
                    $validator->errors()->add('price', 'Dit artikel is al verkocht.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'price.required' => 'Vul een bedrag in.',
            'price.integer' => 'Vul een heel getal in.',
            'price.min' => 'Je bod moet minimaal 1 Recy zijn.',
            'price.max' => 'Je bod is hoger dan je saldo.',
        ];
    }
}
