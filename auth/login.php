<?php
// Memulai session untuk mendeteksi notifikasi error kiriman dari proses_login.php
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SiKeuGereja</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-[#F8FAFC]">
<div class="min-h-screen flex">

    <div class="hidden lg:flex flex-col w-[420px] flex-shrink-0 p-10 bg-[#0F172A] justify-between">
        <div>
            <div class="flex items-center gap-3 mb-16">
                <div class="w-9 h-9 rounded-xl flex items-center justify-center bg-[#2563EB]">
                    <i data-lucide="building-2" class="w-5 h-5 text-white"></i>
                </div>
                <div>
                    <span class="text-white font-bold tracking-wide block leading-tight">SiKeuGereja</span>
                    <span class="text-[10px] text-[#64748B] block">Sistem Keuangan Gereja</span>
                </div>
            </div>

            <div class="space-y-4">
                <h1 class="text-3xl font-bold text-white leading-tight tracking-tight">
                    Kelola Keuangan Gereja dengan <span class="text-[#2563EB]">Transparansi</span> Penuh
                </h1>
                <p class="text-xs leading-relaxed text-[#94A3B8]">
                    Platform pencatatan keuangan gereja berbasis web yang aman, transparan, dan mudah digunakan. Dukung akuntabilitas dan kepercayaan jemaat.
                </p>
            </div>

            <div class="mt-10 space-y-4">
                <div class="flex items-center gap-3 text-xs text-[#E2E8F0]">
                    <div class="w-5 h-5 rounded-full bg-[#1E293B] flex items-center justify-center text-[#2563EB]">●</div>
                    <span>Multi-tenant isolasi data antar gereja</span>
                </div>
                <div class="flex items-center gap-3 text-xs text-[#E2E8F0]">
                    <div class="w-5 h-5 rounded-full bg-[#1E293B] flex items-center justify-center text-[#2563EB]">●</div>
                    <span>Laporan otomatis mingguan, bulanan, tahunan</span>
                </div>
                <div class="flex items-center gap-3 text-xs text-[#E2E8F0]">
                    <div class="w-5 h-5 rounded-full bg-[#1E293B] flex items-center justify-center text-[#2563EB]">●</div>
                    <span>QR Code transparansi untuk jemaat</span>
                </div>
                <div class="flex items-center gap-3 text-xs text-[#E2E8F0]">
                    <div class="w-5 h-5 rounded-full bg-[#1E293B] flex items-center justify-center text-[#2563EB]">●</div>
                    <span>Ekspor PDF dan Excel</span>
                </div>
            </div>
        </div>

        <div class="rounded-xl p-4 bg-[#1E293B] border border-slate-800">
            <p class="text-xs font-bold text-[#10B981] flex items-center gap-1.5 mb-1">
                <i data-lucide="lock" class="w-3.5 h-3.5"></i> Keamanan Enterprise
            </p>
            <p class="text-[11px] text-[#64748B] leading-relaxed">
                Sesi otomatis berakhir setelah 15 menit tidak aktif. Data dienkripsi dengan standar keamanan tinggi.
            </p>
        </div>
    </div>

    <div class="flex-1 flex items-center justify-center px-4 py-12">
        <div class="w-full max-w-[440px]">
            
            <div class="bg-white rounded-2xl border border-[#E2E8F0] shadow-sm p-6 sm:p-10">
                <div class="mb-6">
                    <h2 class="text-2xl font-bold text-[#0F172A] tracking-tight">Masuk ke Akun Anda</h2>
                    <p class="text-xs text-[#64748B] mt-1.5">Masukkan ID Gereja, username, dan password untuk melanjutkan.</p>
                </div>

                <?php if (isset($_GET['pesan']) && $_GET['pesan'] != ''): ?>
                    <?php if ($_GET['pesan'] == 'logout'): ?>
                        <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-600 rounded-xl text-xs font-semibold flex items-center gap-2">
                            <i data-lucide="check-circle" class="w-4 h-4 flex-shrink-0"></i>
                            <span>Anda telah berhasil keluar dari sistem.</span>
                        </div>
                    <?php elseif ($_GET['pesan'] == 'belum_login'): ?>
                        <div class="mb-4 p-3 bg-amber-50 border border-amber-200 text-amber-600 rounded-xl text-xs font-semibold flex items-center gap-2">
                            <i data-lucide="info" class="w-4 h-4 flex-shrink-0"></i>
                            <span>Sesi Anda telah berakhir atau Anda belum login. Silakan masuk kembali.</span>
                        </div>
                    <?php else: ?>
                        <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-600 rounded-xl text-xs font-semibold flex items-center gap-2">
                            <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0"></i>
                            <span>
                                <?php 
                                if ($_GET['pesan'] == 'password_salah') {
                                    echo 'Password salah.';
                                } elseif ($_GET['pesan'] == 'username_palsu') {
                                    echo 'username salah atau tidak sesuai';
                                } elseif ($_GET['pesan'] == 'tenant_beda') {
                                    echo 'Akses ditolak. ID Gereja salah atau tidak sesuai.';
                                } elseif ($_GET['pesan'] == 'nonaktif') {
                                    echo 'Akun Anda dinonaktifkan.';
                                } else {
                                    echo 'Kombinasi ID Tenant, Username, atau Password salah!';
                                }
                                ?>
                            </span>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <form action="proses_login.php" method="POST" class="space-y-4">
                    <div>
                        <label for="idGereja" class="text-xs font-semibold mb-1.5 block text-[#374151]">ID Gereja / Tenant ID</label>
                        <input id="idGereja" name="id_gereja" type="text" placeholder="GRJ-0001" required
                            class="w-full px-3 py-2.5 text-xs rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/20 text-slate-800 font-mono uppercase">
                    </div>

                    <div>
                        <label for="username" class="text-xs font-semibold mb-1.5 block text-[#374151]">Username atau Email</label>
                        <input id="username" name="username_atau_email" type="text" placeholder="Masukkan Username atau Email" required
                            class="w-full px-3 py-2.5 text-xs rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/20 text-slate-800">
                    </div>

                    <div>
                        <div class="flex justify-between items-center mb-1.5">
                            <label for="password" class="text-xs font-semibold text-[#374151]">Password</label>
                            <a href="lupa_password.php" class="text-xs font-semibold text-[#2563EB] hover:underline">Lupa Password?</a>
                        </div>
                        <div class="relative">
                            <input id="password" name="password" type="password" placeholder="Masukkan password" required
                                class="w-full px-3 py-2.5 text-xs rounded-xl border pr-10 border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/20 text-slate-800">
                            <button type="button" onclick="toggleMaskPasswordProsedural()" class="absolute right-3 top-1/2 -translate-y-1/2 text-[#94A3B8] p-1">
                                <i id="eyeIcon" data-lucide="eye" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-[#2563EB] hover:bg-blue-700 text-white text-xs font-bold py-3 px-4 rounded-xl transition-all shadow-sm mt-2">
                        Masuk
                    </button>
                </form>

                <div class="text-center mt-8 pt-4 border-t border-slate-100 text-xs text-[#64748B] space-y-1">
                    <p>Belum terdaftar? <a href="../tenant/register.php" class="font-bold text-[#2563EB] hover:underline">Daftarkan Gereja Anda</a></p>
                    <p class="text-[10px] text-slate-400 mt-2">Sesi otomatis berakhir setelah 15 menit tidak aktif</p>
                    <p class="text-[9px] text-slate-300 font-mono pt-2">GMIM Tondano · GRJ-0001 · SiKeuGereja v2.1</p>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://unpkg.com/lucide@latest"></script>
<script>
    /* global lucide */
    function toggleMaskPasswordProsedural() {
        const pField = document.getElementById("password");
        const eIcon = document.getElementById("eyeIcon");
        if (pField.type === "password") {
            pField.type = "text";
            eIcon.setAttribute("data-lucide", "eye-off");
        } else {
            pField.type = "password";
            eIcon.setAttribute("data-lucide", "eye");
        }
        lucide.createIcons();
    }
    document.addEventListener("DOMContentLoaded", function() { lucide.createIcons(); });
</script>
</body>
</html>