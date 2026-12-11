<?php
/**
 * Server-side copy of the university footer links published at
 * https://api.brand.illinois.edu/footer: the same feed the Toolkit's
 * ilw-footer component fetches in the browser. Used for the hand-coded footer
 * and the <noscript> fallback so the required university section is present
 * without JavaScript.
 */

namespace IopnBranding;

use Laminas\Http\Client;
use Laminas\Http\Request;
use Throwable;

class CampusFooter
{
    public const API_URL = 'https://api.brand.illinois.edu/footer';

    /** Omeka setting the normalized feed is cached in. */
    public const CACHE_SETTING = 'iopnBranding:campusFooter';

    private const CACHE_SECONDS = 86400;
    private const FAILURE_CACHE_SECONDS = 3600;

    /** Used when the API is unreachable; values as served by the API on 2026-12-04. */
    public const FALLBACK_LEGAL = [
        'privacy' => ['label' => 'Privacy Policy', 'href' => 'https://www.vpaa.uillinois.edu/resources/web_privacy'],
        'copyright' => ['label' => 'Copyright', 'href' => 'https://illinois.edu/copyright/'],
        'accessibility' => ['label' => 'Accessibility', 'href' => 'https://illinois.edu/about/accessibility/'],
    ];

    /**
     * @var Client
     */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * The footer links, from the cache when it is fresh.
     *
     * The feed is fetched once a day, or once an hour after a failure, so an
     * unreachable API never slows down more than one page per period. The
     * store is a callable only so this class stays independent of Omeka.
     *
     * @param callable|null $store Called as $store('get') and
     *                             $store('set', array $value).
     * @return array{sections: array, legal: array}
     */
    public function get(?callable $store = null): array
    {
        $cached = $store ? $store('get') : null;
        if (is_array($cached) && is_int($cached['expires'] ?? null) && is_array($cached['data'] ?? null)) {
            if ($cached['expires'] > time()) {
                return $cached['data'];
            }
        }

        $data = self::normalize($this->fetch());

        if ($store) {
            $store('set', [
                'expires' => time() + (count($data['sections']) ? self::CACHE_SECONDS : self::FAILURE_CACHE_SECONDS),
                'data' => $data,
            ]);
        }

        return $data;
    }

    /**
     * Reduce the API response to the expected shape, discarding anything malformed.
     *
     * @return array{sections: array<int, array{label: string, links: array}>, legal: array<string, array{label: string, href: string}>}
     */
    public static function normalize($json): array
    {
        $illinois = is_array($json) && is_array($json['illinois'] ?? null) ? $json['illinois'] : [];

        $sections = [];
        foreach ((array) ($illinois['sections'] ?? []) as $section) {
            if (!is_array($section) || !is_string($section['label'] ?? null) || trim($section['label']) === '') {
                continue;
            }
            $links = [];
            foreach ((array) ($section['links'] ?? []) as $link) {
                if ($normalized = static::normalizeLink($link)) {
                    $links[] = $normalized;
                }
            }
            if ($links) {
                $sections[] = ['label' => trim($section['label']), 'links' => $links];
            }
        }

        $legal = [];
        foreach (self::FALLBACK_LEGAL as $key => $fallback) {
            $legal[$key] = static::normalizeLink($illinois[$key] ?? null) ?? $fallback;
        }

        return ['sections' => $sections, 'legal' => $legal];
    }

    /**
     * Append the brand's UTM parameters, as the Toolkit components do.
     */
    public static function withUtm(string $href, string $source, string $campaign): string
    {
        $query = http_build_query(['utm_source' => $source, 'utm_medium' => 'web', 'utm_campaign' => $campaign]);
        $fragment = '';
        if (($hashPos = strpos($href, '#')) !== false) {
            $fragment = substr($href, $hashPos);
            $href = substr($href, 0, $hashPos);
        }
        return $href . (false !== strpos($href, '?') ? '&' : '?') . $query . $fragment;
    }

    private static function normalizeLink($link): ?array
    {
        if (!is_array($link) || !is_string($link['label'] ?? null) || !is_string($link['href'] ?? null)) {
            return null;
        }
        $label = trim($link['label']);
        $href = trim($link['href']);
        if ($label === '' || !preg_match('#^https?://#i', $href)) {
            return null;
        }
        return ['label' => $label, 'href' => $href];
    }

    private function fetch()
    {
        try {
            $request = new Request();
            $request->setUri(self::API_URL);
            $request->getHeaders()->addHeaderLine('Accept', 'application/json');

            $response = $this->client->send($request);

            if (!$response->isSuccess()) {
                error_log(sprintf(
                    'iopnBranding: %s returned HTTP %d',
                    self::API_URL,
                    $response->getStatusCode()
                ));

                return null;
            }

            return json_decode((string) $response->getBody(), true);
        } catch (Throwable $e) {
            error_log('iopnBranding: unable to fetch ' . self::API_URL . ': ' . $e->getMessage());

            return null;
        }
    }
}
