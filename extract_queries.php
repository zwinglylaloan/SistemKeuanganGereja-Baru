<?php
$dir = new RecursiveDirectoryIterator('.');
$iterator = new RecursiveIteratorIterator($dir);
$queries = [];

foreach ($iterator as $file) {
    if (pathinfo($file, PATHINFO_EXTENSION) == 'php') {
        $content = file_get_contents($file);
        preg_match_all('/(?:SELECT|INSERT INTO|UPDATE|DELETE FROM)\s+.*?(?=\s+WHERE|\s+VALUES|\s*\"|\s*\'|;)/si', $content, $matches);
        if (!empty($matches[0])) {
            $queries[] = "\n--- " . $file->getPathname() . " ---";
            foreach ($matches[0] as $match) {
                $queries[] = trim(preg_replace('/\s+/', ' ', $match));
            }
        }
    }
}
file_put_contents('queries_dump.txt', implode("\n", $queries));
echo "Done extracting queries.";
?>
