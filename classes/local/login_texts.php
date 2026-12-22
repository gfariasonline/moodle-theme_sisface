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
 * Heading and subtitle of the native login form: custom text, or hidden, from the theme settings.
 *
 * The form is printed by core (core/loginform): a heading ("Welcome back") and a line under it ("Log in to the site").
 * The theme does not copy that template: it changes the two elements in the markup core made, and when an element is
 * not found the form is left exactly as core printed it.
 *
 * A hidden heading stays in the page for screen readers (visually hidden), since the page needs one; a hidden subtitle
 * is only decoration and is removed.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class login_texts {
    /** @var string The heading of core's login form. */
    private const HEADING = '~<h1 class="h2">(.*?)</h1>~s';

    /** @var string The line under the heading. */
    private const SUBTITLE = '~<p class="text-muted mb-4">(.*?)</p>~s';

    /**
     * Applies the settings to the login form printed by core.
     *
     * @param string $html Markup of core/loginform.
     * @param \stdClass $settings Settings of the theme: loginheadingshow, loginheading, loginsubtitleshow, loginsubtitle.
     * @param string $sitename Full name of the site, for the {sitename} marker of the subtitle.
     * @return string
     */
    public static function apply(string $html, \stdClass $settings, string $sitename): string {
        $html = self::heading($html, $settings);
        return self::subtitle($html, $settings, $sitename);
    }

    /**
     * Shows a custom heading, or hides it.
     *
     * @param string $html Markup.
     * @param \stdClass $settings Settings of the theme.
     * @return string
     */
    private static function heading(string $html, \stdClass $settings): string {
        $custom = self::format($settings->loginheading ?? '');
        return preg_replace_callback(self::HEADING, function (array $found) use ($settings, $custom): string {
            if (!self::is_on($settings->loginheadingshow ?? null)) {
                return '<h1 class="h2 visually-hidden">' . ($custom !== '' ? $custom : $found[1]) . '</h1>';
            }
            return '<h1 class="h2">' . ($custom !== '' ? $custom : $found[1]) . '</h1>';
        }, $html, 1) ?? $html;
    }

    /**
     * Shows a custom subtitle, or removes it.
     *
     * @param string $html Markup.
     * @param \stdClass $settings Settings of the theme.
     * @param string $sitename Full name of the site.
     * @return string
     */
    private static function subtitle(string $html, \stdClass $settings, string $sitename): string {
        if (!self::is_on($settings->loginsubtitleshow ?? null)) {
            return preg_replace(self::SUBTITLE, '', $html, 1) ?? $html;
        }
        $custom = self::format(str_replace('{sitename}', $sitename, (string) ($settings->loginsubtitle ?? '')));
        if ($custom === '') {
            return $html;
        }
        $paragraph = '<p class="text-muted mb-4">' . $custom . '</p>';
        return preg_replace_callback(self::SUBTITLE, fn(array $found): string => $paragraph, $html, 1) ?? $html;
    }

    /**
     * Tells whether a yes/no setting is on; an unset setting counts as on, so the form keeps its texts by default.
     *
     * @param mixed $value Stored value.
     * @return bool
     */
    private static function is_on(mixed $value): bool {
        return $value === null || $value === '' || (string) $value === '1';
    }

    /**
     * Formats a short text of the settings: filters (multi-language) run, then the result is escaped.
     *
     * @param string $text Text as saved.
     * @return string Escaped text, empty when there is none.
     */
    private static function format(string $text): string {
        $text = trim($text);
        if ($text === '') {
            return '';
        }
        return s(trim(format_string($text, true, ['context' => \context_system::instance(), 'escape' => false])));
    }
}
