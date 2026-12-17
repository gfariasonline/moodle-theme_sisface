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

namespace theme_sisface\local;

/**
 * The body of the Export and import tab: a text and two links, with no value of its own.
 *
 * The tab is a form of settings, and a form cannot hold another, so the export and the import are pages of their own.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class admin_setting_transfer extends \admin_setting_heading {
    /**
     * Creates the block.
     */
    public function __construct() {
        parent::__construct(
            settings_registry::COMPONENT . '/transfer',
            get_string('transferheading', 'theme_sisface'),
            get_string('transferdesc', 'theme_sisface')
        );
    }

    #[\Override]
    public function output_html($data, $query = '') {
        global $OUTPUT;

        return $OUTPUT->render_from_template('theme_sisface/settings_transfer', [
            'title' => $this->visiblename,
            'description' => $this->description,
            'filesnote' => get_string('transferfiles', 'theme_sisface'),
            'exporturl' => (new \moodle_url('/theme/sisface/export.php'))->out(false),
            'importurl' => (new \moodle_url('/theme/sisface/import.php'))->out(false),
        ]);
    }
}
