<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourierProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Admin — verifikasi pendaftaran kurir (SOP): periksa data & dokumen, setujui atau tolak. */
class CourierApplicationController extends Controller
{
    public const TABS = [
        CourierProfile::PENDING => 'Menunggu Verifikasi',
        CourierProfile::APPROVED => 'Disetujui',
        CourierProfile::REJECTED => 'Ditolak',
    ];

    public function index(Request $request)
    {
        $tab = array_key_exists(
            (string) $request->query('tab'),
            self::TABS
        ) ? $request->query('tab') : CourierProfile::PENDING;

        return view('admin.courier-applications.index', [
            'tab' => $tab,
            'tabs' => self::TABS,
            'counts' => collect(self::TABS)->map(
                fn ($label, $status) => CourierProfile::where('status', $status)->count()
            ),
            'profiles' => CourierProfile::where('status', $tab)
                ->with('user')
                ->latest()
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function show(CourierProfile $profile)
    {
        $profile->load(['user', 'reviewer']);

        return view('admin.courier-applications.show', [
            'profile' => $profile,
            'documents' => CourierProfile::DOCUMENTS
        ]);
    }

    /** Dokumen verifikasi disajikan lewat route terotorisasi (disk privat). */
    public function document(CourierProfile $profile, string $type)
    {
        abort_unless(isset(CourierProfile::DOCUMENTS[$type]), 404);

        $path = $profile->{CourierProfile::DOCUMENTS[$type][0]};

        abort_unless(
            $path && Storage::disk('supabase')->exists($path),
            404,
            'Dokumen tidak ditemukan.'
        );

        return Storage::disk('supabase')->response(
            $path,
            null,
            ['Cache-Control' => 'private, no-store']
        );
    }

    public function approve(Request $request, CourierProfile $profile)
    {
        abort_unless(
            $profile->status !== CourierProfile::APPROVED,
            422,
            'Pendaftaran ini sudah disetujui.'
        );

        // Dokumen SIM yang kedaluwarsa tidak boleh disetujui.
        if ($profile->sim_expires_at->isPast()) {
            return back()->with(
                'error',
                'SIM sudah kedaluwarsa. Tolak pendaftaran dengan alasan SIM tidak berlaku.'
            );
        }

        $profile->status = CourierProfile::APPROVED;
        $profile->rejection_note = null;
        $profile->reviewed_by = $request->user()->id;
        $profile->reviewed_at = now();
        $profile->save();

        $profile->user->forceFill(['is_active' => true])->save();

        return redirect()
            ->route('admin.courier-applications.index', [
                'tab' => CourierProfile::APPROVED
            ])
            ->with(
                'success',
                "Kurir {$profile->user->name} disetujui dan akunnya diaktifkan. Beri tahu yang bersangkutan agar bisa login."
            );
    }

    public function reject(Request $request, CourierProfile $profile)
    {
        $validated = $request->validate([
            'rejection_note' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'rejection_note.required' => 'Alasan penolakan wajib diisi agar pendaftar tahu kekurangannya.',
            'rejection_note.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $profile->status = CourierProfile::REJECTED;
        $profile->rejection_note = $validated['rejection_note'];
        $profile->reviewed_by = $request->user()->id;
        $profile->reviewed_at = now();
        $profile->save();

        $profile->user->forceFill(['is_active' => false])->save();

        return redirect()
            ->route('admin.courier-applications.index', [
                'tab' => CourierProfile::REJECTED
            ])
            ->with(
                'success',
                "Pendaftaran {$profile->user->name} ditolak."
            );
    }
}
