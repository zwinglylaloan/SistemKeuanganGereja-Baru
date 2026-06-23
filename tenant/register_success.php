<?php
session_start();
// Proteksi halaman: Jika tidak ada session id_tenant yang sah, tendang paksa ke beranda
if (!isset($_SESSION['id_tenant_baru'])) {
    header("Location: ../index.php");
    exit;
}

$tenant_id_cetak = $_SESSION['id_tenant_baru'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Berhasil - SiKeuGereja</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-[#F8FAFC] min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-white border border-[#E2E8F0] rounded-2xl p-6 sm:p-8 shadow-sm text-center space-y-6">
        
        <div class="w-14 h-14 bg-emerald-50 border border-emerald-100 rounded-full flex items-center justify-center mx-auto text-emerald-500">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-7 h-7">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
            </svg>
        </div>

        <div class="space-y-2">
            <h2 class="text-xl font-extrabold text-[#0F172A] tracking-tight">Registrasi Berhasil!</h2>
            <p class="text-xs sm:text-sm text-[#64748B] leading-relaxed px-2">
                Gereja Anda telah berhasil terdaftar. Tenant ID unik telah dibuat dan dikirim ke email Anda. Silakan login menggunakan akun administrator yang telah dibuat.
            </p>
        </div>

        <div class="bg-[#EFF6FF] border border-[#BFDBFE] rounded-xl p-4 space-y-1">
            <p class="text-[10px] font-semibold text-[#2563EB] tracking-wide uppercase">Tenant ID Anda</p>
            <p class="text-xl font-extrabold text-[#2563EB] font-mono tracking-wider"><?= htmlspecialchars($tenant_id_cetak); ?></p>
            <p class="text-[10px] text-[#64748B]">Simpan ID ini untuk digunakan saat login</p>
        </div>

        <a href="../auth/login.php" class="w-full inline-flex items-center justify-center text-white font-bold py-3 px-4 rounded-xl text-xs bg-[#2563EB] hover:bg-blue-700 transition-all shadow-sm">
            Lanjut ke Halaman Login
        </a>
    </div>

</body>
</html>
<?php 
// Perbaikan: Hapus session di akhir setelah teks HTML di atas berhasil merender datanya
unset($_SESSION['id_tenant_baru']); 
?>