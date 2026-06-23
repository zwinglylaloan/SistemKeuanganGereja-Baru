<?php
$passwords = ["", "root", "admin", "123456", "12345"];

foreach($passwords as $p) {
    echo "Testing password: '$p'\n";
    try {
        $c = @mysqli_connect('localhost', 'root', $p);
        if($c) {
            echo "SUCCESS with password: '$p'\n";
            break;
        } else {
            echo "FAILED: " . mysqli_connect_error() . "\n";
        }
    } catch (Exception $e) {
        echo "EXCEPTION: " . $e->getMessage() . "\n";
    }
}
?>
