<?php
namespace Web2project\Http;

/**
 * Honours a reverse proxy's X-Forwarded-* headers, but only when the request
 * comes from one of the proxies listed in the W2P_TRUSTED_PROXIES environment
 * variable.
 *
 * A proxy or load balancer that ends TLS talks plain HTTP to PHP, so PHP sees
 * neither the https scheme nor the host and port the browser used. When the
 * connecting address (REMOTE_ADDR) is trusted, apply() copies them from the
 * proxy's headers into the server array:
 *
 * - X-Forwarded-Proto: https sets HTTPS to 'on' (http sets it to 'off'),
 * - X-Forwarded-Host replaces HTTP_HOST and SERVER_NAME, if it is a valid host,
 * - X-Forwarded-Port sets SERVER_PORT and the port in HTTP_HOST,
 * - X-Forwarded-For gives the client's address: read from right to left,
 *   the first address that isn't a trusted proxy becomes REMOTE_ADDR. The
 *   proxy's own address is kept in W2P_PROXY_ADDR.
 *
 * W2P_BASE_URL and the session cookie's Secure flag are worked out from these
 * values, so they follow. Requests from any other address are left as they
 * are: their X-Forwarded-* headers are ignored, as anyone can send them.
 *
 * W2P_TRUSTED_PROXIES holds IP addresses and CIDR ranges, IPv4 or IPv6,
 * separated by commas or spaces, for example "10.0.0.0/8, 192.168.1.5, ::1".
 * It is read from the environment because base.php needs it before
 * config.php is loaded. Invalid entries are ignored and logged.
 *
 * @package    web2project
 * @subpackage http
 * @license    Clear BSD
 */
final class TrustedProxies
{
    public const ENVIRONMENT_NAME = 'W2P_TRUSTED_PROXIES';

    /** @var list<array{0: string, 1: int}> packed network address and prefix length */
    private array $ranges = array();

    /** @var list<string> entries that are not an IP address or CIDR range */
    private array $invalid = array();

    /**
     * @param string $list IP addresses and CIDR ranges, separated by commas
     *   or spaces; anything else is kept in invalidEntries()
     */
    public function __construct(string $list)
    {
        foreach (preg_split('/[\s,]+/', trim($list), -1, PREG_SPLIT_NO_EMPTY) as $entry) {
            $range = self::parseRange($entry);
            if (null === $range) {
                $this->invalid[] = $entry;
            } else {
                $this->ranges[] = $range;
            }
        }
    }

    /**
     * The list from the W2P_TRUSTED_PROXIES environment variable, as the web
     * server passes it (SetEnv, fastcgi_param, env[] in a PHP-FPM pool) or as
     * the process environment holds it.
     *
     * @param array<string, mixed> $server
     */
    public static function fromEnvironment(array $server): self
    {
        $value = $server[self::ENVIRONMENT_NAME] ?? getenv(self::ENVIRONMENT_NAME);
        $proxies = new self(is_string($value) ? $value : '');
        if ($proxies->invalid) {
            error_log(self::ENVIRONMENT_NAME . ': ignoring ' . implode(', ', $proxies->invalid)
                . ' (not an IP address or CIDR range)');
        }

        return $proxies;
    }

    /**
     * Whether no proxy is trusted, so apply() changes nothing.
     */
    public function isEmpty(): bool
    {
        return array() === $this->ranges;
    }

    /** @return list<string> */
    public function invalidEntries(): array
    {
        return $this->invalid;
    }

