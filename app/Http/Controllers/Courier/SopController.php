<?php

namespace App\Http\Controllers\Courier;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompleteCourierProfileRequest;
use App\Models\CourierProfile;
use App\Models\User;
use App\Notifications\GenericAlert;
use App\Services\CourierOnboarding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Halaman "Profil & SOP" kurir: status verifikasi, masa berlaku SIM, aturan SOP, dan form melengkapi data. */
class SopController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        return view('courier.sop', [
            'profile' => $user->courierProfile()->first(),
            'sop' => config('washgo.courier_sop'),
        ]);
    }

    public function store(CompleteCourierProfileRequest $request, CourierOnboarding $onboarding)
    {
        $user = $request->user();

        DB::transaction(function () use ($request, $onboarding, $user) {
            $user->fill($request->safe()->only(['vehicle_type', 'plate_number']))->save();
            $onboarding->storeProfile($user, $request);
        });

        User::query()->where('role', 'admin')->where('is_active', true)->get()->each(
            fn (User $admin) => $admin->notify(new GenericAlert(
                'Data SOP kurir diperbarui',
                "{$user->name} mengirim data SOP dan menunggu verifikasi.",
                route('admin.courier-applications.show', $user->courierProfile()->firstOrFail()),
            ))
        );

        return redirect()->route('courier.sop')->with('success', 'Data SOP terkirim. Admin akan memverifikasi dokumen Anda.');
    }
}
