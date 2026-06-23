<?php
// Memulai session untuk menangkap pesan error jika terjadi kegagalan validasi server
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Gereja - SiKeuGereja</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-[#F8FAFC]">
<div class="min-h-screen flex bg-[#F8FAFC]">

    <div class="hidden lg:flex flex-col w-80 flex-shrink-0 p-10 bg-[#0F172A] justify-between">
        <div>
            <div class="flex items-center gap-3 mb-10">
                <div class="w-9 h-9 rounded-xl flex items-center justify-center bg-[#2563EB]">
                    <i data-lucide="building-2" class="w-5 h-5 text-white"></i>
                </div>
                <span class="text-white font-bold tracking-wide">SiKeuGereja</span>
            </div>
            <div class="flex-1">
                <h2 class="text-2xl font-bold text-white mb-3 leading-tight tracking-tight">Daftarkan Gereja Anda</h2>
                <p class="text-xs leading-relaxed mb-8 text-[#94A3B8]">
                    Setelah registrasi berhasil, sistem akan otomatis membuat Tenant ID unik untuk proses isolasi data gereja Anda.
                </p>
                <div class="space-y-5">
                    <div class="flex items-center gap-3">
                        <div id="stepCircle1" class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 text-xs font-bold bg-[#2563EB] text-white border border-blue-500">1</div>
                        <div>
                            <p id="stepText1" class="text-xs font-semibold text-[#E2E8F0]">Data Organisasi Gereja</p>
                            <p class="text-[11px] text-[#64748B]">Nama, alamat, kontak gereja</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <div id="stepCircle2" class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 text-xs font-bold bg-[#1E293B] text-gray-500 border border-slate-800">2</div>
                        <div>
                            <p id="stepText2" class="text-xs font-semibold text-[#475569]">Data Administrator</p>
                            <p class="text-[11px] text-[#64748B]">Akun admin utama</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <div id="stepCircle3" class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 text-xs font-bold bg-[#1E293B] text-gray-500 border border-slate-800">3</div>
                        <div>
                            <p id="stepText3" class="text-xs font-semibold text-[#475569]">Tinjau & Kirim</p>
                            <p class="text-[11px] text-[#64748B]">Konfirmasi data</p>
                        </div>
                    </div>
                </div>
                <div class="mt-10 rounded-xl p-4 bg-[#1E293B] border border-slate-800">
                    <p class="text-xs font-bold mb-2 text-[#60A5FA]">Tenant Otomatis Dibuat</p>
                    <p class="text-[11px] text-[#64748B] leading-relaxed">
                        Setelah registrasi berhasil, ID Tenant unik (contoh: GRJ-XXXX) akan otomatis dibuat dan dikirim ke email Anda.
                    </p>
                </div>
            </div>
        </div>
        <a href="../auth/login.php" class="text-xs font-semibold flex items-center gap-1.5 text-[#64748B] hover:text-white pt-4 border-t border-slate-800/80 transition-colors">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Sudah punya akun? Login
        </a>
    </div>

    <div class="flex-1 flex items-center justify-center px-4 py-12 overflow-y-auto">
        <div class="w-full max-w-xl">
            <div class="lg:hidden flex items-center justify-between mb-6">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center bg-[#2563EB]">
                        <i data-lucide="building-2" class="w-4 h-4 text-white"></i>
                    </div>
                    <span class="font-bold text-sm text-[#0F172A]">SiKeuGereja</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <div id="mobileDot1" class="w-2 h-2 rounded-full bg-[#2563EB]"></div>
                    <div id="mobileDot2" class="w-2 h-2 rounded-full bg-[#E2E8F0]"></div>
                    <div id="mobileDot3" class="w-2 h-2 rounded-full bg-[#E2E8F0]"></div>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border p-6 sm:p-8 border-[#E2E8F0]">
                <div class="flex items-center gap-2 mb-6 border-b border-slate-100 pb-4">
                    <span id="stepBadge" class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-[#EFF6FF] text-[#2563EB] uppercase tracking-wide">Langkah 1 dari 3</span>
                    <span id="stepTitle" class="text-xs font-bold text-[#64748B]">Data Gereja</span>
                </div>

                <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'email_kembar'): ?>
                    <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-600 rounded-xl text-xs font-semibold flex items-center gap-2">
                        <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0"></i>
                        <span>Email administrator tersebut sudah terdaftar! Gunakan email lain.</span>
                    </div>
                <?php endif; ?>

                <form id="formRegisterProsedural" action="proses_register.php" method="POST" autocomplete="off">
                    <section id="step1" class="space-y-4">
                        <div class="mb-2">
                            <h2 class="text-xl font-bold text-[#0F172A] tracking-tight">Data Gereja</h2>
                            <p class="text-xs text-[#64748B] mt-0.5">Masukkan informasi resmi gereja Anda.</p>
                        </div>
                        <div>
                            <label for="namaGereja" class="text-xs font-semibold mb-1.5 block text-[#374151]">Nama Gereja *</label>
                            <input id="namaGereja" name="nama_gereja" type="text" placeholder="Contoh: GMIM Tondano" class="w-full px-3 py-2.5 text-xs rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/20 text-slate-800">
                            <p id="errorNamaGereja" class="hidden text-[11px] mt-1 text-[#EF4444] font-medium"></p>
                        </div>
                        <div>
                            <label for="alamat" class="text-xs font-semibold mb-1.5 block text-[#374151]">Alamat Gereja *</label>
                            <textarea id="alamat" name="alamat_gereja" rows="3" placeholder="Jl. Contoh No. 123, Kota, Provinsi" class="w-full px-3 py-2.5 text-xs rounded-xl border resize-none border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/20 text-slate-800"></textarea>
                            <p id="errorAlamat" class="hidden text-[11px] mt-1 text-[#EF4444] font-medium"></p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="telepon" class="text-xs font-semibold mb-1.5 block text-[#374151]">Nomor Telepon *</label>
                                <input id="telepon" name="telepon_gereja" type="text" placeholder="08xx-xxxx-xxxx" class="w-full px-3 py-2.5 text-xs rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/20 text-slate-800">
                                <p id="errorTelepon" class="hidden text-[11px] mt-1 text-[#EF4444] font-medium"></p>
                            </div>
                            <div>
                                <label for="emailGereja" class="text-xs font-semibold mb-1.5 block text-[#374151]">Email Gereja *</label>
                                <input id="emailGereja" name="email_gereja" type="email" placeholder="email@gereja.id" class="w-full px-3 py-2.5 text-xs rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/20 text-slate-800">
                                <p id="errorEmailGereja" class="hidden text-[11px] mt-1 text-[#EF4444] font-medium"></p>
                            </div>
                        </div>
                        <button id="nextToStep2" type="button" onclick="prosesValidasiStep1Prosedural()" class="w-full rounded-xl text-xs font-bold text-white mt-4 py-3 bg-[#2563EB] hover:bg-blue-700 flex items-center justify-center gap-1 transition-all shadow-md">
                            Lanjut ke Data Administrator <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </button>
                    </section>

                    <section id="step2" class="hidden space-y-4">
                        <div class="mb-2">
                            <h2 class="text-xl font-bold text-[#0F172A] tracking-tight">Data Administrator Utama</h2>
                            <p class="text-xs text-[#64748B] mt-0.5">Buat akun administrator utama untuk gereja Anda.</p>
                        </div>
                        <div>
                            <label for="namaAdmin" class="text-xs font-semibold mb-1.5 block text-[#374151]">Nama Lengkap *</label>
                            <input id="namaAdmin" name="nama_admin" type="text" placeholder="Nama lengkap administrator" class="w-full px-3 py-2.5 text-xs rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/20 text-slate-800">
                            <p id="errorNamaAdmin" class="hidden text-[11px] mt-1 text-[#EF4444] font-medium"></p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="usernameReg" class="text-xs font-semibold mb-1.5 block text-[#374151]">Username *</label>
                                <input id="usernameReg" name="username_admin" type="text" placeholder="Minimal 4 karakter" class="w-full px-3 py-2.5 text-xs rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/20 text-slate-800">
                                <p id="errorUsernameReg" class="hidden text-[11px] mt-1 text-[#EF4444] font-medium"></p>
                            </div>
                            <div>
                                <label for="emailAdmin" class="text-xs font-semibold mb-1.5 block text-[#374151]">Email Administrator *</label>
                                <input id="emailAdmin" name="email_admin" type="email" placeholder="email@domain.com" class="w-full px-3 py-2.5 text-xs rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/20 text-slate-800">
                                <p id="errorEmailAdmin" class="hidden text-[11px] mt-1 text-[#EF4444] font-medium"></p>
                            </div>
                        </div>
                        <div>
                            <label for="passwordReg" class="text-xs font-semibold mb-1.5 block text-[#374151]">Password *</label>
                            <div class="relative">
                                <input id="passwordReg" name="password_admin" type="password" placeholder="Minimal 8 karakter" class="w-full px-3 py-2.5 text-xs rounded-xl border pr-10 border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/20 text-slate-800">
                                <button onclick="toggleMaskPasswordProsedural('passwordReg', 'eyePasswordReg')" type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-[#94A3B8] p-1">
                                    <i id="eyePasswordReg" data-lucide="eye" class="w-4 h-4"></i>
                                </button>
                            </div>
                            <p id="errorPasswordReg" class="hidden text-[11px] mt-1 text-[#EF4444] font-medium"></p>
                        </div>
                        <div>
                            <label for="konfirmasi" class="text-xs font-semibold mb-1.5 block text-[#374151]">Konfirmasi Password *</label>
                            <div class="relative">
                                <input id="konfirmasi" type="password" placeholder="Ulangi password" class="w-full px-3 py-2.5 text-xs rounded-xl border pr-10 border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/20 text-slate-800">
                                <button onclick="toggleMaskPasswordProsedural('konfirmasi', 'eyeConfirmReg')" type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-[#94A3B8] p-1">
                                    <i id="eyeConfirmReg" data-lucide="eye" class="w-4 h-4"></i>
                                </button>
                            </div>
                            <p id="errorKonfirmasi" class="hidden text-[11px] mt-1 text-[#EF4444] font-medium"></p>
                        </div>
                        <div class="flex gap-3 pt-2">
                            <button type="button" onclick="navigasiKembaliKeStep1Prosedural()" class="flex-1 rounded-xl py-2.5 border border-[#E2E8F0] text-xs font-bold text-[#0F172A] hover:bg-slate-50">← Kembali</button>
                            <button type="button" onclick="prosesValidasiStep2Prosedural()" class="flex-1 rounded-xl py-2.5 text-xs font-bold text-white bg-[#2563EB] hover:bg-blue-700 flex items-center justify-center gap-1">Tinjau Data <i data-lucide="chevron-right" class="w-4 h-4"></i></button>
                        </div>
                    </section>

                    <section id="step3" class="hidden space-y-5">
                        <div class="mb-2">
                            <h2 class="text-xl font-bold text-[#0F172A] tracking-tight">Tinjau & Konfirmasi</h2>
                            <p class="text-xs text-[#64748B] mt-0.5">Periksa kembali data sebelum mengirim registrasi.</p>
                        </div>
                        <div class="rounded-xl border overflow-hidden border-[#E2E8F0]">
                            <div class="px-4 py-2 text-[10px] font-bold uppercase tracking-wider bg-[#F8FAFC] text-[#64748B] border-b">DATA GEREJA</div>
                            <div class="divide-y divide-[#E2E8F0] text-xs bg-white">
                                <div class="px-4 py-2.5 flex justify-between"><span class="text-[#64748B]">Nama Gereja</span><span id="reviewNamaGereja" class="font-bold text-[#0F172A]">—</span></div>
                                <div class="px-4 py-2.5 flex justify-between"><span class="text-[#64748B]">Alamat</span><span id="reviewAlamat" class="font-medium text-[#0F172A]">—</span></div>
                                <div class="px-4 py-2.5 flex justify-between"><span class="text-[#64748B]">Telepon</span><span id="reviewTelepon" class="font-medium font-mono text-[#0F172A]">—</span></div>
                                <div class="px-4 py-2.5 flex justify-between"><span class="text-[#64748B]">Email Gereja</span><span id="reviewEmailGereja" class="font-medium text-[#0F172A]">—</span></div>
                            </div>
                        </div>
                        <div class="rounded-xl border overflow-hidden border-[#E2E8F0]">
                            <div class="px-4 py-2 text-[10px] font-bold uppercase tracking-wider bg-[#F8FAFC] text-[#64748B] border-b">DATA ADMINISTRATOR UTAMA</div>
                            <div class="divide-y divide-[#E2E8F0] text-xs bg-white">
                                <div class="px-4 py-2.5 flex justify-between"><span class="text-[#64748B]">Nama</span><span id="reviewNamaAdmin" class="font-bold text-[#0F172A]">—</span></div>
                                <div class="px-4 py-2.5 flex justify-between"><span class="text-[#64748B]">Username</span><span id="reviewUsernameReg" class="font-medium font-mono text-[#0F172A]">—</span></div>
                                <div class="px-4 py-2.5 flex justify-between"><span class="text-[#64748B]">Email</span><span id="reviewEmailAdmin" class="font-medium text-[#0F172A]">—</span></div>
                                <div class="px-4 py-2.5 flex justify-between"><span class="text-[#64748B]">Password</span><span class="font-medium text-slate-400">••••••••</span></div>
                            </div>
                        </div>
                        <div class="p-4 rounded-xl bg-[#EFF6FF] border border-[#BFDBFE]">
                            <p class="text-xs font-bold mb-1 text-[#1E40AF]">Informasi Tenant</p>
                            <p class="text-[11px] text-[#2563EB] leading-relaxed">Setelah registrasi berhasil, Tenant ID unik akan otomatis dibuat. Gunakan Tenant ID tersebut untuk login.</p>
                        </div>
                        <div class="flex gap-3">
                            <button type="button" onclick="navigasiKembaliKeStep2Prosedural()" class="flex-1 rounded-xl py-2.5 border border-[#E2E8F0] text-xs font-bold text-[#0F172A] hover:bg-slate-50">← Kembali</button>
                            <button id="submitRegister" type="submit" onclick="eksekusiKirimRegistrasiProsedural(event)" class="flex-1 rounded-xl py-2.5 text-xs font-bold text-white bg-[#2563EB] hover:bg-blue-700 flex items-center justify-center gap-1.5 shadow-sm">
                                <i data-lucide="check-circle" class="w-4 h-4"></i> Daftarkan Gereja
                            </button>
                        </div>
                    </section>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/lucide@latest"></script>
<script>
    function toggleMaskPasswordProsedural(inputId, iconId) {
        const inputField = document.getElementById(inputId);
        const eyeIcon = document.getElementById(iconId);
        if (inputField.type === "password") {
            inputField.type = "text";
            eyeIcon.setAttribute("data-lucide", "eye-off");
        } else {
            inputField.type = "password";
            eyeIcon.setAttribute("data-lucide", "eye");
        }
        lucide.createIcons();
    }

    function prosesValidasiStep1Prosedural() {
        const namaGereja = document.getElementById("namaGereja").value.trim();
        const alamat = document.getElementById("alamat").value.trim();
        const telepon = document.getElementById("telepon").value.trim();
        const emailGereja = document.getElementById("emailGereja").value.trim();

        const errorNama = document.getElementById("errorNamaGereja");
        const errorAlamat = document.getElementById("errorAlamat");
        const errorTelepon = document.getElementById("errorTelepon");
        const errorEmail = document.getElementById("errorEmailGereja");

        errorNama.classList.add("hidden"); errorAlamat.classList.add("hidden");
        errorTelepon.classList.add("hidden"); errorEmail.classList.add("hidden");

        let statusValid = true;
        if (namaGereja === "") { errorNama.innerText = "Nama gereja wajib diisi!"; errorNama.classList.remove("hidden"); statusValid = false; }
        if (alamat === "") { errorAlamat.innerText = "Alamat wajib diisi!"; errorAlamat.classList.remove("hidden"); statusValid = false; }
        if (telepon === "") { errorTelepon.innerText = "Nomor telepon wajib diisi!"; errorTelepon.classList.remove("hidden"); statusValid = false; }
        if (emailGereja === "") { errorEmail.innerText = "Email wajib diisi!"; errorEmail.classList.remove("hidden"); statusValid = false; } else if (!emailGereja.includes("@")) { errorEmail.innerText = "Format email tidak valid (harus memakai simbol @)!"; errorEmail.classList.remove("hidden"); statusValid = false; }

        if (statusValid) {
            document.getElementById("step1").classList.add("hidden");
            document.getElementById("step2").classList.remove("hidden");
            document.getElementById("stepCircle1").className = "w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 text-xs font-bold bg-emerald-500 text-white border border-emerald-500";
            document.getElementById("stepCircle1").innerText = "✓";
            document.getElementById("stepCircle2").className = "w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 text-xs font-bold bg-[#2563EB] text-white border border-blue-500";
            document.getElementById("stepText2").className = "text-xs font-semibold text-[#E2E8F0]";
            document.getElementById("mobileDot2").className = "w-2 h-2 rounded-full bg-[#2563EB]";
            document.getElementById("stepBadge").innerText = "Langkah 2 dari 3";
            document.getElementById("stepTitle").innerText = "Data Administrator";
        }
    }

    function navigasiKembaliKeStep1Prosedural() {
        document.getElementById("step2").classList.add("hidden");
        document.getElementById("step1").classList.remove("hidden");
        document.getElementById("stepCircle1").className = "w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 text-xs font-bold bg-[#2563EB] text-white border border-blue-500";
        document.getElementById("stepCircle1").innerText = "1";
        document.getElementById("stepCircle2").className = "w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 text-xs font-bold bg-[#1E293B] text-gray-500 border border-slate-800";
        document.getElementById("stepText2").className = "text-xs font-semibold text-[#475569]";
        document.getElementById("mobileDot2").className = "w-2 h-2 rounded-full bg-[#E2E8F0]";
        document.getElementById("stepBadge").innerText = "Langkah 1 dari 3";
        document.getElementById("stepTitle").innerText = "Data Gereja";
    }

    function prosesValidasiStep2Prosedural() {
        const namaAdmin = document.getElementById("namaAdmin").value.trim();
        const username = document.getElementById("usernameReg").value.trim();
        const emailAdmin = document.getElementById("emailAdmin").value.trim();
        const password = document.getElementById("passwordReg").value;
        const konfirmasi = document.getElementById("konfirmasi").value;

        const errorNamaAdmin = document.getElementById("errorNamaAdmin");
        const errorUsername = document.getElementById("errorUsernameReg");
        const errorEmailAdmin = document.getElementById("errorEmailAdmin");
        const errorPassword = document.getElementById("errorPasswordReg");
        const errorKonfirmasi = document.getElementById("errorKonfirmasi");

        errorNamaAdmin.classList.add("hidden"); errorUsername.classList.add("hidden");
        errorEmailAdmin.classList.add("hidden"); errorPassword.classList.add("hidden"); errorKonfirmasi.classList.add("hidden");

        let statusValid = true;
        if (namaAdmin === "") { errorNamaAdmin.innerText = "Nama lengkap wajib diisi."; errorNamaAdmin.classList.remove("hidden"); statusValid = false; }
        if (username.length < 4) { errorUsername.innerText = "Username minimal 4 karakter."; errorUsername.classList.remove("hidden"); statusValid = false; }
        if (emailAdmin === "") { errorEmailAdmin.innerText = "Email wajib diisi."; errorEmailAdmin.classList.remove("hidden"); statusValid = false; } else if (!emailAdmin.includes("@")) { errorEmailAdmin.innerText = "Format email tidak valid (harus memakai simbol @)."; errorEmailAdmin.classList.remove("hidden"); statusValid = false; }
        if (password.length < 8) { errorPassword.innerText = "Password minimal 8 karakter."; errorPassword.classList.remove("hidden"); statusValid = false; }
        if (konfirmasi !== password) { errorKonfirmasi.innerText = "Password tidak cocok."; errorKonfirmasi.classList.remove("hidden"); statusValid = false; }

        if (statusValid) {
            document.getElementById("step2").classList.add("hidden");
            document.getElementById("step3").classList.remove("hidden");
            document.getElementById("stepCircle2").className = "w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 text-xs font-bold bg-emerald-500 text-white border border-emerald-500";
            document.getElementById("stepCircle2").innerText = "✓";
            document.getElementById("stepCircle3").className = "w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 text-xs font-bold bg-[#2563EB] text-white border border-blue-500";
            document.getElementById("stepText3").className = "text-xs font-semibold text-[#E2E8F0]";
            document.getElementById("mobileDot3").className = "w-2 h-2 rounded-full bg-[#2563EB]";
            document.getElementById("stepBadge").innerText = "Langkah 3 dari 3";
            document.getElementById("stepTitle").innerText = "Tinjau & Kirim";

            document.getElementById("reviewNamaGereja").innerText = document.getElementById("namaGereja").value;
            document.getElementById("reviewAlamat").innerText = document.getElementById("alamat").value;
            document.getElementById("reviewTelepon").innerText = document.getElementById("telepon").value;
            document.getElementById("reviewEmailGereja").innerText = document.getElementById("emailGereja").value;
            document.getElementById("reviewNamaAdmin").innerText = namaAdmin;
            document.getElementById("reviewUsernameReg").innerText = username;
            document.getElementById("reviewEmailAdmin").innerText = emailAdmin;
        }
    }

    function navigasiKembaliKeStep2Prosedural() {
        document.getElementById("step3").classList.add("hidden");
        document.getElementById("step2").classList.remove("hidden");
        document.getElementById("stepCircle2").className = "w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 text-xs font-bold bg-[#2563EB] text-white border border-blue-500";
        document.getElementById("stepCircle2").innerText = "2";
        document.getElementById("stepCircle3").className = "w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 text-xs font-bold bg-[#1E293B] text-gray-500 border border-slate-800";
        document.getElementById("stepText3").className = "text-xs font-semibold text-[#475569]";
        document.getElementById("mobileDot3").className = "w-2 h-2 rounded-full bg-[#E2E8F0]";
        document.getElementById("stepBadge").innerText = "Langkah 2 dari 3";
        document.getElementById("stepTitle").innerText = "Data Administrator";
    }

    function eksekusiKirimRegistrasiProsedural(event) {
        event.preventDefault();
        const submitBtn = document.getElementById("submitRegister");
        const form = document.getElementById("formRegisterProsedural");
        submitBtn.innerText = "Mendaftarkan...";
        submitBtn.disabled = true;
        submitBtn.classList.remove("bg-[#2563EB]");
        submitBtn.classList.add("bg-slate-500");
        setTimeout(function() { form.submit(); }, 800);
    }

    document.addEventListener("DOMContentLoaded", function() { lucide.createIcons(); });
</script>
</body>
</html><?php 
if (isset($_GET['pesan']) && $_GET['pesan'] === 'email_kembar' && $_SERVER['REQUEST_METHOD'] !== 'POST'): 
?>
    <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-600 rounded-xl text-xs font-semibold flex items-center gap-2">
        <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0"></i>
        <span>Email administrator tersebut sudah terdaftar! Gunakan email lain.</span>
    </div>
<?php endif; ?>