    /**
     * Whether $ip is one of the trusted proxies or in one of their ranges.
     */
    public function isTrusted(string $ip): bool
    {
        $address = self::pack($ip);
        if (null === $address) {
            return false;
        }
        foreach ($this->ranges as [$network, $bits]) {
            if (strlen($network) === strlen($address) && self::inRange($address, $network, $bits)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The server array as the browser's request looked before the proxy:
     * changed only when REMOTE_ADDR is a trusted proxy.
     *
     * @param array<string, mixed> $server
     *
     * @return array<string, mixed>
     */
    public function apply(array $server): array
    {
        $remote = (string) ($server['REMOTE_ADDR'] ?? '');
        if ($this->isEmpty() || !$this->isTrusted($remote)) {
            return $server;
        }

        $proto = strtolower(self::firstValue($server, 'HTTP_X_FORWARDED_PROTO'));
        if ('https' !== $proto && 'http' !== $proto) {
            $proto = '';
        }
        if ('https' === $proto) {
            $server['HTTPS'] = 'on';
        } elseif ('http' === $proto) {
            $server['HTTPS'] = 'off';
        }
        $https = isset($server['HTTPS']) && 'off' !== strtolower((string) $server['HTTPS']);

        $forwardedHost = self::firstValue($server, 'HTTP_X_FORWARDED_HOST');
        if ('' !== $forwardedHost && self::isValidHost($forwardedHost)) {
            $server['HTTP_HOST'] = $forwardedHost;
        }

        $port = self::firstValue($server, 'HTTP_X_FORWARDED_PORT');
        if (!self::isValidPort($port)) {
            $port = '';
        }
        if ('' === $port && '' !== $proto) {
            // The proxy gave the scheme but not the port: the port in the
            // Host header if it has one, else the scheme's default port
            // (not the port the proxy used to reach PHP).
            $port = self::hostPort((string) ($server['HTTP_HOST'] ?? ''));
            if ('' === $port) {
                $port = $https ? '443' : '80';
            }
        }
        if (self::isValidPort($port)) {
            $server['SERVER_PORT'] = (string) (int) $port;
            $host = self::hostName((string) ($server['HTTP_HOST'] ?? ''));
            if ('' !== $host) {
                $default = $https ? 443 : 80;
                $server['HTTP_HOST'] = $host . ((int) $port === $default ? '' : ':' . (int) $port);
            }
        }
        if (isset($server['HTTP_HOST']) && '' !== (string) $server['HTTP_HOST']) {
            $server['SERVER_NAME'] = trim(self::hostName((string) $server['HTTP_HOST']), '[]');
        }

        $client = $this->clientAddress((string) ($server['HTTP_X_FORWARDED_FOR'] ?? ''));
        if (null !== $client) {
            $server['W2P_PROXY_ADDR'] = $remote;
            $server['REMOTE_ADDR'] = $client;
        }

        return $server;
    }

    /**
     * The client's address from X-Forwarded-For: each proxy appends the
     * address it received the request from, so read from the right and skip
     * the trusted proxies. Stops at an entry that isn't an IP address.
     */
    private function clientAddress(string $forwardedFor): ?string
    {
        $client = null;
        $hops = array_reverse(array_map('trim', explode(',', $forwardedFor)));
        foreach ($hops as $hop) {
            if (null === self::pack($hop)) {
                break;
            }
            $client = $hop;
            if (!$this->isTrusted($hop)) {
                break;
            }
        }

        return $client;
    }

    /**
     * The first value of a header that may hold a comma-separated list.
     *
     * @param array<string, mixed> $server
     * @param string               $name   the $_SERVER key, such as HTTP_X_FORWARDED_PROTO
     */
    private static function firstValue(array $server, string $name): string
    {
        $value = $server[$name] ?? '';
        if (!is_string($value)) {
            return '';
        }
        $parts = explode(',', $value);

        return trim($parts[0]);
    }

    /**
     * A port number from 1 to 65535, in digits only.
     */
    private static function isValidPort(string $port): bool
    {
        return '' !== $port && ctype_digit($port) && strlen($port) <= 5
            && (int) $port >= 1 && (int) $port <= 65535;
    }

    /** A host name or IP address, with an optional port: nothing else. */
    private static function isValidHost(string $host): bool
    {
        $label = '[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?';
        $port = '(?::[0-9]{1,5})?';
        if (preg_match('/^' . $label . '(?:\.' . $label . ')*\.?' . $port . '$/D', $host)) {
            return strlen($host) <= 260;
        }
        if (preg_match('/^\[([0-9A-Fa-f:.]+)\]' . $port . '$/D', $host, $m)) {
            return false !== filter_var($m[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV6);
        }

        return false;
    }

    /** The host without its port ("[::1]:8080" gives "[::1]"). */
    private static function hostName(string $host): string
    {
        if ('' !== $host && '[' === $host[0]) {
            $end = strpos($host, ']');

            return false === $end ? $host : substr($host, 0, $end + 1);
        }
        $colon = strrpos($host, ':');

        return false === $colon ? $host : substr($host, 0, $colon);
    }

    /** The port in a Host value, or '' if it has none. */
    private static function hostPort(string $host): string
    {
        $name = self::hostName($host);

        return strlen($name) < strlen($host) ? ltrim(substr($host, strlen($name)), ':') : '';
    }

    /** @return array{0: string, 1: int}|null */
    private static function parseRange(string $entry): ?array
    {
        $parts = explode('/', $entry, 2);
        $network = self::pack($parts[0]);
        if (null === $network) {
            return null;
        }
        $max = strlen($network) * 8;
        if (!isset($parts[1])) {
            return array($network, $max);
        }
        if (!ctype_digit($parts[1]) || (int) $parts[1] > $max) {
            return null;
        }

        return array($network, (int) $parts[1]);
    }

    /** The address in binary; IPv4-mapped IPv6 addresses become IPv4. */
    private static function pack(string $ip): ?string
    {
        $ip = trim($ip);
        if ('' !== $ip && '[' === $ip[0] && ']' === substr($ip, -1)) {
            $ip = substr($ip, 1, -1);
        }
        if (false === filter_var($ip, FILTER_VALIDATE_IP)) {
            return null;
        }
        $packed = inet_pton($ip);
        if (false === $packed) {
            return null;
        }
        if (16 === strlen($packed) && str_repeat("\0", 10) . "\xff\xff" === substr($packed, 0, 12)) {
            $packed = substr($packed, 12);
        }

        return $packed;
    }

    /**
     * Whether the first $bits bits of two packed addresses match.
     */
    private static function inRange(string $address, string $network, int $bits): bool
    {
        $bytes = intdiv($bits, 8);
        if (substr($address, 0, $bytes) !== substr($network, 0, $bytes)) {
            return false;
        }
        $rest = $bits % 8;
        if (0 === $rest) {
            return true;
        }
        $mask = (0xff << (8 - $rest)) & 0xff;

        return (ord($address[$bytes]) & $mask) === (ord($network[$bytes]) & $mask);
    }
}
