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
        '_buttons.scss', '_forms.scss', '_cards.scss', '_navbar.scss', '_footer.scss', '_login.scss',
        '_frontpage.scss', '_sections.scss', '_hero.scss', '_coursecards.scss', '_siderail.scss',
        '_dashboard.scss',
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
 * Returns the file areas that are public, served even before login. Each task adds its own.
 *
 * @return string[]
 */
function theme_sisface_file_areas(): array {
    $areas = ['navbarlogo', 'footerlogo', 'loginlogo', 'loginbg_centre', 'loginbg_left', 'loginbg_split', 'splitimage'];
    for ($number = 1; $number <= frontpage_sections::SLIDES; $number++) {
        array_push($areas, 'slide' . $number . 'image', 'slide' . $number . 'bgimage');
    }
    return $areas;
}

/**
 * Serves the files uploaded through the theme settings.
 *
 * @param stdClass $course Course object (unused).
 * @param stdClass $cm Course module (unused).
 * @param context $context Context; only the system context is served.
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
    send_file_not_found();
}
