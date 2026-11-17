<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\Partner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePartnerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Partner::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', UserRole::Partner->value)),
                Rule::unique('partners', 'user_id'),
            ],
            'location_name' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'operating_hours' => ['nullable', 'array'],
            'operating_hours.*' => ['nullable', 'string', 'max:20', 'regex:/^([01]\d|2[0-3]):[0-5]\d-([01]\d|2[0-3]):[0-5]\d$/'],
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => ['integer', Rule::exists('waste_categories', 'id')],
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
            'user_id.required' => 'Pilih akun mitra yang akan dihubungkan.',
            'user_id.exists' => 'Akun yang dipilih bukan akun dengan peran mitra.',
            'user_id.unique' => 'Akun ini sudah terhubung ke lokasi mitra lain.',
            'category_ids.required' => 'Pilih minimal satu kategori sampah yang diterima.',
            'category_ids.min' => 'Pilih minimal satu kategori sampah yang diterima.',
            'operating_hours.*.regex' => 'Format jam operasional harus seperti 08:00-16:00.',
        ];
    }
}
