<?php
/**
 * Copyright (c) 2026 Board of Trustees of the University of Illinois.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

namespace IopnBranding\Form;

use IopnBranding\LinkListParser;
use IopnBranding\Settings;
use Laminas\Form\Element;
use Laminas\Form\Form;
use Laminas\Validator\Callback;
use Laminas\Validator\NotEmpty;

/**
 * The module configuration form.
 *
 * Built the way Omeka's own settings forms are built: a Laminas form with
 * `element_groups`, which core renders as <fieldset><legend> sections, a
 * label and `info` help text on every element, `required` on the elements
 * that must be filled, and an input filter that rejects bad values instead
 * of letting them reach the public pages.
 *
 * The module configuration page supplies the <form> element, the CSRF token
 * and the save button, so this class adds no submit button of its own.
 */
class ConfigForm extends Form
{
    public function init()
    {
        $this->setOption('element_groups', [
            'appearance' => 'Appearance', // @translate
            'identity' => 'Site identity', // @translate
            'footer' => 'Footer links', // @translate
            'contact' => 'Contact information', // @translate
            'options' => 'Options', // @translate
        ]);

        $this->addMode();
        $this->addIdentity();
        $this->addFooterLinks();
        $this->addContact();
        $this->addOptions();

        $this->addInputFilters();
    }

    /**
     * How the header and footer are drawn.
     */
    private function addMode(): void
    {
        $this->add([
            'name' => 'brandMode',
            'type' => Element\Radio::class,
            'options' => [
                'element_group' => 'appearance',
                'label' => 'Header and footer', // @translate
                'info' => 'The Toolkit version is the university\'s current header and footer. Plain markup is drawn by this module and needs no JavaScript. Choose neither to leave the theme in charge.', // @translate
                'value_options' => [
                    Settings::MODE_TOOLKIT => 'Illinois Web Toolkit components (recommended)', // @translate
                    Settings::MODE_STATIC => 'Plain markup served by this module', // @translate
                    Settings::MODE_NONE => 'Do not add a header or footer', // @translate
                ],
            ],
            'attributes' => [
                'id' => 'iopn-branding-mode',
            ],
        ]);

        $this->add([
            'name' => 'staticThemes',
            'type' => Element\Text::class,
            'options' => [
                'element_group' => 'appearance',
                'label' => 'Themes that always use plain markup', // @translate
                'info' => 'Comma-separated theme directory names. With the Toolkit selected above, sites using these themes get the plain header and footer instead, because these themes reduce the root font size and shrink the Toolkit\'s text.', // @translate
            ],
            'attributes' => [
                'id' => 'iopn-branding-static-themes',
            ],
        ]);
    }

    /**
     * The site name and the parent unit shown in the header.
     */
    private function addIdentity(): void
    {
        $this->add([
            'name' => 'siteName',
            'type' => Element\Text::class,
            'options' => [
                'element_group' => 'identity',
                'label' => 'Site name', // @translate
                'info' => 'The name shown next to the parent unit in the header, and in the footer. It does not have to match the Omeka site title.', // @translate
                'show_required' => true,
            ],
            'attributes' => [
                'id' => 'iopn-branding-site-name',
                'required' => true,
            ],
        ]);

        $this->add([
            'name' => 'siteUrl',
            'type' => Element\Url::class,
            'options' => [
                'element_group' => 'identity',
                'label' => 'Site URL', // @translate
                'show_required' => true,
            ],
            'attributes' => [
                'id' => 'iopn-branding-site-url',
                'required' => true,
            ],
        ]);
        $this->get('siteUrl')->getValidator()->setMessages([
            \Laminas\Validator\Uri::INVALID => 'Enter an absolute address, such as https://iopn.library.illinois.edu/.', // @translate
            \Laminas\Validator\Uri::NOT_URI => 'Enter an absolute address, such as https://iopn.library.illinois.edu/.', // @translate
        ]);

        $this->add([
            'name' => 'useSiteTitle',
            'type' => Element\Checkbox::class,
            'options' => [
                'element_group' => 'identity',
                'label' => 'Use the current site\'s title as the site name', // @translate
                'info' => 'When selected, each site shows its own Omeka title here and the site name above is only a fallback.', // @translate
            ],
            'attributes' => [
                'id' => 'iopn-branding-use-site-title',
            ],
        ]);

        $this->add([
            'name' => 'showSiteMark',
            'type' => Element\Checkbox::class,
            'options' => [
                'element_group' => 'identity',
                'label' => 'Show the IOPN wordmark in place of the site name', // @translate
                'info' => 'The wordmark\'s alternative text is the site name, so screen readers still announce it.', // @translate
            ],
            'attributes' => [
                'id' => 'iopn-branding-show-site-mark',
            ],
        ]);

        $this->add([
            'name' => 'primaryUnitName',
            'type' => Element\Text::class,
            'options' => [
                'element_group' => 'identity',
                'label' => 'Parent unit name', // @translate
                'info' => 'The library, school or unit that runs this site, as the university header names it.', // @translate
                'show_required' => true,
            ],
            'attributes' => [
                'id' => 'iopn-branding-primary-unit-name',
                'required' => true,
            ],
        ]);

        $this->add([
            'name' => 'primaryUnitUrl',
            'type' => Element\Url::class,
            'options' => [
                'element_group' => 'identity',
                'label' => 'Parent unit URL', // @translate
                'show_required' => true,
            ],
            'attributes' => [
                'id' => 'iopn-branding-primary-unit-url',
                'required' => true,
            ],
        ]);
        $this->get('primaryUnitUrl')->getValidator()->setMessages([
            \Laminas\Validator\Uri::INVALID => 'Enter an absolute address, such as https://www.library.illinois.edu/.', // @translate
            \Laminas\Validator\Uri::NOT_URI => 'Enter an absolute address, such as https://www.library.illinois.edu/.', // @translate
        ]);
    }

