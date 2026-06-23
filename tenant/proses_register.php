<?php
// ====================================================================
// sikeugereja — PROCESS REGISTER ENGINE WITH SMTP REAL EMAIL INTEGRATION
// Pendekatan: Prosedural Murni | Sesuai Spesifikasi SKPL Kelompok 7
// REVISI: Integrasi SMTP Gmail Nyata Pembuat Tenant ID Otomatis
// ====================================================================

// 1. Memulai session untuk melempar parameter Tenant ID ke halaman sukses
session_start();

// 2. Memanggil koneksi database dari folder config
require_once '../config/koneksi.php';

// 3. Memastikan file ini hanya bisa dieksekusi jika ada kiriman form (Method POST)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Tangkap data Langkah 1 (Data Gereja) dan bersihkan dari karakter berbahaya (SQL Injection)
    $nama_gereja   = mysqli_real_escape_string($koneksi, $_POST['nama_gereja']);
    $alamat_gereja = mysqli_real_escape_string($koneksi, $_POST['alamat_gereja']);
    $telepon_gereja= mysqli_real_escape_string($koneksi, $_POST['telepon_gereja']);
    $email_gereja  = mysqli_real_escape_string($koneksi, $_POST['email_gereja']);
    
    // Tangkap data Langkah 2 (Data Administrator)
    $nama_admin    = mysqli_real_escape_string($koneksi, $_POST['nama_admin']);
    $username_admin= mysqli_real_escape_string($koneksi, $_POST['username_admin']);
    $email_admin   = mysqli_real_escape_string($koneksi, $_POST['email_admin']);
    
    // Enkripsi password menggunakan BCRYPT
    $password_asli = $_POST['password_admin'];
    $password_hash = password_hash($password_asli, PASSWORD_BCRYPT);

    // 4. VALIDASI: Cek apakah email administrator sudah pernah terdaftar sebelumnya
    $cek_email  = "SELECT id_user FROM users WHERE email = '$email_admin'";
    $hasil_cek  = mysqli_query($koneksi, $cek_email);

    if (mysqli_num_rows($hasil_cek) > 0) {
        // Jika email kembar, kembalikan ke register.php dan beri notifikasi error
        header("Location: register.php?pesan=email_kembar");
        exit;
    }

    // 5. PROSEDUR TRANSACTIONAL QUERY 
    
    // Langkah A: Masukkan data jemaat organisasi ke tabel churches
    $query_gereja = "INSERT INTO churches (nama_gereja, alamat, no_telp, email_gereja, created_at, updated_at) 
                     VALUES ('$nama_gereja', '$alamat_gereja', '$telepon_gereja', '$email_gereja', NOW(), NOW())";
    $sukses_gereja = mysqli_query($koneksi, $query_gereja);

    if (!$sukses_gereja) {
        die("Gagal menyimpan data ke tabel churches: " . mysqli_error($koneksi));
    }

    // AMBIL NILAI ID_GEREJA (INT) YANG BARU SAJA DIHASILKAN
    $id_gereja_baru = mysqli_insert_id($koneksi);

    // Langkah B: Masukkan kredensial ke tabel `users` menggunakan ID angka hasil increment di atas
    $query_user = "INSERT INTO users (nama, username, email, password, role, id_gereja, status_akun, created_at, updated_at)
                   VALUES ('$nama_admin', '$username_admin', '$email_admin', '$password_hash', 'Admin Utama', '$id_gereja_baru', 'Aktif', NOW(), NOW())";
    $sukses_user = mysqli_query($koneksi, $query_user);

    if (!$sukses_user) {
        die("Gagal menyimpan data ke tabel users: " . mysqli_error($koneksi));
    }

    // AMBIL NILAI ID_USER YANG BARU SAJA DIHASILKAN UNTUK AKSI AUDIT LOG
    $id_user_baru = mysqli_insert_id($koneksi);

    // Format ID Gereja menjadi string visual "GRJ-XXXX" (Contoh: GRJ-0009)
    $tenant_id_visual = "GRJ-" . str_pad($id_gereja_baru, 4, "0", STR_PAD_LEFT);

    // -----------------------------------------------------------------
    // 6. LANGKAH AUTOMATION EMAIL: Kirim Bukti Tenant ID Ke Email Nyata
    // -----------------------------------------------------------------
    // Panggil berkas pembantu SMTP mailer kita
    require_once '../config/mail_helper.php';

    $subjek_email = "Registrasi Sukses — Kode Tenant ID Aplikasi SiKeuGereja";
    $pesan_html = "
        <div style='font-family: sans-serif; padding: 25px; color: #333; background-color: #F8FAFC; border-radius: 12px; max-width: 600px; margin: 0 auto; border: 1px solid #E2E8F0;'>
            <h2 style='color: #2563EB; font-weight: 800; margin-bottom: 4px; margin-top: 0;'>Selamat Datang di SiKeuGereja!</h2>
            <p style='font-size: 13px; color: #64748B; margin-top: 0;'>Pendaftaran akun jemaat organisasi Anda telah berhasil kami verifikasi.</p>
            <hr style='border: none; border-top: 1px solid #E2E8F0; margin: 20px 0;'>
            
            <p style='font-size: 14px;'>Halo <strong>{$nama_admin}</strong>,</p>
            <p style='font-size: 14px;'>Gereja Anda (<strong>{$nama_gereja}</strong>) kini telah aktif di platform kami. Berikut adalah kredensial identitas organisasi jemaat Anda:</p>
            
            <div style='background: #EFF6FF; border: 1px solid #BFDBFE; padding: 18px; border-radius: 10px; margin: 20px 0; text-align: center;'>
                <span style='font-size: 11px; color: #2563EB; font-weight: bold; display: block; letter-spacing: 0.05em; text-transform: uppercase; margin-bottom: 4px;'>KODE TENANT ID LOGIN ANDA</span>
                <strong style='font-size: 24px; color: #2563EB; font-family: monospace; letter-spacing: 1px;'>{$tenant_id_visual}</strong>
            </div>
            
            <p style='font-size: 12px; color: #64748B; line-height: 1.6;'>
                * <strong>Penting:</strong> Simpan Tenant ID di atas dengan baik. Kode ini wajib dimasukkan di halaman login utama bersamaan dengan username Anda (<strong>{$username_admin}</strong>) dan kata sandi yang telah dibuat.
            </p>
            <hr style='border: none; border-top: 1px solid #E2E8F0; margin: 20px 0;'>
            <p style='font-size: 11px; color: #94A3B8; text-align: center; margin-bottom: 0;'>Email ini dikirim otomatis oleh Sistem Administrasi Finansial SiKeuGereja.</p>
        </div>
    ";

    // Trigger pengiriman email lewat fungsi helper prosedural
    kirimEmailSistemProsedural($email_admin, $nama_admin, $subjek_email, $pesan_html);

    // -----------------------------------------------------------------
    // 7. LANGKAH LOG SYSTEM: Rekam Riwayat Pendaftaran ke Audit Trail (KnF16)
    // -----------------------------------------------------------------
    $log_aktivitas = "Registrasi Mandiri Tenant Baru Sukses: " . $tenant_id_visual . " (" . $nama_gereja . ")";
    mysqli_query($koneksi, "INSERT INTO activity_logs (id_user, aktivitas, waktu, id_gereja) VALUES ($id_user_baru, '$log_aktivitas', NOW(), $id_gereja_baru)");

    // Simpan hasil format cetak Tenant ID ke dalam session untuk dibaca register_success.php
    $_SESSION['id_tenant_baru'] = $tenant_id_visual;

    // 8. Alihkan halaman ke lembar sukses yang benar (register_success.php)
    header("Location: register_success.php");
    exit;

} else {
    header("Location: ../index.php");
    exit;
}
?>