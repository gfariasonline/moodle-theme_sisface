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

use theme_sisface\local\a11y\renderer_support;
use theme_sisface\local\course_progress;
use theme_sisface\local\dashboard_band;
use theme_sisface\local\footer_columns;
use theme_sisface\local\login_texts;
use theme_sisface\local\palette;
use theme_sisface\local\side_rail;
use theme_sisface\local\vlibras;

/**
 * Core renderer of theme_sisface: Boost's renderer plus the theme's own navbar logo, side rail, page bands and site footer.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_renderer extends \theme_boost\output\core_renderer {
    /** Width over height from which a logo is wide: it does not fit the square of the icons of the narrow side menu. */
    public const WIDE_LOGO_RATIO = 2;

    /** @var string|null The menu of the phone drawer, once built. */
    private ?string $drawermenu = null;

    /** @var array|null Context of the side menu, read once for the rail and the drawer. */
    private ?array $sfsidemenu = null;

    /**
     * Prints the login form of core with the heading and the subtitle of the theme settings.
     *
     * @param \core_auth\output\login $form Login form.
     * @return string
     */
    public function render_login(\core_auth\output\login $form) {
        global $SITE;

        $sitename = trim(strip_tags(format_string($SITE->fullname, true, [
            'context' => \context_course::instance(SITEID),
            'escape' => false,
        ])));
        return login_texts::apply(parent::render_login($form), $this->page->theme->settings, $sitename);
    }

    /**
     * Returns the context of the side menu.
     *
     * @return array
     */
    private function sf_side_menu(): array {
        return $this->sfsidemenu ??= side_rail::export($this->page, $this);
    }

    /**
     * Returns the menu of the drawer of small screens: the entries and courses of the side menu.
     *
     * Called by the theme's copy of theme_boost/primary-drawer-mobile.
     *
     * @return string HTML, empty without the side menu, so that the drawer keeps Boost's list.
     */
    public function sf_drawer_menu(): string {
        // The drawer template asks twice: once for the menu and once for its absence.
        if ($this->drawermenu === null) {
            $this->drawermenu = !side_rail::uses_side_menu($this->page->theme) ? '' : $this->render_from_template(
                'theme_sisface/drawer_menu',
                ['headingid' => 'sf-drawer-courses-title', 'searchid' => 'sf-drawer-search-input'] + $this->sf_side_menu()
            );
        }
        return $this->drawermenu;
    }

    /**
     * The logo of the header of the phone drawer. The drawer is light, or has the colour of the side menu, so the logo
     * chosen for the top bar may not be seen on it.
     *
     * @return \moodle_url|\core\url|string
     */
    public function sf_drawer_logo_url() {
        if (side_rail::uses_side_menu($this->page->theme)) {
            return $this->rail_logo_url(true);
        }
        $url = $this->theme_logo_url(false) ?: parent::get_compact_logo_url(300, 300);
        return $url ?: $this->default_logo('logo', '#ffffff');
    }

    /**
     * The logo of the header of the phone drawer for the dark colour mode, when the theme has a logo for dark
     * backgrounds that differs from the one of the light mode.
     *
     * @return string URL, empty when the drawer keeps the same logo.
     */
    public function sf_drawer_logo_dark_url(): string {
        return side_rail::uses_side_menu($this->page->theme) ? $this->rail_logo_dark_url() : '';
    }

    /**
     * The logo uploaded in the theme settings, in the version for the background: the one for dark backgrounds when the
     * background asks for light text and the theme has it, else the ordinary one.
     *
     * @param bool $lighttext Whether the background is dark, so that it asks for light text.
     * @return string|null Protocol relative URL.
     */
    private function theme_logo_url(bool $lighttext): ?string {
        $url = $lighttext ? $this->page->theme->setting_file_url('navbarlogodark', 'navbarlogodark') : null;
        return $url ?: $this->page->theme->setting_file_url('navbarlogo', 'navbarlogo');
    }

    /**
     * Whether text on a background is light, so that the background is dark.
     *
     * @param string $background Colour.
     * @return bool
     */
    private static function needs_light_text(string $background): bool {
        return palette::text_on($background) === palette::LIGHT_TEXT;
    }

    /**
     * Returns the logo shown in the navbar: the one uploaded in the theme settings, if any.
     *
     * Boost shows the navbar logo only when this method returns something, so a theme logo also
     * makes the navbar display it when the site has no compact logo. On a dark bar the logo for dark backgrounds is
     * used, when there is one.
     *
     * @param int $maxwidth The maximum width, or null when the maximum width does not matter.
     * @param int $maxheight The maximum height, or null when the maximum height does not matter.
     * @return \moodle_url|string|false A (protocol relative) URL string for the theme logo, else the parent's value.
     */
    public function get_compact_logo_url($maxwidth = 300, $maxheight = 300) {
        $background = palette::value($this->page->theme->settings, 'navbarcolor');
        $url = $this->theme_logo_url(self::needs_light_text($background));
        return $url ?: (parent::get_compact_logo_url($maxwidth, $maxheight) ?: $this->default_logo('logo', $background));
    }

    /**
     * The logo of the top of the side menu: that of the theme or of the site, else the placeholder of the theme, whole when
     * it stands alone and only its symbol when the name follows it.
     *
     * @param bool $alone Whether no name is written beside it.
     * @return \moodle_url|\core\url|string
     */
    public function rail_logo_url(bool $alone) {
        $panel = palette::panel($this->page->theme->settings)['light'];
        $url = $this->theme_logo_url(self::needs_light_text($panel['bg'])) ?: parent::get_compact_logo_url(300, 300);
        return $url ?: $this->default_logo($alone ? 'logo' : 'logo_mark', $panel['bg']);
    }

    /**
     * The small logo of the side menu, a square symbol: it goes beside the name and alone in the narrow menu. The one
     * uploaded for it, else the placeholder of the theme when neither the theme nor the site has a logo of its own.
     *
     * @return string URL, empty to keep what the menu shows without a small logo.
     */
    public function rail_small_logo_url(): string {
        $url = $this->page->theme->setting_file_url('logosmall', 'logosmall');
        if (!$url) {
            $panel = palette::panel($this->page->theme->settings)['light'];
            if ($this->theme_logo_url(self::needs_light_text($panel['bg'])) || parent::get_compact_logo_url(300, 300)) {
                return '';
            }
            $url = $this->default_logo('logo_mark', $panel['bg']);
        }
        return $url instanceof \core\url ? $url->out(false) : $url;
    }

    /**
     * The logo of the side menu in the dark colour mode of Moodle, where the panel is dark: only when the theme has a
     * logo for dark backgrounds and the light panel did not already use it.
     *
     * @return string URL, empty when the menu keeps the logo of the light mode.
     */
    public function rail_logo_dark_url(): string {
        $panels = palette::panel($this->page->theme->settings);
        $dark = $this->theme_logo_url(self::needs_light_text($panels['dark']['bg']));
        $light = $this->theme_logo_url(self::needs_light_text($panels['light']['bg']));
        return $dark && $dark !== $light ? $dark : '';
    }

    /**
     * Whether the logo of the side menu is wide: uploaded (to the theme or to the site) and at least twice as wide as
     * it is high. Such a logo does not fit the square of the icons of the narrow menu.
     *
     * @return bool
     */
    public function rail_logo_is_wide(): bool {
        $panel = palette::panel($this->page->theme->settings)['light'];
        $names = [['navbarlogo', 'theme_sisface']];
        if (self::needs_light_text($panel['bg'])) {
            array_unshift($names, ['navbarlogodark', 'theme_sisface']);
        }
        $names[] = ['logocompact', 'core_admin'];
        foreach ($names as [$name, $component]) {
            $saved = get_config($component, $name);
            // The first logo that exists is the one that is shown.
            if (is_string($saved) && trim($saved, '/') !== '') {
                return self::file_is_wide($component, $name, $saved);
            }
        }
        return false;
    }

    /**
     * Whether an image file of the system context is at least twice as wide as it is high.
     *
     * The shape is kept by the hash of the content, which never changes for that hash, so the file is read once.
     *
     * @param string $component Component of the file.
     * @param string $area File area.
     * @param string $path Path and name, as saved in the setting.
     * @return bool
     */
    private static function file_is_wide(string $component, string $area, string $path): bool {
        $path = '/' . ltrim($path, '/');
        $file = get_file_storage()->get_file(
            \context_system::instance()->id,
            $component,
            $area,
            0,
            dirname($path) === '/' ? '/' : dirname($path) . '/',
            basename($path)
        );
        if (!$file || $file->is_directory()) {
            return false;
        }
        $cache = \cache::make('theme_sisface', 'logoshape');
        $hash = $file->get_contenthash();
        $ratio = $cache->get($hash);
        if ($ratio === false) {
            $info = $file->get_imageinfo();
            $ratio = $info && !empty($info['height']) ? round($info['width'] / $info['height'], 3) : 0;
            $cache->set($hash, $ratio);
        }
        return $ratio >= self::WIDE_LOGO_RATIO;
    }

    /**
     * A placeholder logo of the theme, in the version that reads on a background.
     *
     * @param string $name Image name, without the suffix of the white version.
     * @param string $background Colour behind it.
     * @return \core\url
     */
    private function default_logo(string $name, string $background) {
        $white = palette::text_on($background) === palette::LIGHT_TEXT;
        return $this->image_url($name . ($white ? '_white' : ''), 'theme_sisface');
    }

    /**
     * Returns the logo of the login frame: the one uploaded in the theme settings, otherwise the site logo.
     *
     * @return \moodle_url|null Null when neither exists, so the frame prints the site name instead.
     */
    public function login_logo_url(): ?\moodle_url {
        global $CFG;

        $file = (string) ($this->page->theme->settings->loginlogo ?? '');
        if ($file !== '') {
            // Same address as theme_config::setting_file_url(), which cannot return a moodle_url.
            return \moodle_url::make_file_url(
                $CFG->wwwroot . '/pluginfile.php',
                '/' . \context_system::instance()->id . '/theme_sisface/loginlogo/' . theme_get_revision() . $file
            );
        }
        // The card of the login frame is white, or nearly so.
        return parent::get_logo_url() ?: $this->default_logo('logo', '#ffffff');
    }

    /**
     * The favicon sent in the theme settings, else the one of the site, else the one of the theme.
     *
     * @return \moodle_url|\core\url
     */
    public function favicon() {
        $file = get_config('theme_sisface', 'favicon');
        if (empty($file)) {
            return parent::favicon();
        }
        // The revision in the address makes browsers ask again when the file changes.
        return \moodle_url::make_pluginfile_url(
            \context_system::instance()->id,
            'theme_sisface',
            'favicon',
            theme_get_revision(),
            '/',
            ltrim($file, '/')
        );
    }

    /**
     * Returns the site logo, except on the login layout.
     *
     * The native login, sign up and OAuth2 templates print this logo on their own, while the recovery and two-step
     * verification pages do not. Hiding it here lets the login frame print the logo once, on every one of them.
     *
     * @param int $maxwidth The maximum width, or null when the maximum width does not matter.
     * @param int $maxheight The maximum height, or null when the maximum height does not matter.
     * @return \moodle_url|false|null Null on the login layout, otherwise the parent's value.
     */
    public function get_logo_url($maxwidth = null, $maxheight = 200) {
        if ($this->page->pagelayout === 'login') {
            return null;
        }
        return parent::get_logo_url($maxwidth, $maxheight);
    }

    /**
     * Returns the final strip for the login layout: the bottom text of the footer, whatever the footer layouts say,
     * followed by the line of the theme's author.
     *
     * @return string HTML.
     */
    public function login_strip(): string {
        $text = self::format_footer_text((string) (get_config('theme_sisface', 'bottombartext') ?: ''));
        // The copyright text is not printed here, so it does not replace the site name line.
        $text = $text !== '' ? $text : self::site_name_line();
        return $this->render_from_template('theme_sisface/sitefooter', ['bottombartext' => $text] + $this->author_line());
    }

    /**
     * Returns the header of the page: inside the course band on the course page, followed on the dashboard by the band
     * with the greeting and the last course.
     *
     * On the dashboard the data is read first: it may take the welcome message of the session, which the native header
     * then leaves out.
     *
     * @return string HTML.
     */
    public function full_header() {
        global $USER;

        if ($this->has_course_band()) {
            return $this->course_band(parent::full_header());
        }
        if (!dashboard_band::is_enabled($this->page)) {
            return parent::full_header();
        }
        $band = dashboard_band::export((int) $USER->id);
        $header = parent::full_header();
        if ($this->header_is_title_only()) {
            $header = \html_writer::div($header, 'sf-header-titleonly');
        }
        return $header . $this->render_from_template('theme_sisface/dashboard_band', $band);
    }

    /**
     * Whether the native header holds only the page title: no breadcrumb, heading button, header actions or extras.
     *
     * Call it after the parent's full_header(), which may add an action of its own.
     *
     * @return bool
     */
    private function header_is_title_only(): bool {
        return !empty($this->page->layout_options['nonavbar'])
            && trim((string) $this->page->button) === ''
            && !$this->page->get_header_actions()
            && !$this->page->get_header_extras()
            && trim((string) $this->course_header()) === '';
    }

    /**
     * Whether the page is the main page of a course and the band is on. Section pages have their own page type.
     *
     * @return bool
     */
    private function has_course_band(): bool {
        $pagetype = (string) $this->page->pagetype;
        return get_config('theme_sisface', 'courseband') !== '0'
            && $this->page->pagelayout === 'course'
            && str_starts_with($pagetype, 'course-view-') && !str_starts_with($pagetype, 'course-view-section-')
            && $this->page->course->id != SITEID;
    }

    /**
     * Puts the native header on the course image, or on a flat band without one, and adds the progress of the user.
     * While editing, only the header on the flat band.
     *
     * @param string $header Native header.
     * @return string HTML.
     */
    private function course_band(string $header): string {
        global $USER;

        $course = $this->page->course;
        $editing = $this->page->user_is_editing();
        // The exporter returns an escaped address; the template escapes it again.
        $image = $editing ? '' : (string) \core_course\external\course_summary_exporter::get_course_image($course);
        $context = [
            'header' => $header,
            'imageurl' => htmlspecialchars_decode($image),
            'editing' => $editing,
            'hasprogress' => false,
        ];
        if (!$context['editing'] && isloggedin() && !isguestuser()) {
            $band = course_progress::band($course, (int) $USER->id);
            $context = array_merge($context, $band, [
                'hasprogress' => $band['state'] !== 'none',
                'start' => $band['state'] === 'start',
                'complete' => $band['state'] === 'complete',
                'blocked' => $band['state'] === 'blocked',
            ]);
        }
        return $this->render_from_template('theme_sisface/course_band', $context);
    }

    /**
     * Returns the classes of the body tag.
     *
     * Boost centres the content of the standard pages, and of those with limitedwidth, in a narrow column and anchors
     * the drawers beside it. In this theme the content fills the room between the side menu and the drawers, so both
     * classes are dropped and every page uses the full width mode of Boost, where the open drawers push it aside.
     *
     * @param array $additionalclasses Any additional classes to apply.
     * @return string
     */
    public function body_css_classes(array $additionalclasses = []) {
        $classes = parent::body_css_classes($additionalclasses);
        $classes = implode(' ', array_diff(explode(' ', $classes), ['limitedwidth', 'pagelayout-standard']));
        if (
            in_array($this->page->course->format ?? '', ['topics', 'weeks'], true)
                && get_config('theme_sisface', 'sectioncards') !== '0'
        ) {
            $classes .= ' sf-section-cards';
        }
        // The styles keep the VLibras button clear of the side menu, the drawers and the accessibility tools.
        if (vlibras::is_active($this->page)) {
            $position = vlibras::context(get_config('theme_sisface'))['position'];
            $classes .= $position === 'L' ? ' sf-vlibras-left' : ' sf-vlibras-right';
        }
        // The drawer of small screens takes the colours of the side menu on every page that has it.
        if (side_rail::uses_side_menu($this->page->theme)) {
            $classes .= ' sf-side-menu';
        }
        if (side_rail::is_enabled($this->page, $this->page->theme)) {
            $classes .= ' sf-has-rail';
            if (get_user_preferences(side_rail::PREFERENCE, false)) {
                $classes .= ' sf-rail-collapsed';
            }
        }
        return $classes;
    }

    /**
     * Returns Boost's output followed by the early snippet of the accessibility bar and by the side rail, on the pages
     * that have them. The other pages get the menus of the top bar that open with the mouse.
     *
     * @return string HTML fragment.
     */
    public function standard_top_of_body_html() {
        $html = parent::standard_top_of_body_html() . renderer_support::bootstrap_html($this->page, $this);
        if (side_rail::is_enabled($this->page, $this->page->theme)) {
            $context = ['headingid' => 'sf-rail-courses-title', 'searchid' => 'sf-rail-search-input'] + $this->sf_side_menu();
            $context['expanded'] = !$context['collapsed'];
            $html .= $this->render_from_template('theme_sisface/side_rail', $context);
            $this->page->requires->js_call_amd('theme_sisface/siderail', 'init');
        } else {
            // The pages that keep the top bar open its menus with the mouse.
            $this->page->requires->js_call_amd('theme_sisface/navhover', 'init');
        }
        return $html;
    }

    /**
     * Returns the search field of the top bar, except on the pages with the side rail, which holds one of its own (as
     * does the drawer of small screens there).
     *
     * @param string|bool $id The search box wrapper div id, defaults to an autogenerated one.
     * @return string HTML fragment.
     */
    public function search_box($id = false) {
        return side_rail::is_enabled($this->page, $this->page->theme) ? '' : parent::search_box($id);
    }

    /**
     * Returns the heading menu of the page followed, where the side menu is, by the links to the site home and to My
     * courses of the bar of small screens. The top bar prints this between the main menu and the user's tools; the
     * stylesheet shows the links only below the breakpoint of the rail, which holds them above it.
     *
     * @return string HTML fragment: items of a list.
     */
    public function page_heading_menu() {
        global $CFG;

        $html = (string) parent::page_heading_menu();
        if (!side_rail::is_enabled($this->page, $this->page->theme)) {
            return $html;
        }
        $links = [['url' => (new \moodle_url('/', ['redirect' => 0]))->out(false), 'icon' => 'fa-solid fa-house',
            'text' => get_string('home')]];
        if (!empty($CFG->enablemycourses)) {
            $links[] = ['url' => (new \moodle_url('/my/courses.php'))->out(false), 'icon' => 'fa-solid fa-graduation-cap',
                'text' => get_string('mycourses')];
        }
        return $html . $this->render_from_template('theme_sisface/bar_links', ['links' => $links]);
    }

    /**
     * Returns Boost's items of the top bar followed by the icon of the accessibility bar. Where the side menu is, the
     * language menu comes first for logged-in users too: Boost prints it only for guests and visitors, and the foot of
     * the side menu and the bar of small screens hold the language with the other tools.
     *
     * @return string HTML fragment.
     */
    public function navbar_plugin_output() {
        return $this->rail_language_menu() . parent::navbar_plugin_output()
            . renderer_support::launcher_html($this->page, $this);
    }

    /**
     * Returns Boost's language menu for a logged-in user on a page with the side menu, or '' when Boost already prints it
     * (guests, visitors), when the side menu is off or when the site offers a single language.
     *
     * @return string HTML fragment.
     */
    public function rail_language_menu(): string {
        if (!isloggedin() || isguestuser() || !side_rail::is_enabled($this->page, $this->page->theme)) {
            return '';
        }
        $menu = (new \core\output\language_menu($this->page))->export_for_template($this);
        return empty($menu) ? '' : $this->render_from_template('theme_boost/language_menu', $menu);
    }

    /**
     * Returns the mount point of the accessibility bar and the loader of VLibras, followed by Boost's output, which ends with
     * the scripts.
     *
     * @return string HTML fragment.
     */
    public function standard_end_of_body_html() {
        $html = renderer_support::mount_html($this->page, $this);
        if (vlibras::is_active($this->page)) {
            $html .= $this->render_from_template('theme_sisface/vlibras', vlibras::context(get_config('theme_sisface')));
        }
        return $html . parent::standard_end_of_body_html();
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
     * The line of the theme's author is on every page layout that can carry the footer, also when the footer is empty or
     * turned off for that layout.
     *
     * The drawers layouts print this after the page, so the footer spans the full width and stays below the
     * fixed drawers. The login layout does not use this path; it renders the footer template itself.
     *
     * @return string HTML fragment.
     */
    public function standard_after_main_region_html() {
        $html = parent::standard_after_main_region_html();
        $context = $this->sisface_footer();
        $author = in_array($this->page->pagelayout, self::FOOTER_LAYOUTS, true) ? $this->author_line() : [];
        if ($context !== null || $author) {
            $html .= $this->render_from_template('theme_sisface/sitefooter', ($context ?? []) + $author);
        }
        return $html;
    }

    /**
     * Context of the line of the theme's author, the last one of the footer in this free theme.
     *
     * @return array Template context.
     */
    private function author_line(): array {
        return ['author' => [
            'url' => 'https://gfarias.com',
            'logo' => $this->image_url('gfarias_white', 'theme_sisface')->out(false),
            'title' => get_string('services_caption', 'theme_sisface'),
        ]];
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
        $format = static fn(string $value): string => self::format_footer_text($value);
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
        // The line stands for both the copyright and the bottom text, so either of them replaces it.
        $bottombar = $text('bottombartext');
        if ($bottombar === '' && $copyright === '') {
            $bottombar = self::site_name_line();
        }
        if (!$logo && $tagline === '' && !$columns && !$social && $copyright === '' && $bottombar === '') {
            return null;
        }

        $hasmain = $logo || $tagline !== '' || $columns || $social || $copyright !== '';
        // The placeholder goes with the other content: an emptied footer stays empty.
        if (!$logo && $hasmain) {
            $logo = $this->default_logo('logo', palette::value($this->page->theme->settings, 'footercolor'))->out(false);
        }

        return [
            'hasmain' => $hasmain,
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
     * The automatic bottom line: the year and the site name, unless the administrator turned it off.
     *
     * A setting that was never saved counts as on, its default.
     *
     * @return string Escaped text, empty when off.
     */
    private static function site_name_line(): string {
        if (get_config('theme_sisface', 'footersitename') === '0') {
            return '';
        }
        return '© ' . userdate(time(), '%Y') . ' ' . self::format_footer_text((string) get_site()->fullname);
    }

    /**
     * Formats one footer text: multi-language filters run, then the result is escaped whatever formatstringstriptags says.
     *
     * @param string $value Stored text.
     * @return string Escaped text, ready for triple braces.
     */
    private static function format_footer_text(string $value): string {
        return s(trim(format_string($value, true, ['context' => \context_system::instance(), 'escape' => false])));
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
