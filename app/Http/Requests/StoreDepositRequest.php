<?php

namespace App\Http\Requests;

use App\Enums\DepositMethod;
use App\Enums\WasteItemStatus;
use App\Models\Deposit;
use App\Models\Partner;
use App\Models\WasteCategory;
use App\Models\WasteItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreDepositRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Deposit::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'partner_id' => [
                'required',
                'integer',
                Rule::exists('partners', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'method' => ['required', Rule::enum(DepositMethod::class)],
            'scheduled_at' => [
                'required',
                'date',
                'after:now',
                'before:'.now()->addDays(30)->toDateTimeString(),
            ],
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('waste_items', 'id')->where(fn ($query) => $query
                    ->where('user_id', $this->user()->id)
                    ->where('status', WasteItemStatus::Draft->value)),
            ],
        ];
    }

    /**
     * Ensure the chosen partner accepts every selected waste category.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $partner = Partner::query()->find($this->integer('partner_id'));

            if ($partner === null) {
                return;
            }

            $categoryIds = WasteItem::query()
                ->whereKey($this->input('item_ids'))
                ->pluck('waste_category_id')
                ->unique();

            $missing = $categoryIds->diff($partner->acceptedCategoryIds());

            if ($missing->isNotEmpty()) {
                $names = WasteCategory::query()
                    ->whereKey($missing->all())
                    ->pluck('name')
                    ->implode(', ');

                $validator->errors()->add('item_ids', "Mitra ini belum menerima kategori: {$names}.");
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
            'partner_id.required' => 'Pilih mitra tujuan setoran.',
            'partner_id.exists' => 'Mitra yang dipilih tidak tersedia atau sedang tidak aktif.',
            'method.required' => 'Pilih metode setoran.',
            'scheduled_at.required' => 'Tentukan jadwal setoran.',
            'scheduled_at.after' => 'Jadwal setoran harus di waktu mendatang.',
            'scheduled_at.before' => 'Jadwal setoran maksimal 30 hari ke depan.',
            'item_ids.required' => 'Pilih minimal satu catatan sampah yang akan diajukan.',
            'item_ids.min' => 'Pilih minimal satu catatan sampah yang akan diajukan.',
            'item_ids.*.exists' => 'Sebagian catatan sampah tidak tersedia atau sudah diajukan.',
        ];
    }
}
