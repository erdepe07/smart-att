<?php
// Info APK dibaca langsung dari file di server (admin/downloads/smart-att.apk).
require_once __DIR__ . '/admin/config.php';
$apkOk   = is_file(APK_PATH);
$apkSize = $apkOk ? number_format(filesize(APK_PATH) / 1048576, 1, ',', '.') . ' MB' : '';
$apkVer  = ($apkOk && APK_VERSION !== '') ? 'v' . APK_VERSION : '';
$bln = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
$apkDate = $apkOk ? date('j', filemtime(APK_PATH)) . ' ' . $bln[(int)date('n', filemtime(APK_PATH)) - 1] . ' ' . date('Y', filemtime(APK_PATH)) : '';
$apkShort = $apkOk ? implode(' · ', array_filter([$apkSize, $apkVer])) : 'File belum diunggah';
$apkFull  = $apkOk ? implode(' · ', array_filter([$apkSize, $apkVer, 'diperbarui ' . $apkDate])) : 'File belum diunggah';
$apkTitle = $apkOk ? 'Unduh APK Android' : 'APK belum tersedia';
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartAtt — Absensi Beres dalam hitungan Detik, Payroll Tinggal Klik</title>
    <meta name="description" content="Sistem presensi karyawan modern berbasis GPS Geolocation, Face Recognition, dan Liveness Detection yang langsung terhubung ke panel admin HR.">

    <!-- Google Fonts: Plus Jakarta Sans & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', '-apple-system', 'BlinkMacSystemFont', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    },
                    colors: {
                        canvas: '#FAFBFF',
                        ink: {
                            950: '#0B1120',
                            800: '#1E293B',
                            600: '#475569',
                            400: '#94A3B8',
                            200: '#E2E8F0',
                        },
                        cobalt: '#2563EB',
                        emerald: '#10B981',
                        cyan: '#06B6D4',
                        indigo: '#6366F1',
                        coral: '#F97316',
                    },
                    boxShadow: {
                        'float': '0 22px 50px -12px rgba(15, 23, 42, 0.14), 0 0 1px 1px rgba(15, 23, 42, 0.04)',
                        'device': '0 32px 64px -16px rgba(11, 17, 32, 0.28), 0 0 0 1px rgba(255, 255, 255, 0.15)',
                        'glow-blue': '0 16px 36px -8px rgba(37, 99, 235, 0.35)',
                        'glow-emerald': '0 16px 36px -8px rgba(16, 185, 129, 0.35)',
                    }
                }
            }
        }
    </script>

    <style>
        :root {
            --spring: cubic-bezier(0.22, 1, 0.36, 1);
            --bounce: cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        body {
            background-color: #FAFBFF;
            color: #0B1120;
            font-feature-settings: "cv02", "cv03", "cv04", "cv11";
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        .tabular {
            font-variant-numeric: tabular-nums;
        }

        /* Rich, smooth, organic full-color mesh backdrops */
        .hero-mesh {
            background-color: #FAFBFF;
            background-image:
                radial-gradient(at 8% 12%, rgba(37, 99, 235, 0.13) 0px, transparent 52%),
                radial-gradient(at 92% 10%, rgba(6, 182, 212, 0.16) 0px, transparent 50%),
                radial-gradient(at 78% 78%, rgba(16, 185, 129, 0.14) 0px, transparent 52%),
                radial-gradient(at 18% 85%, rgba(99, 102, 241, 0.11) 0px, transparent 50%);
        }

        .vibrant-band-mesh {
            background: linear-gradient(135deg, #EFF6FF 0%, #ECFEFF 45%, #ECFDF5 100%);
        }

        .coral-indigo-mesh {
            background-image:
                radial-gradient(at 15% 20%, rgba(249, 115, 22, 0.10) 0px, transparent 50%),
                radial-gradient(at 85% 25%, rgba(99, 102, 241, 0.12) 0px, transparent 55%),
                radial-gradient(at 50% 90%, rgba(16, 185, 129, 0.10) 0px, transparent 55%);
        }

        /* Spring Physics Transitions */
        .spring-card {
            transition: transform 0.45s var(--spring), box-shadow 0.45s var(--spring), border-color 0.3s ease;
        }
        .spring-card:hover {
            transform: translateY(-4px);
        }

        .spring-btn {
            transition: transform 0.35s var(--bounce), background-color 0.25s ease, box-shadow 0.35s var(--spring);
        }
        .spring-btn:hover {
            transform: translateY(-2px);
        }
        .spring-btn:active {
            transform: scale(0.97);
        }

        /* Smooth Scroll Reveal */
        .reveal-up {
            opacity: 0;
            transform: translateY(24px);
            transition: opacity 0.7s var(--spring), transform 0.7s var(--spring);
        }
        .reveal-up.is-visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* Biometric Liveness Laser & Radar Pulse */
        @keyframes scanBeam {
            0%, 100% { top: 8%; opacity: 0.9; }
            50% { top: 86%; opacity: 1; }
        }
        .biometric-beam {
            animation: scanBeam 2s ease-in-out infinite;
        }

        @keyframes radarPing {
            0% { transform: scale(0.85); opacity: 0.75; }
            100% { transform: scale(1.65); opacity: 0; }
        }
        .radar-ring {
            animation: radarPing 2.4s cubic-bezier(0, 0, 0.2, 1) infinite;
        }

        /* Custom Range Slider */
        input[type="range"] {
            -webkit-appearance: none;
            appearance: none;
            background: transparent;
            cursor: pointer;
        }
        input[type="range"]::-webkit-slider-runnable-track {
            height: 10px;
            border-radius: 999px;
            background: linear-gradient(90deg, #2563EB 0%, #06B6D4 50%, #10B981 100%);
        }
        input[type="range"]::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #FFFFFF;
            border: 4px solid #2563EB;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.35);
            margin-top: -7px;
            transition: transform 0.2s var(--bounce);
        }
        input[type="range"]::-webkit-slider-thumb:hover {
            transform: scale(1.15);
        }

        /* Hide scrollbars on pill strips */
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="selection:bg-blue-600 selection:text-white">

    <!-- Floating Live Feedback Toast Dock -->
    <div id="toast-dock" class="fixed bottom-6 right-6 z-50 flex flex-col gap-2.5 pointer-events-none"></div>

    <!-- =====================================================================
         1. FLOATING GLASS NAVIGATION BAR
    ====================================================================== -->
    <header class="sticky top-0 z-40 px-4 sm:px-6 pt-3">
        <div class="max-w-7xl mx-auto bg-white/85 backdrop-blur-xl border border-slate-200/80 rounded-2xl shadow-sm px-4 sm:px-6 h-16 flex items-center justify-between">
            <!-- Authentic SmartAtt Logo -->
            <a href="#" class="flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-[#0B172A] flex items-center justify-center shadow-md shadow-blue-950/15 group-hover:scale-105 transition-transform">
                    <svg class="w-6 h-6" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="smartPinGrad" x1="6" y1="4" x2="30" y2="32" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#38BDF8"/>
                                <stop offset="50%" stop-color="#2563EB"/>
                                <stop offset="100%" stop-color="#10B981"/>
                            </linearGradient>
                        </defs>
                        <circle cx="18" cy="15.5" r="10.5" stroke="url(#smartPinGrad)" stroke-width="2" stroke-opacity="0.45"/>
                        <path d="M18 4C11.9249 4 7 8.92487 7 15C7 22.25 18 32 18 32C18 32 29 22.25 29 15C29 8.92487 24.0751 4 18 4Z" stroke="url(#smartPinGrad)" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M13.5 15.2L16.7 18.4L23 12.1" stroke="#34D399" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <div class="flex items-center gap-2">
                    <span class="font-extrabold text-xl tracking-tight text-ink-950">Smart <span class="text-emerald">Att</span></span>
                </div>
            </a>

            <!-- Center Smooth Nav -->
            <nav class="hidden md:flex items-center gap-8 text-sm font-semibold text-ink-600">
                <a href="#lab-interaktif" class="hover:text-cobalt transition-colors">Uji Fitur Live</a>
                <a href="#eksplorasi-layar" class="hover:text-cobalt transition-colors">Tampilan Aplikasi</a>
                <a href="#kalkulator-hr" class="hover:text-cobalt transition-colors">Kalkulator Efisiensi</a>
                <a href="#tanya-jawab" class="hover:text-cobalt transition-colors">FAQ</a>
            </nav>

            <!-- Right Actions -->
            <div class="flex items-center gap-2.5">
                <a href="admin/login" class="px-4 py-2 rounded-xl text-sm font-bold text-ink-800 hover:bg-slate-100 transition-colors cursor-pointer">
                    Masuk Panel Admin
                </a>
                <button onclick="openTrialModal()" class="spring-btn px-4 sm:px-5 py-2.5 rounded-xl bg-gradient-to-r from-cobalt to-cyan text-white text-sm font-bold shadow-glow-blue cursor-pointer">
                    Coba Gratis
                </button>
                <button id="mobile-menu-btn" class="md:hidden p-2 rounded-xl border border-slate-200 text-ink-800" aria-label="Buka Menu">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
            </div>
        </div>

        <!-- Mobile Dropdown -->
        <div id="mobile-menu-panel" class="hidden md:hidden max-w-7xl mx-auto mt-2 bg-white/95 backdrop-blur-xl border border-slate-200 rounded-2xl p-4 shadow-float space-y-2 text-sm font-bold text-ink-800">
            <a href="#lab-interaktif" class="block px-3 py-2 rounded-xl hover:bg-blue-50 mobile-link">Uji Fitur Live</a>
            <a href="#eksplorasi-layar" class="block px-3 py-2 rounded-xl hover:bg-blue-50 mobile-link">Tampilan Aplikasi</a>
            <a href="#kalkulator-hr" class="block px-3 py-2 rounded-xl hover:bg-blue-50 mobile-link">Kalkulator Efisiensi</a>
            <a href="#tanya-jawab" class="block px-3 py-2 rounded-xl hover:bg-blue-50 mobile-link">FAQ</a>
        </div>
    </header>

    <!-- =====================================================================
         2. ASYMMETRIC EDITORIAL HERO + MULTI-LAYER INTERACTIVE STAGE
    ====================================================================== -->
    <section class="hero-mesh relative pt-10 pb-20 lg:pt-16 lg:pb-28 overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-8 items-center">

                <!-- Left Editorial Column (6 cols) -->
                <div class="lg:col-span-6 space-y-7">
                    <!-- Tactile Status Pill -->
                    <div class="inline-flex items-center gap-2.5 px-3.5 py-1.5 rounded-full bg-white border border-blue-200/80 shadow-sm">
                        <span class="flex h-2.5 w-2.5 relative">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald"></span>
                        </span>
                        <span class="text-xs font-bold text-ink-800">GPS Geolocation &middot; Face Recognition &middot; Liveness</span>
                    </div>

                    <!-- Oversized Human B2B Headline -->
                    <h1 class="font-extrabold text-4xl sm:text-5xl lg:text-[58px] text-ink-950 tracking-[-0.035em] leading-[1.06]">
                        Absensi beres dalam <span class="bg-gradient-to-r from-cobalt via-cyan to-emerald bg-clip-text text-transparent">hitungan detik.</span> Payroll tinggal klik.
                    </h1>

                    <p class="text-base sm:text-lg text-ink-600 leading-relaxed max-w-xl">
                        Lupakan antrean mesin <em>fingerprint</em> pagi hari, foto titip absen, dan drama rekap Excel tiap akhir bulan. Karyawan cukup buka SmartAtt dari HP—lokasi terkunci akurat, wajah terverifikasi asli, dan laporan langsung rapi di panel HR.
                    </p>

                    <!-- Primary Action Row -->
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3.5 pt-1">
                        <a href="#lab-interaktif" class="spring-btn px-7 py-4 rounded-2xl bg-gradient-to-r from-cobalt to-indigo text-white font-bold text-sm sm:text-base shadow-glow-blue flex items-center justify-center gap-2.5">
                            <span>Coba Simulasi Live</span>
                            <i data-lucide="arrow-down-right" class="w-4 h-4"></i>
                        </a>

                        <a href="admin/login" class="spring-btn px-6 py-4 rounded-2xl bg-white hover:bg-slate-50 border border-slate-200/90 text-ink-950 font-bold text-sm sm:text-base shadow-sm flex items-center justify-center gap-2 cursor-pointer">
                            <i data-lucide="layout-dashboard" class="w-4 h-4 text-cobalt"></i>
                            <span>Masuk Panel Admin</span>
                        </a>
                    </div>

                    <!-- Google Play & Direct Android APK Pill -->
                    <div class="pt-2 flex flex-wrap items-center gap-3">
                        <a href="https://play.google.com" target="_blank" rel="noopener noreferrer" class="spring-btn inline-flex items-center gap-3 px-4 py-2.5 rounded-2xl bg-ink-950 text-white shadow-md">
                            <svg class="w-6 h-6 shrink-0" viewBox="0 0 24 24" fill="none">
                                <path d="M3.609 1.814L13.792 12 3.61 22.186a1.97 1.97 0 0 1-.465-1.28V3.094c0-.496.178-.946.464-1.28z" fill="#00E676"/>
                                <path d="M17.203 8.589L13.792 12l3.411 3.411 3.844-2.184c.723-.41.723-1.444 0-1.854l-3.844-2.784z" fill="#FFEA00"/>
                                <path d="M3.609 22.186L13.792 12l3.411 3.411-11.88 6.75c-.622.353-1.326.35-1.714.025z" fill="#FF3D00"/>
                                <path d="M3.609 1.814c.388-.325 1.092-.328 1.714.025l11.88 6.75L13.792 12 3.609 1.814z" fill="#00B0FF"/>
                            </svg>
                            <div class="text-left">
                                <div class="text-[9px] font-mono uppercase tracking-wider text-slate-300 leading-none">GET IT ON</div>
                                <div class="text-sm font-bold leading-tight">Google Play</div>
                            </div>
                        </a>

                        <?php if ($apkOk): ?><a href="admin/download-apk" class="spring-btn inline-flex items-center gap-2.5 px-4 py-2.5 rounded-2xl bg-blue-50/90 hover:bg-blue-100/80 border border-blue-200/80 text-ink-950 text-left cursor-pointer"><?php else: ?><div aria-disabled="true" class="spring-btn inline-flex items-center gap-2.5 px-4 py-2.5 rounded-2xl bg-blue-50/90 hover:bg-blue-100/80 border border-blue-200/80 text-ink-950 text-left cursor-pointer opacity-60 cursor-not-allowed pointer-events-none"><?php endif; ?>
                            <div class="w-8 h-8 rounded-xl bg-cobalt text-white flex items-center justify-center shrink-0">
                                <i data-lucide="download" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <div class="text-xs font-extrabold text-ink-950 leading-tight"><?= h($apkTitle) ?></div>
                                <div class="font-mono text-[10px] text-ink-600"><?= h($apkShort) ?></div>
                            </div>
                        <?= $apkOk ? '</a>' : '</div>' ?>
                    </div>
                </div>

                <!-- Right Overlapping Multi-Layer Product Stage (6 cols) -->
                <div class="lg:col-span-6 relative flex items-center justify-center min-h-[560px]">
                    
                    <!-- Ambient Colorful Halo Behind Devices -->
                    <div class="absolute w-80 h-80 sm:w-96 sm:h-96 rounded-full bg-gradient-to-tr from-cobalt/25 via-cyan/25 to-emerald/25 blur-3xl pointer-events-none"></div>

                    <!-- LAYER 1 (Back-Right): Web Admin Live Panel Card (Matches user's web screenshot) -->
                    <div class="hidden sm:block absolute -right-2 top-4 w-[285px] bg-white/95 backdrop-blur-md border border-slate-200/90 rounded-3xl p-5 shadow-float z-10 spring-card">
                        <div class="flex items-center justify-between mb-3">
                            <span class="font-mono text-[10px] font-bold tracking-widest text-cobalt uppercase">PANEL ADMIN LIVE</span>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald font-bold text-[10px]">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald animate-pulse"></span> Terhubung
                            </span>
                        </div>

                        <!-- Analog + Digital Clock Sync Card -->
                        <div class="bg-gradient-to-b from-blue-50/80 to-slate-50 border border-blue-100 rounded-2xl p-4 text-center">
                            <div class="text-[10px] font-bold tracking-widest text-cobalt mb-2">PRESENSI</div>
                            <div class="w-16 h-16 mx-auto rounded-full bg-white border-2 border-blue-200 flex items-center justify-center shadow-xs mb-2">
                                <svg viewBox="0 0 80 80" class="w-14 h-14">
                                    <circle cx="40" cy="40" r="33" fill="none" stroke="#DBEAFE" stroke-width="2"/>
                                    <line x1="40" y1="40" x2="29" y2="25" stroke="#0B1120" stroke-width="2.6" stroke-linecap="round"/>
                                    <line x1="40" y1="40" x2="40" y2="16" stroke="#2563EB" stroke-width="2.2" stroke-linecap="round"/>
                                    <circle cx="40" cy="40" r="3.2" fill="#2563EB"/>
                                </svg>
                            </div>
                            <div id="admin-card-clock" class="font-mono font-extrabold text-lg text-ink-950 tabular">11:31:54 <span class="text-xs font-bold text-cobalt">WIB</span></div>
                            <div class="text-[11px] text-ink-600">Senin, 14 Desember 2026</div>
                            <div class="mt-2.5 inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100/80 text-emerald text-[11px] font-bold">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald"></span>
                                <span id="admin-live-badge">Mr. Smart Att &middot; Hadir</span>
                            </div>
                        </div>

                        <!-- Mini Feed -->
                        <div class="mt-3.5 pt-3 border-t border-slate-100 space-y-2">
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="font-semibold text-ink-600">Karyawan terpantau</span>
                                <span class="font-mono font-bold text-ink-950">142 / 145</span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full w-[96%] rounded-full bg-gradient-to-r from-cobalt to-emerald"></div>
                            </div>
                        </div>
                    </div>

                    <!-- LAYER 2 (Floating Top-Left Badge): GPS Verified Pill -->
                    <div class="hidden sm:flex items-center gap-3 absolute -left-3 top-14 bg-white/95 backdrop-blur-md border border-slate-200/90 rounded-2xl px-4 py-3 shadow-float z-30 spring-card">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-cobalt to-cyan text-white flex items-center justify-center shrink-0">
                            <i data-lucide="map-pin" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <div class="text-xs font-extrabold text-ink-950">Lokasi absen</div>
                            <div class="text-[11px] font-bold text-emerald flex items-center gap-1">
                                <i data-lucide="check-circle-2" class="w-3 h-3"></i> Terverifikasi (12m)
                            </div>
                        </div>
                    </div>

                    <!-- LAYER 3 (Centerpiece): Interactive SmartAtt Smartphone -->
                    <div class="relative z-20 w-[310px] sm:w-[325px] rounded-[40px] bg-ink-950 p-2.5 shadow-device sm:-translate-x-10">
                        <div class="bg-[#F4F7FC] rounded-[32px] overflow-hidden text-ink-950">
                            
                            <!-- Dynamic Island / Status Bar -->
                            <div class="bg-white px-5 pt-3 pb-1 flex items-center justify-between text-[11px] font-bold text-ink-800">
                                <span class="font-mono tabular">11:31</span>
                                <div class="w-20 h-4 bg-ink-950 rounded-full"></div>
                                <div class="flex items-center gap-1 text-ink-800">
                                    <i data-lucide="wifi" class="w-3 h-3"></i>
                                    <span class="font-mono text-[10px]">5G</span>
                                </div>
                            </div>

                            <!-- User Greeting Header: Mr. Smart Att | SMR-0001 -->
                            <div class="bg-white px-4 py-3 border-b border-slate-200/70 flex items-center justify-between">
                                <div class="flex items-center gap-2.5">
                                    <!-- Stylized Character Avatar -->
                                    <div class="w-11 h-11 rounded-full bg-gradient-to-tr from-cobalt to-emerald p-0.5 shrink-0">
                                        <div class="w-full h-full rounded-full bg-blue-50 overflow-hidden">
                                            <svg viewBox="0 0 80 80" class="w-full h-full">
                                                <rect width="80" height="80" fill="#DBEAFE"/>
                                                <path d="M16 80C16 64 26 57 40 57C54 57 64 64 64 80H16Z" fill="#0F172A"/>
                                                <path d="M33 57L40 72L47 57H33Z" fill="#FFFFFF"/>
                                                <path d="M38.5 60L40 71L41.5 60H38.5Z" fill="#2563EB"/>
                                                <rect x="35" y="46" width="10" height="13" rx="4" fill="#FDBA74"/>
                                                <ellipse cx="40" cy="34" rx="14" ry="16" fill="#FED7AA"/>
                                                <path d="M26 31C26 20 33 15 41 15C49 15 54 21 54 31C52 25 46 23 40 23C33 23 28 26 26 31Z" fill="#1E293B"/>
                                                <rect x="29" y="30" width="9" height="6" rx="1.5" stroke="#0F172A" stroke-width="1.6" fill="rgba(255,255,255,0.5)"/>
                                                <rect x="42" y="30" width="9" height="6" rx="1.5" stroke="#0F172A" stroke-width="1.6" fill="rgba(255,255,255,0.5)"/>
                                                <line x1="38" y1="33" x2="42" y2="33" stroke="#0F172A" stroke-width="1.6"/>
                                                <path d="M36 42C38 44 42 44 44 42" stroke="#9A3412" stroke-width="1.6" stroke-linecap="round"/>
                                            </svg>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="text-[13px] font-extrabold text-ink-950 leading-tight">Halo, Mr. Smart Att</div>
                                        <div class="font-mono text-[10px] font-semibold text-ink-600 mt-0.5">SMR-0001 &middot; smart@att.com</div>
                                    </div>
                                </div>
                                <div class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-ink-800 relative">
                                    <i data-lucide="bell" class="w-4 h-4"></i>
                                    <span class="w-2 h-2 rounded-full bg-coral absolute top-1.5 right-1.5"></span>
                                </div>
                            </div>

                            <!-- Core Blue Gradient Attendance Card -->
                            <div class="p-3.5 space-y-3">
                                <div class="bg-gradient-to-br from-[#0B172A] via-[#1D4ED8] to-[#0891B2] rounded-2xl p-4 text-white relative overflow-hidden shadow-lg shadow-blue-900/20">
                                    <div class="flex items-center justify-between text-[10px] mb-2">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-white/15 backdrop-blur-xs font-semibold">
                                            <i data-lucide="map-pin" class="w-3 h-3 text-emerald-300"></i>
                                            Radius & Wajah
                                        </span>
                                        <span id="phone-status-chip" class="px-2.5 py-0.5 rounded-full bg-emerald-400/25 border border-emerald-300/40 text-emerald-200 font-bold">
                                            Siap Presensi
                                        </span>
                                    </div>

                                    <div class="text-center my-1.5">
                                        <div id="phone-live-clock" class="font-mono font-extrabold text-[27px] tracking-tight tabular">11:31:54</div>
                                        <div class="text-[11px] text-blue-100">Senin, 14 Desember 2026</div>
                                    </div>

                                    <div class="grid grid-cols-2 bg-white/12 rounded-xl p-2.5 my-2.5 text-center border border-white/15">
                                        <div class="border-r border-white/15">
                                            <div class="text-[10px] text-blue-100 flex items-center justify-center gap-1">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-300"></span> Jam Masuk
                                            </div>
                                            <div id="phone-in-time" class="font-mono font-bold text-xs mt-0.5 tabular">-- : --</div>
                                        </div>
                                        <div>
                                            <div class="text-[10px] text-blue-100 flex items-center justify-center gap-1">
                                                <span class="w-1.5 h-1.5 rounded-full bg-cyan-300"></span> Jam Pulang
                                            </div>
                                            <div id="phone-out-time" class="font-mono font-bold text-xs mt-0.5 tabular">-- : --</div>
                                        </div>
                                    </div>

                                    <!-- Interactive Check-In & Check-Out Buttons -->
                                    <div class="grid grid-cols-2 gap-2">
                                        <button onclick="runBiometricScan('in')" class="py-2.5 px-3 rounded-xl bg-emerald hover:bg-emerald-500 active:scale-95 text-white font-extrabold text-xs flex items-center justify-center gap-1.5 shadow-md shadow-emerald-950/20 transition-all cursor-pointer">
                                            <i data-lucide="log-in" class="w-3.5 h-3.5"></i>
                                            <span>Absen Masuk</span>
                                        </button>
                                        <button onclick="runBiometricScan('out')" class="py-2.5 px-3 rounded-xl bg-white/18 hover:bg-white/28 active:scale-95 border border-white/30 text-white font-bold text-xs flex items-center justify-center gap-1.5 transition-all cursor-pointer">
                                            <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                                            <span>Absen Pulang</span>
                                        </button>
                                    </div>

                                    <!-- Interactive Biometric Liveness + GPS Scan Overlay -->
                                    <div id="phone-scan-modal" class="hidden absolute inset-0 bg-[#0B172A]/95 backdrop-blur-sm flex flex-col items-center justify-center p-4 text-center z-20">
                                        <div class="relative w-20 h-20 rounded-2xl border-2 border-cyan-400 flex items-center justify-center mb-2.5 overflow-hidden bg-blue-950/60">
                                            <i data-lucide="scan-face" class="w-10 h-10 text-emerald-300"></i>
                                            <div class="biometric-beam absolute inset-x-0 h-0.5 bg-gradient-to-r from-transparent via-emerald-400 to-transparent shadow-[0_0_8px_#34D399]"></div>
                                        </div>
                                        <div id="phone-scan-label" class="text-xs font-extrabold text-white">Deteksi Liveness Wajah...</div>
                                        <div id="phone-scan-sub" class="font-mono text-[10px] text-cyan-300 mt-1">Mengunci titik GPS &middot; SMR-0001</div>
                                    </div>
                                </div>

                                <!-- Colorful Layanan Karyawan Quick Grid -->
                                <div class="bg-white rounded-2xl p-3 border border-slate-200/70">
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-[11px] font-extrabold text-ink-950">Layanan Karyawan</span>
                                        <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded bg-blue-50 text-cobalt">IT</span>
                                    </div>
                                    <div class="grid grid-cols-4 gap-1.5 text-center">
                                        <button onclick="pushToast('Slip Gaji Digital', 'Slip gaji periode Desember siap diunduh dalam format PDF.')" class="p-1.5 rounded-xl bg-blue-50/70 hover:bg-blue-100/70 transition-colors cursor-pointer">
                                            <div class="w-6 h-6 mx-auto rounded-lg bg-cobalt text-white flex items-center justify-center mb-1">
                                                <i data-lucide="receipt" class="w-3.5 h-3.5"></i>
                                            </div>
                                            <span class="text-[9px] font-bold text-ink-800 block">Slip Gaji</span>
                                        </button>
                                        <button onclick="pushToast('Pengajuan Izin / Cuti', 'Sisa cuti tahunan Mr. Smart Att: 10 hari kerja.')" class="p-1.5 rounded-xl bg-amber-50/80 hover:bg-amber-100/70 transition-colors cursor-pointer">
                                            <div class="w-6 h-6 mx-auto rounded-lg bg-coral text-white flex items-center justify-center mb-1">
                                                <i data-lucide="calendar-check" class="w-3.5 h-3.5"></i>
                                            </div>
                                            <span class="text-[9px] font-bold text-ink-800 block">Izin/Cuti</span>
                                        </button>
                                        <button onclick="pushToast('Form Lembur', 'Catat jam lembur lengkap dengan titik GPS lokasi.')" class="p-1.5 rounded-xl bg-indigo-50/80 hover:bg-indigo-100/70 transition-colors cursor-pointer">
                                            <div class="w-6 h-6 mx-auto rounded-lg bg-indigo text-white flex items-center justify-center mb-1">
                                                <i data-lucide="clock-4" class="w-3.5 h-3.5"></i>
                                            </div>
                                            <span class="text-[9px] font-bold text-ink-800 block">Lembur</span>
                                        </button>
                                        <button onclick="pushToast('Jadwal Shift', 'Shift reguler Senin–Jumat (08:00 – 17:00 WIB).')" class="p-1.5 rounded-xl bg-emerald-50/80 hover:bg-emerald-100/70 transition-colors cursor-pointer">
                                            <div class="w-6 h-6 mx-auto rounded-lg bg-emerald text-white flex items-center justify-center mb-1">
                                                <i data-lucide="calendar-days" class="w-3.5 h-3.5"></i>
                                            </div>
                                            <span class="text-[9px] font-bold text-ink-800 block">Jadwal</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- LAYER 4 (Floating Bottom-Right Pill): Liveness Anti-Spoofing Tag -->
                    <div class="hidden sm:flex items-center gap-2.5 absolute right-2 bottom-6 bg-ink-950 text-white rounded-2xl px-4 py-3 shadow-float z-30 spring-card">
                        <div class="w-8 h-8 rounded-xl bg-emerald/20 text-emerald flex items-center justify-center">
                            <i data-lucide="shield-check" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <div class="text-xs font-extrabold">Anti-Fake GPS & Foto</div>
                            <div class="font-mono text-[10px] text-slate-300">Liveness 0,4 dtk &middot; 99,4% Akurat</div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>

    <!-- =====================================================================
         3. INTERACTIVE FULL-COLOR FEATURE LAB (Bento + Live Simulators)
    ====================================================================== -->
    <section id="lab-interaktif" class="py-20 lg:py-28 bg-white relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-3xl mb-14 reveal-up">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-50 text-indigo font-mono text-xs font-bold mb-3">
                    <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                    <span>LABORATORIUM FITUR INTERAKTIF</span>
                </div>
                <h2 class="font-extrabold text-3xl sm:text-5xl text-ink-950 tracking-[-0.03em] leading-[1.1]">
                    Uji langsung ketangguhan SmartAtt sebelum tim Anda menggunakannya.
                </h2>
                <p class="text-ink-600 text-base sm:text-lg mt-4 leading-relaxed">
                    Coba geser posisi karyawan di peta geofencing, tes pemindaian keaslian wajah, dan lihat bagaimana data keterlambatan otomatis tersusun rapi untuk penggajian.
                </p>
            </div>

            <!-- Bento Asymmetric Interactive Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-7">

                <!-- BENTO 1 (7 cols): Interactive GPS Geolocation & Anti-Fake GPS Simulator -->
                <div class="lg:col-span-7 rounded-3xl bg-gradient-to-br from-blue-50 via-cyan-50/60 to-white border border-blue-200/70 p-6 sm:p-8 shadow-float flex flex-col justify-between reveal-up">
                    <div class="flex flex-wrap items-start justify-between gap-4 mb-6">
                        <div>
                            <span class="font-mono text-xs font-bold text-cobalt uppercase">01 / GPS GEOLOCATION & GEOFENCING</span>
                            <h3 class="font-extrabold text-2xl text-ink-950 mt-1">Kunci presensi hanya di area kerja sah</h3>
                        </div>
                        <!-- Interactive Toggle Switch -->
                        <div class="inline-flex p-1 rounded-xl bg-white border border-blue-200 shadow-xs">
                            <button onclick="setGpsSimulation('inside')" id="gps-btn-inside" class="px-3 py-1.5 rounded-lg text-xs font-extrabold bg-emerald text-white transition-all cursor-pointer">
                                Dalam Kantor (12m)
                            </button>
                            <button onclick="setGpsSimulation('outside')" id="gps-btn-outside" class="px-3 py-1.5 rounded-lg text-xs font-bold text-ink-600 hover:text-ink-950 transition-all cursor-pointer">
                                Luar Radius (450m)
                            </button>
                        </div>
                    </div>

                    <!-- Interactive Vector Radar Map -->
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-5 items-center bg-white/90 backdrop-blur-xs rounded-2xl p-5 border border-blue-100">
                        <div class="sm:col-span-7 relative flex items-center justify-center">
                            <svg viewBox="0 0 280 200" class="w-full h-48 rounded-xl bg-slate-50 border border-slate-200/70">
                                <defs>
                                    <pattern id="streetGrid" width="28" height="28" patternUnits="userSpaceOnUse">
                                        <path d="M 28 0 L 0 0 0 28" fill="none" stroke="#E2E8F0" stroke-width="1"/>
                                    </pattern>
                                </defs>
                                <rect width="280" height="200" fill="url(#streetGrid)"/>
                                <!-- Allowed Geofence Zone -->
                                <circle cx="115" cy="100" r="64" fill="rgba(37, 99, 235, 0.10)" stroke="#2563EB" stroke-width="2" stroke-dasharray="5 4"/>
                                <text x="115" y="27" text-anchor="middle" fill="#2563EB" font-family="JetBrains Mono" font-size="9" font-weight="700">ZONA KANTOR (MAX 25M)</text>

                                <!-- Office Center Pin -->
                                <circle cx="115" cy="100" r="7" fill="#2563EB"/>
                                <circle cx="115" cy="100" r="14" fill="none" stroke="#2563EB" stroke-width="1.5" class="radar-ring"/>

                                <!-- Dynamic Employee Marker -->
                                <g id="gps-employee-marker" style="transition: transform 0.55s cubic-bezier(0.34, 1.56, 0.64, 1);" transform="translate(132, 88)">
                                    <circle cx="0" cy="0" r="7" id="gps-dot-color" fill="#10B981" stroke="#FFFFFF" stroke-width="2.5"/>
                                    <rect x="10" y="-12" width="76" height="22" rx="6" fill="#0B1120"/>
                                    <text id="gps-dot-label" x="48" y="2" text-anchor="middle" fill="#FFFFFF" font-family="JetBrains Mono" font-size="8.5" font-weight="700">SMR-0001 (12m)</text>
                                </g>
                            </svg>
                        </div>

                        <div class="sm:col-span-5 space-y-3">
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                                <div class="font-mono text-[10px] text-ink-600">STATUS TOMBOL ABSEN</div>
                                <div id="gps-lock-status" class="text-xs font-extrabold text-emerald mt-0.5 flex items-center gap-1.5">
                                    <i data-lucide="unlock" class="w-3.5 h-3.5"></i> Terbuka &middot; Siap Absen
                                </div>
                            </div>
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                                <div class="font-mono text-[10px] text-ink-600">DETEKSI FAKE GPS</div>
                                <div class="text-xs font-extrabold text-ink-950 mt-0.5">Mock Location Diblokir</div>
                            </div>
                            <p class="text-[11px] text-ink-600 leading-relaxed">
                                Mendukung titik koordinat tak terbatas untuk kantor pusat, cabang ritel, maupun tim proyek lapangan.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- BENTO 2 (5 cols): Interactive Face Recognition & Liveness Detection -->
                <div class="lg:col-span-5 rounded-3xl bg-gradient-to-br from-emerald-50 via-teal-50/60 to-white border border-emerald-200/80 p-6 sm:p-8 shadow-float flex flex-col justify-between reveal-up">
                    <div>
                        <span class="font-mono text-xs font-bold text-emerald uppercase">02 / BIOMETRIC & LIVENESS</span>
                        <h3 class="font-extrabold text-2xl text-ink-950 mt-1">Wajah asli terverifikasi dalam 0,4 detik</h3>
                        <p class="text-xs text-ink-600 mt-1.5 leading-relaxed">
                            Uji bagaimana sistem membedakan wajah asli karyawan dengan percobaan spoofing foto layar HP.
                        </p>
                    </div>

                    <div class="my-5 bg-white rounded-2xl p-4 border border-emerald-100 space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2.5">
                                <div id="liveness-badge-icon" class="w-9 h-9 rounded-xl bg-emerald text-white flex items-center justify-center">
                                    <i data-lucide="scan-face" class="w-5 h-5"></i>
                                </div>
                                <div>
                                    <div id="liveness-result-title" class="text-xs font-extrabold text-ink-950">Wajah Asli Terkonfirmasi</div>
                                    <div id="liveness-result-sub" class="font-mono text-[10px] text-emerald font-bold">Match 99,4% &middot; Subjek Hidup</div>
                                </div>
                            </div>
                            <span id="liveness-pill" class="font-mono text-[10px] font-extrabold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald">LOLOS</span>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <button onclick="testLivenessMode('real')" class="py-2 px-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald font-extrabold text-[11px] transition-colors cursor-pointer">
                                Uji Wajah Asli
                            </button>
                            <button onclick="testLivenessMode('spoof')" class="py-2 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-600 font-extrabold text-[11px] transition-colors cursor-pointer">
                                Uji Foto Layar HP
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-[11px] font-semibold text-ink-600 pt-2 border-t border-emerald-200/50">
                        <span>Swafoto otomatis terlampir di audit admin</span>
                        <span class="font-mono text-emerald font-bold">AES-256</span>
                    </div>
                </div>

                <!-- BENTO 3 (12 cols): Full-Color Real-Time Payroll & Lateness Sync Ledger -->
                <div class="lg:col-span-12 rounded-3xl bg-gradient-to-r from-indigo-50/90 via-white to-orange-50/70 border border-indigo-200/70 p-6 sm:p-8 shadow-float reveal-up">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
                        <div>
                            <span class="font-mono text-xs font-bold text-indigo uppercase">03 / SINKRONISASI REKAP & PAYROLL OTOMATIS</span>
                            <h3 class="font-extrabold text-2xl text-ink-950 mt-1">Dari tap layar HP langsung jadi laporan kehadiran siap hitung gaji</h3>
                        </div>
                        <button onclick="exportPayrollDemo()" class="spring-btn inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-ink-950 text-white text-xs font-bold self-start lg:self-auto cursor-pointer">
                            <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-400"></i>
                            <span>Simulasi Ekspor Rekap Excel</span>
                        </button>
                    </div>

                    <div class="overflow-x-auto bg-white rounded-2xl border border-slate-200/80">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50/80 font-mono text-[11px] text-ink-600">
                                    <th class="py-3.5 px-4">ID KARYAWAN</th>
                                    <th class="py-3.5 px-4">NAMA & DIVISI</th>
                                    <th class="py-3.5 px-4">JAM MASUK</th>
                                    <th class="py-3.5 px-4">VALIDASI GPS & WAJAH</th>
                                    <th class="py-3.5 px-4">STATUS ATURAN (08:00)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr class="hover:bg-blue-50/40 transition-colors">
                                    <td class="py-3.5 px-4 font-mono font-bold text-cobalt">SMR-0001</td>
                                    <td class="py-3.5 px-4 font-bold text-ink-950">Mr. Smart Att <span class="text-ink-400 font-normal">&middot; IT Programmer</span></td>
                                    <td class="py-3.5 px-4 font-mono font-bold tabular">07:54 WIB</td>
                                    <td class="py-3.5 px-4"><span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald font-bold">Radius 12m &middot; Liveness OK</span></td>
                                    <td class="py-3.5 px-4"><span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-cobalt font-bold">Tepat Waktu</span></td>
                                </tr>
                                <tr class="hover:bg-blue-50/40 transition-colors">
                                    <td class="py-3.5 px-4 font-mono font-bold text-cobalt">SMR-0002</td>
                                    <td class="py-3.5 px-4 font-bold text-ink-950">Nadia Kusuma <span class="text-ink-400 font-normal">&middot; Finance & Tax</span></td>
                                    <td class="py-3.5 px-4 font-mono font-bold tabular">07:58 WIB</td>
                                    <td class="py-3.5 px-4"><span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald font-bold">Radius 8m &middot; Liveness OK</span></td>
                                    <td class="py-3.5 px-4"><span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-cobalt font-bold">Tepat Waktu</span></td>
                                </tr>
                                <tr class="hover:bg-orange-50/40 transition-colors">
                                    <td class="py-3.5 px-4 font-mono font-bold text-cobalt">SMR-0003</td>
                                    <td class="py-3.5 px-4 font-bold text-ink-950">Dimas Prakoso <span class="text-ink-400 font-normal">&middot; Field Sales</span></td>
                                    <td class="py-3.5 px-4 font-mono font-bold tabular text-coral">08:42 WIB</td>
                                    <td class="py-3.5 px-4"><span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-cyan-50 text-cyan-700 font-bold">Cabang Malang &middot; Liveness OK</span></td>
                                    <td class="py-3.5 px-4"><span class="px-2.5 py-0.5 rounded-full bg-orange-100 text-coral font-bold">Telat 42 menit (Otomatis)</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- =====================================================================
         4. INTERACTIVE APP SCREEN EXPLORER (4 Authentic SmartAtt Screens)
    ====================================================================== -->
    <section id="eksplorasi-layar" class="py-20 lg:py-28 vibrant-band-mesh border-y border-blue-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-12 reveal-up">
                <div class="max-w-2xl">
                    <div class="font-mono text-xs font-bold text-cobalt uppercase mb-2">EKSPLORASI ANTARMUKA SMARTATT</div>
                    <h2 class="font-extrabold text-3xl sm:text-5xl text-ink-950 tracking-[-0.03em]">
                        Dirancang ramah untuk karyawan lapangan maupun tim HRD.
                    </h2>
                </div>

                <!-- Smooth Horizontal Pill Switcher -->
                <div class="flex items-center gap-2 overflow-x-auto no-scrollbar p-1.5 rounded-2xl bg-white/90 backdrop-blur-md border border-slate-200/80 shadow-sm">
                    <button onclick="selectScreenTab('beranda')" id="scr-tab-beranda" class="px-4 py-2.5 rounded-xl text-xs font-extrabold bg-gradient-to-r from-cobalt to-cyan text-white shadow-sm whitespace-nowrap transition-all cursor-pointer">
                        1. Beranda & Absen
                    </button>
                    <button onclick="selectScreenTab('riwayat')" id="scr-tab-riwayat" class="px-4 py-2.5 rounded-xl text-xs font-bold text-ink-600 hover:text-ink-950 whitespace-nowrap transition-all cursor-pointer">
                        2. Riwayat & Kalender
                    </button>
                    <button onclick="selectScreenTab('profil')" id="scr-tab-profil" class="px-4 py-2.5 rounded-xl text-xs font-bold text-ink-600 hover:text-ink-950 whitespace-nowrap transition-all cursor-pointer">
                        3. Profil SMR-0001
                    </button>
                    <button onclick="selectScreenTab('admin')" id="scr-tab-admin" class="px-4 py-2.5 rounded-xl text-xs font-bold text-ink-600 hover:text-ink-950 whitespace-nowrap transition-all cursor-pointer">
                        4. Panel Web Admin
                    </button>
                </div>
            </div>

            <!-- Dynamic Screen Showcase Stage -->
            <div id="screen-explorer-stage" class="bg-white/95 backdrop-blur-md border border-white rounded-3xl p-6 sm:p-10 shadow-float reveal-up">
                <!-- Populated dynamically with smooth transition -->
            </div>
        </div>
    </section>

    <!-- =====================================================================
         5. INTERACTIVE HR TIME & COST SAVINGS CALCULATOR
    ====================================================================== -->
    <section id="kalkulator-hr" class="py-20 lg:py-28 bg-white coral-indigo-mesh">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">

                <!-- Left Calculator Control (7 cols) -->
                <div class="lg:col-span-7 space-y-6 reveal-up">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-orange-50 text-coral font-mono text-xs font-bold">
                        <i data-lucide="calculator" class="w-3.5 h-3.5"></i>
                        <span>SIMULASI PENGHEMATAN HR</span>
                    </div>
                    <h2 class="font-extrabold text-3xl sm:text-5xl text-ink-950 tracking-[-0.03em] leading-[1.1]">
                        Berapa jam kerja HR yang terselamatkan setiap bulan?
                    </h2>
                    <p class="text-ink-600 text-base leading-relaxed">
                        Geser jumlah karyawan di perusahaan Anda untuk menghitung penghematan waktu rekap absensi, penghapusan biaya pembelian mesin <em>fingerprint</em>, dan peningkatan akurasi payroll.
                    </p>

                    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-float space-y-6">
                        <div class="flex items-baseline justify-between">
                            <span class="text-sm font-extrabold text-ink-800">Jumlah Karyawan Aktif</span>
                            <div class="font-mono font-extrabold text-3xl sm:text-4xl text-cobalt tabular">
                                <span id="calc-headcount">120</span> <span class="text-sm font-semibold text-ink-600">orang</span>
                            </div>
                        </div>

                        <input type="range" id="calc-slider" min="15" max="500" step="5" value="120" class="w-full">

                        <div class="flex justify-between font-mono text-xs text-ink-400">
                            <span>15 org (Gratis)</span>
                            <span>150 org</span>
                            <span>300 org</span>
                            <span>500 org</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-slate-100">
                            <div class="p-4 rounded-2xl bg-blue-50/70 border border-blue-100">
                                <div class="text-xs font-bold text-ink-600">Waktu Rekap Dihemat</div>
                                <div id="calc-hours" class="font-mono font-extrabold text-2xl text-cobalt mt-1 tabular">36 jam/bln</div>
                            </div>
                            <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-100">
                                <div class="text-xs font-bold text-ink-600">Hemat Alat Fingerprint</div>
                                <div id="calc-hardware" class="font-mono font-extrabold text-2xl text-emerald mt-1 tabular">Rp 14,0 Jt</div>
                            </div>
                            <div class="p-4 rounded-2xl bg-indigo-50/70 border border-indigo-100">
                                <div class="text-xs font-bold text-ink-600">Akurasi Data Payroll</div>
                                <div class="font-mono font-extrabold text-2xl text-indigo mt-1 tabular">99,9%</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Full-Color Action Card (5 cols) -->
                <div class="lg:col-span-5 reveal-up">
                    <div class="rounded-3xl bg-gradient-to-br from-[#0B172A] via-[#1E3A8A] to-[#0F766E] p-8 sm:p-10 text-white shadow-device relative overflow-hidden">
                        <div class="absolute -right-12 -top-12 w-48 h-48 rounded-full bg-cyan-400/20 blur-2xl"></div>
                        <div class="relative z-10 space-y-6">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 text-emerald-300 font-mono text-xs font-bold">
                                PAKET ENTERPRISE & UMKM
                            </div>
                            <h3 class="font-extrabold text-2xl sm:text-3xl leading-tight">
                                Gratis selamanya untuk tim hingga 15 karyawan.
                            </h3>
                            <p class="text-sm text-blue-100 leading-relaxed">
                                Mulai gunakan seluruh fitur GPS Geolocation, Face Recognition, Liveness Detection, dan Panel Web Admin tanpa biaya pemasangan perangkat keras.
                            </p>

                            <ul class="space-y-3 text-sm">
                                <li class="flex items-center gap-3">
                                    <span class="w-5 h-5 rounded-full bg-emerald text-white flex items-center justify-center shrink-0">
                                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                    </span>
                                    <span>Setup lokasi kantor & shift kurang dari 5 menit</span>
                                </li>
                                <li class="flex items-center gap-3">
                                    <span class="w-5 h-5 rounded-full bg-emerald text-white flex items-center justify-center shrink-0">
                                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                    </span>
                                    <span>Tersedia di Google Play & unduhan langsung APK</span>
                                </li>
                                <li class="flex items-center gap-3">
                                    <span class="w-5 h-5 rounded-full bg-emerald text-white flex items-center justify-center shrink-0">
                                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                    </span>
                                    <span>Dukungan migrasi data karyawan dari Excel</span>
                                </li>
                            </ul>

                            <div class="pt-2 space-y-3">
                                <button onclick="openTrialModal()" class="spring-btn w-full py-4 rounded-2xl bg-gradient-to-r from-emerald to-cyan text-ink-950 font-extrabold text-sm shadow-lg cursor-pointer">
                                    Daftarkan Perusahaan Sekarang
                                </button>
                                <a href="admin/login" class="w-full py-3 rounded-2xl bg-white/10 hover:bg-white/20 text-white font-bold text-xs transition-colors cursor-pointer">
                                    Sudah punya akun? Masuk Panel Admin &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- =====================================================================
         6. AUTHENTIC SECTOR HIGHLIGHTS & SMOOTH FAQ ACCORDION
    ====================================================================== -->
    <section id="tanya-jawab" class="py-20 lg:py-28 bg-canvas border-t border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <!-- Authentic Indonesian Industry Highlights (Clean Monogram Badges, Zero Stock Headshots) -->
            <div class="mb-20 reveal-up">
                <div class="text-center max-w-2xl mx-auto mb-10">
                    <span class="font-mono text-xs font-bold text-cobalt uppercase">DIPERCAYA LINTAS SEKTOR OPERASIONAL</span>
                    <h2 class="font-extrabold text-2xl sm:text-4xl text-ink-950 tracking-[-0.025em] mt-2">
                        Satu sistem presensi untuk kantor pusat, cabang ritel, hingga tim lapangan.
                    </h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    <div class="spring-card bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-10 h-10 rounded-xl bg-blue-100 text-cobalt font-extrabold text-sm flex items-center justify-center">NT</div>
                            <div>
                                <div class="text-xs font-extrabold text-ink-950">Nusantara Tech</div>
                                <div class="text-[11px] text-ink-600">Software & IT &middot; 180 Staf</div>
                            </div>
                        </div>
                        <p class="text-xs text-ink-600 leading-relaxed">
                            "Rekap keterlambatan dan lembur tim hybrid langsung sinkron tanpa perlu tarik log mesin fingerprint tiap akhir bulan."
                        </p>
                    </div>

                    <div class="spring-card bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald font-extrabold text-sm flex items-center justify-center">KR</div>
                            <div>
                                <div class="text-xs font-extrabold text-ink-950">Kopi Rantau Group</div>
                                <div class="text-[11px] text-ink-600">F&B &middot; 24 Outlet</div>
                            </div>
                        </div>
                        <p class="text-xs text-ink-600 leading-relaxed">
                            "Setiap outlet punya radius GPS masing-masing. Barista shift pagi dan malam terpantau real-time dari kantor pusat."
                        </p>
                    </div>

                    <div class="spring-card bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-10 h-10 rounded-xl bg-orange-100 text-coral font-extrabold text-sm flex items-center justify-center">GL</div>
                            <div>
                                <div class="text-xs font-extrabold text-ink-950">Garuda Logistik</div>
                                <div class="text-[11px] text-ink-600">Distribusi &middot; 310 Kurir</div>
                            </div>
                        </div>
                        <p class="text-xs text-ink-600 leading-relaxed">
                            "Fitur Liveness Detection dan blokir Fake GPS memastikan kurir benar-benar hadir di hub keberangkatan sesuai jadwal."
                        </p>
                    </div>

                    <div class="spring-card bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-10 h-10 rounded-xl bg-indigo-100 text-indigo font-extrabold text-sm flex items-center justify-center">BM</div>
                            <div>
                                <div class="text-xs font-extrabold text-ink-950">Bina Medika Klinik</div>
                                <div class="text-[11px] text-ink-600">Kesehatan &middot; 95 Nakes</div>
                            </div>
                        </div>
                        <p class="text-xs text-ink-600 leading-relaxed">
                            "Pengajuan tukar shift, izin, dan cuti perawat langsung tercatat rapi di kalender aplikasi sehingga jadwal jaga tetap aman."
                        </p>
                    </div>
                </div>
            </div>

            <!-- Smooth Interactive FAQ Accordion -->
            <div class="max-w-3xl mx-auto reveal-up">
                <div class="text-center mb-8">
                    <span class="font-mono text-xs font-bold text-cobalt uppercase">PERTANYAAN UMUM</span>
                    <h3 class="font-extrabold text-2xl sm:text-3xl text-ink-950 mt-1">Hal yang sering ditanyakan tim HRD</h3>
                </div>

                <div class="space-y-3" id="faq-accordion">
                    <div class="bg-white border border-slate-200/80 rounded-2xl overflow-hidden">
                        <button onclick="toggleFaq(0)" class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 font-bold text-sm text-ink-950 cursor-pointer">
                            <span>Apakah karyawan bisa mengakali absensi dengan Fake GPS atau foto dari HP lain?</span>
                            <i data-lucide="chevron-down" id="faq-icon-0" class="w-4 h-4 text-cobalt transition-transform duration-300"></i>
                        </button>
                        <div id="faq-body-0" class="px-6 pb-4 text-xs sm:text-sm text-ink-600 leading-relaxed">
                            Tidak bisa. SmartAtt secara otomatis mendeteksi dan memblokir aplikasi <em>Mock Location / Fake GPS</em>, sekaligus menjalankan <strong>Liveness Detection</strong> yang memverifikasi gerakan serta kedalaman wajah nyata secara langsung—sehingga foto cetak maupun layar ponsel kedua akan langsung ditolak.
                        </div>
                    </div>

                    <div class="bg-white border border-slate-200/80 rounded-2xl overflow-hidden">
                        <button onclick="toggleFaq(1)" class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 font-bold text-sm text-ink-950 cursor-pointer">
                            <span>Bagaimana jika perusahaan memiliki banyak cabang atau karyawan sales lapangan?</span>
                            <i data-lucide="chevron-down" id="faq-icon-1" class="w-4 h-4 text-cobalt transition-transform duration-300"></i>
                        </button>
                        <div id="faq-body-1" class="hidden px-6 pb-4 text-xs sm:text-sm text-ink-600 leading-relaxed">
                            Admin dapat menambahkan banyak titik lokasi kantor/cabang dengan radius meter yang berbeda-beda di panel web. Untuk tim lapangan yang berpindah tempat, sistem tetap mencatat titik koordinat GPS akurat beserta swafoto terverifikasi saat check-in dan check-out.
                        </div>
                    </div>

                    <div class="bg-white border border-slate-200/80 rounded-2xl overflow-hidden">
                        <button onclick="toggleFaq(2)" class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 font-bold text-sm text-ink-950 cursor-pointer">
                            <span>Bagaimana cara karyawan menginstal aplikasi SmartAtt?</span>
                            <i data-lucide="chevron-down" id="faq-icon-2" class="w-4 h-4 text-cobalt transition-transform duration-300"></i>
                        </button>
                        <div id="faq-body-2" class="hidden px-6 pb-4 text-xs sm:text-sm text-ink-600 leading-relaxed">
                            Karyawan dapat mengunduh SmartAtt langsung melalui <strong>Google Play Store</strong> atau menggunakan tombol <strong>Unduh APK Android<?= $apkOk ? ' (' . h($apkSize) . ')' : '' ?></strong> yang tersedia di halaman login web perusahaan, lalu masuk menggunakan email perusahaan atau kode karyawan (contoh: <code class="font-mono text-cobalt">SMR-0001</code>).
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- =====================================================================
         7. CLEAN FOOTER
    ====================================================================== -->
    <footer class="bg-white border-t border-slate-200/80 py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-[#0B172A] flex items-center justify-center">
                    <svg class="w-5 h-5" viewBox="0 0 36 36" fill="none">
                        <path d="M18 4C11.9249 4 7 8.92487 7 15C7 22.25 18 32 18 32C18 32 29 22.25 29 15C29 8.92487 24.0751 4 18 4Z" stroke="#38BDF8" stroke-width="2.8"/>
                        <path d="M13.5 15.2L16.7 18.4L23 12.1" stroke="#34D399" stroke-width="2.8" stroke-linecap="round"/>
                    </svg>
                </div>
                <span class="font-extrabold text-base text-ink-950">Smart <span class="text-emerald">Att</span></span>
                <span class="text-slate-300">|</span>
                <span class="text-xs text-ink-600">Portal Presensi & Administrasi Karyawan</span>
            </div>
            <div class="flex items-center gap-6 text-xs font-mono text-ink-600">
                <span>smart@att.com</span>
                <span>&copy; 2026 SmartAtt</span>
            </div>
        </div>
    </footer>

    <!-- =====================================================================
         MODAL 1: EXACT WEB ADMIN LOGIN MODAL (Matches user's uploaded login UI)
    ====================================================================== -->
    <div id="admin-login-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/45 backdrop-blur-xs">
        <div class="bg-white border border-slate-200/90 rounded-[28px] shadow-2xl max-w-[410px] w-full p-7 sm:p-8 relative animate-[fadeIn_0.25s_ease]">
            <button onclick="closeAdminModal()" class="absolute top-5 right-5 p-2 rounded-xl text-ink-400 hover:text-ink-950 hover:bg-slate-100 transition-colors cursor-pointer" aria-label="Tutup">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>

            <!-- Brand Logo -->
            <div class="text-center">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-[#0B172A] flex items-center justify-center mb-4 shadow-md">
                    <svg class="w-8 h-8" viewBox="0 0 36 36" fill="none">
                        <defs>
                            <linearGradient id="modalLogoGrad" x1="6" y1="4" x2="30" y2="32" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#38BDF8"/>
                                <stop offset="50%" stop-color="#2563EB"/>
                                <stop offset="100%" stop-color="#10B981"/>
                            </linearGradient>
                        </defs>
                        <circle cx="18" cy="15.5" r="10.5" stroke="url(#modalLogoGrad)" stroke-width="2" stroke-opacity="0.45"/>
                        <path d="M18 4C11.9249 4 7 8.92487 7 15C7 22.25 18 32 18 32C18 32 29 22.25 29 15C29 8.92487 24.0751 4 18 4Z" stroke="url(#modalLogoGrad)" stroke-width="2.6"/>
                        <path d="M13.5 15.2L16.7 18.4L23 12.1" stroke="#34D399" stroke-width="2.8" stroke-linecap="round"/>
                    </svg>
                </div>
                <h3 class="font-extrabold text-2xl text-ink-950 tracking-tight">Selamat datang kembali</h3>
                <p class="text-xs text-ink-600 mt-1.5 leading-relaxed">
                    Smart Attendance &middot; masuk untuk mengelola absensi karyawan
                </p>
            </div>

            <form onsubmit="handleAdminLogin(event)" class="space-y-4 mt-6">
                <div>
                    <label class="block text-xs font-bold text-ink-800 mb-1.5">Email atau kode karyawan</label>
                    <input type="text" value="smart@att.com" required class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm font-mono text-ink-950 focus:outline-none focus:border-cobalt focus:ring-2 focus:ring-blue-500/15">
                </div>
                <div>
                    <label class="block text-xs font-bold text-ink-800 mb-1.5">Password</label>
                    <div class="relative">
                        <input id="admin-password-input" type="password" value="SmartAtt2026" required class="w-full px-4 py-3 pr-11 rounded-xl border border-slate-200 text-sm text-ink-950 focus:outline-none focus:border-cobalt focus:ring-2 focus:ring-blue-500/15">
                        <button type="button" onclick="toggleAdminPassword()" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-ink-400 hover:text-ink-800 cursor-pointer" aria-label="Tampilkan Password">
                            <i data-lucide="eye" id="admin-eye-icon" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="spring-btn w-full py-3.5 rounded-xl bg-cobalt hover:bg-blue-700 text-white font-bold text-sm shadow-glow-blue cursor-pointer">
                    Masuk
                </button>
                <p class="text-[11px] text-center text-ink-400">Hanya untuk akun dengan akses admin.</p>
            </form>

            <!-- Bottom APK Download Card matching screenshot -->
            <div class="mt-6 pt-5 border-t border-slate-100">
                <div class="text-[11px] text-center text-ink-600 mb-2.5">Karyawan? Pasang aplikasi absensi</div>
                <?php if ($apkOk): ?><a href="admin/download-apk" class="w-full flex items-center gap-3.5 p-3 rounded-2xl bg-blue-50/80 hover:bg-blue-100/80 border border-blue-200/80 text-left transition-colors cursor-pointer"><?php else: ?><div aria-disabled="true" class="w-full flex items-center gap-3.5 p-3 rounded-2xl bg-blue-50/80 hover:bg-blue-100/80 border border-blue-200/80 text-left transition-colors cursor-pointer opacity-60 cursor-not-allowed pointer-events-none"><?php endif; ?>
                    <div class="w-10 h-10 rounded-xl bg-cobalt text-white flex items-center justify-center shrink-0 shadow-xs">
                        <i data-lucide="smartphone" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <div class="text-xs font-extrabold text-ink-950"><?= h($apkTitle) ?></div>
                        <div class="font-mono text-[10px] text-ink-600"><?= h($apkFull) ?></div>
                    </div>
                <?= $apkOk ? '</a>' : '</div>' ?>
            </div>
        </div>
    </div>

    <!-- =====================================================================
         MODAL 2: TRIAL WORKSPACE REGISTRATION
    ====================================================================== -->
    <div id="trial-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/45 backdrop-blur-xs">
        <div class="bg-white border border-slate-200 rounded-[28px] shadow-2xl max-w-md w-full p-7 sm:p-8 relative">
            <button onclick="closeTrialModal()" class="absolute top-5 right-5 p-2 rounded-xl text-ink-400 hover:text-ink-950 hover:bg-slate-100 cursor-pointer" aria-label="Tutup">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
            <span class="inline-block px-3 py-1 rounded-full bg-emerald-50 text-emerald font-mono text-[11px] font-bold">GRATIS 14 HARI FULL FITUR</span>
            <h3 class="font-extrabold text-2xl text-ink-950 mt-2">Buat Workspace Perusahaan</h3>
            <p class="text-xs text-ink-600 mt-1">Siapkan panel admin HR dan undang tim Anda menggunakan aplikasi SmartAtt.</p>

            <form onsubmit="handleTrialSubmit(event)" class="space-y-4 mt-5">
                <div>
                    <label class="block text-xs font-bold text-ink-800 mb-1">Nama Lengkap PIC / HRD</label>
                    <input type="text" required placeholder="Mr. Smart Att" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-cobalt">
                </div>
                <div>
                    <label class="block text-xs font-bold text-ink-800 mb-1">Email Kerja</label>
                    <input type="email" required placeholder="smart@att.com" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-cobalt">
                </div>
                <div>
                    <label class="block text-xs font-bold text-ink-800 mb-1">Nama Perusahaan</label>
                    <input type="text" required placeholder="PT Maju Bersama Indonesia" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-cobalt">
                </div>
                <button type="submit" class="spring-btn w-full py-3.5 rounded-xl bg-gradient-to-r from-cobalt to-cyan text-white font-extrabold text-sm shadow-glow-blue cursor-pointer">
                    Aktifkan Workspace Sekarang
                </button>
            </form>
        </div>
    </div>

    <!-- =====================================================================
         JAVASCRIPT ENGINE (Smooth Spring Interactions & Simulators)
    ====================================================================== -->
    <script>
        // Initialize Lucide Icons
        lucide.createIcons();

        // 1. Mobile Nav Toggle
        const mobileBtn = document.getElementById('mobile-menu-btn');
        const mobilePanel = document.getElementById('mobile-menu-panel');
        mobileBtn.addEventListener('click', () => mobilePanel.classList.toggle('hidden'));
        document.querySelectorAll('.mobile-link').forEach(el => {
            el.addEventListener('click', () => mobilePanel.classList.add('hidden'));
        });

        // 2. Smooth Scroll Reveal Observer
        const revealObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                }
            });
        }, { threshold: 0.12 });
        document.querySelectorAll('.reveal-up').forEach(el => revealObserver.observe(el));

        // 3. Real-Time Tabular Clock Sync across Phone & Web Admin Card
        function updateClocks() {
            const now = new Date();
            const hh = String(now.getHours()).padStart(2, '0');
            const mm = String(now.getMinutes()).padStart(2, '0');
            const ss = String(now.getSeconds()).padStart(2, '0');
            const str = `${hh}:${mm}:${ss}`;

            const phoneClock = document.getElementById('phone-live-clock');
            const adminClock = document.getElementById('admin-card-clock');
            if (phoneClock) phoneClock.textContent = str;
            if (adminClock) adminClock.innerHTML = `${str} <span class="text-xs font-bold text-cobalt">WIB</span>`;
        }
        setInterval(updateClocks, 1000);
        updateClocks();

        // 4. Toast Feedback System
        function pushToast(title, message) {
            const dock = document.getElementById('toast-dock');
            const toast = document.createElement('div');
            toast.className = 'pointer-events-auto bg-white/95 backdrop-blur-md border border-slate-200 shadow-float rounded-2xl p-4 flex items-start gap-3 max-w-xs transition-all duration-300 opacity-0 translate-y-3';
            toast.innerHTML = `
                <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6L9 17l-5-5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <div>
                    <div class="text-xs font-extrabold text-ink-950">${title}</div>
                    <div class="text-[11px] text-ink-600 mt-0.5 leading-snug">${message}</div>
                </div>
            `;
            dock.appendChild(toast);
            requestAnimationFrame(() => toast.classList.remove('opacity-0', 'translate-y-3'));
            setTimeout(() => {
                toast.classList.add('opacity-0', 'translate-y-3');
                setTimeout(() => toast.remove(), 300);
            }, 3500);
        }

        // 5. Interactive Phone Biometric + GPS Check-In / Check-Out
        function runBiometricScan(direction) {
            const overlay = document.getElementById('phone-scan-modal');
            const label = document.getElementById('phone-scan-label');
            const now = new Date();
            const hhmm = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;

            overlay.classList.remove('hidden');
            label.textContent = 'Deteksi Liveness Wajah...';

            setTimeout(() => {
                label.textContent = 'Validasi Radius GPS Kantor (12m)...';
            }, 600);

            setTimeout(() => {
                overlay.classList.add('hidden');
                const chip = document.getElementById('phone-status-chip');
                const adminBadge = document.getElementById('admin-live-badge');

                if (direction === 'in') {
                    document.getElementById('phone-in-time').textContent = hhmm;
                    chip.textContent = 'Tercatat Masuk';
                    if (adminBadge) adminBadge.textContent = `Mr. Smart Att · Masuk ${hhmm}`;
                    pushToast('Absen Masuk Berhasil', `Mr. Smart Att (SMR-0001) tercatat hadir pukul ${hhmm} WIB.`);
                } else {
                    document.getElementById('phone-out-time').textContent = hhmm;
                    chip.textContent = 'Sudah Pulang';
                    if (adminBadge) adminBadge.textContent = `Mr. Smart Att · Pulang ${hhmm}`;
                    pushToast('Absen Pulang Berhasil', `Log pulang pukul ${hhmm} WIB langsung tersinkron ke panel HR.`);
                }
            }, 1250);
        }

        // 6. Bento 1: Interactive GPS Geofence Simulator
        function setGpsSimulation(mode) {
            const btnIn = document.getElementById('gps-btn-inside');
            const btnOut = document.getElementById('gps-btn-outside');
            const marker = document.getElementById('gps-employee-marker');
            const dot = document.getElementById('gps-dot-color');
            const label = document.getElementById('gps-dot-label');
            const status = document.getElementById('gps-lock-status');

            if (mode === 'inside') {
                btnIn.className = 'px-3 py-1.5 rounded-lg text-xs font-extrabold bg-emerald text-white transition-all cursor-pointer';
                btnOut.className = 'px-3 py-1.5 rounded-lg text-xs font-bold text-ink-600 hover:text-ink-950 transition-all cursor-pointer';
                marker.setAttribute('transform', 'translate(132, 88)');
                dot.setAttribute('fill', '#10B981');
                label.textContent = 'SMR-0001 (12m)';
                status.className = 'text-xs font-extrabold text-emerald mt-0.5 flex items-center gap-1.5';
                status.innerHTML = '<span>Terbuka &middot; Siap Absen</span>';
            } else {
                btnOut.className = 'px-3 py-1.5 rounded-lg text-xs font-extrabold bg-coral text-white transition-all cursor-pointer';
                btnIn.className = 'px-3 py-1.5 rounded-lg text-xs font-bold text-ink-600 hover:text-ink-950 transition-all cursor-pointer';
                marker.setAttribute('transform', 'translate(192, 42)');
                dot.setAttribute('fill', '#F97316');
                label.textContent = 'SMR-0001 (450m)';
                status.className = 'text-xs font-extrabold text-coral mt-0.5 flex items-center gap-1.5';
                status.innerHTML = '<span>Terkunci &middot; Di Luar Radius</span>';
            }
        }

        // 7. Bento 2: Interactive Liveness Anti-Spoofing Simulator
        function testLivenessMode(type) {
            const iconBox = document.getElementById('liveness-badge-icon');
            const title = document.getElementById('liveness-result-title');
            const sub = document.getElementById('liveness-result-sub');
            const pill = document.getElementById('liveness-pill');

            if (type === 'real') {
                iconBox.className = 'w-9 h-9 rounded-xl bg-emerald text-white flex items-center justify-center';
                title.textContent = 'Wajah Asli Terkonfirmasi';
                sub.className = 'font-mono text-[10px] text-emerald font-bold';
                sub.textContent = 'Match 99,4% · Subjek Hidup';
                pill.className = 'font-mono text-[10px] font-extrabold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald';
                pill.textContent = 'LOLOS';
            } else {
                iconBox.className = 'w-9 h-9 rounded-xl bg-rose-600 text-white flex items-center justify-center';
                title.textContent = 'Spoofing Foto Layar Terdeteksi';
                sub.className = 'font-mono text-[10px] text-rose-600 font-bold';
                sub.textContent = 'Pantulan piksel 2D · Presensi Diblokir';
                pill.className = 'font-mono text-[10px] font-extrabold px-2.5 py-1 rounded-full bg-rose-100 text-rose-600';
                pill.textContent = 'DITOLAK';
            }
        }

        function exportPayrollDemo() {
            pushToast('Rekap Excel Siap', 'File Rekap_Presensi_Desember_2026.xlsx berhasil dibuat.');
        }

        // 8. Interactive 4-Screen App Explorer
        const screenTemplates = {
            beranda: `
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-5 space-y-4">
                        <span class="px-3 py-1 rounded-full bg-blue-50 text-cobalt font-mono text-xs font-bold">LAYAR 01 &middot; BERANDA KARYAWAN</span>
                        <h3 class="font-extrabold text-2xl sm:text-3xl text-ink-950">Absen masuk, absen pulang, hingga slip gaji dalam satu genggaman.</h3>
                        <p class="text-sm text-ink-600 leading-relaxed">
                            Tampilan utama dirancang bersih agar karyawan dari berbagai divisi dapat langsung melihat jam masuk, jam pulang, status verifikasi radius & wajah, serta mengakses layanan izin, lembur, dan jadwal shift.
                        </p>
                    </div>
                    <div class="lg:col-span-7 bg-gradient-to-br from-blue-50 to-emerald-50/70 rounded-2xl p-6 border border-blue-100 flex justify-center">
                        <div class="w-full max-w-sm bg-white rounded-2xl p-5 shadow-float border border-slate-200/70 space-y-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-sm font-extrabold text-ink-950">Halo, Mr. Smart Att</div>
                                    <div class="font-mono text-[11px] text-ink-600">SMR-0001 &middot; PROGRAMMER</div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald text-[11px] font-bold">Siap Presensi</span>
                            </div>
                            <div class="bg-gradient-to-r from-[#0B172A] to-cobalt rounded-2xl p-4 text-white text-center space-y-2">
                                <div class="font-mono font-extrabold text-2xl">07:54:12</div>
                                <div class="text-[11px] text-blue-200">Senin, 14 Desember 2026</div>
                                <div class="grid grid-cols-2 gap-2 pt-2">
                                    <div class="py-2 rounded-xl bg-emerald text-white font-bold text-xs">Absen Masuk</div>
                                    <div class="py-2 rounded-xl bg-white/15 text-white font-bold text-xs">Absen Pulang</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `,
            riwayat: `
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-5 space-y-4">
                        <span class="px-3 py-1 rounded-full bg-cyan-50 text-cyan-700 font-mono text-xs font-bold">LAYAR 02 &middot; RIWAYAT & KALENDER</span>
                        <h3 class="font-extrabold text-2xl sm:text-3xl text-ink-950">Transparansi kehadiran & akumulasi keterlambatan otomatis.</h3>
                        <p class="text-sm text-ink-600 leading-relaxed">
                            Karyawan dapat memantau statistik tepat waktu, terlambat, dan total akumulasi menit telat setiap bulan lengkap dengan kalender interaktif harian.
                        </p>
                    </div>
                    <div class="lg:col-span-7 bg-gradient-to-br from-cyan-50 to-blue-50 rounded-2xl p-6 border border-cyan-100 flex justify-center">
                        <div class="w-full max-w-sm bg-white rounded-2xl p-5 shadow-float border border-slate-200/70 space-y-4">
                            <div class="flex justify-between items-center">
                                <span class="font-extrabold text-sm text-ink-950">Riwayat Absensi</span>
                                <span class="font-mono text-xs px-2.5 py-1 rounded-lg bg-slate-100 font-bold">Desember 2026</span>
                            </div>
                            <div class="bg-gradient-to-r from-cobalt to-cyan rounded-2xl p-4 text-white grid grid-cols-3 gap-2 text-center">
                                <div class="bg-white/15 rounded-xl p-2">
                                    <div class="text-[10px]">Tepat Waktu</div>
                                    <div class="font-mono font-extrabold text-base">10x</div>
                                </div>
                                <div class="bg-white/15 rounded-xl p-2">
                                    <div class="text-[10px]">Terlambat</div>
                                    <div class="font-mono font-extrabold text-base">0x</div>
                                </div>
                                <div class="bg-white/15 rounded-xl p-2">
                                    <div class="text-[10px]">Akumulasi</div>
                                    <div class="font-mono font-extrabold text-xs mt-1">0 menit</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `,
            profil: `
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-5 space-y-4">
                        <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald font-mono text-xs font-bold">LAYAR 03 &middot; PROFIL KARYAWAN</span>
                        <h3 class="font-extrabold text-2xl sm:text-3xl text-ink-950">Identitas karyawan terikat pada ID unik & email resmi.</h3>
                        <p class="text-sm text-ink-600 leading-relaxed">
                            Setiap akun menyimpan kode karyawan, divisi, jabatan, dan biometrik wajah terdaftar untuk memastikan integritas data di seluruh cabang.
                        </p>
                    </div>
                    <div class="lg:col-span-7 bg-gradient-to-br from-emerald-50 to-teal-50 rounded-2xl p-6 border border-emerald-100 flex justify-center">
                        <div class="w-full max-w-sm bg-white rounded-2xl overflow-hidden shadow-float border border-slate-200/70">
                            <div class="bg-gradient-to-r from-[#0B172A] to-cobalt p-4 text-right">
                                <span class="font-mono text-[10px] font-bold px-2.5 py-1 rounded-full bg-white/15 text-white">BACK OFFICE</span>
                            </div>
                            <div class="p-5 text-center">
                                <div class="font-extrabold text-base text-ink-950">MR. SMART ATT</div>
                                <div class="font-mono text-xs text-ink-600 mt-0.5">PROGRAMMER &middot; IT</div>
                                <div class="mt-4 space-y-2 text-left text-xs border-t border-slate-100 pt-3">
                                    <div class="flex justify-between"><span class="text-ink-600">ID / Kode Karyawan</span><span class="font-mono font-bold">SMR-0001</span></div>
                                    <div class="flex justify-between"><span class="text-ink-600">Email</span><span class="font-mono font-bold">smart@att.com</span></div>
                                    <div class="flex justify-between"><span class="text-ink-600">Divisi</span><span class="font-bold">IT</span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `,
            admin: `
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-5 space-y-4">
                        <span class="px-3 py-1 rounded-full bg-indigo-50 text-indigo font-mono text-xs font-bold">LAYAR 04 &middot; PANEL WEB ADMIN</span>
                        <h3 class="font-extrabold text-2xl sm:text-3xl text-ink-950">Pantau kehadiran tim tepat waktu, dari satu panel.</h3>
                        <p class="text-sm text-ink-600 leading-relaxed">
                            Data kehadiran, titik lokasi GPS, dan pengajuan cuti karyawan dari aplikasi mobile terhubung langsung ke panel admin berbasis web.
                        </p>
                        <button onclick="openAdminModal()" class="spring-btn px-5 py-2.5 rounded-xl bg-cobalt text-white text-xs font-bold cursor-pointer">
                            Buka Simulasi Login Admin
                        </button>
                    </div>
                    <div class="lg:col-span-7 bg-gradient-to-br from-indigo-50 to-blue-50 rounded-2xl p-6 border border-indigo-100 flex justify-center">
                        <div class="w-full max-w-md bg-white rounded-2xl p-5 shadow-float border border-slate-200/70 grid grid-cols-2 gap-4 items-center">
                            <div class="p-4 rounded-xl bg-blue-50/70 text-center space-y-1.5">
                                <div class="font-mono text-[10px] font-bold text-cobalt">PRESENSI LIVE</div>
                                <div class="font-mono font-extrabold text-lg text-ink-950">11:31:54 WIB</div>
                                <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald text-[10px] font-bold">&bull; Hadir</span>
                            </div>
                            <div class="space-y-2">
                                <div class="text-xs font-extrabold text-ink-950">Selamat datang kembali</div>
                                <div class="px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200 font-mono text-[10px]">smart@att.com</div>
                                <button onclick="openAdminModal()" class="w-full py-2 rounded-lg bg-cobalt text-white text-[11px] font-bold cursor-pointer">Masuk Panel</button>
                            </div>
                        </div>
                    </div>
                </div>
            `
        };

        function selectScreenTab(key) {
            ['beranda', 'riwayat', 'profil', 'admin'].forEach(tab => {
                const btn = document.getElementById(`scr-tab-${tab}`);
                if (tab === key) {
                    btn.className = 'px-4 py-2.5 rounded-xl text-xs font-extrabold bg-gradient-to-r from-cobalt to-cyan text-white shadow-sm whitespace-nowrap transition-all cursor-pointer';
                } else {
                    btn.className = 'px-4 py-2.5 rounded-xl text-xs font-bold text-ink-600 hover:text-ink-950 whitespace-nowrap transition-all cursor-pointer';
                }
            });
            document.getElementById('screen-explorer-stage').innerHTML = screenTemplates[key];
        }
        selectScreenTab('beranda');

        // 9. Interactive HR Savings Calculator
        const calcSlider = document.getElementById('calc-slider');
        function updateCalculator() {
            const count = parseInt(calcSlider.value, 10);
            document.getElementById('calc-headcount').textContent = count;
            document.getElementById('calc-hours').textContent = `${Math.round(count * 0.3)} jam/bln`;
            const branches = Math.max(1, Math.ceil(count / 40));
            const hwSaved = (branches * 3.5).toFixed(1).replace('.', ',');
            document.getElementById('calc-hardware').textContent = `Rp ${hwSaved} Jt`;
        }
        calcSlider.addEventListener('input', updateCalculator);
        updateCalculator();

        // 10. FAQ Accordion
        function toggleFaq(idx) {
            const body = document.getElementById(`faq-body-${idx}`);
            const icon = document.getElementById(`faq-icon-${idx}`);
            body.classList.toggle('hidden');
            icon.classList.toggle('rotate-180');
        }

        // 11. Modals & Password Visibility
        function openAdminModal() {
            document.getElementById('admin-login-modal').classList.remove('hidden');
        }
        function closeAdminModal() {
            document.getElementById('admin-login-modal').classList.add('hidden');
        }
        function toggleAdminPassword() {
            const inp = document.getElementById('admin-password-input');
            inp.type = inp.type === 'password' ? 'text' : 'password';
        }
        function handleAdminLogin(e) {
            e.preventDefault();
            closeAdminModal();
            pushToast('Login Admin Berhasil', 'Selamat datang kembali, Admin Smart Attendance (smart@att.com).');
        }
        function triggerApkDownload() {
            closeAdminModal();
            pushToast('Mengunduh SmartAtt APK', 'Paket instalasi Android (87,8 MB) mulai diunduh.');
        }

        function openTrialModal() {
            document.getElementById('trial-modal').classList.remove('hidden');
        }
        function closeTrialModal() {
            document.getElementById('trial-modal').classList.add('hidden');
        }
        function handleTrialSubmit(e) {
            e.preventDefault();
            closeTrialModal();
            pushToast('Workspace Berhasil Dibuat', 'Akses admin dan panduan instalasi telah dikirim ke email Anda.');
        }
    </script>
</body>
</html>