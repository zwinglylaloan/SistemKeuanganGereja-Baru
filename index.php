<?php
// Memulai session jika di masa depan halaman utama ingin mendeteksi status login user
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>SiKeuGereja - Platform Pencatatan Keuangan Perangkat Lunak Multi-Gereja</title>

  <script src="https://cdn.tailwindcss.com"></script>
  
  <link rel="stylesheet" href="assets/css/style.css">
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>

<body class="min-h-screen bg-[#F8FAFC]">

  <nav class="sticky top-0 z-50 bg-white border-b border-[#E2E8F0]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between h-16">

        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-lg flex items-center justify-center bg-[#2563EB]">
            <i data-lucide="building-2" class="w-[18px] h-[18px] text-white"></i>
          </div>
          <div>
            <span class="font-bold text-sm text-[#0F172A] block leading-tight">SiKeuGereja</span>
            <span class="hidden sm:block text-[10px] text-[#64748B]">Sistem Informasi Pencatatan Keuangan Gereja Multi-Tenant</span>
          </div>
        </div>

        <div class="hidden md:flex items-center gap-6">
          <a href="#fitur" class="text-sm font-medium text-[#64748b] hover:text-blue-600 transition-colors">Fitur Sistem</a>
          <a href="#peran" class="text-sm font-medium text-[#64748b] hover:text-blue-600 transition-colors">Peran Akses</a>
          <a href="#keamanan" class="text-sm font-medium text-[#64748b] hover:text-blue-600 transition-colors">Keamanan & Audit</a>
        </div>

        <div class="hidden md:flex items-center gap-3">
          <a href="auth/login.php" class="text-sm font-semibold px-4 py-2 rounded-xl border border-[#E2E8F0] text-[#0F172A] hover:bg-slate-50 transition-colors">Masuk</a>
          <a href="tenant/register.php" class="text-sm font-semibold px-4 py-2 rounded-xl bg-[#2563EB] text-white hover:bg-blue-700 transition-all shadow-sm">Daftarkan Gereja</a>
        </div>

        <button id="mobileMenuBtn" onclick="toggleMobileNavbarProsedural()" class="md:hidden p-2 rounded-xl text-[#0F172A] hover:bg-slate-100 transition-colors">
          <i data-lucide="menu" class="w-5 h-5"></i>
        </button>

      </div>
    </div>

    <div id="mobileMenu" class="hidden md:hidden bg-white border-t border-[#E2E8F0] px-4 py-4 space-y-3 shadow-inner">
      <div class="grid grid-cols-3 gap-2 text-center pb-2 border-b border-slate-100">
        <a href="#fitur" onclick="toggleMobileNavbarProsedural()" class="text-xs font-medium text-slate-500 py-1 hover:text-blue-600">Fitur</a>
        <a href="#peran" onclick="toggleMobileNavbarProsedural()" class="text-xs font-medium text-slate-500 py-1 hover:text-blue-600">Peran</a>
        <a href="#keamanan" onclick="toggleMobileNavbarProsedural()" class="text-xs font-medium text-slate-500 py-1 hover:text-blue-600">Keamanan</a>
      </div>
      <a href="auth/login.php" class="block w-full text-center px-4 py-2.5 rounded-xl border border-[#E2E8F0] text-sm font-semibold text-[#0F172A] hover:bg-slate-50">Masuk Aplikasi</a>
      <a href="tenant/register.php" class="block w-full text-center px-4 py-2.5 rounded-xl bg-[#2563EB] text-sm font-semibold text-white hover:bg-blue-700 shadow-sm">Daftarkan Gereja Baru</a>
    </div>
  </nav>

  <section class="pt-12 pb-20 px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl mx-auto">
      <div class="text-center max-w-4xl mx-auto">
        <span class="inline-block mb-5 text-xs font-semibold px-3 py-1 rounded-md bg-[#EFF6FF] text-[#2563EB] border border-[#BFDBFE]">
          Multi-Tenant Isolation
        </span>

        <h1 class="mb-6 font-extrabold leading-tight text-[#0F172A] text-[clamp(1.75rem,4.5vw,3.25rem)] tracking-tight">
          Kelola Keuangan Gereja Secara
          <span class="text-[#2563EB]">Transparan</span>
          dan
          <span class="text-[#10B981]">Terstruktur</span>
        </h1>

        <p class="text-base sm:text-lg mb-8 max-w-2xl mx-auto text-[#64748B] leading-relaxed">
          Sistem informasi pencatatan keuangan gereja berbasis web yang mendukung fungsionalitas multi-gereja secara independen, 
          otomatisasi laporan keuangan, transparansi jemaat via QR Code, serta log audit trail dalam satu platform terisolasi.
        </p>

        <div class="flex flex-col sm:flex-row items-center justify-center gap-3.5">
          <a href="tenant/register.php" class="w-full sm:w-auto inline-flex items-center justify-center text-white px-7 py-3 rounded-xl text-sm font-bold bg-[#2563EB] hover:bg-blue-700 shadow-md shadow-blue-100 transition-all">
            Daftarkan Gereja Anda
            <i data-lucide="arrow-right" class="w-4 h-4 ml-2"></i>
          </a>

          <a href="auth/login.php" class="w-full sm:w-auto inline-flex items-center justify-center px-7 py-3 rounded-xl text-sm font-bold border border-[#E2E8F0] bg-white text-[#0F172A] hover:bg-slate-50 transition-all">
            Login Administrator
          </a>
        </div>

        <div class="mt-14 grid grid-cols-3 gap-2 sm:gap-4 max-w-lg mx-auto border-t border-slate-200/60 pt-8">
          <div class="text-center">
            <div class="text-xl sm:text-2xl font-extrabold text-[#0F172A]">100+</div>
            <div class="text-[10px] sm:text-xs mt-0.5 text-[#64748b] font-medium">Gereja Multi-Tenant</div>
          </div>
          <div class="text-center">
            <div class="text-xl sm:text-2xl font-extrabold text-[#0F172A]">Rp 2M+</div>
            <div class="text-[10px] sm:text-xs mt-0.5 text-[#64748b] font-medium">Dana Transaksi Aman</div>
          </div>
          <div class="text-center">
            <div class="text-xl sm:text-2xl font-extrabold text-[#0F172A]">99.9%</div>
            <div class="text-[10px] sm:text-xs mt-0.5 text-[#64748b] font-medium">Uptime Availability</div>
          </div>
        </div>
      </div>

      <div class="mt-14 relative">
        <div class="rounded-2xl overflow-hidden shadow-2xl border mx-auto max-w-5xl border-[#E2E8F0]">
          <div class="h-9 flex items-center px-4 gap-2 bg-[#1E293B]">
            <div class="w-3 h-3 rounded-full bg-[#EF4444]"></div>
            <div class="w-3 h-3 rounded-full bg-[#F59E0B]"></div>
            <div class="w-3 h-3 rounded-full bg-[#10B981]"></div>
            <div class="flex-1 mx-3 h-6 rounded bg-[#334155] max-w-[340px] flex items-center px-3">
              <span class="text-[10px] tracking-wide text-[#94A3B8] font-mono truncate">app.sikeugereja.id/dashboard</span>
            </div>
          </div>

          <div class="bg-white p-4 sm:p-6 overflow-x-auto">
            <div class="flex gap-4 min-w-[760px]">
              
              <div class="w-52 flex-shrink-0 rounded-xl p-4 bg-[#111827] text-slate-400 flex flex-col justify-between h-72">
                <div class="space-y-4">
                  <div class="flex items-center gap-2 pb-2 border-b border-slate-800">
                    <div class="w-6 h-6 rounded-lg flex items-center justify-center bg-[#2563EB]">
                      <i data-lucide="building-2" class="w-3 h-3 text-white"></i>
                    </div>
                    <div>
                      <p class="text-white text-[10px] font-bold">GMIM TONDANO</p>
                      <p class="text-[9px] text-blue-400 font-mono">GRJ-0001</p>
                    </div>
                  </div>
                  <div class="space-y-1 text-[11px] font-medium">
                    <span class="flex items-center gap-2 px-2 py-1.5 rounded-lg bg-[#2563EB] text-white cursor-default"><div class="w-1 h-1 rounded-full bg-white"></div>Dashboard</span>
                    <span class="flex items-center gap-2 px-2 py-1.5 rounded-lg cursor-default"><div class="w-1 h-1 rounded-full bg-slate-700"></div>Transaksi</span>
                    <span class="flex items-center gap-2 px-2 py-1.5 rounded-lg cursor-default"><div class="w-1 h-1 rounded-full bg-slate-700"></div>Laporan</span>
                    <span class="flex items-center gap-2 px-2 py-1.5 rounded-lg cursor-default"><div class="w-1 h-1 rounded-full bg-slate-700"></div>Transparansi</span>
                  </div>
                </div>
                <div class="text-[9px] bg-slate-800 p-1.5 rounded-lg flex items-center gap-2">
                  <div class="w-5 h-5 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold">P</div>
                  <div><p class="text-white font-semibold">Jhosua</p><p class="text-slate-500">Tenant Admin</p></div>
                </div>
              </div>

              <div class="flex-1 space-y-4">
                <div class="grid grid-cols-4 gap-3">
                  <div class="rounded-xl p-3 bg-[#ECFDF5] border border-emerald-100">
                    <p class="text-[10px] mb-0.5 font-medium text-[#64748B]">Total Pemasukan</p>
                    <p class="text-sm font-extrabold text-[#10B981]">Rp 25.000.000</p>
                  </div>
                  <div class="rounded-xl p-3 bg-[#FEF2F2] border border-rose-100">
                    <p class="text-[10px] mb-0.5 font-medium text-[#64748B]">Total Pengeluaran</p>
                    <p class="text-sm font-extrabold text-[#EF4444]">Rp 12.500.000</p>
                  </div>
                  <div class="rounded-xl p-3 bg-[#EFF6FF] border border-blue-100">
                    <p class="text-[10px] mb-0.5 font-medium text-[#64748B]">Saldo Akhir</p>
                    <p class="text-sm font-extrabold text-[#2563EB]">Rp 12.500.000</p>
                  </div>
                  <div class="rounded-xl p-3 bg-[#F5F3FF] border border-purple-100">
                    <p class="text-[10px] mb-0.5 font-medium text-[#64748B]">Isolasi Tenant ID</p>
                    <p class="text-sm font-bold text-[#8B5CF6] font-mono">GRJ-0001</p>
                  </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                  <div class="rounded-xl p-3 border border-[#E2E8F0]">
                    <p class="text-xs font-semibold mb-3 text-[#0F172A]">Visualisasi Tren Bulanan</p>
                    <div class="flex items-end gap-1.5 h-16 pt-2">
                      <div class="flex-1 rounded-t bg-[#BFDBFE] h-[48%]"></div>
                      <div class="flex-1 rounded-t bg-[#BBF7D0] h-[64%]"></div>
                      <div class="flex-1 rounded-t bg-[#BFDBFE] h-[44%]"></div>
                      <div class="flex-1 rounded-t bg-[#BBF7D0] h-[72%]"></div>
                      <div class="flex-1 rounded-t bg-[#BFDBFE] h-[56%]"></div>
                      <div class="flex-1 rounded-t bg-[#BBF7D0] h-[68%]"></div>
                    </div>
                  </div>

                  <div class="rounded-xl p-3 border border-[#E2E8F0] space-y-2">
                    <p class="text-xs font-semibold text-[#0F172A]">Distribusi Valid Kategori</p>
                    <div class="space-y-1.5 text-[11px]">
                      <div>
                        <div class="flex justify-between font-medium mb-0.5"><span class="text-[#64748B]">Kolekte Umum</span><span>42%</span></div>
                        <div class="h-1 bg-slate-100 rounded-full"><div class="h-1 bg-[#2563EB] rounded-full w-[42%]"></div></div>
                      </div>
                      <div>
                        <div class="flex justify-between font-medium mb-0.5"><span class="text-[#64748B]">Persepuluhan</span><span>32%</span></div>
                        <div class="h-1 bg-slate-100 rounded-full"><div class="h-1 bg-[#10B981] rounded-full w-[32%]"></div></div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

            </div>
          </div>
        </div>
      </div>

    </div>
  </section>

  <section id="fitur" class="py-20 px-4 sm:px-6 lg:px-8 bg-white border-t border-b border-slate-200/50">
    <div class="max-w-7xl mx-auto">
      <div class="text-center mb-12">
        <span class="inline-block mb-4 px-3 py-1 rounded-md bg-[#EFF6FF] text-[#2563EB] border border-[#BFDBFE] text-xs font-semibold">Fitur</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold mb-4 text-[#0F172A] tracking-tight">Semua yang Dibutuhkan Administrasi Keuangan Modern</h2>
        <p class="text-sm sm:text-base max-w-2xl mx-auto text-[#64748B] leading-relaxed">
          Arsitektur terintegrasi yang dikembangkan berdasarkan analisis dokumen kebutuhan rekayasa untuk menjaga keamanan, transparansi, dan efisiensi pelaporan gereja.
        </p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div class="rounded-2xl p-6 border border-[#E2E8F0] hover:shadow-md transition-all">
          <div class="w-11 h-11 rounded-xl flex items-center justify-center mb-4 bg-[#EFF6FF]">
            <i data-lucide="layers" class="w-5 h-5 text-[#2563EB]"></i>
          </div>
          <h3 class="font-bold mb-2 text-[#0F172A] text-base">Isolasi Multi-Tenant</h3>
          <p class="text-xs leading-relaxed text-[#64748B]">Every data item is secured. Setiap data keuangan antar-gereja diisolasi penuh menggunakan kunci unik <b>Tenant ID</b> pada database untuk jaminan privasi data.</p>
        </div>
        <div class="rounded-2xl p-6 border border-[#E2E8F0] hover:shadow-md transition-all">
          <div class="w-11 h-11 rounded-xl flex items-center justify-center mb-4 bg-[#ECFDF5]">
            <i data-lucide="edit-3" class="w-5 h-5 text-[#10B981]"></i>
          </div>
          <h3 class="font-bold mb-2 text-[#0F172A] text-base">Penyimpanan Draf Otomatis</h3>
          <p class="text-xs leading-relaxed text-[#64748B]">Sistem mengoperasikan background proses <b>Auto-Save draf</b> pencatatan transaksi setiap 30 detik untuk mencegah data hilang akibat gangguan koneksi.</p>
        </div>
        <div class="rounded-2xl p-6 border border-[#E2E8F0] hover:shadow-md transition-all">
          <div class="w-11 h-11 rounded-xl flex items-center justify-center mb-4 bg-[#F5F3FF]">
            <i data-lucide="file-text" class="w-5 h-5 text-[#8B5CF6]"></i>
          </div>
          <h3 class="font-bold mb-2 text-[#0F172A] text-base">Automated Financial Reports</h3>
          <p class="text-xs leading-relaxed text-[#64748B]">Menghasilkan Laporan Keuangan (Mingguan, Bulanan, Tahunan) secara instan. Lengkap dengan fungsionalitas ekspor file ke format PDF dan Excel.</p>
        </div>
        <div class="rounded-2xl p-6 border border-[#E2E8F0] hover:shadow-md transition-all">
          <div class="w-11 h-11 rounded-xl flex items-center justify-center mb-4 bg-[#FFFBEB]">
            <i data-lucide="qr-code" class="w-5 h-5 text-[#F59E0B]"></i>
          </div>
          <h3 class="font-bold mb-2 text-[#0F172A] text-base">QR Code Token Transparansi</h3>
          <p class="text-xs leading-relaxed text-[#64748B]">Menghasilkan enkripsi QR Code dan tautan token acak publik yang dapat diunduh guna menyebarkan lembar transparansi keuangan ke jemaat.</p>
        </div>
        <div class="rounded-2xl p-6 border border-[#E2E8F0] hover:shadow-md transition-all">
          <div class="w-11 h-11 rounded-xl flex items-center justify-center mb-4 bg-[#FEF2F2]">
            <i data-lucide="eye" class="w-5 h-5 text-[#EF4444]"></i>
          </div>
          <h3 class="font-bold mb-2 text-[#0F172A] text-base">Akses Jemaat Read-Only</h3>
          <p class="text-xs leading-relaxed text-[#64748B]">Akses panel transparansi publik yang dikunci ketat berbasis <b>Read-Only</b>, memastikan jemaat bisa melihat data tanpa hak melakukan manipulasi.</p>
        </div>
        <div class="rounded-2xl p-6 border border-[#E2E8F0] hover:shadow-md transition-all">
          <div class="w-11 h-11 rounded-xl flex items-center justify-center mb-4 bg-[#F0F9FF]">
            <i data-lucide="history" class="w-5 h-5 text-[#0EA5E9]"></i>
          </div>
          <h3 class="font-bold mb-2 text-[#0F172A] text-base">Audit Trail Log Aktivitas</h3>
          <p class="text-xs leading-relaxed text-[#64748B]">Sistem mencatat secara urut (kronologis) setiap operasi input, ubah, dan hapus transaksi yang dilakukan oleh administrator untuk audit internal.</p>
        </div>
      </div>
    </div>
  </section>

  <section id="peran" class="py-20 px-4 sm:px-6 lg:px-8 bg-[#F8FAFC]">
    <div class="max-w-7xl mx-auto">
      <div class="text-center mb-12">
        <span class="inline-block mb-4 px-3 py-1 rounded-md bg-[#EFF6FF] text-[#2563EB] border border-[#BFDBFE] text-xs font-semibold">Otorisasi Hak Akses Sistem</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold mb-4 text-[#0F172A] tracking-tight">Tiga Tingkat Otorisasi Pengguna</h2>
        <p class="text-sm sm:text-base max-w-2xl mx-auto text-[#64748B]">
          Pembatasan penugasan fungsional berdasarkan peran yang diemban untuk melindungi integritas saldo kas keuangan tempat ibadah.
        </p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-3">
          <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center font-bold text-sm">01</div>
          <h3 class="font-bold text-base text-slate-900">Administrator Utama</h3>
          <p class="text-xs text-slate-500 leading-relaxed">Pemegang kendali penuh pendaftaran identitas gereja, manajemen struktur kategori anggaran kas, serta otoritas pembuatan/penonaktifan akun staf internal.</p>
        </div>
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-3">
          <div class="w-9 h-9 rounded-xl bg-purple-600 text-white flex items-center justify-center font-bold text-sm">02</div>
          <h3 class="font-bold text-base text-slate-900">Administrator Internal</h3>
          <p class="text-xs text-slate-500 leading-relaxed">Petugas pelaksana (bendahara staf) yang memegang kewenangan harian melakukan pencatatan transaksi masuk, biaya keluar, serta mencetak berkas arsip pelaporan.</p>
        </div>
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-3">
          <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-bold text-sm">03</div>
          <h3 class="font-bold text-base text-slate-900">Jemaat / Publik Umum</h3>
          <p class="text-xs text-slate-500 leading-relaxed">Pengguna eksternal jemaat yang berhak memantau visualisasi diagram tren ringkasan kas gereja lewat pemindaian QR Code tanpa membutuhkan proses autentikasi login.</p>
        </div>
      </div>
    </div>
  </section>

  <section id="keamanan" class="py-20 px-4 sm:px-6 lg:px-8 bg-white border-t border-slate-200/50">
    <div class="max-w-7xl mx-auto">
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">

        <div class="space-y-6">
          <div>
            <span class="inline-block mb-4 px-3 py-1 rounded-md bg-[#EFF6FF] text-[#2563EB] border border-[#BFDBFE] text-xs font-semibold">Keamanan Non-Fungsional</span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0F172A] tracking-tight">Perlindungan Berlapis Berstandar Enterprise</h2>
            <p class="text-sm sm:text-base text-[#64748B] mt-2 leading-relaxed">
              Arsitektur penanganan celah eksploitasi dikembangkan sesuai instruksi pembatasan ketat sistem guna menjaga validitas kalkulasi neraca keuangan.
            </p>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs font-medium text-slate-700">
            <div class="flex items-center gap-3 p-3 border border-slate-100 rounded-xl bg-slate-50/50">
              <i data-lucide="lock" class="w-4 h-4 text-[#2563EB]"></i>
              <span>Protokol Enkripsi HTTPS</span>
            </div>
            <div class="flex items-center gap-3 p-3 border border-slate-100 rounded-xl bg-slate-50/50">
              <i data-lucide="key-round" class="w-4 h-4 text-[#2563EB]"></i>
              <span>Hashing Password Bcrypt</span>
            </div>
            <div class="flex items-center gap-3 p-3 border border-slate-100 rounded-xl bg-slate-50/50">
              <i data-lucide="timer" class="w-4 h-4 text-[#2563EB]"></i>
              <span>Auto-Logout Sesi 15 Menit</span>
            </div>
            <div class="flex items-center gap-3 p-3 border border-slate-100 rounded-xl bg-slate-50/50">
              <i data-lucide="server-crash" class="w-4 h-4 text-[#2563EB]"></i>
              <span>Pemusnahan Permanen Draf</span>
            </div>
          </div>
        </div>

        <div class="rounded-2xl p-6 sm:p-8 bg-[#0F172A] shadow-xl">
          <div class="text-center mb-6">
            <div class="w-14 h-14 rounded-2xl flex items-center justify-center mx-auto mb-3 bg-[#1E293B]">
              <i data-lucide="shield-check" class="w-7 h-7 text-[#2563EB]"></i>
            </div>
            <h3 class="text-white font-bold text-lg">Status Proteksi Perangkat Lunak</h3>
            <p class="text-xs text-[#64748B] mt-0.5">Konfigurasi batasan arsitektur sistem SiKeuGereja</p>
          </div>

          <div class="space-y-2.5 text-xs">
            <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-[#1E293B]">
              <span class="text-[#CBD5E1]">Isolasi Ruang Data Tenant (GRJ)</span>
              <span class="font-semibold text-[#10B981] flex items-center gap-1.5"><span class="w-1.5 h-1.5 bg-emerald-500 rounded-full animate-pulse"></span> Terkunci</span>
            </div>
            <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-[#1E293B]">
              <span class="text-[#CBD5E1]">Enkripsi Bcrypt Kredensial</span>
              <span class="font-semibold text-[#10B981] flex items-center gap-1.5"><span class="w-1.5 h-1.5 bg-emerald-500 rounded-full animate-pulse"></span> Terenkripsi</span>
            </div>
            <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-[#1E293B]">
              <span class="text-[#CBD5E1]">Auto-Save Draf Background Process</span>
              <span class="font-semibold text-[#10B981] flex items-center gap-1.5"><span class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span> Siklus 30s</span>
            </div>
            <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-[#1E293B]">
              <span class="text-[#CBD5E1]">Peringatan Visual Sesi Kadaluarsa</span>
              <span class="font-semibold text-amber-400 flex items-center gap-1.5"><span class="w-1.5 h-1.5 bg-amber-400 rounded-full"></span> Limit 15m</span>
            </div>
          </div>
        </div>

      </div>
    </div>
  </section>

  <section class="py-16 px-4 sm:px-6 lg:px-8 bg-[#2563EB] text-center text-white">
    <div class="max-w-3xl mx-auto space-y-6">
      <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Mulai Digitalisasi Keuangan Gereja Anda</h2>
      <p class="text-blue-100 text-sm sm:text-base max-w-xl mx-auto leading-relaxed">
        Daftarkan organisasi jemaat Anda sekarang dan dapatkan sistem manajemen pencatatan kas yang transparan, akuntabel, serta aman dari risiko kehilangan data.
      </p>

      <div class="flex flex-col sm:flex-row items-center justify-center gap-3.5 pt-2">
        <a href="tenant/register.php" class="w-full sm:w-auto inline-flex items-center justify-center bg-white text-[#2563EB] px-7 py-3 rounded-xl text-sm font-bold shadow-md hover:bg-slate-50 transition-all">
          Daftarkan Gereja Sekarang
          <i data-lucide="arrow-right" class="w-4 h-4 ml-2"></i>
        </a>
        <a href="auth/login.php" class="w-full sm:w-auto inline-flex items-center justify-center border border-white text-white px-7 py-3 rounded-xl text-sm font-bold hover:bg-blue-700 transition-all">
          Sudah Punya Akun? Masuk Aplikasi
        </a>
      </div>
    </div>
  </section>

  <footer class="bg-white border-t border-[#E2E8F0] py-8 px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-4">
      <div class="flex items-center gap-2.5">
        <div class="w-7 h-7 rounded-lg flex items-center justify-center bg-[#2563EB]">
          <i data-lucide="building-2" class="w-4 h-4 text-white"></i>
        </div>
        <span class="font-bold text-sm text-[#0F172A]">SiKeuGereja</span>
      </div>
      <p class="text-xs text-[#94A3B8] text-center sm:text-left">
        &copy; 2026 Perangkat Lunak Manajemen Akuntansi Keuangan Gereja Multi-Tenant.
    </div>
  </footer>

  <script src="https://unpkg.com/lucide@latest"></script>
  <script>
    // Prosedur 1: Inisialisasi visual ikon perpustakaan Lucide Core
    function inisialisasiKomponenIkon() {
      lucide.createIcons();
    }

    // Prosedur 2: Kontrol buka-tutup panel menu navigasi mobile pada smartphone (hamburger button)
    function toggleMobileNavbarProsedural() {
      const mobileMenuContainer = document.getElementById('mobileMenu');
      if (mobileMenuContainer.classList.contains('hidden')) {
        mobileMenuContainer.classList.remove('hidden');
      } else {
        mobileMenuContainer.classList.add('hidden');
      }
    }

    // Runtunan eksekusi utama (Main sequence) saat siklus hidup halaman termuat penuh
    document.addEventListener("DOMContentLoaded", function() {
      inisialisasiKomponenIkon();
    });
  </script>

</body>
</html>