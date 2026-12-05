<?php
/**
 * Copyright (c) 2026 Board of Trustees of the University of Illinois.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

namespace IopnBranding;

/**
 * Places rendered header and footer markup into a complete HTML page.
 *
 * The header goes immediately after the opening <body> tag and the footer
 * immediately before </body>, so the markup lands outside the theme's own
 * containers and layout, whatever the theme's structure.
 */
class BrandingInjector
{
    /**
     * @param string $html The complete page.
     * @param string $header Markup for the header.
     * @param string $footer Markup for the footer.
     * @param bool $remove If true, nothing is inserted (the branding is turned off).
     * @return string|null The updated page, or null when the page could not be
     *                     changed (no <body> element).
     */
    public static function inject(string $html, string $header, string $footer, bool $remove = false): ?string
    {
        if ($remove) {
            return null;
        }
        if (!preg_match('/<body\b[^>]*>/i', $html, $match, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $bodyEnd = $match[0][1] + strlen($match[0][0]);
        $html = substr($html, 0, $bodyEnd) . $header . substr($html, $bodyEnd);

        // Find </body> again: the header may contain markup of any shape.
        if (!preg_match('/<\/body\s*>/i', $html, $match, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $bodyClose = $match[0][1];

        return substr($html, 0, $bodyClose) . $footer . substr($html, $bodyClose);
    }
}
