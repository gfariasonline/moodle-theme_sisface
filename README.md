# SIS Face

A free child theme of Boost for Moodle 5.3. Work in progress (0.1.0, alpha).

Currently provides the General settings tab: the colours of the theme, a top bar logo and extra SCSS.
Text colours are derived from the chosen colours to keep WCAG 2.1 AA contrast.

## Accessibility bar

Built into the theme (Accessibility settings tab): 23 tools for text, colours, reading and media, nine ready profiles and
Alt+A. The choices stay in the browser of each person, for up to 90 days, within the current Moodle session; no external
service is used. The bar stays hidden while the `local_sisaccessibility` plugin is installed and enabled.

Limits: it does not reach embedded frames (video players, H5P, SCORM) or the Moodle app, and it does not by itself make a
site conform to WCAG. Third-party parts and licences are listed in `thirdpartylibs.xml`.

## Author line

This free theme ends its footer with the logo of GFARIAS, its author, linked to gfarias.com.

## Placeholder logo

Until a logo is uploaded (in the theme or in the site settings), the theme shows a placeholder that reads "Minha Logo"
(`pix/logo*.png`). The images were generated for this theme with Google's image model (Nano Banana) in December 2026 and
had their background removed.

## Installation

Copy the folder to `theme/sisface` in your Moodle 5.3 site and run the upgrade.

## License

GNU GPL v3 or later. See `LICENSE`.
