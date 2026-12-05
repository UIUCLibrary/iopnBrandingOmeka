<?php
/**
 * Copyright (c) 2026 Board of Trustees of the University of Illinois.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

require __DIR__ . '/bootstrap.php';

use IopnBranding\BrandingInjector;
use IopnBranding\CampusFooter;
use IopnBranding\LinkListParser;
use IopnBranding\Settings;

// LinkListParser: sections, links, allowed URLs.

$errors = [];
$sections = LinkListParser::parseSections("# About\nAbout | https://example.edu/about\n# Journals\nJournal A | https://example.edu/a", $errors);
assertSame([
    ['label' => 'About', 'links' => [['label' => 'About', 'url' => 'https://example.edu/about']]],
    ['label' => 'Journals', 'links' => [['label' => 'Journal A', 'url' => 'https://example.edu/a']]],
], $sections, 'sections are grouped under their headings');
assertSame([], $errors, 'valid sections produce no errors');

$errors = [];
$sections = LinkListParser::parseSections("Orphan | https://example.edu/orphan\n# Empty\n# Ok\nMail | mailto:a@b.edu\nBad | javascript:alert(1)", $errors);
assertSame([['label' => 'Ok', 'links' => [['label' => 'Mail', 'url' => 'mailto:a@b.edu']]]], $sections, 'links before a heading and sections without links are dropped');
assertSame(2, count($errors), 'invalid lines are reported');

assertSame(['label' => 'A', 'url' => 'https://e.edu/'], LinkListParser::parseLink('  A  |  https://e.edu/  '), 'labels and URLs are trimmed');
assertSame(null, LinkListParser::parseLink('No separator'), 'a line without a separator is invalid');
assertSame(null, LinkListParser::parseLink('A | /relative'), 'relative URLs are rejected');
assertSame(null, LinkListParser::parseLink('A | https://e.edu | extra'), 'extra separators are rejected');

assertTrue(LinkListParser::isAllowedUrl('https://example.edu/'), 'https is allowed');
assertTrue(LinkListParser::isAllowedUrl('http://example.edu/'), 'http is allowed');
assertTrue(LinkListParser::isAllowedUrl('mailto:a@example.edu'), 'mailto is allowed');
assertSame(false, LinkListParser::isAllowedUrl('javascript:alert(1)'), 'javascript: is rejected');
assertSame(false, LinkListParser::isAllowedUrl('data:text/html,x'), 'data: is rejected');
assertSame(false, LinkListParser::isAllowedUrl('mailto:not-an-address'), 'a malformed mailto is rejected');
assertSame(false, LinkListParser::isAllowedUrl(''), 'an empty URL is rejected');

// Settings: defaults, typing and persistence.

$storage = new Omeka\Settings\Settings();
$settings = new Settings($storage);
$defaults = $settings->toArray();
assertSame(Settings::DEFAULT_SETTINGS, $defaults, 'unsaved settings read as the defaults');
assertSame(Settings::MODE_TOOLKIT, $defaults['brandMode'], 'the Toolkit is the default mode');
assertSame(Settings::CONTACT_LIBRARY, $defaults['contactSource'], 'the Library contact details are the default');
assertSame(
    ['Main Library Information', 'https://www.library.illinois.edu/'],
    [Settings::LIBRARY_SITE_NAME, Settings::LIBRARY_SITE_URL],
    'the Library footer names itself and links to its homepage'
);
assertSame(true, $settings->get('useLibraryContact'), 'the Library contact choice is derived from the source');
assertSame(Settings::LIBRARY_ADDRESS, $defaults['contactAddress'], 'the default address is the Library\'s');
assertSame(Settings::LIBRARY_PHONE, $defaults['contactPhone'], 'the default telephone is the Library\'s');

// The form has already validated; save() types and trims what it receives.
$settings->save([
    'brandMode' => 'static',
    'favicon' => Settings::FAVICON_NONE,
    'siteName' => '  A Site  ',
    'siteUrl' => 'https://example.edu/',
    'showSiteMark' => '1',
    'contactSource' => Settings::CONTACT_CUSTOM,
    'contactAddress' => "  1 Main St\nUrbana, IL  ",
    'footerLinks' => "# About\nAbout | https://example.edu/about",
    'socialLinks' => 'Mastodon | https://example.edu/@site',
]);
assertSame('static', $settings->get('brandMode'), 'saved values are read back');
assertSame(true, $settings->get('showSiteMark'), 'a posted checkbox is on');
assertSame(false, $settings->get('useSiteTitle'), 'checkboxes absent from the save are off');
assertSame(Settings::CONTACT_CUSTOM, $settings->get('contactSource'), 'the contact source is saved');
assertSame(false, $settings->get('useLibraryContact'), 'custom details turn the Library contact off');
assertSame('A Site', $settings->get('siteName'), 'text is trimmed');
assertSame("1 Main St\nUrbana, IL", $settings->get('contactAddress'), 'multi-line text keeps its newlines');
assertSame('static', $storage->get(Settings::key('brandMode')), 'settings are stored under the module prefix');
assertSame(
    [['label' => 'About', 'links' => [['label' => 'About', 'url' => 'https://example.edu/about']]]],
    LinkListParser::parseSections($settings->get('footerLinks')),
    'the saved footer parses'
);

// A save that omits a setting restores its default.
$settings->save([]);
assertSame(Settings::DEFAULT_SETTINGS, $settings->toArray(), 'omitted settings fall back to the defaults');

$settings->save(['brandMode' => Settings::MODE_TOOLKIT]);
assertSame(Settings::MODE_STATIC, $settings->modeForTheme('centerrow'), 'a listed theme switches the Toolkit to plain markup');
assertSame(Settings::MODE_TOOLKIT, $settings->get('brandMode'), 'the theme adjustment is not stored');
$storage->set(Settings::key('brandMode'), Settings::MODE_TOOLKIT);
assertSame(Settings::MODE_TOOLKIT, $settings->modeForTheme('default'), 'an unlisted theme keeps the Toolkit');
assertSame(['a', 'b'], $settings->parseThemeList(' a, b '), 'the theme list splits on commas and spaces');
assertSame('https://cdn.toolkit.illinois.edu/3/toolkit.css', Settings::toolkitUrl('css'), 'the Toolkit stylesheet is the versioned bundle');
assertSame('https://cdn.toolkit.illinois.edu/3/toolkit.js', Settings::toolkitUrl('js'), 'the Toolkit script is the versioned bundle');

// CampusFooter: feed normalisation and UTM parameters.

$feed = CampusFooter::normalize([
    'illinois' => [
        'sections' => [
            ['label' => 'Resources', 'links' => [['label' => 'A', 'href' => 'https://example.edu/a'], ['label' => '', 'href' => 'https://example.edu/b']]],
            ['label' => '', 'links' => [['label' => 'Dropped', 'href' => 'https://example.edu/c']]],
        ],
        'copyright' => ['label' => 'Copyright', 'href' => 'https://example.edu/copyright'],
    ],
]);
assertSame([['label' => 'Resources', 'links' => [['label' => 'A', 'href' => 'https://example.edu/a']]]], $feed['sections'], 'malformed sections and links are dropped');
assertSame('Copyright', $feed['legal']['copyright']['label'], 'a feed legal link is used');
assertSame(CampusFooter::FALLBACK_LEGAL['privacy'], CampusFooter::normalize(null)['legal']['privacy'], 'the fallback is used when the feed is missing');

assertSame(
    'https://illinois.edu/?utm_source=IOPN&utm_medium=web&utm_campaign=header',
    CampusFooter::withUtm('https://illinois.edu/', 'IOPN', 'header'),
    'UTM parameters are appended'
);
assertSame(
    'https://illinois.edu/p?a=1&utm_source=IOPN&utm_medium=web&utm_campaign=footer',
    CampusFooter::withUtm('https://illinois.edu/p?a=1', 'IOPN', 'footer'),
    'existing query strings are extended'
);

// BrandingInjector: placement of the fragments.

$page = "<!doctype html><html><head><title>T</title></head><body class=\"x\">\n<main>Content</main>\n</body></html>";
$result = BrandingInjector::inject($page, '<header>H</header>', '<footer>F</footer>');
assertSame(true, strpos($result, '<body class="x"><header>H</header>') !== false, 'the header is the first thing in the body');
assertSame(true, strpos($result, '<footer>F</footer></body>') !== false, 'the footer is the last thing in the body');
assertSame(true, strpos($result, '<main>Content</main>') !== false, 'the page content is kept');
assertSame(null, BrandingInjector::inject($page, '<header>H</header>', '<footer>F</footer>', true), 'nothing is inserted when the branding is turned off');
assertSame(null, BrandingInjector::inject('<html>no body</html>', 'H', 'F'), 'a page without a body is left alone');

finish();
