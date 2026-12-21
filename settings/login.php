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
 * Login settings tab of theme_sisface: model, background of each model, background colour and logo.
 *
 * Included by settings.php, which provides $settings.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use theme_sisface\local\admin_setting_colour;
use theme_sisface\local\login_frame;

defined('MOODLE_INTERNAL') || die();

$page = new admin_settingpage('theme_sisface_login', get_string('loginsettings', 'theme_sisface'));

// One small schematic of each model goes in the description, so the choice can be made by looking.
$previews = '';
$choices = [];
foreach (login_frame::VARIANTS as $variant) {
    $name = get_string('loginvariant_' . $variant, 'theme_sisface');
    $choices[$variant] = $name;
    $previews .= html_writer::div(
        html_writer::img(
            $OUTPUT->image_url('preview_' . $variant, 'theme_sisface')->out(false),
            $name,
            ['width' => 160, 'height' => 100, 'style' => 'border: 1px solid #ced4da; border-radius: 6px;']
        ) . html_writer::div($name, 'small'),
        'd-inline-block me-3 mb-2 text-center'
    );
}
$setting = new admin_setting_configselect(
    'theme_sisface/loginvariant',
    get_string('loginvariant', 'theme_sisface'),
    get_string('loginvariant_desc', 'theme_sisface') . html_writer::div($previews, 'mt-2'),
    'centre',
    $choices
);
$setting->set_updatedcallback('theme_reset_all_caches');
$page->add($setting);

foreach (login_frame::VARIANTS as $variant) {
    $setting = new admin_setting_configstoredfile(
        'theme_sisface/loginbg_' . $variant,
        get_string('loginbg', 'theme_sisface', get_string('loginvariant_' . $variant, 'theme_sisface')),
        get_string('loginbg_desc', 'theme_sisface'),
        'loginbg_' . $variant,
        0,
        ['maxfiles' => 1, 'accepted_types' => ['.png', '.jpg', '.jpeg', '.webp']]
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
}

$setting = new admin_setting_colour(
    'theme_sisface/loginbgcolor',
    get_string('loginbgcolor', 'theme_sisface'),
    get_string('loginbgcolor_desc', 'theme_sisface', login_frame::DEFAULT_BACKGROUND_COLOUR),
    login_frame::DEFAULT_BACKGROUND_COLOUR
);
$setting->set_updatedcallback('theme_reset_all_caches');
$page->add($setting);

$setting = new admin_setting_configstoredfile(
    'theme_sisface/loginlogo',
    get_string('loginlogo', 'theme_sisface'),
    get_string('loginlogo_desc', 'theme_sisface'),
    'loginlogo',
    0,
    ['maxfiles' => 1, 'accepted_types' => ['.png', '.jpg', '.jpeg', '.webp']]
);
$setting->set_updatedcallback('theme_reset_all_caches');
$page->add($setting);

$page->add(new admin_setting_configcheckbox(
    'theme_sisface/loginheadingshow',
    get_string('loginheadingshow', 'theme_sisface'),
    get_string('loginheadingshow_desc', 'theme_sisface'),
    1
));
$page->add(new admin_setting_configtext(
    'theme_sisface/loginheading',
    get_string('loginheading', 'theme_sisface'),
    get_string('loginheading_desc', 'theme_sisface'),
    '',
    PARAM_TEXT
));
$page->add(new admin_setting_configcheckbox(
    'theme_sisface/loginsubtitleshow',
    get_string('loginsubtitleshow', 'theme_sisface'),
    get_string('loginsubtitleshow_desc', 'theme_sisface'),
    1
));
$page->add(new admin_setting_configtext(
    'theme_sisface/loginsubtitle',
    get_string('loginsubtitle', 'theme_sisface'),
    get_string('loginsubtitle_desc', 'theme_sisface'),
    '',
    PARAM_TEXT
));

$settings->add($page);
