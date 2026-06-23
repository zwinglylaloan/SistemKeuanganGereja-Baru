<?php
$files = [
    'views/profil_saya.php',
    'views/profil.php',
    'views/transparansi.php',
    'views/kategori.php',
    'views/transaksi.php',
    'views/laporan.php'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        preg_match_all('/(INSERT INTO|UPDATE|SELECT).*?;/si', $content, $matches);
        echo "--- $file ---\n";
        foreach ($matches[0] as $match) {
            if (strpos($match, 'INSERT INTO') !== false || strpos($match, 'UPDATE') !== false || strpos($match, 'SELECT') !== false) {
                // shorten the select statements
                if (strpos($match, 'SELECT') !== false && strlen($match) > 100) {
                    echo substr(trim(preg_replace('/\s+/', ' ', $match)), 0, 100) . "...\n";
                } else {
                    echo trim(preg_replace('/\s+/', ' ', $match)) . "\n";
                }
            }
        }
    }
}
?>
