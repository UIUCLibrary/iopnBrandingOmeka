<?php
/**
 * Copyright (c) 2026 Board of Trustees of the University of Illinois.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

namespace IopnBranding;

use Omeka\Settings\Settings as SettingsStorage;

/**
 * The module's settings: defaults, validation, and how the saved values turn
 * into what the header and footer render.
 *
 * Values are stored as Omeka settings under the "iopnBranding:" prefix. The
 * settings are installation-wide: they apply to every public site, which is
 * what "the university header and footer on all of our sites" means.
 */
class Settings
{
    /**
     * The module's directory name, which is its identity to Omeka.
     *
     * Omeka derives the module id from the directory. AssetUrl matches against
     * that id, so this must agree with the directory exactly, case included:
     * if it does not, assetUrl() returns null, the stylesheet link renders
     * with an empty href, and every theme's own CSS then styles the header and
     * footer unopposed. The page still renders, so the failure is silent.
     *
     * The release tarball unpacks to IopnBranding/, so that is the spelling
     * that matters. Omeka lowercases setting ids on read and write, so the
     * setting prefix this also builds is unaffected by the case.
     */
    public const MODULE_ID = 'IopnBranding';

    public const MODE_TOOLKIT = 'toolkit';
    public const MODE_STATIC = 'static';
    public const MODE_NONE = 'none';
    public const MODES = [self::MODE_TOOLKIT, self::MODE_STATIC, self::MODE_NONE];

    public const FAVICON_ILLINOIS = 'illinois';
    public const FAVICON_IOPN = 'iopn';
    public const FAVICON_NONE = 'none';
    public const FAVICONS = [self::FAVICON_ILLINOIS, self::FAVICON_IOPN, self::FAVICON_NONE];

    /** Sent as utm_source with links back to illinois.edu, as the Toolkit components do. */
    public const UTM_SOURCE = 'IOPN';

    public const ILLINOIS_URL = 'https://illinois.edu/';
    public const TOOLKIT_BASE_URL = 'https://cdn.toolkit.illinois.edu';
    public const TOOLKIT_MAJOR_VERSION = '3';

    public const DEFAULT_FOOTER_LINKS = <<<'LINKS'
# About
About IOPN | https://iopn.library.illinois.edu/iopn-mission/
Advisory Board | https://iopn.library.illinois.edu/advisory-board/
Policies | https://iopn.library.illinois.edu/policies/
IOPN News | https://iopn.library.illinois.edu/news/
Contact | https://iopn.library.illinois.edu/contact/
Accessibility | https://iopn.library.illinois.edu/policies/#accessibility
# Publishing Without Walls
About PWW | https://iopn.library.illinois.edu/publishing-without-walls/
PWW Catalog | https://iopn.library.illinois.edu/books/pww/catalog
AFRO-PWW Project | https://pww.afro.illinois.edu
# Windsor & Downs
About Windsor and Downs | https://iopn.library.illinois.edu/windsor-downs-press/
Windsor and Downs Catalog | https://iopn.library.illinois.edu/books/windsor-downs/catalog
# IOPN Journals
About IOPN Journals | https://iopn.library.illinois.edu/iopn-journals/
IOPN Journals Catalog | https://iopn.library.illinois.edu/journals/
LINKS;

    public const CONTACT_LIBRARY = 'library';
    public const CONTACT_CUSTOM = 'custom';
    public const CONTACT_SOURCES = [self::CONTACT_LIBRARY, self::CONTACT_CUSTOM];

    public const LIBRARY_ADDRESS = "1408 W. Gregory Dr.\nUrbana, IL 61801";
    public const LIBRARY_PHONE = '217-333-2290';
    /** The Library's own footer identity: the site name and the link's target. */
    public const LIBRARY_SITE_NAME = 'Main Library Information';
    public const LIBRARY_SITE_URL = 'https://www.library.illinois.edu/';

    public const LIBRARY_CONTACT_URL = 'https://www.library.illinois.edu/ask-us/';

    /** The Library's own social accounts, as library.illinois.edu lists them. */
    public const LIBRARY_SOCIAL_LINKS = <<<'LINKS'
Facebook | https://www.facebook.com/uillinoislibrary
Instagram | https://www.instagram.com/uillinoislibrary/
TikTok | https://www.tiktok.com/@uillinoislibrary
Reddit | https://www.reddit.com/user/UIllinoisLibrary
LINKS;

    public const DEFAULT_SETTINGS = [
        'brandMode' => self::MODE_TOOLKIT,
        // Themes that shrink the root font size make the Toolkit's rem-based
        // footer text render too small. At html { font-size: 10px } the Toolkit
        // links come out at 11.25px instead of 18px, and nothing can raise them
        // from outside, because rem always resolves against <html>. Those themes
        // get the hand-built footer, which sizes in px.
        //
        // ksharp is the only theme measured doing this. Of the other Omeka
        // themes, everything except centerrow and thedaily leaves the root at
        // the default 16px; those two set 18px, which scales the Toolkit text up
        // proportionally rather than breaking it. The list keeps the themes it
        // had that still exist, and drops the names that never did (centre,
        // minimal, simple, newspaper, historical, centerrow-left and
        // centerrow-right are not published Omeka themes).
        'staticThemes' => 'centerrow, ksharp',
        'useSiteTitle' => false,
        'siteName' => 'Illinois Open Publishing Network',
        'siteUrl' => 'https://iopn.library.illinois.edu/',
        'showSiteMark' => true,
        'primaryUnitName' => 'University Library',
        'primaryUnitUrl' => 'https://www.library.illinois.edu/',
        'footerLinks' => self::DEFAULT_FOOTER_LINKS,
        // The Library's own footer details, matching library.illinois.edu.
        'contactSource' => self::CONTACT_LIBRARY,
        'contactAddress' => self::LIBRARY_ADDRESS,
        'contactEmail' => '',
        'contactPhone' => self::LIBRARY_PHONE,
        'socialLinks' => self::LIBRARY_SOCIAL_LINKS,
        'cookieConsent' => true,
        'favicon' => self::FAVICON_ILLINOIS,
        'showOnShowPages' => true,
    ];

