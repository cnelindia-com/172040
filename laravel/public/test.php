<?php
$host = "smtpout.secureserver.net";
$port = 465;
$timeout = 20;

$fp = fsockopen($host, $port, $errno, $errstr, $timeout);

if (!$fp) {
    echo "Connection failedsss: $errstr ($errno)";
} else {
    echo "Connected successfully to $host:$port";
    fclose($fp);
}
?>