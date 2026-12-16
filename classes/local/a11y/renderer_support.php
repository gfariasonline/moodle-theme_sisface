<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace theme_sisface\local\a11y;

/**
 * What the renderer of the theme prints for the accessibility bar.
 *
 * The bar goes through the renderer, never through hooks or callbacks of lib.php, which would also run with another theme
 * in use. It stays silent while local_sisaccessibility, the plugin it comes from, is installed and enabled.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class renderer_support {
    /** @var \WeakMap|null Parts already printed, per page. */
    private static ?\WeakMap $printed = null;

    /**
     * Whether the local plugin shows its own bar, given what is known about it.
     *
     * @param bool $installed Whether its code is on disk and installed.
     * @param mixed $enabled Its "enabled" setting, false when never saved, which the plugin reads as enabled.
     * @return bool
     */
    public static function plugin_is_active(bool $installed, mixed $enabled): bool {
        return $installed && ($enabled === false || (string) $enabled === '1');
    }

    /**
     * Whether the page may have the bar.
     *
     * @param \moodle_page $page Current page.
     * @return bool
     */
    public static function is_active(\moodle_page $page): bool {
        return self::config($page) !== null;
    }

    /**
     * The early snippet: filter definitions and the script that applies the saved choices before the first paint.
     *
     * @param \moodle_page $page Current page.
     * @param \renderer_base $output Renderer.
     * @return string HTML, empty when the page has no bar or the snippet was printed already.
     */
    public static function bootstrap_html(\moodle_page $page, \renderer_base $output): string {
        $config = self::config($page);
        if ($config === null || !self::first($page, 'bootstrap')) {
            return '';
        }
        return $output->render_from_template('theme_sisface/a11y/bootstrap', client_configuration::bootstrap_context($config));
    }

    /**
     * The icon of the top bar. It stays hidden until the module wires it to the panel; on a page without a top bar the
     * module shows the floating button instead.
     *
     * @param \moodle_page $page Current page.
     * @param \renderer_base $output Renderer.
     * @return string HTML, empty unless the icon placement is chosen.
     */
    public static function launcher_html(\moodle_page $page, \renderer_base $output): string {
        $config = self::config($page);
        if ($config === null || $config['placement'] !== 'navbar' || !self::first($page, 'launcher')) {
            return '';
        }
        return $output->render_from_template('theme_sisface/a11y/navbar_launcher', [
            'label' => get_string('a11y_open', 'theme_sisface'),
            'hint' => $config['shortcut'] ? get_string('a11y_shortcut_hint', 'theme_sisface') : '',
        ]);
    }

    /**
     * The mount point of the panel; asks for the module that builds it.
     *
     * @param \moodle_page $page Current page.
     * @param \renderer_base $output Renderer.
     * @return string HTML, empty when the page has no bar or the mount point was printed already.
     */
    public static function mount_html(\moodle_page $page, \renderer_base $output): string {
        $config = self::config($page);
        if ($config === null || !self::first($page, 'mount')) {
            return '';
        }
        $page->requires->js_call_amd('theme_sisface/a11y/init', 'init');
        return $output->render_from_template('theme_sisface/a11y/widget', client_configuration::template_context($config));
    }

    /**
     * The settings of a page that may have the bar.
     *
     * @param \moodle_page $page Current page.
     * @return array|null Validated settings, or null when the page has no bar.
     */
    private static function config(\moodle_page $page): ?array {
        global $CFG;

        if ((defined('AJAX_SCRIPT') && AJAX_SCRIPT) || (defined('WS_SERVER') && WS_SERVER) || !empty($CFG->maintenance_enabled)) {
            return null;
        }
        $installed = \core_component::get_component_directory('local_sisaccessibility') !== null
            && get_config('local_sisaccessibility', 'version') !== false;
        if (self::plugin_is_active($installed, get_config('local_sisaccessibility', 'enabled'))) {
            return null;
        }
        $config = configuration::from_theme(get_config('theme_sisface'));
        try {
            $path = $page->has_set_url() ? $page->url->out_as_local_url(false) : '';
        } catch (\coding_exception $exception) {
            // An unusual address outside the site must not break the page.
            return null;
        }
        $course = (int) ($page->course->id ?? 0);
        return page_policy::allows($config, (string) $page->pagelayout, $path, $course) ? $config : null;
    }

    /**
     * Marks a part as printed on a page.
     *
     * @param \moodle_page $page Current page.
     * @param string $part Name of the part.
     * @return bool Whether this is the first time.
     */
    private static function first(\moodle_page $page, string $part): bool {
        self::$printed ??= new \WeakMap();
        $parts = self::$printed[$page] ?? [];
        if (isset($parts[$part])) {
            return false;
        }
        self::$printed[$page] = $parts + [$part => true];
        return true;
    }
}
