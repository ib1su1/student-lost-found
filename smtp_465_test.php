<?php

$host = "smtp.gmail.com";
$port = 465;

echo "Testing Gmail SMTP port 465...<br>";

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

if ($greeting === false) {
    echo "No greeting received.<br>";
} else {
    echo "Server response: " . htmlspecialchars($greeting);
}

$meta = stream_get_meta_data($socket);

if ($meta['timed_out']) {
    echo "Connection timed out.<br>";
}

fclose($socket);

?>