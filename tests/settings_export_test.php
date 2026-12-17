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

use theme_sisface\local\settings_export;
use theme_sisface\local\settings_registry;

/**
 * Tests for the settings file of theme_sisface.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \theme_sisface\local\settings_export
 * @covers     \theme_sisface\local\settings_registry
 */
final class settings_export_test extends \advanced_testcase {
    /**
     * An administrator, who may export.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * The file has the documented layout and the settings are in alphabetical order.
     */
    public function test_document_layout_and_order(): void {
        global $CFG;

        $json = settings_export::json();
        $document = json_decode($json, true, 5, JSON_THROW_ON_ERROR);

        $this->assertSame(
            ['component', 'format', 'release', 'version', 'moodle', 'exported', 'settings'],
            array_keys($document)
        );
        $this->assertSame('theme_sisface', $document['component']);
        $this->assertSame(1, $document['format']);
        $this->assertSame((string) $CFG->release, $document['moodle']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $document['exported']);
        $this->assertNotEmpty($document['release']);
        $this->assertGreaterThan(2026000000, $document['version']);

        $names = array_map('strval', array_keys($document['settings']));
        $sorted = $names;
        sort($sorted, SORT_STRING);
        $this->assertSame($sorted, $names);
        foreach ($document['settings'] as $value) {
            $this->assertIsString($value);
        }
        // Pretty printed, with readable accents and slashes.
        $this->assertStringContainsString("\n    \"component\": \"theme_sisface\"", $json);
        $this->assertStringNotContainsString('\\u', $json);
        $this->assertStringNotContainsString('\\/', $json);
    }

    /**
     * Uploaded files are not exported, and nothing that looks like a secret is.
     */
    public function test_files_and_secrets_are_left_out(): void {
        $document = settings_export::document();
        $exported = array_map('strval', array_keys($document['settings']));

        $files = 0;
        foreach (settings_registry::load() as $name => $setting) {
            if ($setting instanceof \admin_setting_configstoredfile) {
                $files++;
                $this->assertNotContains($name, $exported, $name);
            }
        }
        $this->assertGreaterThan(5, $files, 'The theme has several settings that hold files.');
        foreach (['navbarlogo', 'navbarlogodark', 'favicon', 'loginlogo', 'slide1image', 'slide1bgimage', 'splitimage'] as $name) {
            $this->assertNotContains($name, $exported, $name);
        }
        foreach ($exported as $name) {
            $this->assertDoesNotMatchRegularExpression('/pass|secret|token|apikey|api_key|private/i', $name);
        }
        $this->assertContains('slidercount', $exported);
        $this->assertContains('maincolor', $exported);
    }

    /**
     * Every setting that is not a file, a password or a heading is exported, so no tab is forgotten.
     */
    public function test_every_transferable_setting_is_exported(): void {
        $document = settings_export::document();
        $expected = array_keys(settings_registry::transferable());
        $this->assertEqualsCanonicalizing($expected, array_map('strval', array_keys($document['settings'])));
        $this->assertGreaterThan(100, count($expected));
    }

    /**
     * A setting that is saved is exported as saved, and one never saved shows its default.
     */
    public function test_values_are_the_stored_or_default_ones(): void {
        set_config('maincolor', '#123456', 'theme_sisface');
        set_config('slidercount', '3', 'theme_sisface');
        unset_config('sliderinterval', 'theme_sisface');
        set_config('a11ytools', 'contrast,font', 'theme_sisface');

        $settings = settings_export::document()['settings'];
        $this->assertSame('#123456', $settings['maincolor']);
        $this->assertSame('3', $settings['slidercount']);
        $this->assertSame('8', $settings['sliderinterval']);
        $this->assertSame('contrast,font', $settings['a11ytools']);
    }

    /**
     * The name of the downloaded file carries the date.
     */
    public function test_filename(): void {
        $this->assertSame('theme_sisface_settings_20261217.json', settings_export::filename(gmmktime(23, 59, 0, 12, 17, 2026)));
    }

    /**
     * Somebody without the capability to configure the site gets nothing.
     */
    public function test_export_requires_the_capability(): void {
        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\required_capability_exception::class);
        settings_export::json();
    }
}
