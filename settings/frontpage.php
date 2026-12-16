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
 * Front page settings tab of theme_sisface: who sees the sections, and the introduction, courses, resources,
 * text with image and call to action sections.
 *
 * Included by settings.php, which provides $settings. The default texts are in the language of the installation.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use theme_sisface\local\admin_setting_linkurl;
use theme_sisface\local\frontpage_sections;

defined('MOODLE_INTERNAL') || die();

$page = new admin_settingpage('theme_sisface_frontpage', get_string('frontpagesettings', 'theme_sisface'));

// Adds a setting. Nothing here reaches the stylesheet: the texts, addresses and switches are read from the settings
// on every request, so no cache has to be rebuilt. Only the uploaded image needs it, because its address carries the
// theme revision.
//
// @param admin_settingpage $page Page to add to.
// @param admin_setting $setting Setting to add.
$sfadd = function (admin_settingpage $page, admin_setting $setting): void {
    $page->add($setting);
};

// Adds the fields every section has: switch, badge, title and text.
//
// @param admin_settingpage $page Page to add to.
// @param string $name Section name, the prefix of the settings.
// @param string $label Name of the section as shown in the labels.
// @param bool $enabled Whether the section is on by default.
// @param callable $add Function that adds a setting.
$sfsection = function (admin_settingpage $page, string $name, string $label, bool $enabled, callable $add): void {
    $page->add(new admin_setting_heading(
        'theme_sisface/' . $name . 'heading',
        get_string('sectionheading', 'theme_sisface', $label),
        ''
    ));
    $add($page, new admin_setting_configcheckbox(
        'theme_sisface/' . $name . 'enabled',
        get_string('sectionenabled', 'theme_sisface', $label),
        get_string('sectionenabled_desc', 'theme_sisface'),
        $enabled ? 1 : 0
    ));
    $add($page, new admin_setting_configtext(
        'theme_sisface/' . $name . 'badge',
        get_string('sectionbadge', 'theme_sisface'),
        get_string('sectionbadge_desc', 'theme_sisface'),
        get_string('default' . $name . 'badge', 'theme_sisface'),
        PARAM_TEXT
    ));
    $add($page, new admin_setting_configtext(
        'theme_sisface/' . $name . 'title',
        get_string('sectiontitle', 'theme_sisface'),
        get_string('sectiontitle_desc', 'theme_sisface'),
        get_string('default' . $name . 'title', 'theme_sisface'),
        PARAM_TEXT,
        60
    ));
    $add($page, new admin_setting_confightmleditor(
        'theme_sisface/' . $name . 'text',
        get_string('sectiontext', 'theme_sisface'),
        get_string('sectiontext_desc', 'theme_sisface'),
        get_string('default' . $name . 'text', 'theme_sisface'),
        PARAM_RAW,
        '60',
        '4'
    ));
};

// Adds one button: text and address.
//
// @param admin_settingpage $page Page to add to.
// @param string $prefix Start of the setting names, for example resourcesbtn.
// @param string $label Label of the button, for example Button or Second button.
// @param string $text Default text.
// @param string $url Default address.
// @param callable $add Function that adds a setting.
$sfbutton = function (admin_settingpage $page, string $prefix, string $label, string $text, string $url, callable $add): void {
    $add($page, new admin_setting_configtext(
        'theme_sisface/' . $prefix . 'text',
        get_string('buttontext', 'theme_sisface', $label),
        get_string('buttontext_desc', 'theme_sisface'),
        $text,
        PARAM_TEXT
    ));
    $add($page, new admin_setting_linkurl(
        'theme_sisface/' . $prefix . 'url',
        get_string('buttonurl', 'theme_sisface', $label),
        get_string('buttonurl_desc', 'theme_sisface'),
        $url
    ));
};

// Adds the fields of the cards of a section.
//
// @param admin_settingpage $page Page to add to.
// @param string $name Section name.
// @param bool $withlink Whether the cards have a link.
// @param callable $add Function that adds a setting.
$sfcards = function (admin_settingpage $page, string $name, bool $withlink, callable $add): void {
    for ($number = 1; $number <= frontpage_sections::CARDS; $number++) {
        $prefix = $name . 'card' . $number;
        $page->add(new admin_setting_heading(
            'theme_sisface/' . $prefix . 'heading',
            get_string('cardheading', 'theme_sisface', $number),
            ''
        ));
        $add($page, new admin_setting_configtext(
            'theme_sisface/' . $prefix . 'icon',
            get_string('cardicon', 'theme_sisface'),
            get_string('cardicon_desc', 'theme_sisface'),
            frontpage_sections::DEFAULT_ICONS[$name][$number],
            PARAM_ALPHANUMEXT
        ));
        $add($page, new admin_setting_configtext(
            'theme_sisface/' . $prefix . 'title',
            get_string('cardtitle', 'theme_sisface'),
            get_string('cardtitle_desc', 'theme_sisface'),
            get_string('default' . $prefix . 'title', 'theme_sisface'),
            PARAM_TEXT
        ));
        $add($page, new admin_setting_configtextarea(
            'theme_sisface/' . $prefix . 'text',
            get_string('cardtext', 'theme_sisface'),
            get_string('cardtext_desc', 'theme_sisface'),
            get_string('default' . $prefix . 'text', 'theme_sisface'),
            PARAM_TEXT,
            40,
            3
        ));
        if ($withlink) {
            $add($page, new admin_setting_configtext(
                'theme_sisface/' . $prefix . 'linktext',
                get_string('cardlinktext', 'theme_sisface'),
                get_string('cardlinktext_desc', 'theme_sisface'),
                '',
                PARAM_TEXT
            ));
            $add($page, new admin_setting_linkurl(
                'theme_sisface/' . $prefix . 'linkurl',
                get_string('cardlinkurl', 'theme_sisface'),
                get_string('cardlinkurl_desc', 'theme_sisface'),
                ''
            ));
        }
    }
};

