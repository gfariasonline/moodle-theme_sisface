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
 * Builds the settings file: every transferable setting of the theme with the value it has now.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class settings_export {
    /** @var int Version of the file layout. */
    public const FORMAT = 1;

    /**
     * The document that is written to the file.
     *
     * @return array Component, format, release, version, Moodle release, date and the settings.
     */
    public static function document(): array {
        global $CFG;

        require_capability('moodle/site:config', \context_system::instance());

        $values = [];
        foreach (settings_registry::transferable() as $name => $setting) {
            $values[$name] = settings_registry::current_value($setting);
        }

        $plugin = \core_plugin_manager::instance()->get_plugin_info(settings_registry::COMPONENT);
        return [
            'component' => settings_registry::COMPONENT,
            'format' => self::FORMAT,
            'release' => (string) $plugin->release,
            'version' => (int) $plugin->versiondisk,
            'moodle' => (string) $CFG->release,
            'exported' => gmdate('Y-m-d\\TH:i:s\\Z'),
            'settings' => $values,
        ];
    }

    /**
     * The text of the file.
     *
     * @return string JSON, indented, with names in alphabetical order.
     */
    public static function json(): string {
        $document = self::document();
        // An empty list would be written as [], and the file wants an object.
        $document['settings'] = (object) $document['settings'];
        return json_encode(
            $document,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        ) . "\n";
    }

    /**
     * Name of the downloaded file.
     *
     * @param int|null $time Moment of the export, now when null.
     * @return string
     */
    public static function filename(?int $time = null): string {
        return 'theme_sisface_settings_' . gmdate('Ymd', $time ?? time()) . '.json';
    }
}
