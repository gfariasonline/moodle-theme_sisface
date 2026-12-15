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
 * Banner settings tab of theme_sisface: how many slides, whether they change by themselves, and each slide.
 *
 * Included by settings.php, which provides $settings. The slide boxes follow the saved number of slides: after changing
 * the number, save and the new boxes appear. Texts, addresses and colours are read from the settings on every request, so
 * no cache has to be rebuilt; only the uploaded pictures need it, because their address carries the theme revision.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use theme_sisface\local\admin_setting_colour;
use theme_sisface\local\admin_setting_linkurl;
use theme_sisface\local\frontpage_sections;

defined('MOODLE_INTERNAL') || die();

$page = new admin_settingpage('theme_sisface_slider', get_string('slidersettings', 'theme_sisface'));

$sfseconds = [];
for ($sfsecond = 5; $sfsecond <= 30; $sfsecond++) {
    $sfseconds[$sfsecond] = get_string('numseconds', 'moodle', $sfsecond);
}

$page->add(new admin_setting_configselect(
    'theme_sisface/slidercount',
    get_string('slidercount', 'theme_sisface'),
    get_string('slidercount_desc', 'theme_sisface'),
    1,
    array_combine(range(0, frontpage_sections::SLIDES), range(0, frontpage_sections::SLIDES))
));
$page->add(new admin_setting_configcheckbox(
    'theme_sisface/sliderautoplay',
    get_string('sliderautoplay', 'theme_sisface'),
    get_string('sliderautoplay_desc', 'theme_sisface'),
    0
));
$page->add(new admin_setting_configselect(
    'theme_sisface/sliderinterval',
    get_string('sliderinterval', 'theme_sisface'),
    get_string('sliderinterval_desc', 'theme_sisface'),
    8,
    $sfseconds
));

// The boxes follow the saved number of slides.
$sfcount = get_config('theme_sisface', 'slidercount');
$sfcount = is_numeric($sfcount) ? max(0, min(frontpage_sections::SLIDES, (int) $sfcount)) : 1;
$sffiletypes = ['.png', '.jpg', '.jpeg', '.webp'];

for ($sfnumber = 1; $sfnumber <= $sfcount; $sfnumber++) {
    $sfprefix = 'theme_sisface/slide' . $sfnumber;
    $sffirst = $sfnumber === 1;
    $page->add(new admin_setting_heading(
        $sfprefix . 'heading',
        get_string('slideheading', 'theme_sisface', $sfnumber),
        get_string('slideheading_desc', 'theme_sisface')
    ));
    $page->add(new admin_setting_configtext(
        $sfprefix . 'title',
        get_string('slidetitle', 'theme_sisface'),
        get_string('slidetitle_desc', 'theme_sisface'),
        $sffirst ? get_string('defaultslide1title', 'theme_sisface') : '',
        PARAM_TEXT,
        60
    ));
    $page->add(new admin_setting_configtextarea(
        $sfprefix . 'text',
        get_string('slidetext', 'theme_sisface'),
        get_string('slidetext_desc', 'theme_sisface'),
        $sffirst ? get_string('defaultslide1text', 'theme_sisface') : '',
        PARAM_TEXT,
        40,
        3
    ));
    foreach ([1, 2] as $sfbutton) {
        $sflabel = get_string('buttonlabel' . $sfbutton, 'theme_sisface');
        $page->add(new admin_setting_configtext(
            $sfprefix . 'btn' . $sfbutton . 'text',
            get_string('buttontext', 'theme_sisface', $sflabel),
            get_string('buttontext_desc', 'theme_sisface'),
            $sffirst && $sfbutton === 1 ? get_string('defaultslide1btn1text', 'theme_sisface') : '',
            PARAM_TEXT
        ));
        $page->add(new admin_setting_linkurl(
            $sfprefix . 'btn' . $sfbutton . 'url',
            get_string('buttonurl', 'theme_sisface', $sflabel),
            get_string('buttonurl_desc', 'theme_sisface'),
            $sffirst && $sfbutton === 1 ? '/course/index.php' : ''
        ));
    }
    $sfimage = new admin_setting_configstoredfile(
        $sfprefix . 'image',
        get_string('slideimage', 'theme_sisface'),
        get_string('slideimage_desc', 'theme_sisface'),
        'slide' . $sfnumber . 'image',
        0,
        ['maxfiles' => 1, 'accepted_types' => $sffiletypes]
    );
    $sfimage->set_updatedcallback('theme_reset_all_caches');
    $page->add($sfimage);
    $page->add(new admin_setting_configtext(
        $sfprefix . 'imagealt',
        get_string('slideimagealt', 'theme_sisface'),
        get_string('slideimagealt_desc', 'theme_sisface'),
        '',
        PARAM_TEXT,
        60
    ));
    $page->add(new admin_setting_colour(
        $sfprefix . 'bgcolor',
        get_string('slidebgcolor', 'theme_sisface'),
        get_string('slidebgcolor_desc', 'theme_sisface'),
        ''
    ));
    $sfbgimage = new admin_setting_configstoredfile(
        $sfprefix . 'bgimage',
        get_string('slidebgimage', 'theme_sisface'),
        get_string('slidebgimage_desc', 'theme_sisface'),
        'slide' . $sfnumber . 'bgimage',
        0,
        ['maxfiles' => 1, 'accepted_types' => $sffiletypes]
    );
    $sfbgimage->set_updatedcallback('theme_reset_all_caches');
    $page->add($sfbgimage);
}

$settings->add($page);
