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
 * VLibras, the sign language (Libras) translator of the Brazilian government: where it may be printed and how.
 *
 * Its program comes from outside the site, so it is off until the administrator turns it on, and it never runs where
 * passwords are typed or administration is done. It goes through the renderer of the theme only, and stays silent while
 * the plugin local_vlibras shows its own button.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class vlibras {
    /** @var string[] Page layouts that may have it. The report layout is left out: administration pages use it. */
    public const LAYOUTS = ['base', 'standard', 'course', 'coursecategory', 'incourse', 'frontpage', 'mycourses',
        'mydashboard', 'mypublic'];

    /** @var string[] Starts of the local paths that never have it: sign in, keys and passwords, accounts, administration. */
    private const EXCLUDED_PATHS = ['/admin/', '/auth/', '/cohort/', '/enrol/', '/login/', '/mod/quiz/startattempt.php',
        '/report/', '/tag/manage.php', '/user/'];

    /** @var string[] Sides of the screen, the default first. */
    public const POSITIONS = ['R', 'L'];

    /** @var string[] Avatars, the default first. */
    public const AVATARS = ['icaro', 'hosana', 'guga', 'random'];

    /**
     * Whether the local plugin shows its own button, given what is known about it.
     *
     * @param bool $installed Whether its code is on disk and installed.
     * @param mixed $enabled Its "enabled" setting, false when never saved, which the plugin reads as disabled.
     * @return bool
     */
    public static function plugin_is_active(bool $installed, mixed $enabled): bool {
        return $installed && !empty($enabled);
    }

    /**
     * Whether a page of this layout and address may have it.
     *
     * The paths of signing in, administration and user accounts are left out whatever layout their pages declare.
     *
     * @param string $layout Page layout.
     * @param string $path Address of the page relative to the site, empty when the page has none.
     * @return bool
     */
    public static function allows(string $layout, string $path): bool {
        if ($path === '' || !in_array($layout, self::LAYOUTS, true)) {
            return false;
        }
        foreach (self::EXCLUDED_PATHS as $excluded) {
            if (str_starts_with($path, $excluded)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Whether the page gets VLibras.
     *
     * @param \moodle_page $page Current page.
     * @return bool
     */
    public static function is_active(\moodle_page $page): bool {
        global $CFG, $SCRIPT;

        if ((defined('AJAX_SCRIPT') && AJAX_SCRIPT) || (defined('WS_SERVER') && WS_SERVER) || !empty($CFG->maintenance_enabled)) {
            return false;
        }
        if (empty(get_config('theme_sisface', 'vlibrasenabled'))) {
            return false;
        }
        // Administration pages outside /admin/ say so in their page type.
        if (str_starts_with((string) $page->pagetype, 'admin-')) {
            return false;
        }
        $installed = \core_component::get_component_directory('local_vlibras') !== null
            && get_config('local_vlibras', 'version') !== false;
        if (self::plugin_is_active($installed, get_config('local_vlibras', 'enabled'))) {
            return false;
        }
        try {
            $path = $page->has_set_url() ? $page->url->out_as_local_url(false) : '';
        } catch (\coding_exception $exception) {
            // An unusual address outside the site must not break the page.
            return false;
        }
        // An error page declares the address of the site home, whatever was asked for: the script being run counts too.
        $layout = (string) $page->pagelayout;
        return self::allows($layout, $path) && (empty($SCRIPT) || self::allows($layout, $SCRIPT));
    }

    /**
     * The choices of the administrator, with unknown values replaced by the defaults.
     *
     * @param \stdClass $settings Settings of theme_sisface.
     * @return array Keys position and avatar.
     */
    public static function context(\stdClass $settings): array {
        $pick = static fn(mixed $value, array $allowed): string => in_array($value, $allowed, true) ? $value : $allowed[0];
        return [
            'position' => $pick($settings->vlibrasposition ?? '', self::POSITIONS),
            'avatar' => $pick($settings->vlibrasavatar ?? '', self::AVATARS),
        ];
    }
}
