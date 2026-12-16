# Origin of the accessibility bar

Adapted from the Moodle plugin `local_sisaccessibility` (Thiago Serrao, GNU GPL v3 or later).

- Commit: `cb892c7` ("Move browser configuration methods into client_configuration"); version of the working
  copy: 2026120801, release 1.1.0).
- The working copy had uncommitted changes, which are part of this port (authorised on 2026-12-15): the launcher icon
  in the top bar (`lib.php`, `templates/navbar_launcher.mustache`, `amd/src/init.js`, `amd/src/icons.js`,
  `classes/local/{configuration,client_configuration,hook_callbacks}.php`, `settings.php`, `styles.css`, language files
  and tests).
- Ported on 2026-12-16.

There are now two copies of the bar. Every fix has to be taken to the other one.

## What differs from the plugin

- Printed by the renderer of the theme (`renderer_support.php`), not by hooks; silent while the plugin is installed and
  enabled.
- Own prefixes: `sf-a11y-`, storage key `theme_sisface:a11y:v1:`, session variable `theme_sisface_a11y`, strings `a11y_*`.
- Settings of the theme, with other defaults (icon in the top bar, button centre left, brand colour); fixed button size
  and distances.
- No footer with logos and links, no upgrade steps, no login or logout observer (the new Moodle session renews the key;
  `tests/a11y_client_configuration_test.php` proves it).
- `effects.js` never styles nor filters the VLibras hosts (`#vlibras-access-wrapper`, `#vlibras-app-root`), and
  `_vlibras.scss` moves the floating button when VLibras is on the same side.
- `amd/src/sliderpause.js` of the theme also obeys "pause animations".
- `effects.js` marks the root element with `sf-a11y-darkcontrast`, `sf-a11y-lightcontrast` and `sf-a11y-largetext`, for
  the rules of the theme: icons of the top bar, calendar month, names at the top of the side menu and drawers.
- The element names of the first-paint rules inside `:is()` are in capitals, so that the `@extend` rules of Boost do not
  multiply them.
- Placement of the floating button among the parts of the theme: last block of `scss/components/_a11y.scss`.

Third-party parts and their licences: `thirdpartylibs.xml`, `fonts/`, `thirdparty/` (checksums in `thirdparty/SHA256SUMS`).
