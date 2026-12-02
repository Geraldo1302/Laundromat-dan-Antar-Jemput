<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddressRequest;
use App\Models\Address;
use App\Services\ShippingFeeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * MODUL III — CRUD alamat pelanggan. Lokasi dipilih lewat peta (Leaflet + OpenStreetMap).
 * MODUL VI — setiap alamat dicari lewat relasi milik user yang login (anti IDOR).
 */
class AddressController extends Controller
{
    public function index(Request $request, ShippingFeeService $shipping)
    {
        $addresses = $request->user()->addresses()->get();

        return view('customer.addresses.index', [
            'addresses' => $addresses,
            'quotes' => $addresses->mapWithKeys(fn ($a) => [$a->id => $shipping->quote($a->latitude, $a->longitude)]),
            'tariff' => $shipping->tariff(),
        ]);
    }

    public function create(ShippingFeeService $shipping)
    {
        $outlet = $shipping->outlet();

        return view('customer.addresses.form', [
            'address' => new Address(['latitude' => $outlet['lat'], 'longitude' => $outlet['lng']]),
            'tariff' => $shipping->tariff(),
        ]);
    }

    public function store(AddressRequest $request)
    {
        $address = DB::transaction(function () use ($request) {
            $user = $request->user();
            $makeDefault = $request->boolean('is_default') || ! $user->addresses()->exists();

            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $address = new Address($request->safe()->only(['label', 'address', 'latitude', 'longitude']));
            $address->user_id = $user->id;
            $address->is_default = $makeDefault;
            $address->save();

            return $address;
        });

        // Setelah alamat tersimpan, langsung kembali ke form pesanan dengan alamat baru terpilih.
        return redirect()->route('customer.orders.create', ['address' => $address->id])
            ->with('success', 'Alamat tersimpan. Silakan lanjutkan pemesanan laundry Anda.');
    }

    public function edit(Request $request, int $address, ShippingFeeService $shipping)
    {
        return view('customer.addresses.form', ['address' => $this->owned($request, $address), 'tariff' => $shipping->tariff()]);
    }

    public function update(AddressRequest $request, int $address)
    {
        $model = $this->owned($request, $address);

        DB::transaction(function () use ($request, $model) {
            $model->fill($request->safe()->only(['label', 'address', 'latitude', 'longitude']));

            if ($request->boolean('is_default')) {
                $request->user()->addresses()->update(['is_default' => false]);
                $model->is_default = true;
            }

            $model->save();
        });

        return redirect()->route('customer.addresses.index')->with('success', 'Alamat diperbarui.');
    }

    public function default(Request $request, int $address)
    {
        $model = $this->owned($request, $address);

        DB::transaction(function () use ($request, $model) {
            $request->user()->addresses()->update(['is_default' => false]);
            $model->is_default = true;
            $model->save();
        });

        return back()->with('success', 'Alamat utama diubah.');
    }

    public function destroy(Request $request, int $address)
    {
        $model = $this->owned($request, $address);
        $wasDefault = $model->is_default;
        $model->delete();

        if ($wasDefault) {
            $next = $request->user()->addresses()->first();
            if ($next) {
                $next->is_default = true;
                $next->save();
            }
        }

        return back()->with('success', 'Alamat dihapus.');
    }

    private function owned(Request $request, int $id): Address
    {
        return Address::query()->where('user_id', $request->user()->id)->findOrFail($id);
    }
}
