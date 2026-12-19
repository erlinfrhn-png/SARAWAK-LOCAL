
<?php

$folder = __DIR__ . '/images';

echo "<h2>Sarawak Lokal - Image Folder Test</h2>";

echo "Folder path: " . $folder . "<br><br>";

echo "Folder exists: ";
var_dump(is_dir($folder));

echo "<br><br>Folder writable: ";
var_dump(is_writable($folder));

echo "<br><br>Testing file creation...<br>";

$testFile = $folder . '/test_upload.txt';

$result = file_put_contents($testFile, 'PHP write test successful');

if ($result !== false) {
    echo "<h3 style='color:green'>SUCCESS: PHP can write to images folder!</h3>";
    unlink($testFile);
} else {
    echo "<h3 style='color:red'>FAILED: PHP cannot write to images folder.</h3>";
}

?>
