# SIS Face

A free child theme of Boost for Moodle 5.3, with ready-made login pages, a home page you fill in from the settings, a side
menu and a built-in accessibility bar. No HTML is needed to set it up.

Version 0.1.0 (alpha). Documentation: <https://gfariasonline.github.io/moodle-theme_sisface/>

## Features

- **Colours and logos:** choose the colours of the theme; text colours are derived from them to keep WCAG 2.1 AA contrast.
  Logos for light and dark backgrounds, a small logo for the side menu, a favicon and extra SCSS.
- **Login:** three models (card in the middle, card on the left and split screen), with your own background image, colour,
  logo, heading and subtitle. The forms are the native ones of Moodle.
- **Home page:** a banner with up to five slides, introduction, resource cards, text with image, course list, call to
  action and FAQ (up to ten questions).
- **Navigation and courses:** side menu or top menu for people who are logged in, "My courses" with progress, a greeting
  band on the dashboard, a band on the course page with progress and the next activity, and course sections as cards.
- **Accessibility bar** and, optionally, **VLibras** (see below).
- **Footer:** logo, description, three columns of links, social networks, copyright and a bottom strip, on the page layouts
  you choose.
- **Export and import:** save the settings to a JSON file (uploaded files are not included) and review the changes before
  importing it.

The theme is in English and Brazilian Portuguese.

## Requirements

Moodle 5.3. The parent theme, Boost, comes with Moodle.

## Installation

1. Copy the folder to `theme/sisface` in your Moodle site (`public/theme/sisface` on disk).
2. Open _Site administration > Notifications_ and run the upgrade.
3. Select **SIS Face** in the theme selector, under _Site administration > Appearance_.

The settings are under _Site administration > Appearance > SIS Face_.

## Home page

The banner and the other sections are filled in on the theme settings. They can be shown to everybody (the default) or only
to people who are not logged in.

The course list is the one of Moodle: add the list of courses in the Site home settings of the site, both for visitors and
for logged-in users. The theme only changes how it looks.

Two site options change what visitors see:

- **Force users to log in** sends visitors to the login page, so they do not see the home page.
- **Enable Home**, when turned off, removes the home page and redirects users elsewhere.

## Footer links

Each column takes one link per line, in the format `text|address`:

```
Help|https://example.com/help
All courses|/course/index.php
```

The address can start with `http://`, `https://`, `mailto:` or `tel:`, or be a site path starting with a single `/`. Lines
in another format are ignored.

## Author line

This free theme ends its footer and its login page with "This theme was developed by" and the logo of GFARIAS, linked to
[gfarias.com](https://gfarias.com). There is no setting to change or remove it. On the administration notifications page,
a card about the author's services takes the place of the MoodleCloud card.

## Accessibility bar

23 tools for text, colours, reading and media, nine ready profiles and the Alt+A shortcut. The choices stay in the browser
of each person, for up to 90 days, within the current Moodle session; no external service is used. The bar stays hidden
while the `local_sisaccessibility` plugin is installed and enabled.

Limits: it does not reach embedded frames (video players, H5P, SCORM) or the Moodle app, and it does not by itself make a
site conform to WCAG.

## VLibras (external service, off by default)

VLibras is the Brazilian government's translator from Portuguese text into Brazilian Sign Language (Libras). Turn it on or
off in the Accessibility tab of the theme settings.

**When it is on, the site uses external services:**

- Every page with the button loads a program from `vlibras.gov.br`, which redirects to `cdn.jsdelivr.net`.
- While the translator is open, the text the person chooses, including that of links and buttons clicked, is sent to
  `traducao2.vlibras.gov.br`, and signs come from `dicionario2.vlibras.gov.br`.
- Once opened, it also sends usage data (page address, clicks and pointer positions, browser and screen details) to PostHog
  (`us.i.posthog.com`), even when the person declines its data question, and it opens by itself on later pages while left
  open.

This was observed in version 7.12 on 2026-12-16; the service may change.

It does not appear on sign-in, authentication, enrolment, account, report, cohort and administration pages, pop-ups, safe
exams or maintenance, nor while the `local_vlibras` plugin is enabled.

## Privacy

The only user data the theme saves on the server is the preference that keeps the side menu collapsed. The privacy API also
declares what the accessibility bar keeps in the browser and what VLibras sends outside the site.

## Images and third-party code

- Until a logo is uploaded (in the theme or in the site settings), the theme shows a placeholder that reads "Minha Logo"
  (`pix/logo*.png`). These images were generated for this theme with Google's image model (Nano Banana) in December 2026 and
  had their background removed.
- The GFARIAS logos (`pix/gfarias*.png`) belong to GFARIAS.
- Third-party code, fonts and icons, with their licences, are listed in `thirdpartylibs.xml`.

## Support

Report problems in the [issue tracker](https://github.com/gfariasonline/moodle-theme_sisface/issues).

## License

GNU GPL v3 or later. See `LICENSE`.
