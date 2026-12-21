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

/**
 * Theme callbacks for theme_sisface.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use theme_sisface\local\frontpage_sections;
use theme_sisface\local\palette;
use theme_sisface\local\side_rail;

/**
 * Returns the main SCSS: the default Boost preset followed by this theme's component partials.
 *
 * @param theme_config $theme The theme config object.
 * @return string
 */
function theme_sisface_get_main_scss_content($theme): string {
    global $CFG;

    $scss = file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/default.scss');
    foreach (theme_sisface_component_files() as $file) {
        $scss .= "\n" . file_get_contents(__DIR__ . '/scss/components/' . $file);
    }
    return $scss;
}

/**
 * Returns the component partials appended after Boost, in order.
 *
 * Partials are concatenated instead of imported because the SCSS compiler does not resolve
 * relative imports from this plugin's directory. Each task that adds a partial lists it here.
 *
 * @return string[] File names inside scss/components.
 */
function theme_sisface_component_files(): array {
    return [
        '_buttons.scss', '_forms.scss', '_tables.scss',
        '_pages.scss', '_cards.scss', '_navbar.scss', '_footer.scss', '_login.scss',
        '_frontpage.scss', '_sections.scss', '_hero.scss', '_coursecards.scss', '_siderail.scss', '_shell.scss',
        '_dashboard.scss', '_courseband.scss', '_coursesections.scss', '_a11y.scss', '_vlibras.scss',
    ];
}

/**
 * Declares the user preferences of the theme.
 *
 * @return array[]
 */
function theme_sisface_user_preferences(): array {
    return [
        side_rail::PREFERENCE => [
            'type' => PARAM_BOOL,
            'null' => NULL_NOT_ALLOWED,
            'default' => false,
            'permissioncallback' => [core_user::class, 'is_current_user'],
        ],
    ];
}

/**
 * Returns SCSS injected before Boost: the palette variables and the design tokens.
 *
 * @param theme_config $theme The theme config object.
 * @return string
 */
function theme_sisface_get_pre_scss($theme): string {
    return palette::scss($theme->settings) . "\n" . file_get_contents(__DIR__ . '/scss/_tokens.scss');
}

/**
 * Hides the container queries from the CSS parser of core, on right-to-left pages only.
 *
 * To flip a stylesheet core parses it again, and its parser does not know @container: it reads the block as a list of
 * declarations, drops the rules inside and eats the rule that follows. It does know @media, so for that pass the
 * queries travel as @media rules with a marker, which theme_sisface_process_css_tree() turns back. This covers every
 * container query of the stylesheet, also those of core and of other plugins. Left-to-right CSS is not touched and
 * not parsed again.
 *
 * @param string $css The whole stylesheet.
 * @param theme_config $theme The theme config object.
 * @return string
 */
function theme_sisface_process_css(string $css, theme_config $theme): string {
    // The tree processor makes core parse the CSS, so it is set only when the parse happens anyway.
    $theme->csstreepostprocessor = null;
    if (!$theme->get_rtl_mode()) {
        return $css;
    }
    $theme->csstreepostprocessor = 'theme_sisface_process_css_tree';
    return preg_replace('/@container(?=[\s(])([^{};]*)\{/', '@media -sf-container$1{', $css) ?? $css;
}

/**
 * Turns the marked @media rules of a flipped stylesheet back into container queries.
 *
 * @param \Sabberworm\CSS\CSSList\CSSBlockList $list The parsed stylesheet, or one of its blocks.
 * @param theme_config $theme The theme config object (unused).
 */
function theme_sisface_process_css_tree(\Sabberworm\CSS\CSSList\CSSBlockList $list, theme_config $theme): void {
    foreach ($list->getContents() as $item) {
        if (!$item instanceof \Sabberworm\CSS\CSSList\CSSBlockList) {
            continue;
        }
        theme_sisface_process_css_tree($item, $theme);
        if (
            $item instanceof \Sabberworm\CSS\CSSList\AtRuleBlockList && $item->atRuleName() === 'media'
                && str_starts_with($item->atRuleArgs(), '-sf-container')
        ) {
            $query = trim(substr($item->atRuleArgs(), strlen('-sf-container')));
            $container = new \Sabberworm\CSS\CSSList\AtRuleBlockList('container', $query);
            $container->setContents($item->getContents());
            $list->replace($item, $container);
        }
    }
}

/**
 * Returns the file areas that are public, served even before login. Each task adds its own.
 *
 * @return string[]
 */
function theme_sisface_file_areas(): array {
    $areas = [
        'navbarlogo', 'navbarlogodark', 'logosmall', 'favicon', 'footerlogo', 'loginlogo', 'loginbg_centre', 'loginbg_left',
        'loginbg_split', 'splitimage',
    ];
    for ($number = 1; $number <= frontpage_sections::SLIDES; $number++) {
        array_push($areas, 'slide' . $number . 'image', 'slide' . $number . 'bgimage');
    }
    return $areas;
}

/**
 * Serves the files uploaded through the theme settings and the light copies of the covers of the courses.
 *
 * @param stdClass $course Course object (unused).
 * @param stdClass $cm Course module (unused).
 * @param context $context Context: the system context for the theme settings, a course for the light copy of its cover.
 * @param string $filearea File area name.
 * @param array $args Remaining path arguments.
 * @param bool $forcedownload Whether to force download.
 * @param array $options Additional serving options.
 * @return bool|void
 */
function theme_sisface_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel == CONTEXT_SYSTEM && in_array($filearea, theme_sisface_file_areas(), true)) {
        $theme = theme_config::load('sisface');
        if (!array_key_exists('cacheability', $options)) {
            $options['cacheability'] = 'public';
        }
        return $theme->setting_file_serve($filearea, $args, $forcedownload, $options);
    }
    if ($context->contextlevel == CONTEXT_COURSE && $filearea === \theme_sisface\local\course_image::FILEAREA) {
        // The light copy of a cover is served like the cover: only a site that forces the login asks for it.
        global $CFG;
        if ($CFG->forcelogin) {
            require_login();
        }
        $filename = array_pop($args);
        $fs = get_file_storage();
        $file = $args === ['0'] ? $fs->get_file($context->id, 'theme_sisface', $filearea, 0, '/', $filename) : false;
        if (!$file) {
            send_file_not_found();
        }
        \core\session\manager::write_close();
        send_stored_file($file, DAYSECS, 0, false, $options);
    }
    send_file_not_found();
}
