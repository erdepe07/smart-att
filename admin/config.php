<?php
// Konfigurasi panel admin web (TIDAK mengubah config/database.php)

const ADMIN_SESSION_NAME = 'absen_admin';
const ADMIN_APP_NAME     = 'Smart Att';

// Hanya karyawan aktif dengan department berikut yang boleh masuk panel web.
// Ubah sesuai kebutuhan (tabel employees belum punya kolom role).
const ADMIN_ALLOWED_DEPARTMENTS = ['IT'];

// Batas percobaan login gagal sebelum dikunci sementara
const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_LOCK_SECONDS = 300;

// Alamat foto (profil, absensi). Dibiarkan kosong = OTOMATIS: foto dicari di folder
// uploads/ yang sejajar dengan folder admin/, di host yang sama dengan panel.
//   Lokal : https://embagroup-it.com/att/admin/...  -> foto di /att/uploads/...
//   Eraya : https://smartatt.erayadigital.co.id/admin/... -> foto di /uploads/...
// Isi hanya bila foto disimpan di host lain, mis. 'https://domain-lain.com/'.
const FOTO_BASE_URL = '';
// Dipakai hanya bila FOTO_BASE_URL diisi: awalan folder di URL foto ('' atau 'att/').
const FOTO_PATH_PREFIX = '';

// File APK aplikasi mobile. Upload APK ke folder admin/downloads/ dengan nama ini
// (ganti jika nama file Anda berbeda). Tombol unduh di halaman login memakainya.
const APK_PATH      = __DIR__ . '/downloads/smart-att.apk';
const APK_FILE_NAME = 'SmartAtt.apk';   // nama file saat diunduh
const APK_VERSION   = '';               // opsional, mis. '1.0.0'

// Tampilkan detail error teknis (nama tabel/kolom, pesan MySQL) di layar.
// Biarkan false di production; detail tetap dicatat di error log server.
const ADMIN_DEBUG = false;

// Batas percobaan login gagal per alamat IP (semua akun) dalam LOGIN_LOCK_SECONDS
const LOGIN_MAX_PER_IP = 20;