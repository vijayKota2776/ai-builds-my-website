<?php

namespace App\Services\Extraction;

class UrlSafetyGuard
{
    /**
     * Validate that a URL is a public http/https URL and does not target local or private networks.
     *
     * @return array{safe: bool, reason: ?string}
     */
    public function validate(string $url): array
    {
        $parts = parse_url(trim($url));

        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return ['safe' => false, 'reason' => 'Invalid URL format.'];
        }

        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            return ['safe' => false, 'reason' => 'Only http and https URLs are permitted.'];
        }

        $host = strtolower(trim($parts['host'], '[]'));

        if ($host === 'localhost'
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')) {
            return ['safe' => false, 'reason' => 'Local and internal hostnames are not allowed.'];
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if (! $this->isPublicIp($host)) {
                return ['safe' => false, 'reason' => 'Private, loopback, or reserved IP addresses are not allowed.'];
            }

            return ['safe' => true, 'reason' => null];
        }

        $ips = $this->resolveHostIps($host);
        if ($ips === []) {
            return ['safe' => false, 'reason' => 'Could not resolve the target hostname.'];
        }

        foreach ($ips as $ip) {
            if (! $this->isPublicIp($ip)) {
                return ['safe' => false, 'reason' => 'Target hostname resolves to a non-public IP address.'];
            }
        }

        return ['safe' => true, 'reason' => null];
    }

    public function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }

    /**
     * @return array<int, string>
     */
    protected function resolveHostIps(string $host): array
    {
        $ips = [];

        $ipv4s = @gethostbynamel($host);
        if (is_array($ipv4s)) {
            $ips = array_merge($ips, $ipv4s);
        }

        if (function_exists('dns_get_record')) {
            $aaaa = @dns_get_record($host, DNS_AAAA);
            if (is_array($aaaa)) {
                foreach ($aaaa as $record) {
                    if (! empty($record['ipv6'])) {
                        $ips[] = $record['ipv6'];
                    }
                }
            }
        }

        return array_values(array_unique($ips));
    }
}
