<?php

/**
 * Router for PHP's built-in server: a chunked answer with the protocol of the request
 */

header('Transfer-Encoding: chunked');
foreach (['protocol: ', $_SERVER['SERVER_PROTOCOL']] as $chunk) {
    echo dechex(strlen($chunk)), "\r\n", $chunk, "\r\n";
}
echo "0\r\n\r\n";
