<?php
// 1. Memulai session untuk menyimpan data login pengguna jika sukses
session_start();

// 2. Memanggil koneksi database dari folder config
require_once '../config/koneksi.php';

// 3. Memastikan file ini hanya bisa dieksekusi jika ada kiriman form login (Method POST)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Tangkap data kiriman form login dan bersihkan dari karakter berbahaya (SQL Injection)
    $tenant_input         = mysqli_real_escape_string($koneksi, $_POST['id_grid_atau_tenant_id'] ?? $_POST['id_gereja']);
    $username_atau_email  = mysqli_real_escape_string($koneksi, $_POST['username_atau_email']);
    $password_input       = $_POST['password'];

    // 4. PENYESUAIAN MULTI-TENANCY ARSITEKTUR (Sesuai Struktur SQL Kamu)
    // Karena id_gereja di database kamu bertipe INT (1, 2, dst.), kita harus memotong 
    // string inputan seperti "GRJ-0001" menjadi angka murni "1".
    if (strpos($tenant_input, 'GRJ-') === 0) {
        $id_gereja_bersih = (int) substr($tenant_input, 4);
    } else {
        $id_gereja_bersih = (int) $tenant_input;
    }

    // 5. QUERY: Cari user berdasarkan Username ATAU Email tanpa filter Tenant ID dulu
    $query_user = "SELECT * FROM `users` WHERE (`username` = '$username_atau_email' OR `email` = '$username_atau_email')";
    $result_user = mysqli_query($koneksi, $query_user);

    if ($result_user && mysqli_num_rows($result_user) > 0) {
        $user_data = null;
        $tenant_match = false;
        
        while ($row = mysqli_fetch_assoc($result_user)) {
            if ($row['id_gereja'] == $id_gereja_bersih) {
                $user_data = $row;
                $tenant_match = true;
                break;
            }
        }
        
        // Cek apakah ada Tenant yang cocok
        if (!$tenant_match) {
            header("Location: login.php?pesan=tenant_beda");
            exit;
        }

        // 6. VALIDASI STATUS AKUN
        if ($user_data['status_akun'] == 'Nonaktif') {
            header("Location: login.php?pesan=nonaktif");
            exit;
        }

        // 7. VERIFIKASI PASSWORD MENGGUNAKAN HASH BCRYPT
        if (password_verify($password_input, $user_data['password'])) {
            
            // JIKA COCOK: Daftarkan identitas data login ke dalam Session PHP global
            $_SESSION['auth_sikeugereja'] = true;
            $_SESSION['id_user']          = $user_data['id_user'];
            $_SESSION['nama']             = $user_data['nama'];
            $_SESSION['username']         = $user_data['username'];
            $_SESSION['email']            = $user_data['email'];
            $_SESSION['role']             = $user_data['role']; 
            $_SESSION['id_gereja']        = $user_data['id_gereja']; 

            // Format ID Gereja menjadi string visual "GRJ-XXXX" untuk dipajang di Sidebar/Dashboard aplikasi
            $_SESSION['id_tenant_visual'] = "GRJ-" . str_pad($user_data['id_gereja'], 4, "0", STR_PAD_LEFT);

            // 8. UPDATE TIMESTAMPS LAST LOGIN (Mencatat waktu masuk terakhir ke database)
            $id_user_aktif = $user_data['id_user'];
            $update_login  = "UPDATE `users` SET `last_login` = NOW() WHERE `id_user` = '$id_user_aktif'";
            mysqli_query($koneksi, $update_login);

            // 9. LOG AUDIT TRAIL AKTIVITAS (Sesuai spesifikasi tabel activity_logs kamu)
            $aktivitas_text = "Pengguna " . $user_data['nama'] . " berhasil melakukan otentikasi masuk sistem.";
            $query_log = "INSERT INTO `activity_logs` (`id_user`, `aktivitas`, `waktu`, `id_gereja`) 
                          VALUES ('$id_user_aktif', '$aktivitas_text', NOW(), '$id_gereja_bersih')";
            mysqli_query($koneksi, $query_log);

            // ====================================================================
            // 10. REVISI PERBAIKAN: SATUKAN GERBANG ALUR REDIRECT LOGIN GABUNGAN
            // ====================================================================
            header("Location: ../views/dashboard_admin.php");
            exit;
        } else {
            // Jika Password Salah
            header("Location: login.php?pesan=password_salah");
            exit;
        }
    } else {
        // Jika Username tidak ditemukan (Palsu)
        header("Location: login.php?pesan=username_palsu");
        exit;
    }

} else {
    // Jika ada yang mencoba mengakses berkas ini secara paksa tanpa form, usir balik ke beranda utama
    header("Location: ../index.php");
    exit;
}
?>