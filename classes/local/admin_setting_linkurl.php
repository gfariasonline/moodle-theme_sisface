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
 * Address field for buttons and card links: http, https, mailto, tel or a site path, nothing else.
 *
 * The same rule is applied again when the address is printed, so a value stored by other means is also safe.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class admin_setting_linkurl extends \admin_setting_configtext {
    /**
     * Creates the setting.
     *
     * @param string $name Setting name, including the plugin.
     * @param string $visiblename Label.
     * @param string $description Help text.
     * @param string $defaultsetting Default address.
     */
    public function __construct($name, $visiblename, $description, $defaultsetting) {
        parent::__construct($name, $visiblename, $description, $defaultsetting, PARAM_RAW_TRIMMED, 40);
    }

    #[\Override]
    public function validate($data) {
        $data = trim((string) $data);
        if ($data !== '' && frontpage_sections::link_url($data) === null) {
            return get_string('invalidlinkurl', 'theme_sisface');
        }
        return true;
    }
}
