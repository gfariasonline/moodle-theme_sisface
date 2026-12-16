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
 * FAQ settings tab of theme_sisface: the switch, the title, how many questions and each question with its answer.
 *
 * Included by settings.php, which provides $settings. The question boxes follow the saved number: after changing the
 * number, save and the new boxes appear. Texts are read from the settings on every request, so no cache has to be
 * rebuilt. The default questions are in the language of the installation and say nothing a standard site may not offer.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use theme_sisface\local\frontpage_sections;

defined('MOODLE_INTERNAL') || die();

$page = new admin_settingpage('theme_sisface_faq', get_string('faqsettings', 'theme_sisface'));

$page->add(new admin_setting_configcheckbox(
    'theme_sisface/faqenabled',
    get_string('sectionenabled', 'theme_sisface', get_string('faqsection', 'theme_sisface')),
    get_string('sectionenabled_desc', 'theme_sisface'),
    1
));
$page->add(new admin_setting_configtext(
    'theme_sisface/faqtitle',
    get_string('sectiontitle', 'theme_sisface'),
    get_string('sectiontitle_desc', 'theme_sisface'),
    get_string('defaultfaqtitle', 'theme_sisface'),
    PARAM_TEXT,
    60
));
$page->add(new admin_setting_configselect(
    'theme_sisface/faqcount',
    get_string('faqcount', 'theme_sisface'),
    get_string('faqcount_desc', 'theme_sisface'),
    3,
    array_combine(range(0, frontpage_sections::FAQ_ITEMS), range(0, frontpage_sections::FAQ_ITEMS))
));

// The boxes follow the saved number of questions.
$sfcount = get_config('theme_sisface', 'faqcount');
$sfcount = is_numeric($sfcount) ? max(0, min(frontpage_sections::FAQ_ITEMS, (int) $sfcount)) : 3;

for ($sfnumber = 1; $sfnumber <= $sfcount; $sfnumber++) {
    $sfprefix = 'theme_sisface/faq';
    $page->add(new admin_setting_heading(
        $sfprefix . 'heading' . $sfnumber,
        get_string('faqitemheading', 'theme_sisface', $sfnumber),
        get_string('faqitemheading_desc', 'theme_sisface')
    ));
    $page->add(new admin_setting_configtext(
        $sfprefix . 'question' . $sfnumber,
        get_string('faqquestion', 'theme_sisface'),
        get_string('faqquestion_desc', 'theme_sisface'),
        $sfnumber <= 3 ? get_string('defaultfaqquestion' . $sfnumber, 'theme_sisface') : '',
        PARAM_TEXT,
        60
    ));
    $page->add(new admin_setting_confightmleditor(
        $sfprefix . 'answer' . $sfnumber,
        get_string('faqanswer', 'theme_sisface'),
        get_string('faqanswer_desc', 'theme_sisface'),
        $sfnumber <= 3 ? get_string('defaultfaqanswer' . $sfnumber, 'theme_sisface') : '',
        PARAM_RAW,
        '60',
        '4'
    ));
}

$settings->add($page);
