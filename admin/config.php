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

// Sama dengan yang dipakai API mobile untuk URL foto profil
const FOTO_BASE_URL = 'https://embagroup-it.com/';

// File APK aplikasi mobile. Upload APK ke folder admin/downloads/ dengan nama ini
// (ganti jika nama file Anda berbeda). Tombol unduh di halaman login memakainya.
const APK_PATH      = __DIR__ . '/downloads/smart-att.apk';
const APK_FILE_NAME = 'SmartAtt.apk';   // nama file saat diunduh
const APK_VERSION   = '';               // opsional, mis. '1.0.0'
