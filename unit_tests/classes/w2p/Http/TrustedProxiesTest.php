<?php
/**
 * Tests for Web2project\Http\TrustedProxies: X-Forwarded-* headers are
 *   honoured only from the proxies in W2P_TRUSTED_PROXIES (#444).
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

use Web2project\Http\TrustedProxies;

require_once W2P_BASE_DIR . '/src/Http/TrustedProxies.php';

class TrustedProxiesTest extends PHPUnit\Framework\TestCase
{
    /** A request from the proxy at 10.0.0.5 for https://pm.example.com/ */
    private function proxied(array $extra = array()): array
    {
        return $extra + array(
            'REMOTE_ADDR'            => '10.0.0.5',
            'HTTP_HOST'              => 'pm.example.com',
            'SERVER_PORT'            => '80',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_FOR'   => '203.0.113.7',
        );
    }

    public function testParsesAddressesAndRanges()
    {
        $proxies = new TrustedProxies(" 10.0.0.0/8, 192.168.1.5\t2001:db8::/32 ::1,172.16.0.0/12 ");
        $this->assertFalse($proxies->isEmpty());
        $this->assertSame(array(), $proxies->invalidEntries());
        foreach (array('10.0.0.1', '10.255.255.255', '192.168.1.5', '2001:db8::1', '2001:db8:ffff::9', '::1', '172.31.0.1') as $ip) {
            $this->assertTrue($proxies->isTrusted($ip), $ip);
        }
        foreach (array('11.0.0.1', '192.168.1.6', '2001:db9::1', '::2', '172.32.0.1', '', 'nonsense') as $ip) {
            $this->assertFalse($proxies->isTrusted($ip), $ip);
        }
    }

    public function testRangesOnByteAndBitBoundaries()
    {
        $proxies = new TrustedProxies('192.168.0.0/23, 10.1.2.128/25, 0.0.0.0/0');
        $this->assertTrue($proxies->isTrusted('8.8.8.8'), '/0 matches every IPv4 address');
        $this->assertFalse($proxies->isTrusted('2001:db8::1'), 'an IPv4 range never matches IPv6');

        $proxies = new TrustedProxies('192.168.0.0/23, 10.1.2.128/25');
        $this->assertTrue($proxies->isTrusted('192.168.1.200'));
        $this->assertFalse($proxies->isTrusted('192.168.2.1'));
        $this->assertTrue($proxies->isTrusted('10.1.2.200'));
        $this->assertFalse($proxies->isTrusted('10.1.2.127'));
    }

    public function testIpv4MappedAddressesMatchIpv4Ranges()
    {
        $proxies = new TrustedProxies('10.0.0.0/8');
        $this->assertTrue($proxies->isTrusted('::ffff:10.0.0.5'));
        $proxies = new TrustedProxies('::ffff:10.0.0.5');
        $this->assertTrue($proxies->isTrusted('10.0.0.5'));
    }

    public function testInvalidEntriesAreIgnored()
    {
        $proxies = new TrustedProxies('10.0.0.0/33, example.com, 10.0.0.1/abc, 2001:db8::/129, 999.1.1.1, 10.0.0.9');
        $this->assertSame(array('10.0.0.0/33', 'example.com', '10.0.0.1/abc', '2001:db8::/129', '999.1.1.1'), $proxies->invalidEntries());
        $this->assertTrue($proxies->isTrusted('10.0.0.9'));
        $this->assertFalse($proxies->isTrusted('10.0.0.1'));
    }

    public function testEmptyListChangesNothing()
    {
        $server = $this->proxied();
        $this->assertTrue((new TrustedProxies(''))->isEmpty());
        $this->assertSame($server, (new TrustedProxies(''))->apply($server));
        $this->assertSame($server, (new TrustedProxies(' , '))->apply($server));
    }

    public function testHeadersFromAnUntrustedAddressAreIgnored()
    {
        $server = $this->proxied(array(
            'REMOTE_ADDR'           => '198.51.100.9',
            'HTTP_X_FORWARDED_HOST' => 'evil.example',
        ));
        $this->assertSame($server, (new TrustedProxies('10.0.0.0/8'))->apply($server));
    }

    public function testHttpsFromATrustedProxy()
    {
        $server = (new TrustedProxies('10.0.0.0/8'))->apply($this->proxied());
        $this->assertSame('on', $server['HTTPS']);
        $this->assertSame('443', $server['SERVER_PORT']);
        $this->assertSame('pm.example.com', $server['HTTP_HOST']);
        $this->assertSame('pm.example.com', $server['SERVER_NAME']);
        $this->assertSame('203.0.113.7', $server['REMOTE_ADDR']);
        $this->assertSame('10.0.0.5', $server['W2P_PROXY_ADDR']);
    }

    public function testHttpTurnsHttpsOff()
    {
        $server = (new TrustedProxies('10.0.0.5'))->apply($this->proxied(array(
            'HTTP_X_FORWARDED_PROTO' => 'http',
            'HTTPS'                  => 'on',
            'SERVER_PORT'            => '443',
        )));
        $this->assertSame('off', $server['HTTPS']);
        $this->assertSame('80', $server['SERVER_PORT']);
    }

    public function testUnknownProtoIsIgnored()
    {
        $server = (new TrustedProxies('10.0.0.5'))->apply($this->proxied(array('HTTP_X_FORWARDED_PROTO' => 'javascript')));
        $this->assertArrayNotHasKey('HTTPS', $server);
        $this->assertSame('80', $server['SERVER_PORT']);
    }

    public function testFirstValueOfAListWins()
    {
        $server = (new TrustedProxies('10.0.0.5'))->apply($this->proxied(array(
            'HTTP_X_FORWARDED_PROTO' => 'https, http',
            'HTTP_X_FORWARDED_HOST'  => 'pm.example.com, internal.lan',
        )));
        $this->assertSame('on', $server['HTTPS']);
        $this->assertSame('pm.example.com', $server['HTTP_HOST']);
    }

    public function testForwardedHostAndPort()
    {
        $proxies = new TrustedProxies('10.0.0.5');
        $server = $proxies->apply($this->proxied(array(
            'HTTP_HOST'             => 'backend:8080',
            'HTTP_X_FORWARDED_HOST' => 'pm.example.com',
            'HTTP_X_FORWARDED_PORT' => '8443',
        )));
        $this->assertSame('pm.example.com:8443', $server['HTTP_HOST']);
        $this->assertSame('8443', $server['SERVER_PORT']);
        $this->assertSame('pm.example.com', $server['SERVER_NAME']);

        $server = $proxies->apply($this->proxied(array(
            'HTTP_HOST'             => 'backend:8080',
            'HTTP_X_FORWARDED_HOST' => 'pm.example.com:443',
        )));
        $this->assertSame('pm.example.com', $server['HTTP_HOST'], 'the default port is left out');
        $this->assertSame('443', $server['SERVER_PORT']);

        $server = $proxies->apply($this->proxied(array(
            'HTTP_X_FORWARDED_HOST' => '[2001:db8::7]:9443',
        )));
        $this->assertSame('[2001:db8::7]:9443', $server['HTTP_HOST']);
        $this->assertSame('2001:db8::7', $server['SERVER_NAME']);
    }

    public function testHostInTheHostHeaderKeepsItsPort()
    {
        $server = (new TrustedProxies('10.0.0.5'))->apply($this->proxied(array('HTTP_HOST' => 'pm.example.com:8443')));
        $this->assertSame('pm.example.com:8443', $server['HTTP_HOST']);
        $this->assertSame('8443', $server['SERVER_PORT']);
    }

    public function testInvalidForwardedHostOrPortIsIgnored()
    {
        $proxies = new TrustedProxies('10.0.0.5');
        foreach (array('evil.example/path', 'a b', 'x"><script>', 'host:port', '[not-ipv6]', '-bad-.example', '') as $host) {
            $server = $proxies->apply($this->proxied(array('HTTP_X_FORWARDED_HOST' => $host)));
            $this->assertSame('pm.example.com', $server['HTTP_HOST'], var_export($host, true));
        }
        foreach (array('0', '65536', '443abc', '-1') as $port) {
            $server = $proxies->apply($this->proxied(array('HTTP_X_FORWARDED_PORT' => $port)));
            $this->assertSame('pm.example.com', $server['HTTP_HOST'], 'port ' . $port);
            $this->assertSame('443', $server['SERVER_PORT'], 'port ' . $port . ' is ignored: the https default');
        }
    }

    public function testClientAddressSkipsTrustedHops()
    {
        $proxies = new TrustedProxies('10.0.0.0/8');
        $server = $proxies->apply($this->proxied(array('HTTP_X_FORWARDED_FOR' => '198.51.100.1, 203.0.113.7, 10.0.0.9')));
        $this->assertSame('203.0.113.7', $server['REMOTE_ADDR'], 'the address the client claimed (198.51.100.1) is not used');

        $server = $proxies->apply($this->proxied(array('HTTP_X_FORWARDED_FOR' => '10.0.0.20, 10.0.0.9')));
        $this->assertSame('10.0.0.20', $server['REMOTE_ADDR'], 'all trusted: the leftmost');

        $server = $proxies->apply($this->proxied(array('HTTP_X_FORWARDED_FOR' => 'unknown, 10.0.0.9')));
        $this->assertSame('10.0.0.9', $server['REMOTE_ADDR'], 'stops at an entry that is not an address');

        $server = $proxies->apply($this->proxied(array('HTTP_X_FORWARDED_FOR' => '2001:db8::5')));
        $this->assertSame('2001:db8::5', $server['REMOTE_ADDR']);
    }

    public function testNoForwardedForKeepsTheProxyAddress()
    {
        $server = $this->proxied();
        unset($server['HTTP_X_FORWARDED_FOR']);
        $server = (new TrustedProxies('10.0.0.5'))->apply($server);
        $this->assertSame('10.0.0.5', $server['REMOTE_ADDR']);
        $this->assertArrayNotHasKey('W2P_PROXY_ADDR', $server);

        $server = (new TrustedProxies('10.0.0.5'))->apply($this->proxied(array('HTTP_X_FORWARDED_FOR' => 'garbage')));
        $this->assertSame('10.0.0.5', $server['REMOTE_ADDR']);
    }

    public function testFromEnvironmentPrefersTheServerArray()
    {
        putenv('W2P_TRUSTED_PROXIES=192.0.2.1');
        try {
            $this->assertTrue(TrustedProxies::fromEnvironment(array())->isTrusted('192.0.2.1'));
            $proxies = TrustedProxies::fromEnvironment(array('W2P_TRUSTED_PROXIES' => '198.51.100.0/24'));
            $this->assertTrue($proxies->isTrusted('198.51.100.3'));
            $this->assertFalse($proxies->isTrusted('192.0.2.1'));
        } finally {
            putenv('W2P_TRUSTED_PROXIES');
        }
        $this->assertTrue(TrustedProxies::fromEnvironment(array())->isEmpty());
    }

    /**
     * base.php: W2P_BASE_URL follows a trusted proxy, and only a trusted one.
     */
    public function testBaseUrlBehindAProxy()
    {
        $request = array(
            'REMOTE_ADDR'            => '10.0.0.5',
            'HTTP_HOST'              => 'pm.example.com',
            'SERVER_PORT'            => '80',
            'SCRIPT_NAME'            => '/w2p/index.php',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_FOR'   => '203.0.113.7',
        );

        $result = $this->runBase($request, null);
        $this->assertSame('http://pm.example.com/w2p', $result['base_url'], 'no list: headers ignored, as before');
        $this->assertArrayNotHasKey('HTTPS', $result);
        $this->assertSame('10.0.0.5', $result['REMOTE_ADDR']);

        $result = $this->runBase($request, '192.168.0.0/16');
        $this->assertSame('http://pm.example.com/w2p', $result['base_url'], 'not a trusted proxy');

        $result = $this->runBase($request, '10.0.0.0/8');
        $this->assertSame('https://pm.example.com/w2p', $result['base_url']);
        $this->assertSame('on', $result['HTTPS']);
        $this->assertSame('203.0.113.7', $result['REMOTE_ADDR']);
        $this->assertSame('10.0.0.5', $result['W2P_PROXY_ADDR']);

        $result = $this->runBase($request + array('HTTP_X_FORWARDED_HOST' => 'pm.example.com', 'HTTP_X_FORWARDED_PORT' => '8443'), '10.0.0.0/8');
        $this->assertSame('https://pm.example.com:8443/w2p', $result['base_url']);
    }

    private function runBase(array $server, ?string $trusted): array
    {
        $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/base_url_subprocess.php')
            . ' ' . escapeshellarg(json_encode($server));
        if (null !== $trusted) {
            $command .= ' ' . escapeshellarg($trusted);
        }
        $output = shell_exec($command . ' 2>&1');
        $result = json_decode((string) $output, true);
        $this->assertIsArray($result, 'base_url_subprocess.php printed: ' . $output);

        return $result;
    }
}
