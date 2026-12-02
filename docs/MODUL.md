# Pemetaan Modul PBWL → Kode WashGo

## Modul I — Pengenalan Laravel, MVC, Blade
| Konsep | Lokasi |
|---|---|
| Routing | `routes/web.php`, `routes/api.php` |
| Controller (tipis) | `app/Http/Controllers/**` |
| Model | `app/Models/*` |
| Blade layout / `@extends` / `@yield` | `resources/views/layouts/app.blade.php` |
| Blade component (`<x-…>`) | `resources/views/components/*` (status-badge, order-timeline, field, stat-card) |
| Direktif kustom `@rupiah` | `app/Providers/AppServiceProvider.php` |
| Asset pipeline Vite + Tailwind 4 | `vite.config.js`, `resources/css/app.css`, `resources/js/app.js` |
| Halaman publik | `landing.blade.php`, `track.blade.php` |
| Blade per-role (4 dashboard) | `staff/queue`, `courier/dashboard`, `admin/*`, `customer/*` (semua `@extends('layouts.app')`, menu berbeda per role) |
| Komponen Alpine + peta Leaflet | `resources/js/map-picker.js`, `customer/addresses/form.blade.php` |

## Modul II — Database & Eloquent ORM
| Konsep | Lokasi |
|---|---|
| Migration (+ FK, index, constraint) | `database/migrations/2026_11_25_*`, `2026_11_29_*` (kurir, alamat, review, settings) |
| Relasi `hasMany` / `belongsTo` / `hasOne` | `Order` (pickupCourier, deliveryCourier, review), `User` (addresses, pickupTasks, deliveryTasks), `Address`, `Review`, `OrderItem`, `OrderStatusLog` |
| Cast enum, `decimal`, `datetime` | `casts()` di setiap model, `app/Enums/*` |
| Scope (`active`, `inTab`, `between`) | `Order`, `Service`, `ShippingZone` |
| Eager loading & anti N+1 | `with()` di controller; `Model::preventLazyLoading()` di provider |
| Factory & Seeder | `database/factories/*`, `database/seeders/*` |
| Query agregat / join | `app/Services/ReportService.php` |
| `DB::transaction` + `lockForUpdate` | `OrderService::create`, `OrderWorkflow::locked` |

## Modul III — CRUD & Validasi
| Konsep | Lokasi |
|---|---|
| Resource controller (CRUD) | `Admin/ServiceController`, `ZoneController`, `UserController`, `CustomerController`, `CourierController`, `Customer/AddressController` |
| Pengaturan sistem (key-value) | `Admin/SettingController`, `SettingService`, `config/washgo.php` |
| Form Request | `app/Http/Requests/*` (StoreOrder, WeighOrder, Service, ShippingZone, User, Profile…) |
| Form Request baru | `AddressRequest`, `ReviewRequest`, `AssignCourierRequest`, `SettingRequest`, `PaymentProofRequest` |
| Rule kompleks (`after()`, `Rule::exists()->where`, `Rule::enum`, `decimal`, `regex`) | `StoreOrderRequest`, `WeighOrderRequest` |
| Pesan & atribut Indonesia | `lang/id/validation.php` |
| Old input, `@error`, flash message | semua view form, `layouts/app.blade.php` |
| Pagination | `resources/views/pagination/washgo.blade.php` |
| Logika bisnis di service class | `OrderService`, `OrderWorkflow` |

## Modul IV — RESTful API & Konsumsi API
| Konsep | Lokasi |
|---|---|
| Endpoint versi `/api/v1` | `routes/api.php`, `app/Http/Controllers/Api/V1/*` |
| API Resource | `app/Http/Resources/*` |
| Kode status HTTP (201, 401, 403, 404, 422, 429) | semua controller API, `bootstrap/app.php` |
| Autentikasi token (Bearer, hash SHA-256) | `AuthenticateApiToken`, `ApiToken`, `User::createApiToken()` |
| **Konsumsi API eksternal** (Open-Meteo) | `app/Services/WeatherService.php` + widget di `landing.blade.php` |
| Cache, timeout, retry, fallback | `WeatherService` |
| Konsumsi API sendiri dari JS | `resources/js/spa.js` |
| Dokumentasi | `docs/API.md` |

## Modul V — Autentikasi & RBAC
| Konsep | Lokasi |
|---|---|
| Login/register/logout (session guard) | `Auth/AuthController` |
| Regenerasi session, remember me | `AuthController::login` |
| Role (enum) + middleware `role:` | `app/Enums/Role.php`, `EnsureRole` |
| Redirect per role | `Role::homeRoute()` |
| Gate | `AppServiceProvider` (`access-admin`, `access-staff`, `access-courier`) |
| 4 role: admin, staff, courier, customer | `Role` enum, `routes/web.php` (`/admin`, `/staff`, `/courier`, `/dashboard`) |
| Manajemen akun/role oleh admin | `Admin/ManagedUserController` → `UserController`, `CustomerController`, `CourierController`, `UserPolicy` |
| Profil & ganti password | `ProfileController`, `ProfileRequest` |

## Modul VI — Keamanan Web & Otorisasi
| Ancaman / praktik | Mitigasi (lokasi) |
|---|---|
| IDOR | `OrderPolicy` (`view`, `pay`, `courierTask`, `review`, `assign`) + `Gate::authorize` (web & API); URL memakai `order_code`; alamat selalu dicari lewat `user_id` pemilik |
| Otorisasi kurir | kurir hanya dapat tugas yang ditugaskan padanya (`OrderPolicy::courierTask`, query `pickup_courier_id`/`delivery_courier_id`) |
| CSP untuk peta | `SecurityHeaders`: tile OSM hanya di `img-src`, Nominatim hanya di `connect-src`; script tetap `'self'` |
| Mass assignment | `#[Fillable]` tanpa `role/status/total` |
| SQL injection | Eloquent / parameter binding; validasi regex pada kode track |
| XSS | Blade `{{ }}` otomatis escape; CSP (`SecurityHeaders`) |
| CSRF | `@csrf` pada semua form (grup middleware `web`) |
| Brute force / scraping | `RateLimiter` (`login`, `register`, `track`, `api`) |
| Session fixation | `session()->regenerate()` |
| User enumeration | Pesan login API sama untuk semua kegagalan |
| CSV/Formula injection | `ReportController::csvSafe()` |
| Security headers, HSTS, force HTTPS | `SecurityHeaders`, `AppServiceProvider` |
| Privasi data publik | Quick Track hanya status+waktu |
| Integritas data | `DB::transaction`, `lockForUpdate`, status terkunci |
| Bukti | `tests/Feature/SecurityTest.php`, `RbacTest.php` |

## Modul VII — SPA, CI/CD, Deployment
| Konsep | Lokasi |
|---|---|
| SPA (Alpine.js, hash-routing, token di sessionStorage) | `resources/views/spa.blade.php`, `resources/js/spa.js` → buka `/spa` |
| CI (Pint, PHPUnit, build aset) | `.github/workflows/ci.yml` |
| CD via SSH | `.github/workflows/deploy.yml`, `deploy.sh` |
| Docker multi-stage | `Dockerfile`, `docker/*`, `docker-compose.yml` |
| Konfigurasi production | `.env.production.example` |
| Health check | `/up` |
| Panduan | `docs/DEPLOYMENT.md` |
