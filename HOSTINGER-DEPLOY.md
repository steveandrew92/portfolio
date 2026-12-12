# Deploy Portfolio — Hostinger (Git + SSH)

Panduan step-by-step untuk men-deploy project **Portfolios** ke **https://steventandrean.id** (root domain), dengan source code di folder **`public_html/portfolio`**. Pola deploy mengikuti project **Blizanac**.

**Cheat sheet singkat:** `HOSTINGER-DEPLOY-CHEATSHEET.md`

---

## Ringkasan arsitektur

| Lokasi | Fungsi |
|--------|--------|
| `public_html/portfolio/` | Source Laravel (app, vendor, public, storage) |
| `public_html/.htaccess` | Mengarahkan `/` ke `portfolio/public/index.php` |
| `public_html/portfolio/.htaccess` | Front controller Laravel di folder project |
| `storage/app/portfolio.json` | **Semua konten** (roles, katalog, case study) — edit tanpa ubah Blade |

**Tidak perlu database** untuk konten portfolio. `.env` production: `SESSION_DRIVER=file`, `CACHE_STORE=file`.

---

## Bagian A — Setup sekali (laptop)

### A1. Inisialisasi repo Git

```bash
cd /Users/steventandrean/Projects/Portfolios
git init
git add .
git commit -m "Initial portfolio Laravel + JSON"
```

Buat repo kosong di GitHub (mis. `portfolio-steventandrean`), lalu:

```bash
git remote add origin git@github.com:USERNAME/REPO.git
git branch -M main
git push -u origin main
```

### A2. Build asset front-end (wajib sebelum deploy)

```bash
cd /Users/steventandrean/Projects/Portfolios
npm ci
npm run build
```

Pastikan folder **`public/build`** ikut di-commit.

### A3. File `.env` lokal

```bash
cp .env.example .env
php artisan key:generate
php artisan serve
```

Buka http://127.0.0.1:8000 — halaman portfolio harus tampil.

---

## Bagian B — Setup sekali (Hostinger SSH)

### B1. Login SSH

```bash
ssh u485902581@ssh.steventandrean.id
```

*(Ganti user/host sesuai **hPanel → Advanced → SSH Access**.)*

### B2. Clone project ke folder `portfolio`

```bash
cd ~/domains/steventandrean.id/public_html
git clone git@github.com:USERNAME/REPO.git portfolio
cd portfolio
```

### B3. Buat `.env` production (manual, tidak di Git)

```bash
nano .env
```

Isi minimal:

```env
APP_NAME="Stevent Andrean Portfolio"
APP_ENV=production
APP_KEY=base64:...   # salin dari php artisan key:generate di server
APP_DEBUG=false
APP_URL=https://steventandrean.id
ASSET_URL=https://steventandrean.id

SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

Generate key di server:

```bash
/opt/alt/php84/usr/bin/php artisan key:generate
```

### B4. Composer & permission

```bash
cd ~/domains/steventandrean.id/public_html/portfolio
/opt/alt/php84/usr/bin/php $(which composer) install --no-dev --optimize-autoloader
chmod -R ug+rwx storage bootstrap/cache
```

### B5. Pasang `.htaccess` Laravel (folder `portfolio`)

```bash
cp deployment/hostinger-portfolio-app-full.htaccess .htaccess
```

### B6. Pasang `.htaccess` ROOT domain (`public_html`)

**Backup dulu** `.htaccess` yang sudah ada:

```bash
cd ~/domains/steventandrean.id/public_html
cp .htaccess .htaccess.backup-$(date +%Y%m%d) 2>/dev/null || true
cp portfolio/deployment/hostinger-public_html-root.htaccess .htaccess
```

File ini membuat:

- `https://steventandrean.id/` → Portfolio  
- `https://steventandrean.id/blizanac/...` → Blizanac (jika folder masih ada)

### B7. Cache Laravel (tanpa `route:cache`)

```bash
cd ~/domains/steventandrean.id/public_html/portfolio
/opt/alt/php84/usr/bin/php artisan route:clear
/opt/alt/php84/usr/bin/php artisan config:cache
/opt/alt/php84/usr/bin/php artisan view:cache
```

**Jangan** jalankan `php artisan route:cache` di Hostinger shared hosting (risiko error **405**).

### B8. Verifikasi

Buka https://steventandrean.id — harus menampilkan portfolio.  
Jika CSS/JS hilang: cek `APP_URL` dan `ASSET_URL` sama persis `https://steventandrean.id` (tanpa slash di akhir), lalu `config:clear` → `config:cache`.

