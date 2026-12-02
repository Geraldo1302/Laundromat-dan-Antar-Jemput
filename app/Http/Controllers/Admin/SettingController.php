<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingRequest;
use App\Services\SettingService;

/** Admin — pengaturan sistem (profil outlet, rekening pembayaran, aturan jadwal pesanan). */
class SettingController extends Controller
{
    public function edit(SettingService $settings)
    {
        $groups = [];
        foreach ($settings->definitions() as $key => [$label, $group, $type]) {
            $groups[$group][] = ['key' => $key, 'label' => $label, 'type' => $type, 'value' => $settings->get($key)];
        }

        return view('admin.settings.edit', ['groups' => $groups]);
    }

    public function update(SettingRequest $request, SettingService $settings)
    {
        $settings->setMany($request->validated());

        return redirect()->route('admin.settings.edit')->with('success', 'Pengaturan sistem disimpan.');
    }
}
