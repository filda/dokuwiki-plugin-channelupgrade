<?php

namespace dokuwiki\plugin\channelupgrade\test;

use dokuwiki\plugin\channelupgrade\HTTP\DokuHTTPClient;
use DokuWikiTest;

/**
 * @group plugin_channelupgrade
 * @group plugins
 */
class DokuHTTPClientTest extends DokuWikiTest
{
    /** @var resource|null */
    protected $server;

    public function tearDown(): void
    {
        if ($this->server) {
            proc_terminate($this->server);
            proc_close($this->server);
        }
        parent::tearDown();
    }

    public function testReadsChunkedAnswersToHttp11Requests(): void
    {
        $url = $this->startServer();
        $http = new DokuHTTPClient();
        $http->proxy_host = '';

        $this->assertSame('protocol: HTTP/1.1', $http->get($url), $http->error);
        $this->assertSame('protocol: HTTP/1.1', $http->get($url), 'second request: ' . $http->error);
    }

    /**
     * @return string the URL of the server
     */
    protected function startServer(): string
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $address = stream_socket_get_name($socket, false);
        fclose($socket);

        $this->server = proc_open(
            [PHP_BINARY, '-S', $address, __DIR__ . '/http-server.php'],
            [2 => ['pipe', 'w']],
            $pipes
        );
        $output = '';
        do {
            $line = fgets($pipes[2]);
            $output .= $line;
        } while ($line !== false && !str_contains($line, 'started'));
        $this->assertStringContainsString('started', $output, 'the test server did not start');
        return "http://$address/";
    }
}
