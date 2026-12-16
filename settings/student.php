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
 * Student area settings tab of theme_sisface: position, style and courses of the menu, dashboard and course pages.
 *
 * Included by settings.php, which provides $settings.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use theme_sisface\local\admin_setting_colour;
use theme_sisface\local\palette;

defined('MOODLE_INTERNAL') || die();

$page = new admin_settingpage('theme_sisface_student', get_string('studentsettings', 'theme_sisface'));

$setting = new admin_setting_configselect(
    'theme_sisface/navposition',
    get_string('navposition', 'theme_sisface'),
    get_string('navposition_desc', 'theme_sisface'),
    'side',
    [
        'side' => get_string('navposition_side', 'theme_sisface'),
        'top' => get_string('navposition_top', 'theme_sisface'),
    ]
);
$setting->set_updatedcallback('theme_reset_all_caches');
$page->add($setting);

$setting = new admin_setting_configselect(
    'theme_sisface/railstyle',
    get_string('railstyle', 'theme_sisface'),
    get_string('railstyle_desc', 'theme_sisface'),
    'light',
    [
        'light' => get_string('railstyle_light', 'theme_sisface'),
        'colour' => get_string('railstyle_colour', 'theme_sisface'),
    ]
);
$setting->set_updatedcallback('theme_reset_all_caches');
$page->add($setting);

$default = palette::DEFAULTS['railcolor'];
$setting = new admin_setting_colour(
    'theme_sisface/railcolor',
    get_string('railcolor', 'theme_sisface'),
    get_string('railcolor_desc', 'theme_sisface', $default),
    $default
);
$setting->set_updatedcallback('theme_reset_all_caches');
$page->add($setting);

$setting = new admin_setting_configselect(
    'theme_sisface/railbrand',
    get_string('railbrand', 'theme_sisface'),
    get_string('railbrand_desc', 'theme_sisface'),
    'both',
    [
        'both' => get_string('railbrand_both', 'theme_sisface'),
        'logo' => get_string('railbrand_logo', 'theme_sisface'),
        'text' => get_string('railbrand_text', 'theme_sisface'),
    ]
);
$page->add($setting);

$setting = new admin_setting_configcheckbox(
    'theme_sisface/railcourses',
    get_string('railcourses', 'theme_sisface'),
    get_string('railcourses_desc', 'theme_sisface'),
    1
);
$page->add($setting);

$setting = new admin_setting_configcheckbox(
    'theme_sisface/dashboardband',
    get_string('dashboardband', 'theme_sisface'),
    get_string('dashboardband_desc', 'theme_sisface'),
    1
);
$setting->set_updatedcallback('theme_reset_all_caches');
$page->add($setting);

foreach (['courseband', 'sectioncards'] as $name) {
    $setting = new admin_setting_configcheckbox(
        'theme_sisface/' . $name,
        get_string($name, 'theme_sisface'),
        get_string($name . '_desc', 'theme_sisface'),
        1
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
}

$settings->add($page);
