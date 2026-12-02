# Deployment WashGo

> Dockerfile & workflow GitHub Actions ditulis mengikuti praktik standar tetapi **belum dijalankan** di lingkungan pembuatan
> (tidak ada Docker/GitHub di sana). Tes & build aset sudah dijalankan lokal. Uji dulu di server staging.

## A. Docker Compose (disarankan)
```bash
cp .env.production.example .env.production      # isi APP_KEY, APP_URL, password DB
docker compose up -d --build
docker compose exec app php artisan db:seed --class=ServiceSeeder --force
docker compose exec app php artisan db:seed --class=ShippingZoneSeeder --force
```
Buat akun admin pertama (jangan memakai seeder demo di production):
```bash
docker compose exec app php artisan tinker --execute '$u=new App\Models\User(["name"=>"Admin","email"=>"admin@domain.com","password"=>"GantiKuat123"]);$u->role=App\Enums\Role::Admin;$u->save();'
```
Pasang reverse proxy HTTPS (Caddy/Nginx/Cloudflare) di depan port 8080.

## B. VPS manual (Nginx + PHP-FPM 8.4)
1. Install PHP 8.4 (+ `mbstring intl pdo_mysql bcmath zip`), Composer, Node 22, Nginx, MySQL.
2. Clone repo ke `/var/www/washgo`, salin `.env.production.example` → `.env`, isi nilainya, `php artisan key:generate`.
3. Nginx: `root /var/www/washgo/public;` + `try_files $uri /index.php?$query_string;` (lihat `docker/nginx.conf`).
4. `bash deploy.sh`.
5. HTTPS: `certbot --nginx`.

## C. CI/CD GitHub Actions
- `ci.yml` berjalan di setiap push/PR: Pint → PHPUnit → build aset.
- `deploy.yml` berjalan setelah CI hijau di `main`; isi secrets `SSH_HOST`, `SSH_USER`, `SSH_PRIVATE_KEY`, `DEPLOY_PATH`.

## Checklist production
- [ ] `APP_DEBUG=false`, `APP_ENV=production`, `APP_KEY` unik
- [ ] HTTPS aktif + `SESSION_SECURE_COOKIE=true`
- [ ] Password DB kuat, tidak ada akun demo
- [ ] `TRUSTED_PROXIES` sesuai proxy
- [ ] Backup database terjadwal
- [ ] `php artisan config:cache route:cache view:cache`
