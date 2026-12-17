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
 * Admin settings for theme_sisface.
 *
 * Each tab lives in settings/<tab>.php. To add one, create the file and list it in $tabs.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Tab name => lang string of its title. Order is the order of the tabs.
$tabs = [
    'general' => 'generalsettings',
    'login' => 'loginsettings',
    'slider' => 'slidersettings',
    'frontpage' => 'frontpagesettings',
    'faq' => 'faqsettings',
    'student' => 'studentsettings',
    'accessibility' => 'accessibilitysettings',
    'footer' => 'footersettings',
    'exportimport' => 'exportimportsettings',
];

// Shortcut category under Site administration > Appearance, with one link per settings tab. Boost's tab loader
// opens the tab named in the URL fragment. Added outside fulltree so it shows in the admin tree and menus.
if ($hassiteconfig && !$ADMIN->locate('theme_sisface_shortcuts')) {
    $ADMIN->add('appearance', new admin_category('theme_sisface_shortcuts', get_string('pluginname', 'theme_sisface')));
    foreach ($tabs as $tab => $stringid) {
        $ADMIN->add('theme_sisface_shortcuts', new admin_externalpage(
            'theme_sisface_shortcut_' . $tab,
            get_string($stringid, 'theme_sisface'),
            new moodle_url('/admin/settings.php', ['section' => 'themesettingsisface'], 'theme_sisface_' . $tab)
        ));
    }

    // The two pages of the Export and import tab. Hidden: the tab links to them, they are not menu entries.
    foreach (['export' => 'exportsettings', 'import' => 'importsettings'] as $sfpage => $sfstring) {
        $ADMIN->add('theme_sisface_shortcuts', new admin_externalpage(
            'theme_sisface_' . $sfpage,
            get_string($sfstring, 'theme_sisface'),
            new moodle_url('/theme/sisface/' . $sfpage . '.php'),
            'moodle/site:config',
            true
        ));
    }
}

if ($ADMIN->fulltree) {
    $settings = new theme_boost_admin_settingspage_tabs('themesettingsisface', get_string('configtitle', 'theme_sisface'));

    foreach (array_keys($tabs) as $tab) {
        require(__DIR__ . '/settings/' . $tab . '.php');
    }
}
