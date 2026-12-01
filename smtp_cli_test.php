<?php

$host = "smtp.gmail.com";
$port = 587;

echo "Testing Gmail SMTP connection...<br>";

$socket = stream_socket_client(
    "tcp://$host:$port",
    $errno,
    $errstr,
    15
);

if (!$socket) {
    die("Connection failed: $errstr ($errno)");
}

echo "TCP connection successful!<br>";

stream_set_timeout($socket, 15);

$greeting = fgets($socket, 515);

echo "Gmail Greeting: ";

if ($greeting === false) {
    echo "No greeting received.<br>";
} else {
    echo htmlspecialchars($greeting) . "<br>";
}

$meta = stream_get_meta_data($socket);

if ($meta['timed_out']) {
    echo "Connection timed out while waiting for greeting.<br>";
}

fclose($socket);

?>