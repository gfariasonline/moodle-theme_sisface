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
 * Footer settings tab of theme_sisface: brand block, link columns, social links, copyright and bottom strip.
 *
 * Included by settings.php, which provides $settings. Everything is empty by default except the page layouts and the
 * site name line.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use theme_sisface\output\core_renderer;

defined('MOODLE_INTERNAL') || die();

$page = new admin_settingpage('theme_sisface_footer', get_string('footersettings', 'theme_sisface'));

$setting = new admin_setting_configmulticheckbox(
    'theme_sisface/footerlayouts',
    get_string('footerlayouts', 'theme_sisface'),
    get_string('footerlayouts_desc', 'theme_sisface'),
    array_fill_keys(core_renderer::FOOTER_LAYOUTS, 1),
    array_combine(core_renderer::FOOTER_LAYOUTS, core_renderer::FOOTER_LAYOUTS)
);
$page->add($setting);

$setting = new admin_setting_configstoredfile(
    'theme_sisface/footerlogo',
    get_string('footerlogo', 'theme_sisface'),
    get_string('footerlogo_desc', 'theme_sisface'),
    'footerlogo',
    0,
    ['maxfiles' => 1, 'accepted_types' => ['.png', '.jpg', '.jpeg', '.webp']]
);
$setting->set_updatedcallback('theme_reset_all_caches');
$page->add($setting);

$page->add(new admin_setting_configtext(
    'theme_sisface/footertagline',
    get_string('footertagline', 'theme_sisface'),
    get_string('footertagline_desc', 'theme_sisface'),
    '',
    PARAM_TEXT
));

foreach ([1, 2, 3] as $number) {
    $page->add(new admin_setting_configtext(
        'theme_sisface/footercol' . $number . 'title',
        get_string('footercoltitle', 'theme_sisface', $number),
        get_string('footercoltitle_desc', 'theme_sisface'),
        '',
        PARAM_TEXT
    ));
    $page->add(new admin_setting_configtextarea(
        'theme_sisface/footercol' . $number . 'links',
        get_string('footercollinks', 'theme_sisface', $number),
        get_string('footercollinks_desc', 'theme_sisface'),
        '',
        PARAM_RAW,
        60,
        6
    ));
}

foreach (array_keys(core_renderer::SOCIAL_ICONS) as $network) {
    $page->add(new admin_setting_configtext(
        'theme_sisface/social_' . $network,
        get_string('social_' . $network, 'theme_sisface'),
        get_string('social_desc', 'theme_sisface'),
        '',
        PARAM_URL
    ));
}

$page->add(new admin_setting_configtext(
    'theme_sisface/footercopyright',
    get_string('footercopyright', 'theme_sisface'),
    get_string('footercopyright_desc', 'theme_sisface'),
    '',
    PARAM_TEXT
));

$page->add(new admin_setting_configtext(
    'theme_sisface/bottombartext',
    get_string('bottombartext', 'theme_sisface'),
    get_string('bottombartext_desc', 'theme_sisface'),
    '',
    PARAM_TEXT
));

$page->add(new admin_setting_configcheckbox(
    'theme_sisface/footersitename',
    get_string('footersitename', 'theme_sisface'),
    get_string('footersitename_desc', 'theme_sisface'),
    1
));

$settings->add($page);
