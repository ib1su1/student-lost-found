<?php

$host = "smtp.gmail.com";
$port = 465;

echo "Testing Gmail secure SMTP connection...<br>";

$socket = stream_socket_client(
    "ssl://$host:$port",
    $errno,
    $errstr,
    20
);

if (!$socket) {
    die("TLS connection failed: $errstr ($errno)");
}

echo "Secure TLS connection successful!<br>";

stream_set_timeout($socket, 15);

$greeting = fgets($socket, 515);

if ($greeting === false) {
    echo "No Gmail greeting received.<br>";
} else {
    echo "Gmail greeting: " . htmlspecialchars($greeting);
}

fclose($socket);

?>