$sfadd($page, new admin_setting_configselect(
    'theme_sisface/sectionsaudience',
    get_string('sectionsaudience', 'theme_sisface'),
    get_string('sectionsaudience_desc', 'theme_sisface'),
    'guests',
    [
        'all' => get_string('audience_all', 'theme_sisface'),
        'guests' => get_string('audience_guests', 'theme_sisface'),
    ]
));

// Introduction.
$sfsection($page, 'intro', get_string('introsection', 'theme_sisface'), true, $sfadd);
$sfcards($page, 'intro', true, $sfadd);

// Courses: the list itself comes from Site administration > Front page; the theme only sets the heading.
$page->add(new admin_setting_heading(
    'theme_sisface/coursesheading',
    get_string('sectionheading', 'theme_sisface', get_string('coursessection', 'theme_sisface')),
    get_string('coursessection_desc', 'theme_sisface')
));
$sfadd($page, new admin_setting_configtext(
    'theme_sisface/coursestitle',
    get_string('sectiontitle', 'theme_sisface'),
    get_string('coursestitle_desc', 'theme_sisface'),
    get_string('defaultcoursestitle', 'theme_sisface'),
    PARAM_TEXT,
    60
));
$sfadd($page, new admin_setting_configtext(
    'theme_sisface/coursestext',
    get_string('sectiontext', 'theme_sisface'),
    get_string('coursestext_desc', 'theme_sisface'),
    get_string('defaultcoursestext', 'theme_sisface'),
    PARAM_TEXT,
    60
));

// Resources.
$sfsection($page, 'resources', get_string('resourcessection', 'theme_sisface'), true, $sfadd);
$sfbutton(
    $page,
    'resourcesbtn',
    get_string('buttonlabel', 'theme_sisface'),
    get_string('defaultresourcesbtntext', 'theme_sisface'),
    '/course/index.php',
    $sfadd
);
$sfcards($page, 'resources', false, $sfadd);

// Text with image.
$sfsection($page, 'split', get_string('splitsection', 'theme_sisface'), false, $sfadd);
$sfbutton(
    $page,
    'splitbtn',
    get_string('buttonlabel', 'theme_sisface'),
    get_string('defaultsplitbtntext', 'theme_sisface'),
    '/course/index.php',
    $sfadd
);
$setting = new admin_setting_configstoredfile(
    'theme_sisface/splitimage',
    get_string('splitimage', 'theme_sisface'),
    get_string('splitimage_desc', 'theme_sisface'),
    'splitimage',
    0,
    ['maxfiles' => 1, 'accepted_types' => ['.png', '.jpg', '.jpeg', '.webp']]
);
$setting->set_updatedcallback('theme_reset_all_caches');
$sfadd($page, $setting);
$sfadd($page, new admin_setting_configtext(
    'theme_sisface/splitimagealt',
    get_string('splitimagealt', 'theme_sisface'),
    get_string('splitimagealt_desc', 'theme_sisface'),
    '',
    PARAM_TEXT,
    60
));
$sfadd($page, new admin_setting_configselect(
    'theme_sisface/splitside',
    get_string('splitside', 'theme_sisface'),
    get_string('splitside_desc', 'theme_sisface'),
    'right',
    ['right' => get_string('side_right', 'theme_sisface'), 'left' => get_string('side_left', 'theme_sisface')]
));

// Call to action.
$sfsection($page, 'cta', get_string('ctasection', 'theme_sisface'), true, $sfadd);
$sfbutton(
    $page,
    'ctabtn1',
    get_string('buttonlabel1', 'theme_sisface'),
    get_string('defaultctabtn1text', 'theme_sisface'),
    '/course/index.php',
    $sfadd
);
$sfbutton($page, 'ctabtn2', get_string('buttonlabel2', 'theme_sisface'), '', '', $sfadd);

$settings->add($page);
