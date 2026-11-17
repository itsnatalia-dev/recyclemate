<?php

namespace App\Http\Requests;

use App\Models\Reward;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRewardRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $reward = $this->route('reward');

        return $reward instanceof Reward
            && ($this->user()?->can('update', $reward) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $reward = $this->route('reward');

        return [
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('rewards', 'name')->ignore($reward?->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'points_cost' => ['required', 'integer', 'min:1', 'max:10000000'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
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
            'name.unique' => 'Nama reward ini sudah ada.',
            'points_cost.required' => 'Isi jumlah poin yang dibutuhkan untuk menukar reward.',
            'points_cost.min' => 'Biaya poin minimal 1.',
            'stock.required' => 'Isi jumlah stok yang tersedia.',
        ];
    }
}
