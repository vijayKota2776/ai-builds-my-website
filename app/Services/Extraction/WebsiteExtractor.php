<?php

namespace App\Services\Extraction;

use App\Models\Source;
use DOMDocument;
use DOMXPath;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class WebsiteExtractor
{
    public function __construct(private readonly UrlSafetyGuard $urlSafetyGuard)
    {
    }

    /**
     * Fetch and extract readable business content from a public website URL.
     *
     * @return array{status: string, text: ?string, error: ?string, metadata: array<string, mixed>}
     */
    public function extract(string $url): array
    {
        $safety = $this->urlSafetyGuard->validate($url);
        if (! $safety['safe']) {
            return [
                'status' => Source::STATUS_FAILED,
                'text' => null,
                'error' => $safety['reason'],
                'metadata' => [],
            ];
        }

        try {
            $response = $this->fetchFollowingSafeRedirects($url);
        } catch (Throwable $e) {
            return [
                'status' => Source::STATUS_FAILED,
                'text' => null,
                'error' => 'Could not reach the URL: ' . $e->getMessage(),
                'metadata' => [],
            ];
        }

        if ($response instanceof RedirectBlockedResult) {
            return [
                'status' => Source::STATUS_FAILED,
                'text' => null,
                'error' => $response->reason,
                'metadata' => [],
            ];
        }

        $statusCode = $response->status();
        if (in_array($statusCode, [401, 403, 429], true)) {
            return [
                'status' => Source::STATUS_RESTRICTED,
                'text' => null,
                'error' => "Access was restricted by the remote site (HTTP {$statusCode}). Please upload a document or enter details manually.",
                'metadata' => ['http_status' => $statusCode],
            ];
        }

        if (! $response->successful()) {
            return [
                'status' => Source::STATUS_FAILED,
                'text' => null,
                'error' => "Website returned HTTP {$statusCode}.",
                'metadata' => ['http_status' => $statusCode],
            ];
        }

        $parsed = $this->parseHtml($response->body());
        if ($parsed['text'] === '') {
            return [
                'status' => Source::STATUS_RESTRICTED,
                'text' => null,
                'error' => 'The page did not contain readable text (it may require JavaScript rendering or authentication).',
                'metadata' => ['http_status' => $statusCode],
            ];
        }

        return [
            'status' => Source::STATUS_EXTRACTED,
            'text' => $parsed['text'],
            'error' => null,
            'metadata' => array_merge($parsed['metadata'], ['http_status' => $statusCode]),
        ];
    }

    /**
     * Follow up to 3 redirects while validating every redirect target against SSRF.
     */
    protected function fetchFollowingSafeRedirects(string $url): Response|RedirectBlockedResult
    {
        $currentUrl = $url;

        for ($hop = 0; $hop <= 3; $hop++) {
            $response = Http::timeout(12)
                ->withHeaders([
                    'User-Agent' => 'AIBuildsMyWebsiteBot/1.0 (+https://vijaykota.dev)',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                ])
                ->withoutRedirecting()
                ->get($currentUrl);

            if (! in_array($response->status(), [301, 302, 303, 307, 308], true)) {
                return $response;
            }

            $location = $response->header('Location');
            if (empty($location)) {
                return $response;
            }

            $nextUrl = $this->resolveRedirectUrl($currentUrl, $location);
            $safety = $this->urlSafetyGuard->validate($nextUrl);
            if (! $safety['safe']) {
                return new RedirectBlockedResult('Redirect target blocked: ' . $safety['reason']);
            }

            $currentUrl = $nextUrl;
        }

        return new RedirectBlockedResult('Too many redirects while fetching URL.');
    }

    private function resolveRedirectUrl(string $baseUrl, string $location): string
    {
        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }

        $base = parse_url($baseUrl);
        $scheme = $base['scheme'] ?? 'https';
        $host = $base['host'] ?? '';
        $port = isset($base['port']) ? ':' . $base['port'] : '';

        if (str_starts_with($location, '//')) {
            return "{$scheme}:{$location}";
        }

        $path = str_starts_with($location, '/') ? $location : '/' . ltrim($location, '/');

        return "{$scheme}://{$host}{$port}{$path}";
    }

    /**
     * @return array{text: string, metadata: array<string, mixed>}
     */
    public function parseHtml(string $html): array
    {
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($dom);

        $title = trim((string) ($xpath->query('//title')->item(0)?->textContent ?? ''));
        $metaDescription = trim((string) ($xpath->query('//meta[@name="description"]/@content')->item(0)?->nodeValue ?? ''));
        $ogTitle = trim((string) ($xpath->query('//meta[@property="og:title"]/@content')->item(0)?->nodeValue ?? ''));
        $ogDescription = trim((string) ($xpath->query('//meta[@property="og:description"]/@content')->item(0)?->nodeValue ?? ''));

        $jsonLdBlocks = [];
        foreach ($xpath->query('//script[@type="application/ld+json"]') as $script) {
            $rawJson = trim($script->textContent);
            if ($rawJson !== '') {
                $jsonLdBlocks[] = mb_substr($rawJson, 0, 5000);
            }
        }

        foreach ($xpath->query('//script|//style|//noscript|//svg') as $node) {
            $node->parentNode?->removeChild($node);
        }

        $bodyText = trim((string) ($xpath->query('//body')->item(0)?->textContent ?? $dom->textContent ?? ''));
        $bodyText = preg_replace('/\s+/', ' ', $bodyText) ?? $bodyText;
        $bodyText = trim($bodyText);

        $parts = array_filter([
            $title !== '' ? "Page Title: {$title}" : null,
            $metaDescription !== '' ? "Meta Description: {$metaDescription}" : null,
            ($ogTitle !== '' && $ogTitle !== $title) ? "OG Title: {$ogTitle}" : null,
            ($ogDescription !== '' && $ogDescription !== $metaDescription) ? "OG Description: {$ogDescription}" : null,
            $bodyText !== '' ? "Page Content:\n{$bodyText}" : null,
            ! empty($jsonLdBlocks) ? "Structured Data:\n" . implode("\n", $jsonLdBlocks) : null,
        ]);

        return [
            'text' => mb_substr(implode("\n\n", $parts), 0, 50000),
            'metadata' => array_filter([
                'title' => $title ?: null,
                'meta_description' => $metaDescription ?: null,
                'og_title' => $ogTitle ?: null,
                'og_description' => $ogDescription ?: null,
            ]),
        ];
    }
}

final class RedirectBlockedResult
{
    public function __construct(public readonly string $reason)
    {
    }
}
