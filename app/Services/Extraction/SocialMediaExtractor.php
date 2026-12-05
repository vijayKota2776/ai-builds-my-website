<?php

namespace App\Services\Extraction;

use App\Models\Source;

class SocialMediaExtractor
{
    public function __construct(private readonly WebsiteExtractor $websiteExtractor)
    {
    }

    /**
     * Extract publicly accessible information from social media or Google Business URLs.
     *
     * @return array{status: string, text: ?string, error: ?string, metadata: array<string, mixed>}
     */
    public function extract(string $url): array
    {
        $platform = $this->detectPlatform($url);
        $result = $this->websiteExtractor->extract($url);
        $result['metadata']['platform'] = $platform;

        if ($result['status'] === Source::STATUS_EXTRACTED && $this->looksLikeLoginGate((string) $result['text'])) {
            return [
                'status' => Source::STATUS_RESTRICTED,
                'text' => null,
                'error' => "This {$platform} page requires sign-in or restricts automated access. Please paste key details manually or upload a document.",
                'metadata' => $result['metadata'],
            ];
        }

        if ($result['status'] === Source::STATUS_RESTRICTED) {
            $result['error'] = "Automated access was restricted by {$platform}. Please enter key details manually or upload a PDF.";
        }

        return $result;
    }

    public function detectPlatform(string $url): string
    {
        $host = strtolower((string) (parse_url($url, PHP_URL_HOST) ?? ''));

        return match (true) {
            str_contains($host, 'instagram.com') => 'Instagram',
            str_contains($host, 'facebook.com'), str_contains($host, 'fb.com') => 'Facebook',
            str_contains($host, 'linkedin.com') => 'LinkedIn',
            str_contains($host, 'google.com'), str_contains($host, 'g.page'), str_contains($host, 'goo.gl') => 'Google Business',
            str_contains($host, 'x.com'), str_contains($host, 'twitter.com') => 'X / Twitter',
            default => 'Social Platform',
        };
    }

    private function looksLikeLoginGate(string $text): bool
    {
        $lower = strtolower($text);

        return (str_contains($lower, 'log in') || str_contains($lower, 'sign in'))
            && (str_contains($lower, 'create new account') || str_contains($lower, 'forgot password') || str_contains($lower, 'sign up to see photos'));
    }
}
