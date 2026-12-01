<?php

$host = "smtp.gmail.com";
$port = 587;

echo "<h2>Gmail SMTP Diagnostic</h2>";

$socket = stream_socket_client(
    "tcp://$host:$port",
    $errno,
    $errstr,
    20
);

if (!$socket) {
    die("Connection failed: " . htmlspecialchars($errstr));
}

stream_set_timeout($socket, 15);

function readSMTP($socket) {

    $response = "";

    while (($line = fgets($socket, 515)) !== false) {

        $response .= $line;

        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }

    return $response;
}

// Read Gmail greeting
echo "<h3>1. Gmail Greeting</h3>";

$greeting = readSMTP($socket);

echo "<pre>" . htmlspecialchars($greeting) . "</pre>";

// Send EHLO
echo "<h3>2. EHLO Response</h3>";

fwrite($socket, "EHLO localhost\r\n");

$ehlo = readSMTP($socket);

echo "<pre>" . htmlspecialchars($ehlo) . "</pre>";

// Request TLS
echo "<h3>3. STARTTLS Response</h3>";

fwrite($socket, "STARTTLS\r\n");

$starttls = readSMTP($socket);

echo "<pre>" . htmlspecialchars($starttls) . "</pre>";

if (strpos($starttls, "220") !== 0) {

    echo "<h3>STARTTLS was not accepted.</h3>";

} else {

    echo "<h3>4. TLS Handshake</h3>";

    $tls = stream_socket_enable_crypto(
        $socket,
        true,
        STREAM_CRYPTO_METHOD_TLS_CLIENT
    );

    if ($tls === true) {

        echo "<strong>TLS CONNECTION SUCCESSFUL!</strong>";

    } else {

        echo "<strong>TLS CONNECTION FAILED!</strong>";

    }
}

fclose($socket);

?>