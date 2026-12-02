{{-- Bagian 2-4 formulir SOP kurir: identitas, SIM & kendaraan, kontak darurat. Dipakai pendaftaran & halaman Profil SOP. --}}
{{-- $withBirthDate: tampilkan kolom tanggal lahir (halaman Profil & SOP; pada pendaftaran sudah ada di bagian data akun).
     $profile: data SOP tersimpan untuk mengisi ulang kolom saat memperbarui. $start: nomor bagian pertama. --}}
@props(['vehicle' => null, 'plate' => null, 'profile' => null, 'withBirthDate' => false, 'start' => 2])
<section class="glass-strong space-y-4 p-6">
    <h2 class="font-bold text-slate-800">{{ $start }}. Identitas (KTP)</h2>
    @if ($withBirthDate)
        <x-field name="birth_date" label="Tanggal lahir" type="date" required :value="$profile?->birth_date?->toDateString()" min="1950-01-02" max="{{ now()->subYears(18)->toDateString() }}" hint="Sesuai KTP · usia minimal 18 tahun" />
    @endif
    <x-field name="nik" label="NIK (16 digit)" :value="$profile?->nik" required inputmode="numeric" minlength="16" maxlength="16" pattern="[0-9]{16}" data-pattern-message="NIK harus 16 digit angka." />
    <div class="grid gap-4 sm:grid-cols-2">
        <x-image-input name="ktp_photo" label="Foto KTP" hint="Seluruh bagian KTP terlihat jelas · JPG/PNG · maks. 2 MB" />
        <x-image-input name="selfie_photo" label="Selfie memegang KTP" hint="Wajah & KTP terlihat jelas · JPG/PNG · maks. 2 MB" />
    </div>
</section>

<section class="glass-strong space-y-4 p-6">
    <h2 class="font-bold text-slate-800">{{ $start + 1 }}. SIM & kendaraan</h2>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="vehicle_type" class="label">Jenis kendaraan <span class="text-sky-500">*</span></label>
            <select id="vehicle_type" name="vehicle_type" required class="input">
                <option value="">— Pilih —</option>
                @foreach (['Motor', 'Mobil'] as $v)<option value="{{ $v }}" @selected(old('vehicle_type', $vehicle) === $v)>{{ $v }}</option>@endforeach
            </select>
            @error('vehicle_type')<p class="error-text">{{ $message }}</p>@enderror
        </div>
        <x-field name="plate_number" label="Plat nomor" :value="$plate" required placeholder="M 3895 BD" maxlength="15" pattern="[A-Za-z]{1,2} ?[0-9]{1,4} ?[A-Za-z]{0,3}" data-pattern-message="Format plat tidak valid. Contoh: M 3895 BD" style="text-transform: uppercase" />
        <x-field name="sim_number" label="Nomor SIM (12–14 digit)" :value="$profile?->sim_number" required inputmode="numeric" minlength="12" maxlength="14" pattern="[0-9]{12,14}" data-pattern-message="Nomor SIM harus 12–14 digit angka." />
        <x-field name="sim_expires_at" label="Masa berlaku SIM" type="date" required min="{{ now()->addDays(31)->toDateString() }}" hint="Isi tanggal berlaku SIM terbaru · minimal 30 hari ke depan" />
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-image-input name="sim_photo" label="Foto SIM" />
        <x-image-input name="stnk_photo" label="Foto STNK kendaraan" />
    </div>
</section>

<section class="glass-strong space-y-4 p-6">
    <h2 class="font-bold text-slate-800">{{ $start + 2 }}. Kontak darurat</h2>
    <div class="grid gap-4 sm:grid-cols-3">
        <x-field name="emergency_name" label="Nama" :value="$profile?->emergency_name" required />
        <x-field name="emergency_phone" label="No. HP" type="tel" :value="$profile?->emergency_phone" required hint="Harus berbeda dengan nomor HP Anda" />
        <x-field name="emergency_relation" label="Hubungan" :value="$profile?->emergency_relation" required maxlength="30" placeholder="Orang tua / Suami / Istri / Saudara" />
    </div>
</section>

