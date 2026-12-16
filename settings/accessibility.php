<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Accessibility settings tab of theme_sisface: the accessibility bar and VLibras.
 *
 * Included by settings.php, which provides $settings. The settings are read on every page, so none resets the caches.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use theme_sisface\local\a11y\configuration;
use theme_sisface\local\a11y\course_ids_setting;
use theme_sisface\local\admin_setting_colour;
use theme_sisface\local\vlibras;

defined('MOODLE_INTERNAL') || die();

$page = new admin_settingpage('theme_sisface_accessibility', get_string('accessibilitysettings', 'theme_sisface'));

$page->add(new admin_setting_heading(
    'theme_sisface/a11yheading',
    get_string('a11y_heading', 'theme_sisface'),
    get_string('a11y_heading_desc', 'theme_sisface')
));

foreach (['enabled', 'showlogin', 'showadmin', 'persist', 'shortcut'] as $name) {
    $page->add(new admin_setting_configcheckbox(
        'theme_sisface/a11y' . $name,
        get_string('a11y_' . $name, 'theme_sisface'),
        get_string('a11y_' . $name . '_desc', 'theme_sisface'),
        1
    ));
}

$page->add(new course_ids_setting(
    'theme_sisface/a11yexcludedcourses',
    get_string('a11y_excludedcourses', 'theme_sisface'),
    get_string('a11y_excludedcourses_desc', 'theme_sisface'),
    '',
    PARAM_RAW_TRIMMED
));

$tools = [];
foreach (configuration::TOOLS as $tool) {
    $tools[$tool] = get_string('a11y_' . $tool, 'theme_sisface');
}
$page->add(new admin_setting_configmulticheckbox(
    'theme_sisface/a11ytools',
    get_string('a11y_tools', 'theme_sisface'),
    get_string('a11y_tools_desc', 'theme_sisface'),
    array_fill_keys(configuration::TOOLS, 1),
    $tools
));

$page->add(new admin_setting_configselect(
    'theme_sisface/a11yplacement',
    get_string('a11y_placement', 'theme_sisface'),
    get_string('a11y_placement_desc', 'theme_sisface'),
    'navbar',
    [
        'navbar' => get_string('a11y_placement_navbar', 'theme_sisface'),
        'floating' => get_string('a11y_placement_floating', 'theme_sisface'),
    ]
));

$positions = [];
foreach (configuration::POSITIONS as $position) {
    $positions[$position] = get_string('a11y_position_' . str_replace('-', '_', $position), 'theme_sisface');
}
foreach (['position', 'mobileposition'] as $name) {
    $page->add(new admin_setting_configselect(
        'theme_sisface/a11y' . $name,
        get_string('a11y_' . $name, 'theme_sisface'),
        get_string('a11y_' . $name . '_desc', 'theme_sisface'),
        'center-right',
        $positions
    ));
}

// Empty means: follow the brand colour.
foreach (['colour', 'textcolour'] as $name) {
    $page->add(new admin_setting_colour(
        'theme_sisface/a11y' . $name,
        get_string('a11y_' . $name, 'theme_sisface'),
        get_string('a11y_' . $name . '_desc', 'theme_sisface'),
        ''
    ));
}

// VLibras, off by default: its program comes from outside the site.
$page->add(new admin_setting_heading('theme_sisface/vlibrasheading', get_string('vlibras_heading', 'theme_sisface'), ''));

$page->add(new admin_setting_configcheckbox(
    'theme_sisface/vlibrasenabled',
    get_string('vlibras_enabled', 'theme_sisface'),
    get_string('vlibras_enabled_desc', 'theme_sisface'),
    0
));

$page->add(new admin_setting_configselect(
    'theme_sisface/vlibrasposition',
    get_string('vlibras_position', 'theme_sisface'),
    get_string('vlibras_position_desc', 'theme_sisface'),
    'R',
    [
        'R' => get_string('vlibras_position_right', 'theme_sisface'),
        'L' => get_string('vlibras_position_left', 'theme_sisface'),
    ]
));

$avatars = [];
foreach (vlibras::AVATARS as $avatar) {
    $avatars[$avatar] = get_string('vlibras_avatar_' . $avatar, 'theme_sisface');
}
$page->add(new admin_setting_configselect(
    'theme_sisface/vlibrasavatar',
    get_string('vlibras_avatar', 'theme_sisface'),
    get_string('vlibras_avatar_desc', 'theme_sisface'),
    'icaro',
    $avatars
));

$settings->add($page);