    private const TEXT_SETTINGS = [
        'staticThemes',
        'siteName',
        'siteUrl',
        'primaryUnitName',
        'primaryUnitUrl',
        'footerLinks',
        'contactAddress',
        'contactEmail',
        'contactPhone',
        'socialLinks',
    ];

    private const ENUM_SETTINGS = [
        'brandMode' => self::MODES,
        'favicon' => self::FAVICONS,
        'contactSource' => self::CONTACT_SOURCES,
    ];

    private const BOOLEAN_SETTINGS = [
        'useSiteTitle',
        'showSiteMark',
        'cookieConsent',
        'showOnShowPages',
    ];

    /**
     * @var SettingsStorage
     */
    private $storage;

    public function __construct(SettingsStorage $storage)
    {
        $this->storage = $storage;
    }

    /**
     * Get a saved value, falling back to the default.
     *
     * @param string $name
     * @return mixed
     */
    public function get($name)
    {
        if ('useLibraryContact' === $name) {
            return self::CONTACT_LIBRARY === $this->get('contactSource');
        }
        if (!array_key_exists($name, self::DEFAULT_SETTINGS)) {
            return null;
        }
        $value = $this->storage->get(self::key($name), self::DEFAULT_SETTINGS[$name]);
        return $this->normalise($name, $value);
    }

    /**
     * All settings as an array with the default keys, for filling the form.
     *
     * @return array
     */
    public function toArray()
    {
        $values = [];
        foreach (array_keys(self::DEFAULT_SETTINGS) as $name) {
            $values[$name] = $this->get($name);
        }
        return $values;
    }

    /**
     * Save a complete settings array, as produced by ConfigForm.
     *
     * The form's input filter has already rejected anything the header and
     * footer cannot render, so the values are stored as they arrive.
     *
     * @param array $values
     */
    public function save(array $values)
    {
        foreach (self::DEFAULT_SETTINGS as $name => $default) {
            $value = $values[$name] ?? $default;
            if (in_array($name, self::BOOLEAN_SETTINGS, true)) {
                $value = (bool) $value;
            } elseif (is_string($value)) {
                $value = trim($value);
            }
            $this->storage->set(self::key($name), $value);
        }
    }

    /**
     * How the current site's pages render the branding.
     *
     * Toolkit rendering falls back to hand-coded markup for the themes listed
     * in "static themes", because the Toolkit's rem-based sizes shrink under
     * themes that reduce the root font size.
     *
     * @param string $themeId The active site theme: its directory name.
     * @return string One of MODES.
     */
    public function modeForTheme($themeId)
    {
        $mode = $this->get('brandMode');
        if (self::MODE_TOOLKIT === $mode && in_array($themeId, $this->parseThemeList($this->get('staticThemes')), true)) {
            return self::MODE_STATIC;
        }
        return $mode;
    }

    /**
     * Split a comma- and/or whitespace-separated theme list.
     *
     * @param string $value
     * @return string[]
     */
    public function parseThemeList($value)
    {
        $themes = preg_split('/[\s,]+/', (string) $value);
        return array_values(array_filter($themes, 'strlen'));
    }

    /**
     * The Toolkit bundle URL for one asset, e.g.
     * https://cdn.toolkit.illinois.edu/3/toolkit.css
     *
     * The bundle carries illinois.css (fonts and colour variables), the
     * ilw-header and ilw-footer styles and the script that upgrades them. The
     * per-component paths the Toolkit documentation also shows
     * (/ilw-header/3/ilw-header.css) are not served by the CDN, and splitting
     * the stylesheet from the script leaves the components unstyled.
     *
     * @param string $extension "css" or "js"
     * @return string
     */
    public static function toolkitUrl($extension)
    {
        return self::TOOLKIT_BASE_URL . '/' . self::TOOLKIT_MAJOR_VERSION . '/toolkit.' . $extension;
    }

    /**
     * The Omeka setting name for a setting.
     *
     * @param string $name
     * @return string
     */
    public static function key($name)
    {
        return self::MODULE_ID . ':' . $name;
    }

    /**
     * Coerce a stored value to the type of its setting.
     *
     * @param string $name
     * @param mixed $value
     * @return mixed
     */
    private function normalise($name, $value)
    {
        if (in_array($name, self::BOOLEAN_SETTINGS, true)) {
            return (bool) $value;
        }
        $allowed = self::ENUM_SETTINGS[$name] ?? null;
        if ($allowed && !in_array($value, $allowed, true)) {
            return self::DEFAULT_SETTINGS[$name];
        }
        return is_string($value) ? $value : (string) $value;
    }
}
