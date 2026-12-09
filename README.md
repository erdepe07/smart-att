# Smart Att

Aplikasi absensi (Smart Attendance): API untuk aplikasi mobile dan panel admin web.

## Struktur

```
att/
├── admin/    panel admin web (login, dashboard, absensi, karyawan, lokasi, cuti, slip gaji)
├── api/      API untuk aplikasi mobile (login.php, dst.)
├── config/   koneksi database (database.php tidak di-commit)
└── uploads/  foto profil & absensi (tidak di-commit)
```

## Pemasangan

1. Salin `config/database.example.php` menjadi `config/database.php`, isi kredensial database.
2. Letakkan folder ini sebagai `att/` di web root (nginx + PHP 7.4+, ekstensi `mysqli`).
3. Panel admin: buka `/att/admin/login`. Hanya karyawan aktif dengan department yang terdaftar di
   `admin/config.php` (`ADMIN_ALLOWED_DEPARTMENTS`, bawaan `IT`) yang boleh masuk.
4. Tombol unduh APK di halaman login: letakkan APK di `admin/downloads/smart-att.apk`.

## Catatan keamanan

- Jangan pernah meng-commit `config/database.php` atau password database.
- Jika kredensial pernah terlanjur masuk ke repo atau dibagikan, ganti password database.
