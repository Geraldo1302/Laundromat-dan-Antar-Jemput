<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShippingZoneRequest;
use App\Models\ShippingZone;

/** MODUL III — CRUD Zona / tarif ongkos kirim. */
class ZoneController extends Controller
{
    public function index()
    {
        return view('admin.zones.index', ['zones' => ShippingZone::withCount('orders')->orderBy('fee')->get()]);
    }

    public function create()
    {
        return view('admin.zones.form', ['zone' => new ShippingZone(['is_active' => true, 'fee' => 5000])]);
    }

    public function store(ShippingZoneRequest $request)
    {
        ShippingZone::create($request->validated());

        return redirect()->route('admin.zones.index')->with('success', 'Zona berhasil ditambahkan.');
    }

    public function edit(ShippingZone $zone)
    {
        return view('admin.zones.form', compact('zone'));
    }

    public function update(ShippingZoneRequest $request, ShippingZone $zone)
    {
        $zone->update($request->validated());

        return redirect()->route('admin.zones.index')->with('success', 'Zona berhasil diperbarui.');
    }

    public function destroy(ShippingZone $zone)
    {
        if ($zone->orders()->exists()) {
            $zone->update(['is_active' => false]);

            return back()->with('success', 'Zona sudah dipakai pesanan, sehingga dinonaktifkan (tidak dihapus).');
        }

        $zone->delete();

        return back()->with('success', 'Zona dihapus.');
    }
}
