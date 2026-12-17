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
 * Downloads the settings of theme_sisface as a JSON file.
 *
 * The page explains what the file holds; the button sends the request with the session key, and only then is the file made.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use theme_sisface\local\settings_export;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

require_login();
admin_externalpage_setup('theme_sisface_export');
require_capability('moodle/site:config', context_system::instance());

if (optional_param('download', 0, PARAM_BOOL)) {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        // The file holds the settings of the site: only the button of the page asks for it, never an address.
        redirect($PAGE->url, get_string('errorpostonly', 'theme_sisface'), null, \core\output\notification::NOTIFY_ERROR);
    }
    require_sesskey();
    $json = settings_export::json();
    \core\session\manager::write_close();
    send_file($json, settings_export::filename(), 0, 0, true, true, 'application/json');
}

$settingsurl = new moodle_url('/admin/settings.php', ['section' => 'themesettingsisface'], 'theme_sisface_exportimport');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('exportsettings', 'theme_sisface'));
echo html_writer::tag('p', get_string('exportintro', 'theme_sisface'));
echo html_writer::tag('p', get_string('transferfiles', 'theme_sisface'), ['class' => 'alert alert-info', 'role' => 'note']);
echo $OUTPUT->single_button(
    new moodle_url($PAGE->url, ['download' => 1]),
    get_string('exportdownload', 'theme_sisface'),
    'post',
    ['type' => single_button::BUTTON_PRIMARY]
);
echo html_writer::tag('p', html_writer::link($settingsurl, get_string('backtosettings', 'theme_sisface')), ['class' => 'mt-3']);
echo $OUTPUT->footer();
