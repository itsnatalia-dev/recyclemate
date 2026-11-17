<?php

namespace App\Http\Requests;

use App\Models\Deposit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class VerifyDepositRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $deposit = $this->route('deposit');

        return $deposit instanceof Deposit
            && ($this->user()?->can('verify', $deposit) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'actual_weights' => ['required', 'array', 'min:1'],
            'actual_weights.*' => ['required', 'numeric', 'min:0.01', 'max:9999.99'],
        ];
    }

    /**
     * Make sure a weight is provided for every category in the deposit.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $deposit = $this->route('deposit');

            if (! $deposit instanceof Deposit || $validator->errors()->isNotEmpty()) {
                return;
            }

            $expected = $deposit->items()
                ->pluck('id')
                ->map(fn ($id): string => (string) $id)
                ->sort()
                ->values()
                ->all();

            $provided = collect(array_keys((array) $this->input('actual_weights', [])))
                ->map(fn ($id): string => (string) $id)
                ->sort()
                ->values()
                ->all();

            if ($expected !== $provided) {
                $validator->errors()->add('actual_weights', 'Isi berat aktual untuk setiap kategori pada setoran ini.');
            }
        });
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'actual_weights.required' => 'Berat aktual wajib diisi.',
            'actual_weights.*.required' => 'Setiap kategori harus memiliki berat aktual.',
            'actual_weights.*.numeric' => 'Berat aktual harus berupa angka.',
            'actual_weights.*.min' => 'Berat aktual minimal 0,01 kg.',
            'actual_weights.*.max' => 'Berat aktual maksimal 9.999,99 kg.',
        ];
    }
}
