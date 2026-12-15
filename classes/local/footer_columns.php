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
 * Parses the link lists of the footer settings.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class footer_columns {
    /**
     * Turns the text of a links setting into a list of links.
     *
     * One link per line, as "text|address"; the address is what follows the last pipe. Lines without a text,
     * without the separator or with an address that is not allowed are dropped. Allowed addresses are http, https,
     * mailto, tel and site paths starting with a single slash. An address typed with &amp; is decoded. Text is
     * returned as typed; escape it when displaying.
     *
     * @param string $raw Setting value.
     * @return array[] List of ['text' => string, 'url' => string].
     */
    public static function parse(string $raw): array {
        $links = [];
        foreach (preg_split('/\R/u', $raw) ?: [] as $line) {
            $cut = strrpos($line, '|');
            if ($cut === false) {
                continue;
            }
            $text = trim(substr($line, 0, $cut));
            // An address typed as in HTML (&amp;) is stored decoded; the template escapes it when printing.
            $url = html_entity_decode(trim(substr($line, $cut + 1)), ENT_QUOTES | ENT_HTML5);
            if ($text === '' || !self::is_allowed_url($url)) {
                continue;
            }
            $links[] = ['text' => $text, 'url' => $url];
        }
        return $links;
    }

    /**
     * Whether an address may be linked from the footer.
     *
     * @param string $url Address, already trimmed.
     * @return bool
     */
    public static function is_allowed_url(string $url): bool {
        if (preg_match('/[\s<>"\'\\\\\x00-\x1f\x7f]/', $url)) {
            return false;
        }
        if (preg_match('~^https?://~i', $url)) {
            return clean_param($url, PARAM_URL) !== '';
        }
        if (preg_match('/^mailto:[^\s,;?]+@[^\s,;?]+(\?[^\s]*)?$/i', $url)) {
            return true;
        }
        if (preg_match('/^tel:\+?[0-9().#*;,-]+$/i', $url)) {
            return true;
        }
        return (bool) preg_match('~^/(?!/)~', $url);
    }

    /**
     * Whether an address is http or https, the only kind accepted for social links.
     *
     * @param string $url Address.
     * @return bool
     */
    public static function is_web_url(string $url): bool {
        $url = trim($url);
        return preg_match('~^https?://~i', $url) && self::is_allowed_url($url);
    }
}
