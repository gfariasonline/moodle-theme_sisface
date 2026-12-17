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
 * General settings tab of theme_sisface: colours, top bar logo, favicon and extra SCSS.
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

$page = new admin_settingpage('theme_sisface_general', get_string('generalsettings', 'theme_sisface'));

foreach (palette::DEFAULTS as $key => $default) {
    if ($key === 'railcolor') {
        // The menu colour sits with the menu position, on the student area tab.
        continue;
    }
    $setting = new admin_setting_colour(
        'theme_sisface/' . $key,
        get_string($key, 'theme_sisface'),
        get_string($key . '_desc', 'theme_sisface', $default),
        $default
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
}

$setting = new admin_setting_configstoredfile(
    'theme_sisface/navbarlogo',
    get_string('navbarlogo', 'theme_sisface'),
    get_string('navbarlogo_desc', 'theme_sisface'),
    'navbarlogo',
    0,
    ['maxfiles' => 1, 'accepted_types' => ['.png', '.jpg', '.jpeg', '.webp']]
);
$setting->set_updatedcallback('theme_reset_all_caches');
$page->add($setting);

$setting = new admin_setting_configstoredfile(
    'theme_sisface/navbarlogodark',
    get_string('navbarlogodark', 'theme_sisface'),
    get_string('navbarlogodark_desc', 'theme_sisface'),
    'navbarlogodark',
    0,
    ['maxfiles' => 1, 'accepted_types' => ['.png', '.jpg', '.jpeg', '.webp']]
);
$setting->set_updatedcallback('theme_reset_all_caches');
$page->add($setting);

$setting = new admin_setting_configstoredfile(
    'theme_sisface/logosmall',
    get_string('logosmall', 'theme_sisface'),
    get_string('logosmall_desc', 'theme_sisface'),
    'logosmall',
    0,
    ['maxfiles' => 1, 'accepted_types' => ['.png', '.jpg', '.jpeg', '.webp']]
);
$setting->set_updatedcallback('theme_reset_all_caches');
$page->add($setting);

$setting = new admin_setting_configstoredfile(
    'theme_sisface/favicon',
    get_string('themefavicon', 'theme_sisface'),
    get_string('themefavicon_desc', 'theme_sisface'),
    'favicon',
    0,
    ['maxfiles' => 1, 'accepted_types' => ['.ico', '.png']]
);
$setting->set_updatedcallback('theme_reset_all_caches');
$page->add($setting);

$setting = new admin_setting_scsscode(
    'theme_sisface/scss',
    get_string('rawscss', 'theme_sisface'),
    get_string('rawscss_desc', 'theme_sisface'),
    '',
    PARAM_RAW
);
$setting->set_updatedcallback('theme_reset_all_caches');
$page->add($setting);

$settings->add($page);