---

## Bagian C — Deploy rutin (setiap ada perubahan)

### C1. Di MacBook (Cursor) — urutan ini

| # | Langkah | Perintah |
|---|---------|----------|
| 1 | Simpan semua file di editor | — |
| 2 | Build *(hanya jika ubah CSS/JS/vite)* | `cd /Users/steventandrean/Projects/Portfolios && npm run build` |
| 3 | Commit & push | `git add .` → `git commit -m "..."` → `git push origin main` |

### C2. Di Hostinger SSH

```bash
ssh u485902581@ssh.steventandrean.id
cd ~/domains/steventandrean.id/public_html/portfolio
git pull origin main
/opt/alt/php84/usr/bin/php $(which composer) install --no-dev --optimize-autoloader
/opt/alt/php84/usr/bin/php artisan route:clear
/opt/alt/php84/usr/bin/php artisan config:cache
/opt/alt/php84/usr/bin/php artisan view:cache
```

### C3. Hanya ubah konten (JSON)

Edit di server:

`~/domains/steventandrean.id/public_html/portfolio/storage/app/portfolio.json`

Lalu bersihkan cache data:

```bash
/opt/alt/php84/usr/bin/php artisan cache:clear
```

*(Service membaca JSON dengan cache 5 menit.)*

---

## Bagian D — Mengubah konten dari laptop

Edit file:

`storage/app/portfolio.json`

Struktur: `profile`, `business` (NIB, alamat), `hero`, `services.items[]` (nama, ringkasan, `price` dalam Rupiah), `process`, `cases.items[]`, `cta`. Harga checkout diambil dari `services.items[].price`.

Setelah edit: commit → push → pull di server → `cache:clear` jika perlu.

---

## Bagian E — Pembayaran Duitku

Pembayaran publik ada di `/vouchers` (beli voucher jasa) dan di link tagihan `/pay/...`. `/checkout` lama sekarang diarahkan ke `/vouchers`. Pembeli diarahkan ke halaman bayar Duitku (POP), lalu kembali ke `/payment/return`. Duitku mengirim hasil bayar ke `/payment/duitku/callback`. Pesanan disimpan sebagai file JSON di `storage/app/private/orders/` (tanpa database).

1. Di server, tambahkan ke `.env` (jangan di-commit):

```bash
DUITKU_MERCHANT_CODE=kode-merchant-dari-dashboard
DUITKU_API_KEY=api-key-dari-dashboard
DUITKU_SANDBOX=true
```

2. Jalankan `/opt/alt/php84/usr/bin/php artisan config:cache` lagi setelah mengubah `.env`.
3. Di dashboard Duitku (proyek sandbox), isi URL website `https://steventandrean.id` dan callback URL `https://steventandrean.id/payment/duitku/callback`.
4. Coba beli voucher di `/vouchers` dengan metode pembayaran sandbox.
5. Setelah akun disetujui: ganti ke kode merchant dan API key produksi, set `DUITKU_SANDBOX=false`, lalu `config:cache`.

Pastikan folder `storage/app/private` bisa ditulis oleh PHP.

### E2. Tagihan per klien (`/admin`)

1. Tambahkan ke `.env` di server (pakai password panjang dan unik, jangan di-commit):

```bash
ADMIN_PASSWORD=password-panjang-anda
```

2. Jalankan `/opt/alt/php84/usr/bin/php artisan config:cache` lagi.
3. Buka https://steventandrean.id/admin, masuk dengan password itu.
4. Isi nama klien, email, deskripsi, dan nominal, lalu **Create invoice**. Salin link yang muncul dan kirim ke klien.
5. Klien membuka link `https://steventandrean.id/pay/...`, menekan **Pay**, lalu membayar lewat Duitku. Status berubah jadi **Paid** setelah Duitku mengirim callback.

Tagihan disimpan sebagai file JSON di `storage/app/private/invoices/`. Tanpa `ADMIN_PASSWORD`, halaman admin tidak bisa dibuka (404).

### E3. Voucher jasa (`/vouchers`)

- Pilihan, harga, dan masa tunggu voucher diatur di `config/vouchers.php` (lalu `config:cache`). Teks di Terms (`app/Support/LegalPages.php`) dan beranda ikut diubah kalau angkanya berubah.
- Setelah Duitku mengonfirmasi pembayaran, kode voucher (`SA-XXXX-XXXX-XXXX`) tampil di halaman hasil bayar, hanya di browser pembeli. Semua voucher terjual terlihat di `/admin/vouchers`.
- Klien memasukkan kode di halaman tagihan `/pay/...`. Satu voucher per pembayaran. Kalau nilai voucher lebih besar dari tagihan, sisanya hangus dan klien harus mencentang konfirmasinya dulu.
- Voucher disimpan sebagai file JSON di `storage/app/private/vouchers/`.

