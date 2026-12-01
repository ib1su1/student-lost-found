<?php

$host = "smtp.gmail.com";
$port = 587;

echo "Testing PHP SMTP connection...\n";

$socket = fsockopen($host, $port, $errno, $errstr, 15);

if (!$socket) {
    echo "Connection failed: $errstr ($errno)\n";
    exit;
}

echo "TCP connection successful!\n";

stream_set_timeout($socket, 15);

$greeting = fgets($socket, 515);

if ($greeting === false) {
    echo "No Gmail greeting received.\n";
} else {
    echo "Gmail says: " . $greeting;
}

$info = stream_get_meta_data($socket);

if ($info["timed_out"]) {
    echo "Connection timed out.\n";
}

fclose($socket);

?>