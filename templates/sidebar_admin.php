<?php
// Mengambil data gereja pembawa relasi session aktif
$id_gereja_aktif = $_SESSION['id_gereja'];
$ambil_grj = mysqli_query($koneksi, "SELECT nama_gereja, email_gereja FROM churches WHERE id_gereja = '$id_gereja_aktif'");
$data_grj = mysqli_fetch_assoc($ambil_grj);

// Tangkap role untuk melakukan pembatasan menu dinamis (Admin Utama / Admin Internal)
$role_saat_ini = $_SESSION['role'];
?>

<aside class="hidden lg:flex flex-col w-64 flex-shrink-0 bg-[#0F172A] h-screen sticky top-0 border-r border-slate-800 z-30">
    <div class="px-5 py-5 border-b border-slate-800 flex-shrink-0">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 bg-[#2563EB]">
                <i data-lucide="building-2" class="w-5 h-5 text-white"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-white text-sm font-semibold leading-tight truncate"><?= htmlspecialchars($data_grj['nama_gereja']); ?></p>
                <p class="text-[10px] text-blue-400 font-mono tracking-wider mt-0.5"><?= $_SESSION['id_tenant_visual']; ?></p>
            </div>
        </div>
    </div>

    <div class="flex-1 overflow-y-auto overflow-x-hidden">
        <nav class="px-3 py-4 space-y-1">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 px-3 mb-2 flex-shrink-0">Menu Utama</p>
            
            <a href="dashboard_admin.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-all <?= ($active_menu == 'dashboard') ? 'bg-[#2563EB] text-white font-medium shadow-sm shadow-blue-500/10' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
                <i data-lucide="layout-dashboard" class="w-4.5 h-4.5 flex-shrink-0"></i> <span>Dashboard</span>
            </a>
            
            <a href="transaksi.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-all <?= ($active_menu == 'transaksi') ? 'bg-[#2563EB] text-white font-medium' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
                <i data-lucide="arrow-left-right" class="w-4.5 h-4.5 flex-shrink-0"></i> <span>Transaksi</span>
            </a>
            
            <a href="kategori.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-all <?= ($active_menu == 'kategori') ? 'bg-[#2563EB] text-white font-medium' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
                <i data-lucide="tag" class="w-4.5 h-4.5 flex-shrink-0"></i> <span>Kategori</span>
            </a>
            
            <a href="laporan.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-all <?= ($active_menu == 'laporan') ? 'bg-[#2563EB] text-white font-medium' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
                <i data-lucide="file-text" class="w-4.5 h-4.5 flex-shrink-0"></i> <span>Laporan</span>
            </a>
            
            <a href="transparansi.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-all <?= ($active_menu == 'transparansi') ? 'bg-[#2563EB] text-white font-medium' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
                <i data-lucide="qr-code" class="w-4.5 h-4.5 flex-shrink-0"></i> <span>Transparansi Jemaat</span>
            </a>

            <?php if ($role_saat_ini === 'Admin Utama'): ?>
                <div class="pt-3 mt-3 border-t border-slate-800/60 flex-shrink-0">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 px-3 mb-1.5">Otoritas Sistem</p>
                </div>
                
                <a href="pengguna.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-all <?= ($active_menu == 'pengguna') ? 'bg-[#2563EB] text-white font-medium' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
                    <i data-lucide="users" class="w-4.5 h-4.5 flex-shrink-0"></i> <span>Pengguna Internal</span>
                </a>

                <a href="profil.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-all <?= ($active_menu == 'profil') ? 'bg-[#2563EB] text-white font-medium' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
                    <i data-lucide="settings" class="w-4.5 h-4.5 flex-shrink-0"></i> <span>Profil Gereja</span>
                </a>

                <a href="log_aktivitas.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-all <?= ($active_menu == 'log') ? 'bg-[#2563EB] text-white font-medium' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
                    <i data-lucide="activity" class="w-4.5 h-4.5 flex-shrink-0"></i> <span>Log Aktivitas</span>
                </a>
            <?php endif; ?>

            <a href="bantuan.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-all <?= ($active_menu == 'bantuan') ? 'bg-[#2563EB] text-white font-medium' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
                <i data-lucide="help-circle" class="w-4.5 h-4.5 flex-shrink-0"></i> <span>Bantuan</span>
            </a>
        </nav>
    </div>

    <div class="px-3 py-4 border-t border-slate-800 flex-shrink-0 bg-[#0F172A]">
        <div class="flex items-center gap-3 px-3 py-2.5 bg-slate-800/60 rounded-xl mb-3 min-w-0">
            <div class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center text-xs font-bold font-mono flex-shrink-0">
                <?= strtoupper(substr($_SESSION['nama'], 0, 2)); ?>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-semibold text-white truncate"><?= htmlspecialchars($_SESSION['nama']); ?></p>
                <p class="text-[10px] text-slate-400 truncate"><?= htmlspecialchars($role_saat_ini); ?></p>
            </div>
        </div>
        <a href="../auth/logout.php" class="flex items-center gap-3 px-3 py-2 text-xs font-medium text-red-400 hover:bg-red-950/40 hover:text-red-300 rounded-lg transition-all w-full flex-shrink-0">
            <i data-lucide="log-out" class="w-4 h-4 flex-shrink-0"></i> <span>Keluar</span>
        </a>
    </div>
</aside>

<div id="mobileSidebarOverlay" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex lg:hidden">
    <div class="w-64 bg-[#0F172A] h-full flex flex-col shadow-2xl animate-in slide-in-from-left duration-200">
        <div class="px-5 py-5 border-b border-slate-800 flex justify-between items-center flex-shrink-0">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center bg-[#2563EB]">
                    <i data-lucide="building-2" class="w-4.5 h-4.5 text-white"></i>
                </div>
                <span class="font-bold text-sm text-white tracking-wide">SiKeuGereja</span>
            </div>
            <button type="button" onclick="toggleMobileMenuProsedural()" class="p-1 rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto overflow-x-hidden">
            <nav class="px-3 py-4 space-y-1">
                <a href="dashboard_admin.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs <?= ($active_menu == 'dashboard') ? 'bg-[#2563EB] text-white font-medium' : 'text-slate-400'; ?>"><i data-lucide="layout-dashboard" class="w-4 h-4"></i> Dashboard</a>
                <a href="transaksi.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs <?= ($active_menu == 'transaksi') ? 'bg-[#2563EB] text-white font-medium' : 'text-slate-400'; ?>"><i data-lucide="arrow-left-right" class="w-4 h-4"></i> Transaksi</a>
                <a href="kategori.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs <?= ($active_menu == 'kategori') ? 'bg-[#2563EB] text-white font-medium' : 'text-slate-400'; ?>"><i data-lucide="tag" class="w-4 h-4"></i> Kategori</a>
                <a href="laporan.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs <?= ($active_menu == 'laporan') ? 'bg-[#2563EB] text-white font-medium' : 'text-slate-400'; ?>"><i data-lucide="file-text" class="w-4 h-4"></i> Laporan</a>
                <a href="transparansi.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs <?= ($active_menu == 'transparansi') ? 'bg-[#2563EB] text-white font-medium' : 'text-slate-400'; ?>"><i data-lucide="qr-code" class="w-4 h-4"></i> Transparansi Jemaat</a>
                
                <?php if ($role_saat_ini == 'Admin Utama'): ?>
                    <a href="pengguna.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs <?= ($active_menu == 'pengguna') ? 'bg-[#2563EB] text-white font-medium' : 'text-slate-400'; ?>"><i data-lucide="users" class="w-4 h-4"></i> Pengguna Internal</a>
                    <a href="profil.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs <?= ($active_menu == 'profil') ? 'bg-[#2563EB] text-white font-medium' : 'text-slate-400'; ?>"><i data-lucide="settings" class="w-4 h-4"></i> Profil Gereja</a>
                    <a href="log_aktivitas.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs <?= ($active_menu == 'log') ? 'bg-[#2563EB] text-white font-medium' : 'text-slate-400'; ?>"><i data-lucide="activity" class="w-4 h-4"></i> Log Aktivitas</a>
                <?php endif; ?>

                <a href="bantuan.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs <?= ($active_menu == 'bantuan') ? 'bg-[#2563EB] text-white font-medium' : 'text-slate-400'; ?>"><i data-lucide="help-circle" class="w-4 h-4"></i> Bantuan</a>
            </nav>
        </div>

        <div class="px-3 py-4 border-t border-slate-800 flex-shrink-0">
            <div class="flex items-center gap-3 px-3 py-2.5 bg-slate-800/60 rounded-xl mb-3 min-w-0">
                <div class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center text-xs font-bold font-mono">
                    <?= strtoupper(substr($_SESSION['nama'], 0, 2)); ?>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold text-white truncate"><?= htmlspecialchars($_SESSION['nama']); ?></p>
                    <p class="text-[10px] text-slate-400 truncate"><?= htmlspecialchars($role_saat_ini); ?></p>
                </div>
            </div>
            <a href="../auth/logout.php" class="flex items-center gap-3 px-3 py-2 text-xs font-medium text-red-400 hover:bg-red-950/40 hover:text-red-300 rounded-lg transition-all w-full">
                <i data-lucide="log-out" class="w-4 h-4"></i> <span>Keluar</span>
            </a>
        </div>
    </div>
</div>

<div class="flex-1 flex flex-col min-w-0 min-h-screen">
    
    <header class="h-16 bg-white border-b border-[#E2E8F0] flex items-center justify-between px-4 sm:px-6 flex-shrink-0 sticky top-0 z-40">
        <div class="flex items-center gap-3 min-w-0">
            <button type="button" onclick="toggleMobileMenuProsedural()" class="p-2 -ml-2 text-slate-600 hover:bg-slate-50 rounded-xl lg:hidden transition-all" aria-label="Buka Menu">
                <i data-lucide="menu" class="w-5 h-5"></i>
            </button>

            <div class="text-sm font-medium text-slate-500 hidden sm:flex items-center gap-2 min-w-0">
                <span>Beranda</span> <i data-lucide="chevron-right" class="w-3.5 h-3.5 flex-shrink-0"></i> <span class="text-slate-900 font-semibold truncate"><?= $page_title; ?></span>
            </div>
        </div>

        <div class="flex items-center gap-2 sm:gap-4 flex-shrink-0">
            <span class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-600 border border-emerald-100">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Semua sistem normal
            </span>

            <button type="button" onclick="bukaModalPencarianProsedural()" class="flex items-center gap-2 px-3 py-1.5 text-xs text-slate-400 border border-slate-200 bg-slate-50 rounded-xl hover:bg-slate-100 transition-all w-24 sm:w-48 text-left">
                <i data-lucide="search" class="w-3.5 h-3.5 flex-shrink-0"></i>
                <span class="flex-1 truncate">Cari...</span>
                <kbd class="hidden sm:inline-block font-mono text-[9px] px-1 bg-white border rounded">Ctrl K</kbd>
            </button>

            <div class="relative">
                <button type="button" onclick="toggleDropdownNotifikasi()" class="p-2 text-slate-500 hover:bg-slate-50 rounded-xl relative transition-all">
                    <i data-lucide="bell" class="w-5 h-5"></i>
                    <span class="absolute top-1 right-1 w-3.5 h-3.5 bg-red-500 text-white text-[8px] font-bold rounded-full flex items-center justify-center">1</span>
                </button>
                <div id="dropNotifikasi" class="hidden absolute -right-16 sm:right-0 mt-2 w-72 sm:w-80 bg-white border border-slate-200 rounded-2xl shadow-xl py-2 z-50 text-xs">
                    <div class="px-4 py-2 font-bold text-slate-900 border-b border-slate-100 flex justify-between items-center">
                        <span>Notifikasi Keuangan</span>
                    </div>
                    <div class="divide-y divide-slate-50 max-h-48 overflow-y-auto">
                        <div class="p-3 hover:bg-slate-50 flex gap-2.5">
                            <div class="w-6 h-6 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0"><i data-lucide="check" class="w-3.5 h-3.5"></i></div>
                            <p class="text-slate-600 text-[11px]"><span class="font-semibold text-slate-800">Sistem Berjalan</span> Sinkronisasi draf transaksi aman.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div onclick="document.getElementById('modalSessionTimeoutWarning').classList.remove('hidden')" class="flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-blue-50 text-blue-600 font-mono text-xs font-bold cursor-pointer hover:bg-blue-100 transition-all">
                <i data-lucide="clock" class="w-3.5 h-3.5 flex-shrink-0"></i> <span id="navTimerDisplay" class="text-[11px] sm:text-xs">15:00</span>
            </div>

            <div class="relative">
                <button type="button" onclick="toggleDropdownProfil()" class="flex items-center gap-1.5 p-1 hover:bg-slate-50 rounded-full transition-all focus:outline-none">
                    <div class="w-7 h-7 rounded-full bg-blue-600 text-white flex items-center justify-center text-xs font-bold font-mono">
                        <?= strtoupper(substr($_SESSION['nama'], 0, 2)); ?>
                    </div>
                </button>
                
                <div id="dropProfil" class="hidden absolute right-0 mt-2 w-48 bg-white border border-slate-200 rounded-2xl shadow-xl py-2 z-50 text-xs animate-in fade-in slide-in-from-top-1 duration-150">
                    <div class="px-4 py-2 border-b border-slate-100 bg-slate-50/50 rounded-t-2xl">
                        <p class="font-bold text-slate-800 truncate"><?= htmlspecialchars($_SESSION['nama']); ?></p>
                        <p class="text-[10px] text-slate-400 truncate mt-0.5"><?= htmlspecialchars($role_saat_ini); ?></p>
                    </div>
                    <div class="p-1 space-y-0.5">
                        <a href="profil_saya.php" class="flex items-center gap-2.5 px-3 py-2 text-slate-600 hover:bg-slate-50 hover:text-slate-900 rounded-xl transition-all">
                            <i data-lucide="user" class="w-4 h-4 text-slate-400 flex-shrink-0"></i> Profil Saya
                        </a>
                        <a href="bantuan.php" class="flex items-center gap-2.5 px-3 py-2 text-slate-600 hover:bg-slate-50 hover:text-slate-900 rounded-xl transition-all">
                            <i data-lucide="help-circle" class="w-4 h-4 text-slate-400 flex-shrink-0"></i> Bantuan Sistem
                        </a>
                        <div class="border-t border-slate-100 my-1"></div>
                        <a href="../auth/logout.php" class="flex items-center gap-2.5 px-3 py-2 text-red-500 hover:bg-red-50 rounded-xl transition-all font-medium">
                            <i data-lucide="log-out" class="w-4 h-4 flex-shrink-0"></i> Keluar Aplikasi
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>
    
    <main class="flex-1 p-4 sm:p-6 bg-[#F8FAFC]">