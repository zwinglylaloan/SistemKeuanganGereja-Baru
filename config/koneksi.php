<?php
// Konfigurasi Database Lokal XAMPP
$host     = "localhost";
$username = "root";
$password = "";
$database = "sistemkeuangangereja_db"; 

// Membuat koneksi ke database MySQL
$koneksi = mysqli_connect("127.0.0.1", "root", "", "sistemkeuangangereja_db", 3307);

// Memeriksa apakah koneksi berhasil atau gagal
if (!$koneksi) {
    die("Koneksi ke database gagal: " . mysqli_connect_error());
}

// === TAMBAHKAN FUNGSI INI DI PALING BAWAH ===
function catatAktivitasSistem($koneksi, $id_user, $id_gereja, $aktivitas_teks) {
    $id_user   = (int)$id_user;
    $id_gereja = mysqli_real_escape_string($koneksi, $id_gereja);
    $aktivitas = mysqli_real_escape_string($koneksi, $aktivitas_teks);
    
    // Memasukkan data log ke tabel activity_logs sesuai struktur tabel asli Anda
    $query = "INSERT INTO activity_logs (id_user, aktivitas, waktu, id_gereja) 
              VALUES ($id_user, '$aktivitas', NOW(), '$id_gereja')";
              
    return mysqli_query($koneksi, $query);
}
?>