<?php
// Buat koneksi tanpa database dulu
$koneksi = mysqli_connect("localhost", "root", "");

if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Buat database
$sql_db = "CREATE DATABASE IF NOT EXISTS sistemkeuangangereja_db";
if (mysqli_query($koneksi, $sql_db)) {
    echo "Database berhasil dibuat.<br>";
} else {
    echo "Error membuat database: " . mysqli_error($koneksi) . "<br>";
}

// Pilih database
mysqli_select_db($koneksi, "sistemkeuangangereja_db");

// Baca isi SQL dump
$sql_file = file_get_contents("database_schema.sql");

// Eksekusi multi query
if (mysqli_multi_query($koneksi, $sql_file)) {
    do {
        // flush result sets
        if ($res = mysqli_store_result($koneksi)) {
            mysqli_free_result($res);
        }
    } while (mysqli_more_results($koneksi) && mysqli_next_result($koneksi));
    echo "Tabel berhasil diimpor!<br>";
} else {
    echo "Error impor tabel: " . mysqli_error($koneksi) . "<br>";
}

mysqli_close($koneksi);
?>
