<?php
$host = 'fb.com';
$port = 80;

$fp = @fsockopen($host, $port, $errno, $errstr, 10);

echo "<h2>Test monitorowania usług</h2>";
echo "Host: " . htmlspecialchars($host) . "<br>";
echo "Port: " . $port . "<br>";

if ($fp) {
    echo "<h3 style='color:green'>OK – połączenie działa</h3>";
    fclose($fp);
} else {
    echo "<h3 style='color:red'>Awaria połączenia</h3>";
    echo "Błąd: " . htmlspecialchars($errstr) . "<br>";
    echo "Kod błędu: " . $errno;
}
?>