    /**
     * The footer's link columns and social accounts.
     */
    private function addFooterLinks(): void
    {
        $this->add([
            'name' => 'footerLinks',
            'type' => Element\Textarea::class,
            'options' => [
                'element_group' => 'footer',
                'label' => 'Footer link columns', // @translate
                'info' => 'One entry per line. Start a column with "@ Heading", then add one "Link label | https://example.edu/page" per line. Only http, https and mailto addresses are accepted.', // @translate
            ],
            'attributes' => [
                'id' => 'iopn-branding-footer-links',
                'rows' => 18,
            ],
        ]);

        $this->add([
            'name' => 'socialLinks',
            'type' => Element\Textarea::class,
            'options' => [
                'element_group' => 'footer',
                'label' => 'Social media links', // @translate
                'info' => 'One "Link label | https://example.edu/page" per line. Naming the label after a service the Campus Toolkit knows — Bluesky, Facebook, Flickr, GitHub, Instagram, LinkedIn, Mastodon, Pinterest, Reddit, Snapchat, Spotify, Threads, TikTok, Twitter, Weibo, WhatsApp, X, Yelp or YouTube — shows its icon instead of its text.', // @translate
            ],
            'attributes' => [
                'id' => 'iopn-branding-social-links',
                'rows' => 4,
            ],
        ]);
    }

    /**
     * Who to contact, as the footer's own column shows it.
     */
    private function addContact(): void
    {
        $this->add([
            'name' => 'contactSource',
            'type' => Element\Radio::class,
            'options' => [
                'element_group' => 'contact',
                'label' => 'Contact details', // @translate
                'info' => 'The University Library option shows the Library\'s own address, telephone number, Ask a Librarian link and social media accounts, and ignores the fields below.', // @translate
                'value_options' => [
                    Settings::CONTACT_LIBRARY => 'University Library', // @translate
                    Settings::CONTACT_CUSTOM => 'Custom details', // @translate
                ],
            ],
            'attributes' => [
                'id' => 'iopn-branding-contact-source',
            ],
        ]);

        $this->add([
            'name' => 'contactAddress',
            'type' => Element\Textarea::class,
            'options' => [
                'element_group' => 'contact',
                'label' => 'Mailing address', // @translate
                'info' => 'One line per line of the address. Leave empty to omit the address.', // @translate
            ],
            'attributes' => [
                'id' => 'iopn-branding-contact-address',
                'rows' => 3,
            ],
        ]);

        $this->add([
            'name' => 'contactEmail',
            'type' => Element\Email::class,
            'options' => [
                'element_group' => 'contact',
                'label' => 'Email', // @translate
            ],
            'attributes' => [
                'id' => 'iopn-branding-contact-email',
            ],
        ]);

        // The element also validates against its HTML5 pattern; point that
        // check at the readable message instead of the raw expression.
        foreach ($this->getInputFilter()->get('contactEmail')
            ->getValidatorChain()
            ->getValidators() as $validator
        ) {
            $validator['instance']->setMessages(array_fill_keys(
                array_keys($validator['instance']->getMessageTemplates()),
                'Enter a valid email address, or leave the field empty.' // @translate
            ));
        }

        $this->add([
            'name' => 'contactPhone',
            'type' => Element\Text::class,
            'options' => [
                'element_group' => 'contact',
                'label' => 'Telephone', // @translate
            ],
            'attributes' => [
                'id' => 'iopn-branding-contact-phone',
            ],
        ]);

    }

