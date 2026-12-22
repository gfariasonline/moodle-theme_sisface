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
 * Tests for the content of the language files.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_sisface;

/**
 * The strings carry no brand, except those of the author's card on the admin notifications page.
 *
 * Keys and placeholders of both languages are compared in a11y_lang_test.
 *
 * @coversNothing
 */
final class lang_test extends \advanced_testcase {
    /**
     * No string names a company, apart from the services_ strings of the author's card.
     */
    public function test_strings_carry_no_brand(): void {
        foreach (['en', 'pt_br'] as $code) {
            $string = [];
            include(dirname(__DIR__) . '/lang/' . $code . '/theme_sisface.php');
            $this->assertNotEmpty($string);
            foreach ($string as $key => $text) {
                if (str_starts_with($key, 'services_')) {
                    continue;
                }
                $this->assertDoesNotMatchRegularExpression('/\b(unv|gfarias|ioduc)\b/i', $text, "$code: $key");
            }
        }
    }
}