---

## Bagian F — Deploy otomatis dari GitHub

Setelah disiapkan sekali, setiap push atau merge ke `main` menjalankan tes lalu memperbarui server Hostinger sendiri (langkah C2 tidak perlu diketik lagi). Alurnya ada di `.github/workflows/deploy.yml` dan bisa juga dijalankan manual dari tab **Actions → Deploy to Hostinger → Run workflow**.

### F1. Buat kunci SSH khusus deploy (di laptop)

```bash
ssh-keygen -t ed25519 -C "github-deploy" -f ~/.ssh/hostinger_deploy -N ""
```

Ini membuat dua file: `hostinger_deploy` (kunci rahasia) dan `hostinger_deploy.pub` (kunci publik).

### F2. Daftarkan kunci publik di Hostinger

**hPanel → Advanced → SSH Access → SSH keys → Add SSH key**, tempel isi `~/.ssh/hostinger_deploy.pub`.

Di halaman yang sama, catat **IP/host**, **username**, dan **port** SSH.

### F3. Simpan rahasia di GitHub

Repo → **Settings → Secrets and variables → Actions → New repository secret**:

| Nama secret | Isi |
|-------------|-----|
| `HOSTINGER_SSH_KEY` | Seluruh isi file `~/.ssh/hostinger_deploy` (termasuk baris BEGIN/END) |
| `HOSTINGER_HOST` | Host SSH dari hPanel |
| `HOSTINGER_USER` | Username SSH dari hPanel |
| `HOSTINGER_PORT` | Port SSH dari hPanel (kosongkan jika 22) |
| `HOSTINGER_KNOWN_HOSTS` | *(Opsional, lebih aman)* hasil `ssh-keyscan -p PORT HOST` dari laptop |

Kunci rahasia hanya disimpan di GitHub Secrets. Jangan di-commit dan jangan dikirim ke siapa pun.

### F4. Pastikan server bisa `git pull` sendiri

Workflow menjalankan `git pull` di server, jadi server harus bisa mengambil kode dari GitHub tanpa password. Jika `git pull` di server selama ini sudah jalan tanpa ditanya apa pun, lewati langkah ini. Jika tidak, karena repo ini publik, ganti remote ke HTTPS:

```bash
cd ~/domains/steventandrean.id/public_html/portfolio
git remote -v
# jika masih git@github.com:..., ganti:
git remote set-url origin https://github.com/steveandrew92/steventandrean.id.git
```

### F5. Uji

Buka **Actions → Deploy to Hostinger → Run workflow**. Jika hijau, buka https://steventandrean.id.

Catatan:

- Jika `portfolio.json` atau file lain pernah diubah langsung di server, deploy berhenti dan menampilkan file mana. Salin perubahannya ke repo dulu, lalu di server jalankan `git checkout -- <file>`.
- `.env` (termasuk kunci Duitku) tetap diisi manual di server; workflow tidak menyentuhnya.

---

## Troubleshooting

| Gejala | Solusi |
|--------|--------|
| **405** di `/` | `php artisan route:clear` — jangan `route:cache` |
| Halaman putih / 500 | `storage/logs/laravel.log` |
| CSS/JS tidak load | `.env`: `APP_URL` + `ASSET_URL`; pastikan `public/build` terbaru; `config:cache` |
| Root domain tidak ke portfolio | Cek `public_html/.htaccess` → salin ulang dari `deployment/hostinger-public_html-root.htaccess` |
| `/blizanac` rusak setelah ubah root htaccess | Pastikan rule `blizanac` di atas rule portfolio di file root |
| Perubahan JSON tidak tampil | `php artisan cache:clear` |

---

## Opsi alternatif (tanpa root htaccess)

Jika tidak ingin menyentuh `public_html/.htaccess`:

1. Di hPanel, set **Document Root** domain ke `public_html/portfolio/public`  
2. `APP_URL=https://steventandrean.id`  
3. URL publik tetap root, tanpa rewrite di `public_html`

Blizanac tetap di subfolder dengan `.htaccess` sendiri di `public_html/blizanac/`.

---

*Terakhir diperbarui: proyek Portfolios — Laravel + portfolio.json + GSAP.*
