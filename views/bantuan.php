<?php
// ====================================================================
// sikeugereja — MODUL PUSAT BANTUAN & PANDUAN OPERASIONAL SISTEM (HELP)
// Pendekatan: Prosedural Murni | Sesuai Spesifikasi Dokumentasi SKPL v2.1
// Hak Akses: Terbuka untuk Seluruh Pengguna Akun Pengurus Internal (Multi-Role)
// ====================================================================
session_start();
require_once '../config/koneksi.php';

// 1. Proteksi Gerbang Otentikasi Sesi Login Global
if (!isset($_SESSION['auth_sikeugereja']) || $_SESSION['auth_sikeugereja'] !== true) {
    header("Location: ../auth/login.php?pesan=belum_login");
    exit;
}

$id_gereja_aktif = $_SESSION['id_gereja'];
$role_user_aktif = $_SESSION['role']; //
$page_title      = "Pusat Bantuan";
$active_menu     = "bantuan"; //[cite: 6]

// Include komponen kerangka template pelindung layout
include '../templates/header.php';
include '../templates/sidebar_admin.php'; //[cite: 6]
?>

<div class="space-y-6">
    
    <!-- HEADER ATAS PUSAT BANTUAN -->
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Pusat Bantuan & Panduan</h1>
        <p class="text-xs text-slate-400 mt-0.5">Petunjuk operasional standarisasi tata kelola keuangan aplikasi SiKeuGereja</p>
    </div>

    <!-- CARDS DOKUMENTASI HUBUNGAN OTORITAS ROLE (SINKRON SIDEBAR BARUSAN) -->
    <div class="bg-white border border-[#E2E8F0] rounded-2xl shadow-sm p-5 sm:p-6 space-y-4">
        <h3 class="text-sm sm:text-base font-bold text-slate-900 flex items-center gap-2">
            <i data-lucide="shield-check" class="w-5 h-5 text-blue-600"></i> Matriks Hak Akses & Otoritas Akun
        </h3>
        <p class="text-xs text-slate-500 leading-relaxed">
            Sistem dirancang menggunakan arsitektur keamanan tingkat tinggi dengan pembatasan menu dinamis. Berikut adalah rincian pembagian tugas pengurus keuangan jemaat:
        </p>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
            <!-- Box Panduan Admin Utama -->
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-1.5">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 bg-blue-100 text-blue-700 rounded text-[10px] font-bold">Admin Utama</span>
                </div>
                <p class="text-[11px] text-slate-600 leading-relaxed pt-1">
                    Memegang otoritas mutlak seluruh sistem jemaat lokal. Berhak penuh mengelola mutasi kas harian, menyusun kategori pos keuangan, mencetak draf dokumen arsip laporan bulanan, mendaftarkan/menonaktifkan akun <span class="font-semibold text-slate-700">Admin Internal</span>, serta mengonfigurasi profil data jemaat.
                </p>
            </div>

            <!-- Box Panduan Admin Internal -->
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-1.5">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 bg-amber-100 text-amber-700 rounded text-[10px] font-bold">Admin Internal</span>
                </div>
                <p class="text-[11px] text-slate-600 leading-relaxed pt-1">
                    Bertugas membantu operasional pembukuan rutin harian. Diberikan hak akses khusus untuk melihat statistik dashboard, mencatat entri item data transaksi kas masuk/keluar, menyunting data pos kategori anggaran, serta menerbitkan tautan QR Code transparansi konsumsi publik jemaat.
                </p>
            </div>
        </div>
    </div>

    <!-- AKORDION PANDUAN LANGKAH OPERASIONAL (Fungsional Fitur) -->
    <div class="bg-white border border-[#E2E8F0] rounded-2xl shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50/50">
            <h3 class="text-sm sm:text-base font-bold text-slate-900">Panduan Mengatasi Masalah (FAQ)</h3>
        </div>
        
        <div class="divide-y divide-slate-100 text-xs px-4 sm:px-5">
            <!-- Item 1: Masalah Sinkronisasi Jemaat -->
            <div class="py-4 space-y-1.5">
                <h4 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span> Mengapa data di halaman Transparansi Jemaat terbaca kosong?
                </h4>
                <p class="text-slate-500 leading-relaxed pl-3.5">
                    Pastikan Anda telah mengisi data transaksi keuangan pada menu <span class="font-semibold text-slate-700">Transaksi</span> sesuai dengan bulan dan tahun berjalan saat tautan publikasi dibuat. Sistem jemaat luar membaca data mutasi kas secara real-time berdasarkan data entri aktual.
                </p>
            </div>

            <!-- Item 2: Masalah Keamanan Sesi Sesuai SKPL -->
            <div class="py-4 space-y-1.5">
                <h4 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span> Mengapa akun tiba-tiba keluar otomatis setelah beberapa menit didiamkan?
                </h4>
                <p class="text-slate-500 leading-relaxed pl-3.5">
                     <span class="font-semibold text-slate-700"></span> Website ini dibekali fitur pelindung session timeout maksimal 15 menit. Jika sistem mendeteksi tidak ada aktivitas klik, Anda akan dikeluarkan otomatis demi menjaga kerahasiaan buku jurnal kas gereja dari pihak luar.
                </p>
            </div>

            <!-- Item 3: Cara Kerja Cetak Laporan -->
            <div class="py-4 space-y-1.5">
                <h4 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span> Bagaimana cara melakukan ekspor laporan ke format PDF/Excel?
                </h4>
                <p class="text-slate-500 leading-relaxed pl-3.5">
                    Masuk ke menu <span class="font-semibold text-slate-700">Laporan</span>, tentukan rentang parameter filter dokumen yang diinginkan (Bulanan/Tahunan/Mingguan), lalu tekan tombol generate. Setelah halaman tabel rekapitulasi memuat data secara penuh, Anda dapat mengklik tombol cetak berkas arsip resmi di pojok kanan atas.
                </p>
            </div>
        </div>
    </div>

    <!-- KONTAK DUKUNGAN TEKNIS DEVELOPER TIM KELOMPOK 7 -->
    <div class="p-5 bg-blue-600 rounded-2xl text-white flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 shadow-md shadow-blue-600/10">
        <div class="space-y-1">
            <h4 class="text-sm font-bold tracking-tight">Butuh Dukungan Teknis Tambahan?</h4>
            <p class="text-[11px] text-blue-100/90 max-w-xl leading-relaxed">
                Jika Anda menemukan kendala database crash, kesalahan sistem kalkulasi mutasi nominal kas, atau ingin mengajukan perubahan struktur tabel, silakan ajukan tiket bantuan ke tim pengembang.
            </p>
        </div>
        <a href="mailto:support@sikeugereja.id?subject=Bantuan_SiKeuGereja" 
           class="bg-white hover:bg-slate-50 text-blue-600 text-xs font-black py-2 px-4 rounded-xl shadow transition-all self-start sm:self-auto flex items-center gap-1.5 flex-shrink-0">
            <i data-lucide="mail" class="w-4 h-4"></i> Hubungi Developer kelompok 7
        </a>
    </div>

</div>

<!-- Inisialisasi rendering Lucide Icons agar semua gambar menu kiri & ikon perisai menyala -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        if(typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });
</script>

<?php 
// Memanggil komponen penutup footer html modular
include '../templates/footer.php'; 
?>