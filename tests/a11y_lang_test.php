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

/**
 * Tests for the translations of the accessibility bar.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_sisface;

use theme_sisface\local\a11y\configuration;

/**
 * English and Brazilian Portuguese must cover every string used by the bar.
 *
 * @coversNothing
 */
final class a11y_lang_test extends \advanced_testcase {
    /**
     * Load a language file without leaking its $string variable.
     * @param string $code Language code
     * @return string[] Strings
     */
    private static function strings(string $code): array {
        $string = [];
        include(dirname(__DIR__) . '/lang/' . $code . '/theme_sisface.php');
        return $string;
    }

    /**
     * Same keys and placeholders in both languages.
     */
    public function test_languages_have_identical_keys_and_matching_placeholders(): void {
        $en = self::strings('en');
        $ptbr = self::strings('pt_br');
        $this->assertSame(array_keys($en), array_keys($ptbr));
        foreach ($en as $key => $text) {
            preg_match_all('/\{\$a(?:->\w+)?\}/', $text, $english);
            preg_match_all('/\{\$a(?:->\w+)?\}/', $ptbr[$key], $portuguese);
            $this->assertEqualsCanonicalizing($english[0], $portuguese[0], $key);
        }
    }

    /**
     * Every label and tool name sent to the browser exists.
     */
    public function test_every_widget_string_exists(): void {
        $en = self::strings('en');
        foreach (array_merge(configuration::TOOLS, configuration::LABELS) as $key) {
            $this->assertArrayHasKey('a11y_' . $key, $en);
            $this->assertNotSame('', trim($en['a11y_' . $key]), $key);
        }
    }
}
