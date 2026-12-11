<?php
/**
 * Copyright (c) 2026 Board of Trustees of the University of Illinois.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

namespace IopnBranding\View\Helper;

use IopnBranding\CampusFooter;
use IopnBranding\LinkListParser;
use IopnBranding\Settings;
use Laminas\View\Helper\AbstractHelper;

/**
 * The values the header and footer templates render, together with the
 * rendered fragments for the current page.
 *
 *   $brand = $this->branding();          // the data array
 *   $this->branding->header();          // header markup ('' when turned off)
 *   $this->branding->footer();          // footer markup ('' when turned off)
 */
class Branding extends AbstractHelper
{
    public const FAVICON_ILLINOIS_ICO = 'https://cdn.brand.illinois.edu/favicon.ico';
    public const FAVICON_ILLINOIS_SVG = 'https://cdn.brand.illinois.edu/favicon.svg';

    /**
     * @var Settings
     */
    private $settings;

    /**
     * @var CampusFooter
     */
    private $campusFooter;

    /**
     * @var callable|null Store for the campus footer feed: $store('get') and
     *                     $store('set', array $value).
     */
    private $campusFooterStore;

    /**
     * @var array|null
     */
    private $data;

    public function __construct(Settings $settings, CampusFooter $campusFooter, ?callable $campusFooterStore = null)
    {
        $this->settings = $settings;
        $this->campusFooter = $campusFooter;
        $this->campusFooterStore = $campusFooterStore;
    }

    /**
     * @return array
     */
    public function __invoke()
    {
        return $this->data();
    }

    /**
     * The header markup for the current page.
     *
     * @return string
     */
    public function header()
    {
        return $this->render('iopn-branding/partials/header.phtml');
    }

    /**
     * The footer markup for the current page.
     *
     * @return string
     */
    public function footer()
    {
        return $this->render('iopn-branding/partials/footer.phtml');
    }

    /**
     * The data the partials render.
     *
     * @return array
     */
    public function data()
    {
        if (null === $this->data) {
            $this->data = $this->buildData();
        }
        return $this->data;
    }

    /**
     * @return array
     */
    private function buildData()
    {
        $view = $this->getView();
        $site = $view->currentSite();
        $contact = $this->contact();

        return [
            'mode' => $site ? $this->settings->modeForTheme((string) $site->theme()) : Settings::MODE_NONE,
            'siteName' => $this->footerSiteName($site),
            'siteUrl' => $this->footerSiteUrl(),
            'siteMarkUrl' => $this->settings->get('showSiteMark')
                ? $view->assetUrl('images/iopn-wordmark-color.svg', Settings::moduleId(), false, true, true)
                : null,
            'primaryUnitName' => $this->settings->get('primaryUnitName'),
            'primaryUnitUrl' => $this->settings->get('primaryUnitUrl'),
            'useLibraryContact' => $this->settings->get('useLibraryContact'),
            'contact' => $contact,
            'address' => $contact['address'],
            'email' => $contact['email'],
            'phone' => $contact['phone'],
            'phoneHref' => (string) preg_replace('/[^\d+]/', '', $contact['phone']),
            'socialLinks' => LinkListParser::parseLinks(
                $this->settings->get('useLibraryContact')
                    ? Settings::LIBRARY_SOCIAL_LINKS
                    : $this->settings->get('socialLinks')
            ),
            'footerSections' => LinkListParser::parseSections($this->settings->get('footerLinks')),
            'cookieConsent' => $this->settings->get('cookieConsent'),
            'utmSource' => Settings::UTM_SOURCE,
            'illinoisHeaderUrl' => CampusFooter::withUtm(Settings::ILLINOIS_URL, Settings::UTM_SOURCE, 'header'),
            'illinoisFooterUrl' => CampusFooter::withUtm(Settings::ILLINOIS_URL, Settings::UTM_SOURCE, 'footer'),
            'campus' => $this->campusFooter->get($this->campusFooterStore),
            'faviconLinks' => $this->faviconLinks(),
        ];
    }

    /**
     * The footer's site name: the Library's own while its details are shown.
     *
     * @param mixed $site The current site, when there is one.
     * @return string
     */
    private function footerSiteName($site)
    {
        if ($this->settings->get('useLibraryContact')) {
            return Settings::LIBRARY_SITE_NAME;
        }
        return $this->settings->get('useSiteTitle') && $site
            ? $site->title()
            : $this->settings->get('siteName');
    }

    /**
     * @return string
     */
    private function footerSiteUrl()
    {
        return $this->settings->get('useLibraryContact')
            ? Settings::LIBRARY_SITE_URL
            : $this->settings->get('siteUrl');
    }

    /**
     * The footer's contact details.
     *
     * The "University Library" contact source swaps in the Library's own
     * address and telephone number; "custom" uses the fields below it.
     *
     * @return array
     */
    private function contact()
    {
        if ($this->settings->get('useLibraryContact')) {
            return [
                'address' => Settings::LIBRARY_ADDRESS,
                'email' => '',
                'phone' => Settings::LIBRARY_PHONE,
            ];
        }

        return [
            'address' => $this->settings->get('contactAddress'),
            'email' => $this->settings->get('contactEmail'),
            'phone' => $this->settings->get('contactPhone'),
        ];
    }

    /**
     * Favicon URLs for the chosen icon.
     *
     * @return string[]
     */
    private function faviconLinks()
    {
        switch ($this->settings->get('favicon')) {
            case Settings::FAVICON_ILLINOIS:
                return [self::FAVICON_ILLINOIS_ICO, self::FAVICON_ILLINOIS_SVG];
            case Settings::FAVICON_IOPN:
                return [$this->getView()->assetUrl('images/iopn-favicon-32x32.png', Settings::moduleId(), false, true, true)];
        }
        return [];
    }

    /**
     * @param string $template
     * @return string
     */
    private function render($template)
    {
        $data = $this->data();
        if (Settings::MODE_NONE === $data['mode']) {
            return '';
        }
        return (string) $this->getView()->partial($template, ['brand' => $data]);
    }
}
