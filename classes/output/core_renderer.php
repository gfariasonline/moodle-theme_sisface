<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace theme_sisface\output;

use theme_sisface\local\footer_columns;

/**
 * Core renderer of theme_sisface: Boost's renderer plus the theme's own navbar logo and site footer.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_renderer extends \theme_boost\output\core_renderer {
    /**
     * Returns the logo shown in the navbar: the one uploaded in the theme settings, if any.
     *
     * Boost shows the navbar logo only when this method returns something, so a theme logo also
     * makes the navbar display it when the site has no compact logo.
     *
     * @param int $maxwidth The maximum width, or null when the maximum width does not matter.
     * @param int $maxheight The maximum height, or null when the maximum height does not matter.
     * @return \moodle_url|string|false A (protocol relative) URL string for the theme logo, else the parent's value.
     */
    public function get_compact_logo_url($maxwidth = 300, $maxheight = 300) {
        $url = $this->page->theme->setting_file_url('navbarlogo', 'navbarlogo');
        return $url ?: parent::get_compact_logo_url($maxwidth, $maxheight);
    }

    /** @var string[] Page layouts that show the footer until the setting is saved: those of Boost that print it. */
    public const FOOTER_LAYOUTS = ['base', 'standard', 'course', 'coursecategory', 'incourse', 'frontpage', 'admin',
        'mydashboard', 'mycourses', 'mypublic', 'report'];

    /** @var string[] Social networks, in display order, with their Font Awesome icon. */
    public const SOCIAL_ICONS = [
        'website' => 'fa-solid fa-globe',
        'facebook' => 'fa-brands fa-facebook-f',
        'instagram' => 'fa-brands fa-instagram',
        'linkedin' => 'fa-brands fa-linkedin-in',
        'youtube' => 'fa-brands fa-youtube',
        'tiktok' => 'fa-brands fa-tiktok',
        'x' => 'fa-brands fa-x-twitter',
        'whatsapp' => 'fa-brands fa-whatsapp',
        'telegram' => 'fa-brands fa-telegram',
    ];

    /**
     * Returns Boost's output followed by the site footer.
     *
     * The drawers layouts print this after the page, so the footer spans the full width and stays below the
     * fixed drawers. The login layout does not use this path; it renders the footer template itself.
     *
     * @return string HTML fragment.
     */
    public function standard_after_main_region_html() {
        $html = parent::standard_after_main_region_html();
        $context = $this->sisface_footer();
        if ($context !== null) {
            $html .= $this->render_from_template('theme_sisface/sitefooter', $context);
        }
        return $html;
    }

    /**
     * Returns the context of the site footer template for this page.
     *
     * @return array|null Template context, or null when the layout is not selected or nothing is configured.
     */
    public function sisface_footer(): ?array {
        global $CFG;

        if (!$this->footer_enabled_for_layout()) {
            return null;
        }
        $config = get_config('theme_sisface');
        // Multi-language filters run, then the result is escaped here whatever formatstringstriptags says.
        // The template prints these values with triple braces.
        $options = ['context' => \context_system::instance(), 'escape' => false];
        $format = static fn(string $value): string => s(trim(format_string($value, true, $options)));
        $text = static fn(string $name): string => $format((string) ($config->{$name} ?? ''));

        $columns = [];
        foreach ([1, 2, 3] as $number) {
            $links = [];
            foreach (footer_columns::parse((string) ($config->{'footercol' . $number . 'links'} ?? '')) as $link) {
                $url = $link['url'];
                $links[] = [
                    'text' => $format($link['text']),
                    'url' => $url[0] === '/' ? $CFG->wwwroot . $url : $url,
                ];
            }
            $title = $text('footercol' . $number . 'title');
            if ($title !== '' || $links) {
                $columns[] = [
                    'id' => 'sf-footer-col' . $number,
                    'title' => $title,
                    'hastitle' => $title !== '',
                    'links' => $links,
                    'haslinks' => !empty($links),
                ];
            }
        }

        $social = [];
        foreach (self::SOCIAL_ICONS as $network => $icon) {
            $url = trim((string) ($config->{'social_' . $network} ?? ''));
            if ($url !== '' && footer_columns::is_web_url($url)) {
                $social[] = [
                    'name' => get_string('socialname_' . $network, 'theme_sisface'),
                    'icon' => $icon,
                    'url' => $url,
                ];
            }
        }

        // A protocol-relative URL string, or null without a file.
        $logo = $this->page->theme->setting_file_url('footerlogo', 'footerlogo');
        $tagline = $text('footertagline');
        $copyright = $text('footercopyright');
        $bottombar = $text('bottombartext');
        if (!$logo && $tagline === '' && !$columns && !$social && $copyright === '' && $bottombar === '') {
            return null;
        }

        return [
            'hasmain' => $logo || $tagline !== '' || $columns || $social || $copyright !== '',
            'hasbrand' => $logo || $tagline !== '',
            'haslogo' => (bool) $logo,
            'logo' => (string) $logo,
            // Plain text: the template escapes it as an attribute value.
            'logoalt' => trim(strip_tags(format_string(get_site()->shortname, true, $options))),
            'tagline' => $tagline,
            'columns' => $columns,
            'hascolumns' => !empty($columns),
            'social' => $social,
            'hassocial' => !empty($social),
            'copyright' => $copyright,
            'bottombartext' => $bottombar,
        ];
    }

    /**
     * Whether the footer is enabled for the current page layout (setting footerlayouts).
     *
     * Every layout is enabled until an admin saves the setting.
     *
     * @return bool
     */
    private function footer_enabled_for_layout(): bool {
        $selected = get_config('theme_sisface', 'footerlayouts');
        if ($selected === false) {
            return in_array($this->page->pagelayout, self::FOOTER_LAYOUTS, true);
        }
        return in_array($this->page->pagelayout, explode(',', (string) $selected), true);
    }
}
