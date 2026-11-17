<?php

namespace App\Http\Requests;

use App\Models\WasteCategory;
use Illuminate\Foundation\Http\FormRequest;

class StoreWasteCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', WasteCategory::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80', 'unique:waste_categories,name'],
            'slug' => ['nullable', 'string', 'max:80', 'alpha_dash', 'unique:waste_categories,slug'],
            'description' => ['nullable', 'string', 'max:2000'],
            'examples' => ['nullable', 'string', 'max:2000'],
            'sorting_guide' => ['nullable', 'string', 'max:5000'],
            'cleaning_guide' => ['nullable', 'string', 'max:5000'],
            'points_per_kg' => ['required', 'integer', 'min:0', 'max:100000'],
            'icon' => ['nullable', 'string', 'max:40'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'is_recyclable' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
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
            'name.unique' => 'Nama kategori ini sudah dipakai.',
            'slug.unique' => 'Slug ini sudah dipakai. Kosongkan agar dibuat otomatis.',
            'slug.alpha_dash' => 'Slug hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'points_per_kg.required' => 'Isi poin per kilogram untuk kategori ini.',
            'color.regex' => 'Warna harus berupa kode heksadesimal, misalnya #10b981.',
        ];
    }
}
