<?php

namespace App\Http\Requests\Resale;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ListResaleListingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'event_name' => ['nullable', 'string', 'max:255'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $minPrice = $this->input('min_price');
            $maxPrice = $this->input('max_price');

            if ($minPrice !== null && $maxPrice !== null && (float) $minPrice > (float) $maxPrice) {
                $validator->errors()->add('max_price', 'The max_price must be greater than or equal to min_price.');
            }
        });
    }
}
