<?php
/**
 * Parses the plain-text link lists entered in the module settings.
 *
 * Format (one entry per line, blank lines ignored):
 *
 *   # Section heading
 *   Link label | https://example.edu/path
 *
 * Headings are only meaningful for sectioned lists (the footer link
 * columns); flat lists (social links) reject them.
 */

namespace IopnBranding;

class LinkListParser
{
    /**
     * Parse a sectioned link list.
     *
     * @param array $errors Receives a human-readable description of each invalid line.
     *
     * @return array<int, array{label: string, links: array<int, array{label: string, url: string}>}>
     */
    public static function parseSections(?string $text, array &$errors = []): array
    {
        $sections = [];
        $current = null;
        foreach (static::lines($text) as $lineNumber => $line) {
            if (0 === strpos($line, '#')) {
                $label = trim(ltrim($line, '#'));
                if ($label === '') {
                    $errors[] = static::describe($lineNumber, $line);
                    continue;
                }
                if ($current !== null) {
                    $sections[] = $current;
                }
                $current = ['label' => $label, 'links' => []];
                continue;
            }

            $link = static::parseLink($line);
            if ($link === null || $current === null) {
                $errors[] = static::describe($lineNumber, $line);
                continue;
            }
            $current['links'][] = $link;
        }
        if ($current !== null) {
            $sections[] = $current;
        }

        return array_values(array_filter($sections, function (array $section) {
            return count($section['links']) > 0;
        }));
    }

    /**
     * Parse a flat link list.
     *
     * @param array $errors Receives a human-readable description of each invalid line.
     *
     * @return array<int, array{label: string, url: string}>
     */
    public static function parseLinks(?string $text, array &$errors = []): array
    {
        $links = [];
        foreach (static::lines($text) as $lineNumber => $line) {
            $link = static::parseLink($line);
            if ($link === null) {
                $errors[] = static::describe($lineNumber, $line);
                continue;
            }
            $links[] = $link;
        }
        return $links;
    }

    /**
     * Parse a single "Label | URL" line.
     *
     * @return array{label: string, url: string}|null
     */
    public static function parseLink(string $line): ?array
    {
        $parts = explode('|', $line);
        if (count($parts) !== 2) {
            return null;
        }
        $label = trim($parts[0]);
        $url = trim($parts[1]);
        if ($label === '' || !static::isAllowedUrl($url)) {
            return null;
        }
        return ['label' => $label, 'url' => $url];
    }

    /**
     * Only absolute http(s) and mailto URLs are accepted, so settings can't be used to inject
     * javascript: or data: links into every page.
     */
    public static function isAllowedUrl(string $url): bool
    {
        if (preg_match('/^mailto:[^\s@]+@[^\s@]+$/i', $url)) {
            return true;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true)
            && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * @return array<int, string> Non-empty trimmed lines keyed by 1-based line number.
     */
    private static function lines(?string $text): array
    {
        $lines = [];
        foreach (preg_split('/\R/', (string) $text) as $index => $line) {
            $line = trim($line);
            if ($line !== '') {
                $lines[$index + 1] = $line;
            }
        }
        return $lines;
    }

    private static function describe(int $lineNumber, string $line): string
    {
        return "{$lineNumber}: {$line}";
    }
}