    /**
     * The favicon, and the campus cookie preferences button.
     */
    private function addOptions(): void
    {
        $this->add([
            'name' => 'favicon',
            'type' => Element\Radio::class,
            'options' => [
                'element_group' => 'options',
                'label' => 'Favicon', // @translate
                'info' => 'The site theme usually sets the favicon. Choose one here to replace it on every public page.', // @translate
                'value_options' => [
                    Settings::FAVICON_ILLINOIS => 'University of Illinois', // @translate
                    Settings::FAVICON_IOPN => 'IOPN', // @translate
                    Settings::FAVICON_NONE => 'Leave the theme\'s favicon', // @translate
                ],
            ],
            'attributes' => [
                'id' => 'iopn-branding-favicon',
            ],
        ]);

        $this->add([
            'name' => 'cookieConsent',
            'type' => Element\Checkbox::class,
            'options' => [
                'element_group' => 'options',
                'label' => 'Offer the campus cookie preferences', // @translate
                'info' => 'Adds the university\'s OneTrust cookie preferences button to the footer.', // @translate
            ],
            'attributes' => [
                'id' => 'iopn-branding-cookie-consent',
            ],
        ]);
    }

    /**
     * Reject anything the header and footer cannot render, so a bad value
     * never reaches a public page: URLs are checked for type and scheme, and
     * the link lists are parsed with the same parser the footer renders with.
     */
    private function addInputFilters(): void
    {
        $filter = $this->getInputFilter();

        foreach (['brandMode', 'favicon', 'contactSource'] as $name) {
            $filter->add([
                'name' => $name,
                'required' => false,
                'validators' => [
                    [
                        'name' => 'InArray',
                        'options' => [
                            'haystack' => array_keys($this->get($name)->getValueOptions()),
                            'messages' => [
                                'notInArray' => 'Choose one of the options listed.', // @translate
                            ],
                        ],
                    ],
                ],
            ]);
        }

        foreach (['staticThemes', 'primaryUnitName', 'contactAddress', 'contactPhone'] as $name) {
            $filter->add([
                'name' => $name,
                'required' => false,
                'filters' => [
                    ['name' => 'StringTrim'],
                ],
            ]);
        }

        $filter->add([
            'name' => 'siteName',
            'required' => true,
            'filters' => [
                ['name' => 'StringTrim'],
            ],
            'validators' => [
                [
                    'name' => 'NotEmpty',
                    'options' => [
                        'messages' => [
                            NotEmpty::IS_EMPTY => 'Enter the site name.', // @translate
                        ],
                    ],
                ],
            ],
        ]);

        $filter->add([
            'name' => 'contactEmail',
            'required' => false,
            'filters' => [
                ['name' => 'StringTrim'],
            ],
        ]);

        $filter->add($this->urlInput('siteUrl', 'https://iopn.library.illinois.edu/'));
        $filter->add($this->urlInput('primaryUnitUrl', 'https://www.library.illinois.edu/'));
        $filter->add($this->linkListInput('footerLinks', true));
        $filter->add($this->linkListInput('socialLinks', false));
    }

    /**
     * A required http(s) URL, checked the same way the footer's links are.
     */
    private function urlInput(string $name, string $example): array
    {
        return [
            'name' => $name,
            'required' => true,
            'filters' => [
                ['name' => 'StringTrim'],
            ],
            'validators' => [
                [
                    'name' => 'NotEmpty',
                    'options' => [
                        'messages' => [
                            'isEmpty' => 'Enter an address such as ' . $example . '.',
                        ],
                    ],
                ],
                [
                    'name' => Callback::class,
                    'options' => [
                        'messages' => [
                            Callback::INVALID_VALUE => 'Enter an http or https address, such as ' . $example . '.',
                        ],
                        'callback' => static function ($value) {
                            return LinkListParser::isAllowedUrl($value);
                        },
                    ],
                ],
            ],
        ];
    }

    /**
     * A link list, validated with the parser the footer renders with.
     *
     * @param string $name
     * @param bool $sectioned True for the footer columns, which use headings.
     */
    private function linkListInput(string $name, bool $sectioned): array
    {
        return [
            'name' => $name,
            'required' => false,
            'validators' => [
                [
                    'name' => Callback::class,
                    'options' => [
                        'messages' => [
                            Callback::INVALID_VALUE => $sectioned
                                ? 'Some lines could not be read. Each one needs a link label, a vertical bar and an http, https or mailto address, under an "@ Heading" line.'
                                : 'Some lines could not be read. Each one needs a link label, a vertical bar and an http, https or mailto address.',
                        ],
                        'callback' => static function ($value) use ($sectioned) {
                            $errors = [];
                            if ($sectioned) {
                                LinkListParser::parseSections((string) $value, $errors);
                            } else {
                                LinkListParser::parseLinks((string) $value, $errors);
                            }
                            return !$errors;
                        },
                    ],
                ],
            ],
        ];
    }
}
