# Sakuin — Minimalist Financial Ledger for Students

Sakuin adalah aplikasi pencatatan keuangan berbasis **Laravel**, **Livewire**, **Tailwind CSS**, dan **SQLite** yang dirancang untuk alur keuangan mahasiswa: memisahkan saldo fisik, kantong terkunci (seperti kas organisasi), piutang talangan, pencairan honor bertahap, hingga pelaporan LPJ.

## Fitur Utama

* **Dual-Ledger & Envelopes:** membedakan dompet fisik (`Wallet`) dengan kantong virtual (`Envelope`), termasuk mekanisme kunci (`is_locked`) agar kas organisasi tidak tercampur ke `Saldo Aman Dipakai`.
* **Command Bar Parser:** input cepat dengan *preview* otomatis sebelum disimpan (contoh: `geprek 18k gopay`, `cetak banner 120k bca #himpunan`, `kopi 95k qris /4`).
* **Irregular Income Smoother:** *scheduled command* `sakuin:release-smoother` (mendukung `--dry-run`) untuk mencairkan honor atau proyek secara bertahap.
* **Smart Split-Bill Engine:** kalkulator pembagian proporsional (pajak, servis, ongkir, diskon), *debt simplification* grup, sinkronisasi piutang talangan, dan halaman publik **Magic Link** (`/s/{token}`) untuk konfirmasi bayar.
* **Analytics & LPJ PDF:** grafik pengeluaran pribadi murni dengan **Chart.js** (menyaring talangan & kas organisasi), ekspor PDF LPJ organisasi via **Dompdf**, serta tombol **Demo Account**.

## Tech Stack

* **Backend:** Laravel, Livewire, Dompdf
* **Frontend:** Tailwind CSS, Vite, Chart.js
* **Database:** SQLite

## Setup Lokal

```powershell
composer install
npm install
npm run build
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve