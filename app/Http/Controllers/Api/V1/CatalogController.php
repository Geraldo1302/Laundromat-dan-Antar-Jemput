<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceResource;
use App\Http\Resources\ZoneResource;
use App\Models\Order;
use App\Models\Service;
use App\Models\ShippingZone;
use Illuminate\Http\JsonResponse;

/** Endpoint publik: katalog layanan, zona ongkir, dan quick-track. */
class CatalogController extends Controller
{
    public function services()
    {
        return ServiceResource::collection(Service::active()->orderBy('price')->get());
    }

    /** Tetap tersedia untuk kompatibilitas: tarif lama berbasis zona (tidak dipakai lagi untuk pesanan baru). */
    public function zones()
    {
        return ZoneResource::collection(ShippingZone::active()->orderBy('fee')->get());
    }

    /** Hanya status & waktu. TIDAK ada alamat, nama, nominal, atau deskripsi internal. */
    public function track(string $code): JsonResponse
    {
        $order = Order::with('logs')->where('order_code', strtoupper($code))->first();

        if (! $order) {
            return response()->json(['message' => 'Kode pesanan tidak ditemukan.'], 404);
        }

        return response()->json(['data' => [
            'order_code' => $order->order_code,
            'status' => ['value' => $order->status->value, 'label' => $order->statusLabel()],
            'timeline' => $order->logs->map(fn ($l) => [
                'status' => $l->status->value,
                'label' => $l->status->labelFor($order->service_type),
                'at' => $l->created_at->toIso8601String(),
            ])->values(),
        ]]);
    }
}
