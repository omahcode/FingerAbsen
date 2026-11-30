# Hadirin Sekalian - Aplikasi Mobile Orang Tua (Flutter)

Aplikasi mobile berbasis Flutter khusus untuk wali murid / orang tua siswa guna memantau presensi, durasi belajar di sekolah, riwayat kalender bulanan, serta mengajukan permohonan izin/sakit secara real-time.

---

## 🌟 Fitur Utama

1. **Autentikasi NIS Siswa:**
   - Validasi NIS secara instan (real-time preview nama siswa, kelas, jurusan).
   - Pengaturan Server IP / Base URL langsung dari aplikasi (mendukung emulator, LAN WiFi, atau server online).
2. **Dashboard Real-Time Kehadiran Siswa:**
   - Status presensi kedatangan (Hadir Tepat Waktu, Terlambat dengan rincian menit, Izin/Sakit, atau Belum Hadir).
   - Status jam kepulangan & total durasi belajar di sekolah.
   - Badge keaktifan / streak kehadiran berturut-turut.
   - Shortcut tombol Telepon Wali Kelas & Ajukan Izin.
3. **Kalender Presensi Bulanan:**
   - Navigasi antar bulan & tahun.
   - Ringkasan statistik kehadiran bulanan (Tepat waktu, Terlambat, Izin, Alpha).
   - Rincian presensi harian lengkap dengan jam tap masuk dan jam tap pulang.
4. **Pengajuan Izin / Sakit:**
   - Pemilihan rentang tanggal (mulai & selesai).
   - Pilihan jenis izin (Sakit, Keperluan Keluarga, Dispensasi, Lainnya).
   - Kolom catatan keterangan yang langsung tersimpan ke backend.

---

## 🚀 Panduan Menjalankan Aplikasi Flutter

### 1. Masuk ke direktori aplikasi
```bash
cd mobile_parent_app
```

### 2. Unduh dependensi Flutter
```bash
flutter pub get
```

### 3. Konfigurasi Alamat Backend Laravel
Secara default, URL backend diatur ke:
- **Android Emulator**: `http://10.0.2.2:8000/api/parent`
- **Device Fisik (WiFi yang sama dengan PC)**: `http://<IP-LOKAL-KOMPUTER>:8000/api/parent` (contoh: `http://192.168.1.10:8000/api/parent`)

> **Catatan:** Anda dapat mengubah IP Server kapan saja langsung dari layar Login Flutter dengan menekan icon **Gear / Pengaturan Server** di pojok kanan atas!

Pastikan server Laravel berjalan dengan IP host agar bisa diakses dari HP:
```bash
# Di terminal Laravel (root Hadirin-Sekalian):
php artisan serve --host=0.0.0.0 --port=8000
```

### 4. Jalankan Aplikasi
```bash
# Jalankan di emulator / HP fisik terhubung
flutter run
```

---

## 📁 Struktur Kode Flutter (`mobile_parent_app`)

```text
mobile_parent_app/
├── pubspec.yaml                  # Konfigurasi dependensi (http, intl, shared_preferences)
└── lib/
    ├── main.dart                 # Entry point & Splash / Auto-login
    ├── config/
    │   └── constants.dart        # Warna tema, endpoint API default
    ├── models/
    │   ├── student_model.dart    # Model siswa & profil
    │   └── attendance_model.dart # Model presensi hari ini, bulanan, & statistik
    ├── services/
    │   └── api_service.dart      # HTTP Client & SharedPreferences token/session
    └── screens/
        ├── login_screen.dart     # Layar login NIS + live preview + server config
        ├── dashboard_screen.dart # Dashboard real-time status masuk & pulang
        ├── calendar_screen.dart  # Kalender kehadiran & filter bulanan
        └── permission_screen.dart# Form pengajuan izin / sakit
```

---

## 🔗 Endpoint REST API Backend Laravel

Endpoint berikut telah terintegrasi di `routes/api.php` dan `app/Http/Controllers/Api/ParentApiController.php`:

| Method | Endpoint | Keterangan |
| :--- | :--- | :--- |
| `GET` | `/api/parent/check-nis?nis={nis}` | Cek NIS dan ambil preview siswa |
| `POST` | `/api/parent/login` | Login wali murid menggunakan NIS |
| `GET` | `/api/parent/dashboard` | Dashboard real-time status masuk/pulang hari ini |
| `GET` | `/api/parent/monthly?month={m}&year={y}` | Kalender presensi & statistik bulanan |
| `POST` | `/api/parent/permission` | Mengirim pengajuan permohonan izin/sakit |
| `GET` | `/api/parent/profile` | Profil siswa & informasi wali kelas |
