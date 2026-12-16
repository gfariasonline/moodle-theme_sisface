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

namespace theme_sisface\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\transform;
use core_privacy\local\request\writer;
use theme_sisface\local\side_rail;

/**
 * Privacy provider for theme_sisface.
 *
 * The only user data the theme saves is the preference that keeps the side rail collapsed. The accessibility bar keeps the
 * chosen adjustments in the browser only, under a random key held in the Moodle session. VLibras, off by default, is a
 * service outside the site.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\user_preference_provider {
    /**
     * Describes the user data kept by the theme.
     *
     * @param collection $collection Collection to add to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_user_preference(side_rail::PREFERENCE, 'privacy:metadata:preference:railcollapsed');
        $collection->add_subsystem_link('core_user', [
            'theme_sisface_a11y' => 'privacy:metadata:a11y:session:scope',
        ], 'privacy:metadata:a11y:session');
        $collection->add_external_location_link('browser', [
            'preferences' => 'privacy:metadata:a11y:browser:preferences',
            'scope' => 'privacy:metadata:a11y:browser:scope',
        ], 'privacy:metadata:a11y:browser');
        // Declared whether or not VLibras is on: the metadata describes what the theme is able to do.
        $collection->add_external_location_link('vlibras', [
            'text' => 'privacy:metadata:vlibras:text',
            'usage' => 'privacy:metadata:vlibras:usage',
            'connection' => 'privacy:metadata:vlibras:connection',
        ], 'privacy:metadata:vlibras');
        return $collection;
    }

    /**
     * Exports the preferences of a user.
     *
     * @param int $userid User whose data is exported.
     */
    public static function export_user_preferences(int $userid) {
        $value = get_user_preferences(side_rail::PREFERENCE, null, $userid);
        if ($value !== null) {
            writer::export_user_preference(
                'theme_sisface',
                side_rail::PREFERENCE,
                transform::yesno($value),
                get_string('privacy:metadata:preference:railcollapsed', 'theme_sisface')
            );
        }
    }
}
