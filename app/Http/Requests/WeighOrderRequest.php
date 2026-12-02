<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Input timbangan: weights[order_item_id] = berat kg.
 * Berat tidak boleh nol/negatif, maksimal 2 desimal.
 */
class WeighOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Order $order */
        $order = $this->route('order');

        return $this->user()?->can('operate', $order) ?? false;
    }

    public function rules(): array
    {
        /** @var Order $order */
        $order = $this->route('order');
        $order->loadMissing('items.service');
        $hasPerKg = $order->items->contains(fn ($i) => $i->service->isPerKg());

        return [
            // Pesanan yang hanya berisi layanan per-pcs tidak punya berat untuk diinput.
            'weights' => [$hasPerKg ? 'required' : 'nullable', 'array'],
            'weights.*' => ['required', 'numeric', 'gt:0', 'max:100', 'decimal:0,2'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var Order $order */
                $order = $this->route('order');
                $order->loadMissing('items.service');

                $expected = $order->items->filter(fn ($i) => $i->service->isPerKg())->pluck('id')->map(fn ($id) => (string) $id);
                $given = collect(array_keys((array) $this->input('weights', [])))->map(fn ($k) => (string) $k);

                if ($expected->diff($given)->isNotEmpty()) {
                    $validator->errors()->add('weights', 'Berat semua layanan per-kg wajib diisi.');
                }
                if ($given->diff($expected)->isNotEmpty()) {
                    $validator->errors()->add('weights', 'Terdapat item yang bukan bagian dari pesanan ini.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'weights.*.gt' => 'Berat harus lebih dari 0 kg.',
            'weights.*.numeric' => 'Berat harus berupa angka.',
            'weights.*.max' => 'Berat maksimal 100 kg per item.',
            'weights.*.decimal' => 'Berat maksimal 2 angka di belakang koma.',
            'weights.*.required' => 'Berat wajib diisi.',
        ];
    }
}
