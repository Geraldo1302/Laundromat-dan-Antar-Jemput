<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRequest;
use App\Models\Service;

/** MODUL III — CRUD Layanan & Harga. */
class ServiceController extends Controller
{
    public function index()
    {
        return view('admin.services.index', ['services' => Service::withCount('orderItems')->orderBy('name')->paginate(15)]);
    }

    public function create()
    {
        return view('admin.services.form', ['service' => new Service(['unit' => 'kg', 'estimated_hours' => 48, 'is_active' => true])]);
    }

    public function store(ServiceRequest $request)
    {
        Service::create($request->validated());

        return redirect()->route('admin.services.index')->with('success', 'Layanan berhasil ditambahkan.');
    }

    public function edit(Service $service)
    {
        return view('admin.services.form', compact('service'));
    }

    public function update(ServiceRequest $request, Service $service)
    {
        $service->update($request->validated());

        return redirect()->route('admin.services.index')->with('success', 'Layanan berhasil diperbarui.');
    }

    public function destroy(Service $service)
    {
        // Layanan yang sudah pernah dipesan tidak dihapus (menjaga riwayat transaksi) — cukup dinonaktifkan.
        if ($service->orderItems()->exists()) {
            $service->update(['is_active' => false]);

            return back()->with('success', 'Layanan sudah pernah dipesan, sehingga dinonaktifkan (tidak dihapus).');
        }

        $service->delete();

        return back()->with('success', 'Layanan dihapus.');
    }
}
