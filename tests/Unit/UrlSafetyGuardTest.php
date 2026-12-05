<?php

namespace Tests\Unit;

use App\Services\Extraction\UrlSafetyGuard;
use PHPUnit\Framework\TestCase;

class UrlSafetyGuardTest extends TestCase
{
    public function test_blocks_private_loopback_and_non_http_urls(): void
    {
        $guard = new class extends UrlSafetyGuard {
            protected function resolveHostIps(string $host): array
            {
                return match ($host) {
                    'public-site.example' => ['93.184.216.34'],
                    'rebind.example' => ['127.0.0.1'],
                    default => [],
                };
            }
        };

        $this->assertFalse($guard->validate('file:///etc/passwd')['safe']);
        $this->assertFalse($guard->validate('ftp://example.com')['safe']);
        $this->assertFalse($guard->validate('http://localhost/admin')['safe']);
        $this->assertFalse($guard->validate('http://127.0.0.1:8000')['safe']);
        $this->assertFalse($guard->validate('http://169.254.169.254/latest/meta-data')['safe']);
        $this->assertFalse($guard->validate('http://10.0.0.5')['safe']);
        $this->assertFalse($guard->validate('http://192.168.1.1')['safe']);
        $this->assertFalse($guard->validate('https://rebind.example')['safe']);
        $this->assertFalse($guard->validate('https://unresolvable.example')['safe']);

        $this->assertTrue($guard->validate('https://public-site.example/menu')['safe']);
    }
}
