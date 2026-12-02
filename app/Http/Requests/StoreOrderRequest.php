<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Enums\ServiceType;
use App\Models\Address;
use App\Models\Service;
use App\Services\SettingService;
use App\Services\ShippingFeeService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * MODUL III — dipakai bersama oleh form web dan API (satu sumber aturan validasi).
 * Jam layanan & batas jadwal diambil dari Pengaturan Sistem (admin).
 */
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isCustomer();
    }

    private function isDelivery(): bool
    {
        return $this->input('service_type') !== ServiceType::Dropoff->value;
    }

    public function rules(): array
    {
        $settings = app(SettingService::class);
        $delivery = $this->isDelivery();

        return [
            'service_type' => ['nullable', Rule::enum(ServiceType::class)],
            // Alamat tersimpan (dipilih lewat peta) milik pelanggan sendiri — anti IDOR.
            'address_id' => ['nullable', 'integer', Rule::exists('addresses', 'id')->where('user_id', $this->user()?->id)],
            'pickup_address' => [Rule::requiredIf($delivery && ! $this->filled('address_id')), 'nullable', 'string', 'min:10', 'max:500'],
            'pickup_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'pickup_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'pickup_schedule' => [
                'required', 'date',
                'after:'.now()->addHours($settings->int('ops_min_lead_hours', 1))->toDateTimeString(),
                'before:'.now()->addDays($settings->int('ops_max_days', 14))->toDateTimeString(),
            ],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'payment_bank' => ['nullable', 'required_if:payment_method,transfer', 'in:'.implode(',', array_keys(config('washgo.payment_banks')))],
            'items' => ['required', 'array', 'min:1', 'max:10'],
            'items.*.service_id' => [
                'required', 'integer', 'distinct',
                Rule::exists('services', 'id')->where('is_active', true),
            ],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /** @return array{0: float, 1: float}|null */
    private function deliveryCoordinates(): ?array
    {
        if ($this->filled('address_id')) {
            $saved = Address::query()->where('user_id', $this->user()?->id)->find($this->input('address_id'));

            return $saved ? [$saved->latitude, $saved->longitude] : null;
        }

        if ($this->filled('pickup_lat') && $this->filled('pickup_lng') && is_numeric($this->input('pickup_lat')) && is_numeric($this->input('pickup_lng'))) {
            return [(float) $this->input('pickup_lat'), (float) $this->input('pickup_lng')];
        }

        return null;
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                // Jam layanan (dari Pengaturan Sistem), berlaku untuk jadwal jemput maupun jadwal antar sendiri.
                if ($raw = $this->input('pickup_schedule')) {
                    $settings = app(SettingService::class);
                    $open = $settings->int('ops_open_hour', 7);
                    $close = $settings->int('ops_close_hour', 21);

                    try {
                        $hour = (int) Carbon::parse($raw)->format('H');
                        if ($hour < $open || $hour >= $close) {
                            $validator->errors()->add('pickup_schedule', sprintf('Jadwal hanya tersedia pukul %02d.00 - %02d.00.', $open, $close));
                        }
                    } catch (\Throwable) {
                        // sudah ditangani rule "date"
                    }
                }

                // Antar-jemput: titik lokasi di peta wajib & harus dalam jangkauan.
                if ($this->isDelivery()) {
                    $coords = $this->deliveryCoordinates();
                    if ($coords === null) {
                        $validator->errors()->add('address_id', 'Pilih alamat yang titik lokasinya sudah ditandai di peta.');
                    } else {
                        $shipping = app(ShippingFeeService::class);
                        $quote = $shipping->quote($coords[0], $coords[1]);
                        if (! $quote['within_range']) {
                            $validator->errors()->add('address_id', "Alamat berjarak {$quote['distance_km']} km, di luar jangkauan antar-jemput ({$shipping->maxKm()} km).");
                        }
                    }
                }

                // Layanan per-pcs wajib menyertakan jumlah.
                $items = (array) $this->input('items', []);
                $services = Service::whereIn('id', collect($items)->pluck('service_id')->filter()->all())->get()->keyBy('id');

                foreach ($items as $i => $row) {
                    $service = $services->get($row['service_id'] ?? null);
                    if ($service && ! $service->isPerKg() && empty($row['quantity'])) {
                        $validator->errors()->add("items.$i.quantity", "Jumlah untuk layanan {$service->name} wajib diisi.");
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'payment_bank.required_if' => 'Pilih bank / DANA tujuan transfer.',
        ];
    }

    public function attributes(): array
    {
        return [
            'service_type' => 'jenis layanan',
            'address_id' => 'alamat tersimpan',
            'pickup_address' => 'alamat penjemputan',
            'pickup_schedule' => 'jadwal',
            'payment_method' => 'metode pembayaran',
            'items' => 'layanan',
            'items.*.service_id' => 'layanan',
            'items.*.quantity' => 'jumlah',
        ];
    }
}
