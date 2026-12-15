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

namespace theme_sisface;

use theme_sisface\local\palette;

/**
 * Tests for the colour palette of theme_sisface.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \theme_sisface\local\palette
 */
final class palette_test extends \advanced_testcase {
    /**
     * Invalid or missing colours fall back to the default.
     */
    public function test_value_rejects_invalid_colours(): void {
        $this->assertSame('#0d6efd', palette::value((object) [], 'brandcolor'));
        $this->assertSame('#0d6efd', palette::value((object) ['brandcolor' => 'red; } body {'], 'brandcolor'));
        $this->assertSame('#0d6efd', palette::value((object) ['brandcolor' => '#12'], 'brandcolor'));
        $this->assertSame('#ffee00', palette::value((object) ['brandcolor' => '#ffee00'], 'brandcolor'));
        $this->assertSame('#fe0', palette::value((object) ['brandcolor' => '#fe0'], 'brandcolor'));
    }

    /**
     * Text colour on a background always keeps AA contrast.
     */
    public function test_text_on_keeps_aa_contrast(): void {
        $this->assertSame('#ffffff', palette::text_on('#0d6efd')); // 4.50:1.
        $this->assertSame('#212529', palette::text_on('#ffee00'));
        $this->assertSame('#212529', palette::text_on('#fe0'));
    }

    /**
     * Links on tinted sections are darkened only when they fail.
     */
    public function test_links_on_sections_are_darkened_when_needed(): void {
        $this->assertSame('#0053db', palette::link_on('#0053db', '#f1f7ff'));
        $darkened = palette::link_on('#0d6efd', '#f1f7ff'); // 4.18:1 fails.
        $this->assertNotSame('#0d6efd', $darkened);
        $this->assertGreaterThanOrEqual(4.5, palette::contrast($darkened, '#f1f7ff'));
    }

    /**
     * A light brand colour reaches the SCSS with dark text on it.
     */
    public function test_light_brand_reaches_scss_with_dark_text(): void {
        $scss = palette::scss((object) ['brandcolor' => '#ffee00']);
        $this->assertStringContainsString('$primary: #ffee00;', $scss);
        $this->assertStringContainsString('$sf-on-brand: #212529;', $scss);
    }

    /**
     * The colour setting rejects anything but hex colours when saved.
     */
    public function test_colour_setting_rejects_non_hex_values(): void {
        $this->resetAfterTest();
        $setting = new local\admin_setting_colour('theme_sisface/brandcolor', 'x', 'x', '#0d6efd');
        $this->assertSame('', $setting->write_setting('#ffee00'));
        $this->assertSame('#ffee00', get_config('theme_sisface', 'brandcolor'));
        $this->assertNotSame('', $setting->write_setting('red'));
        $this->assertNotSame('', $setting->write_setting('rgb(1,2,3)'));
        $this->assertSame('#ffee00', get_config('theme_sisface', 'brandcolor'));
    }

    /**
     * Every listed SCSS partial exists.
     */
    public function test_component_files_exist(): void {
        global $CFG;
        require_once($CFG->dirroot . '/theme/sisface/lib.php');
        foreach (theme_sisface_component_files() as $file) {
            $this->assertFileExists($CFG->dirroot . '/theme/sisface/scss/components/' . $file);
        }
    }
}
