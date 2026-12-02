{{--
    Pembungkus panel berbasis hash URL (#aktif, #riwayat, dst.) — murni tampilan (Alpine.js).
    Tidak ada route/controller baru: semua data berasal dari variabel yang sudah dikirim controller.
    Props: default = panel pembuka, keys = daftar kunci panel yang valid.
--}}
@props(['default', 'keys'])
<div {{ $attributes }}
     x-data="{
        panel: @js($default),
        keys: @js($keys),
        sync() {
            const h = window.location.hash.replace('#', '');
            this.panel = this.keys.includes(h) ? h : @js($default);
        },
     }"
     x-init="sync()"
     x-on:hashchange.window="sync()">
    {{ $slot }}
</div>
