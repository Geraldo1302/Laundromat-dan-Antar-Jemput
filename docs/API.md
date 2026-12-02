# WashGo REST API v1

Base URL: `/api/v1` · Format: JSON (`Accept: application/json`) · Auth: `Authorization: Bearer <token>`

| Method | Endpoint | Auth | Keterangan |
|---|---|---|---|
| GET | `/services` | – | Layanan aktif |
| GET | `/zones` | – | Zona ongkir aktif |
| GET | `/track/{kode}` | – | Status & timeline (tanpa data pribadi) · 20/menit |
| POST | `/auth/register` | – | Daftar pelanggan → token |
| POST | `/auth/login` | – | Login → token · 5/menit |
| GET | `/auth/me` | token | Profil |
| POST | `/auth/logout` | token | Cabut token |
| GET/POST | `/orders` | customer | Daftar / buat pesanan sendiri |
| GET | `/orders/{kode}` | customer (pemilik) | Detail + timeline |
| POST | `/orders/{kode}/cancel` | customer (pemilik) | Batal (sebelum dijemput) |
| GET | `/staff/orders?tab=new\|pickup\|outlet\|delivery` | staff/admin | Antrean |
| POST | `/staff/orders/{kode}/confirm` | staff/admin | Konfirmasi pesanan baru |
| POST | `/staff/orders/{kode}/receive` | staff/admin | Terima cucian (antar sendiri) |
| POST | `/staff/orders/{kode}/weigh` | staff/admin | Body: `{"weights": {"<item_id>": 3.5}}` |
| POST | `/staff/orders/{kode}/advance` | staff/admin | Cuci → setrika → siap |
| POST | `/staff/orders/{kode}/handover` | staff/admin | Serahkan ke kurir / pelanggan |
| POST | `/staff/orders/{kode}/pay` | staff | Konfirmasi lunas |
| GET | `/courier/tasks` | courier | Tugas jemput/antar milik kurir |
| POST | `/courier/orders/{kode}/picked-up` | courier (ditugaskan) | Konfirmasi cucian dijemput |
| POST | `/courier/orders/{kode}/delivered` | courier (ditugaskan) | Konfirmasi cucian diterima. **multipart/form-data**, field `delivery_proof` (foto, jpg/png/webp, maks. 4 MB) wajib |
| POST | `/admin/orders/{kode}/assign` | admin | Body: `{"task":"pickup\|delivery","courier_id":3}` |
| GET | `/admin/stats` | admin | Omzet, top layanan, grafik bulanan |
| GET/POST/PUT/DELETE | `/admin/services[/{id}]` | admin | CRUD layanan |

Kode status: `200/201` sukses · `401` token tidak ada/invalid/kedaluwarsa · `403` role/kepemilikan salah · `404` tidak ditemukan · `422` validasi / pelanggaran alur · `429` terlalu banyak request.

## Contoh

```bash
TOKEN=$(curl -s -X POST localhost:8000/api/v1/auth/login -H 'Accept: application/json' \
  -H 'Content-Type: application/json' -d '{"email":"customer@washgo.test","password":"password"}' | jq -r .token)

curl -X POST localhost:8000/api/v1/orders -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' \
  -H 'Content-Type: application/json' -d '{
    "service_type": "delivery",
    "shipping_zone_id": 1,
    "pickup_address": "Jalan Raya Telang No. 16 Gang 4 Pop Ice, samping Universitas Trunodjoyo Madura, Kec. Kamal, Kabupaten Bangkalan, Jawa Timur 69162",
    "pickup_schedule": "2026-11-27 10:00",
    "payment_method": "cod",
    "items": [{"service_id": 1}, {"service_id": 5, "quantity": 1}]
  }'
```

Catatan: `service_type` = `delivery` (antar-jemput, default) atau `dropoff` (antar sendiri ke outlet; zona & alamat tidak diperlukan). Pesanan antar-jemput boleh memakai `address_id` (alamat tersimpan berkoordinat peta) sebagai ganti `pickup_address`.

### Tambahan (ongkir jarak & cuaca)

| Method | Path | Akses | Keterangan |
|---|---|---|---|
| GET | `/shipping/tariff` | publik | Tarif zona, tambahan per km, titik outlet |
| GET | `/shipping/quote?lat=&lng=` | publik | Jarak, zona, dan ongkir untuk satu titik |
| GET | `/weather` | publik | Cuaca terkini outlet (cache 60 dtk), 503 bila API cuaca gagal |
| GET | `/addresses` | customer | Alamat tersimpan + jarak & ongkir |

`POST /orders` untuk antar-jemput memakai `address_id` **atau** `pickup_lat` + `pickup_lng` (+ `pickup_address`); `shipping_zone_id` tidak dipakai lagi.
