# IOPN Branding for Omeka S

University of Illinois and Illinois Open Publishing Network (IOPN) branding for
every public site on an Omeka S install, as **one module**.

It puts the university header first inside `<body>` and the university footer
last, on every public page, whatever theme the site uses. No theme or core
template is overridden, so the theme's own header and footer keep working and
the university footer sits below them.

Editorial, management and admin pages are never changed.

The header and footer are the same ones
[`iopnBranding`](https://github.com/UIUCLibrary/iopnBranding) renders for OJS
and OMP: the Illinois Web Toolkit `ilw-header` and `ilw-footer` components, the
same Block I and wordmark artwork, and the same settings.

## Requirements

- Omeka S 3.2.0 or later, or 4.0.0 or later (see
  `omeka_version_constraint` in `config/module.ini`). PHP 8.1+.
- Browsers fetch the Illinois brand CDN (`cdn.brand.illinois.edu`), and in the
  default rendering mode the Illinois Web Toolkit CDN
  (`cdn.toolkit.illinois.edu`) and `api.brand.illinois.edu`.
- The server makes one outbound request to `https://api.brand.illinois.edu/footer`,
  cached for 24 hours, for the no-JavaScript version of the university footer.

## Installation

Install into `modules/IopnBranding`: title case, matching the PHP namespace and
Omeka's convention for module directories.

The directory name is the module's **identity**, not a label. Omeka stores it as
the id in the `module` table and uses it as the prefix on every setting, so the
name is the primary key. That has two consequences:

- **Renaming the directory on a live install is not a rename.** It registers as
  a different module: the old row and its settings orphan, and a fresh copy
  appears beside them. Decide the name before installing.
- Pick it now and keep it. Changing it later means migrating settings.

The module also loads correctly from any other spelling, because `Module.php`
registers its own autoloader against `__DIR__ . '/src'`. That override is what
makes an unusual directory name work; do not rely on it, since it exists only
to cover this case.

```sh
cd /path/to/omeka-s
git clone https://github.com/UIUCLibrary/iopnBrandingOmeka.git modules/IopnBranding
```

Then, as a **global administrator**: Modules → **IOPN Branding** → Install, then
Configure. It is a module with site-independent settings, so one configuration
covers every site on the install. Individual site administrators cannot change
it.

## Settings

| Setting | Default | Notes |
|---|---|---|
| Header and footer | Illinois Web Toolkit components | Alternatives: plain markup served by this module (no third-party JavaScript), or neither. |
| Themes that always use plain markup | empty | Comma-separated theme directory names. With the Toolkit selected, sites using these themes get the plain header and footer, because those themes reduce the root font size and shrink the Toolkit's text. |
| Site name / URL | Illinois Open Publishing Network, `https://iopn.library.illinois.edu/` | The name is also the wordmark's alternative text. |
| Use the current site's title as the site name | off | Each site shows its own Omeka title; the site name above is the fallback. |
| Show the IOPN wordmark in place of the site name | on | The full-colour wordmark directly on the white header, linked to the site URL. Its alternative text is the site name. |
| Parent unit / URL | University Library, `https://www.library.illinois.edu/` | Shown in the header. |
| Footer link columns | IOPN's current four columns | Plain text: `# Heading` lines, then `Label \| https://...` lines. Only http(s) and mailto URLs are accepted. |
| Social media links | The Library's accounts | `Label \| https://...` per line. The label picks the Toolkit's icon, so use the service's name (`Facebook`, `Mastodon`, ...). |
| Contact details | University Library | **University Library** shows the Library's own address, telephone and social accounts. **Custom** uses the three fields below. |
| Mailing address, email, phone | `1408 W. Gregory Dr., Urbana, IL 61801`; no email; `217-333-2290` | Custom mode only. Each is omitted when blank. |
| Favicon | University Block I | Or the bundled IOPN icon, or unchanged. |
| Offer the campus cookie preferences | on | Toolkit rendering only. The Toolkit footer loads the campus OneTrust notice unless this is turned off. |

A malformed link line is rejected at save time with a message rather than
silently dropped, and an invalid value keeps its previous setting.

## Design

### Why the page is adjusted after rendering

Omeka themes each render their own layout, and not all of them provide a
template hook that is guaranteed to be present in the header and the footer.
Overriding `layout` or the theme's header template is what would re-couple IOPN
to theme versions. Instead, `BrandingInjector` adjusts the finished response:
the header goes immediately after the opening `<body>` tag and the footer
immediately before `</body>`, once per request, and only for public front-end
pages with a complete, themed document.

Because this happens on the rendered layout rather than inside a template, a
theme cannot place or drop the branding, and switching themes needs no change.

### Toolkit isolation

The Illinois Web Toolkit is used, but only the pieces that cannot restyle Omeka
S:

- **Loaded:** `illinois.css` from the brand CDN, plus the `ilw-header` and
  `ilw-footer` component modules and their companion CSS. The components render
  in shadow DOM.
- **Not loaded:** `toolkit.css`, `toolkit.js` and `ilw-global.css`. These style
  bare elements (`body`, `a`, headings…) and would change the themes.
- The global Toolkit variables the components expect are declared on the
  module's own wrapper, not on `:root`. All of the module's CSS is scoped to the
  markup it inserts and uses `px` rather than `rem`, so it does not depend on
  the theme's root font size.

Without JavaScript, or if the Toolkit CDN is blocked, a `<noscript>` copy of
the plain header and footer is shown. The plain footer's university links come
from the server-side cached copy of `api.brand.illinois.edu/footer`, with
privacy/copyright/accessibility fallbacks built in.

### Accessibility

- The header and footer are each wrapped in a labelled region, so the Toolkit's
  internal `<header>`/`<footer>` do not duplicate the theme's banner and
  contentinfo landmarks.
- The module adds no skip link of its own. Omeka S's existing skip link is
  left alone, so the page keeps exactly one.
- The Block I and university wordmark are inline SVG marked `aria-hidden`; the
  link carries the accessible name.
- Focus styles are visible on both the light and dark sections.

## Upgrading Omeka S

The module overrides no core templates, so an Omeka S upgrade does not touch it.
After a minor or major upgrade, check that these still exist:

- `Laminas\Mvc\MvcEvent` `render` / response events used by
  `Module::onBootstrap`.
- `AbstractModule::getConfig`, `getAutoloaderConfig`, `install`, `uninstall`,
  `upgrade`.
- `Omeka\Settings\Settings`, and the module form API (`element_group`,
  `info`).

Then run the tests and open a public page and an admin page.

## Testing

`tests/run.php` covers the logic that does not need Omeka:

```sh
php tests/run.php
```

It asserts link-list parsing and URL allow-listing, campus-footer
normalisation and UTM handling, and the placement of the injected fragments
(header first in the body, footer last, page content untouched, nothing
inserted when the module is turned off or the page has no body).

## Releases

Omeka S modules carry their version in `config/module.ini`:

```ini
[info]
version = "1.0.0"
```

- `main` is for development.
- Bump `version` in `config/module.ini` before tagging.
- Tag the release `vX.Y.Z` matching that version, and push the tag.
- Deployment installs from the tag, not from a branch. `main` is never tracked.

To release:

```sh
# bump version in config/module.ini, merge to main, then
git tag v1.0.0 && git push origin v1.0.0
```

The module is installed from the tagged release directory. Omeka S has no
package manager step — a module is a plain directory of PHP, so the tag itself
is the artifact and no build script is needed.

`ansible-nix` does not currently deploy Omeka S modules: its
`iopn-omeka-prod` and `omeka-s` plays manage Apache, the database config and
backups, but not the application tree. Deploying this module from Ansible is
covered by the Omeka S upgrade work, tracked separately in
`UIUCLibrary/omeka-s`; until that lands, the module is placed by hand as above.

## Credits and licence

GPL-3.0 (see `LICENSE`). The Block I and wordmark SVG paths are taken from the
Illinois Web Toolkit [`ilw-header`](https://github.com/web-illinois/ilw-header)
component (MIT). The marks themselves are University of Illinois trademarks,
used per [brand.illinois.edu](https://brand.illinois.edu/). The IOPN wordmark
is IOPN's own.
