<?php // /unitTests/tests/LocalOnlyTest.php
// kchess_is_local() : garde du panel admin et des actions réservées au poste local.

use PHPUnit\Framework\TestCase;

final class LocalOnlyTest extends TestCase
{
    private array $server;

    protected function setUp(): void
    {
        $this->server = $_SERVER;
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
    }

    private function request(string $addr, string $host, array $extra = []): bool
    {
        unset($_SERVER['HTTP_X_FORWARDED_FOR'], $_SERVER['HTTP_X_REAL_IP']);
        $_SERVER = array_merge($_SERVER, ['REMOTE_ADDR' => $addr, 'HTTP_HOST' => $host], $extra);
        return kchess_is_local();
    }

    public function testLocalhostIsLocal(): void
    {
        $this->assertTrue($this->request('127.0.0.1', 'localhost'));
        $this->assertTrue($this->request('::1', 'localhost:8080'));
        $this->assertTrue($this->request('127.0.0.1', '127.0.0.1'));
    }

    public function testRemoteAddressIsRefused(): void
    {
        $this->assertFalse($this->request('203.0.113.5', 'localhost'));
    }

    public function testForeignHostIsRefused(): void
    {
        $this->assertFalse($this->request('127.0.0.1', 'charlychess.example.com'));
    }

    public function testProxyHeadersAreRefused(): void
    {
        $this->assertFalse($this->request('127.0.0.1', 'localhost', ['HTTP_X_FORWARDED_FOR' => '203.0.113.5']));
        $this->assertFalse($this->request('127.0.0.1', 'localhost', ['HTTP_X_REAL_IP' => '203.0.113.5']));
    }
}
