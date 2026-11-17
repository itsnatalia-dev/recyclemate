<?php

namespace App\Http\Requests;

use App\Models\WasteItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWasteItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', WasteItem::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'waste_category_id' => [
                'required',
                Rule::exists('waste_categories', 'id')
                    ->where(fn ($query) => $query->where('is_active', true)->where('points_per_kg', '>', 0)),
            ],
            'estimated_weight' => ['required', 'numeric', 'min:0.01', 'max:9999.99'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'waste_category_id.exists' => 'Kategori yang dipilih tidak menerima poin setoran.',
            'estimated_weight.min' => 'Estimasi berat minimal 0,01 kg.',
            'photo.image' => 'Foto harus berupa gambar JPG, PNG, atau WEBP.',
        ];
    }
}
