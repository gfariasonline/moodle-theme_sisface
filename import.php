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
 * Imports a settings file of theme_sisface: sends the file, shows what would change, and saves only after confirmation.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\output\notification;
use theme_sisface\form\import_form;
use theme_sisface\local\settings_import;
use theme_sisface\output\import_preview;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

require_login();
admin_externalpage_setup('theme_sisface_import');
require_capability('moodle/site:config', context_system::instance());

$pageurl = new moodle_url('/theme/sisface/import.php');
$settingsurl = new moodle_url('/admin/settings.php', ['section' => 'themesettingsisface'], 'theme_sisface_exportimport');

$ispost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
$cancel = optional_param('cancel', 0, PARAM_BOOL);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

if (($cancel || $confirm) && !$ispost) {
    // Confirming and cancelling change things: they come only from the buttons of the review, never from an address.
    redirect($pageurl, get_string('errorpostonly', 'theme_sisface'), null, notification::NOTIFY_ERROR);
}

if ($cancel) {
    require_sesskey();
    settings_import::forget();
    redirect($pageurl);
}

if ($confirm) {
    require_sesskey();
    $values = settings_import::recall(optional_param('token', '', PARAM_ALPHANUM));
    if ($values === null) {
        // An old or wrong key must not throw away the review that is valid.
        redirect($pageurl, get_string('importexpired', 'theme_sisface'), null, notification::NOTIFY_ERROR);
    }
    try {
        $result = settings_import::apply($values);
    } catch (Throwable $exception) {
        // The review is kept, so that the same buttons can run it again: saving the same values twice does no harm.
        debugging('Settings import failed: ' . $exception->getMessage(), DEBUG_DEVELOPER);
        redirect($pageurl, get_string('importfailed', 'theme_sisface'), null, notification::NOTIFY_ERROR);
    }
    settings_import::forget();
    if ($result['failed']) {
        $names = implode(', ', array_map(
            fn($name) => s(settings_import::display_name((string) $name)),
            array_slice(array_column($result['failed'], 'name'), 0, 10)
        ));
        $message = get_string('importsavedfailed', 'theme_sisface', (object) [
            'changed' => $result['changed'],
            'failed' => count($result['failed']),
            'names' => $names,
        ]);
        redirect($settingsurl, $message, null, notification::NOTIFY_WARNING);
    }
    $message = $result['changed']
        ? get_string('importsaved', 'theme_sisface', $result['changed'])
        : get_string('importnochange', 'theme_sisface');
    redirect($settingsurl, $message, null, notification::NOTIFY_SUCCESS);
}

$form = new import_form($pageurl);
$preview = null;
$problem = null;
if ($data = $form->get_data()) {
    try {
        $parsed = settings_import::parse(settings_import::read_draft((int) $data->settingsfile));
        $plan = settings_import::plan($parsed['settings']);
        $token = settings_import::remember($plan['values']);
        $preview = new import_preview($plan, $parsed['meta'], $pageurl, $token);
    } catch (moodle_exception $exception) {
        $problem = $exception->getMessage();
    } catch (Throwable $exception) {
        debugging('Settings review failed: ' . $exception->getMessage(), DEBUG_DEVELOPER);
        $problem = get_string('errorunexpected', 'theme_sisface');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string($preview ? 'importpreview' : 'importsettings', 'theme_sisface'));
if ($problem !== null) {
    echo $OUTPUT->notification(s($problem), notification::NOTIFY_ERROR);
}
if ($preview) {
    echo $OUTPUT->render($preview);
} else {
    echo html_writer::tag('p', get_string('importintro', 'theme_sisface', settings_import::MAX_BYTES / 1024));
    echo html_writer::tag('p', get_string('transferfiles', 'theme_sisface'), ['class' => 'alert alert-info', 'role' => 'note']);
    $form->display();
}
echo html_writer::tag('p', html_writer::link($settingsurl, get_string('backtosettings', 'theme_sisface')), ['class' => 'mt-3']);
echo $OUTPUT->footer();
