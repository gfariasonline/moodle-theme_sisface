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
 * Tests for the browser configuration boundary.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_sisface;

use theme_sisface\local\a11y\configuration;

/**
 * Verify the plugin boundary.
 *
 * @covers \theme_sisface\local\a11y\configuration
 */
final class a11y_configuration_test extends \advanced_testcase {
    public function test_sanitises_arbitrary_settings(): void {
        $config = configuration::normalise((object) [
            'tools' => 'fontsize,unknown,links,fontsize', 'colour' => 'url(https://invalid.test)',
            'position' => 'fixed;top:0', 'size' => '9999', 'offsetx' => '-1',
        ]);
        $this->assertSame(['fontsize', 'links'], $config['tools']);
        $this->assertSame('#0848CA', $config['colour']);
        $this->assertSame('center-right', $config['position']);
        $this->assertSame(96, $config['size']);
        $this->assertSame(0, $config['offsetx']);
    }

    public function test_default_colours_are_sienna_blue_and_white(): void {
        $config = configuration::normalise(new \stdClass());
        $this->assertSame('#0848CA', $config['colour']);
        $this->assertSame('#FFFFFF', $config['textcolour']);
    }

    public function test_centre_and_corner_positions_are_accepted_with_centre_left_default(): void {
        $defaults = configuration::normalise(new \stdClass());
        $this->assertSame('center-right', $defaults['position']);
        $this->assertSame('center-right', $defaults['mobileposition']);
        foreach (['center-left', 'center-right', 'bottom-left', 'bottom-right', 'top-left', 'top-right'] as $position) {
            $config = configuration::normalise((object) ['position' => $position, 'mobileposition' => $position]);
            $this->assertSame($position, $config['position']);
            $this->assertSame($position, $config['mobileposition']);
        }
        $invalid = configuration::normalise((object) ['position' => 'center', 'mobileposition' => 'top']);
        $this->assertSame('center-right', $invalid['position']);
        $this->assertSame('center-right', $invalid['mobileposition']);
    }

    public function test_placement_defaults_to_floating_and_rejects_unknown_values(): void {
        $this->assertSame('floating', configuration::normalise(new \stdClass())['placement']);
        $this->assertSame('navbar', configuration::normalise((object) ['placement' => 'navbar'])['placement']);
        $this->assertSame('floating', configuration::normalise((object) ['placement' => 'top'])['placement']);
    }

    public function test_empty_tool_selection_stays_empty(): void {
        $this->assertSame([], configuration::normalise((object) ['tools' => ''])['tools']);
        $this->assertSame(configuration::TOOLS, configuration::normalise(new \stdClass())['tools']);
    }

    public function test_course_ids_reject_invalid_input(): void {
        $this->assertSame([2, 13], configuration::course_ids('2, 13 2'));
        $this->expectException(\invalid_parameter_exception::class);
        configuration::course_ids('2,13oops');
    }

    public function test_extended_tools_are_bundled_and_enabled_by_default(): void {
        foreach (['hideimages', 'imagetooltips'] as $tool) {
            $this->assertContains($tool, configuration::TOOLS);
        }
        $this->assertSame(array_values(array_unique(configuration::TOOLS)), configuration::TOOLS);
        $this->assertSame(configuration::TOOLS, configuration::normalise(new \stdClass())['tools']);
    }

    public function test_release_1_1_tools_are_bundled_and_the_shortcut_defaults_to_enabled(): void {
        foreach (['protanopia', 'deuteranopia', 'tritanopia', 'pausemedia', 'silencemedia'] as $tool) {
            $this->assertContains($tool, configuration::TOOLS);
        }
        $this->assertTrue(configuration::normalise(new \stdClass())['shortcut']);
        $this->assertTrue(configuration::normalise((object) ['shortcut' => '1'])['shortcut']);
        $this->assertFalse(configuration::normalise((object) ['shortcut' => '0'])['shortcut']);
        $this->assertFalse(configuration::normalise((object) ['shortcut' => ''])['shortcut']);
    }

    public function test_colour_modes_are_tools_and_match_the_browser_module(): void {
        $this->assertSame(configuration::COLOURS, array_values(array_intersect(configuration::TOOLS, configuration::COLOURS)));
        $source = file_get_contents(dirname(__DIR__) . '/amd/src/a11y/preferences.js');
        $this->assertSame(1, preg_match('/const COLOURS = \[(.*?)\];/s', $source, $colours));
        preg_match_all("/'(\w+)'/", $colours[1], $names);
        $this->assertSame(configuration::COLOURS, $names[1], 'PHP and JavaScript must resolve colour conflicts alike.');
        $this->assertSame(1, preg_match('/const TOOLS = \[(.*?)\];/s', $source, $tools));
        preg_match_all("/'(\w+)'/", $tools[1], $listed);
        $browsertools = array_merge($listed[1], $names[1]);
        $this->assertEqualsCanonicalizing(configuration::TOOLS, $browsertools);
    }

    public function test_removed_tools_and_labels_are_rejected_from_stored_configuration(): void {
        $removed = ['superfocus', 'pdfreader', 'pagestructure', 'screenreader'];
        $config = configuration::normalise((object) ['tools' => implode(',', array_merge($removed, ['links']))]);
        $this->assertSame(['links'], $config['tools']);
        $this->assertCount(23, configuration::TOOLS);
        foreach ($removed as $tool) {
            $this->assertNotContains($tool, configuration::TOOLS);
            $this->assertNotContains($tool, configuration::LABELS);
        }
        foreach (['profile_blind', 'profile_motor_impaired'] as $profile) {
            $this->assertNotContains($profile, configuration::LABELS);
        }
    }

    public function test_button_foreground_is_adjusted_to_wcag_contrast(): void {
        $cases = [
            ['#FF7A00', '#FFFFFF', '#000000'],
            ['#111111', '#000000', '#FFFFFF'],
            ['#FFFFFF', '#191919', '#191919'],
        ];
        foreach ($cases as [$background, $foreground, $expected]) {
            $config = configuration::normalise((object) ['colour' => $background, 'textcolour' => $foreground]);
            $this->assertSame($background, $config['colour']);
            $this->assertSame($expected, $config['textcolour']);
            $this->assertGreaterThanOrEqual(4.5, configuration::contrast_ratio($config['colour'], $config['textcolour']));
        }
    }

    public function test_theme_settings_have_their_own_defaults_and_fixed_dimensions(): void {
        $config = configuration::from_theme(new \stdClass());
        $this->assertSame('navbar', $config['placement']);
        $this->assertSame('center-right', $config['position']);
        $this->assertSame('center-right', $config['mobileposition']);
        $this->assertSame(\theme_sisface\local\palette::DEFAULTS['maincolor'], $config['colour']);
        $this->assertSame(\theme_sisface\local\palette::text_on($config['colour']), $config['textcolour']);
        $this->assertSame([56, 56, 20, 20, 12, 12], [$config['size'], $config['mobilesize'], $config['offsetx'],
            $config['offsety'], $config['mobileoffsetx'], $config['mobileoffsety']]);
        $this->assertSame(configuration::TOOLS, $config['tools']);
        foreach (['enabled', 'showlogin', 'showadmin', 'persist', 'shortcut'] as $name) {
            $this->assertTrue($config[$name], $name);
        }
    }

    public function test_theme_settings_are_read_from_the_prefixed_keys(): void {
        $config = configuration::from_theme((object) [
            'a11yenabled' => '0', 'a11yshowlogin' => '0', 'a11yshowadmin' => '0', 'a11ypersist' => '0', 'a11yshortcut' => '0',
            'a11yexcludedcourses' => '4, 5', 'a11ytools' => 'bold,links', 'a11yplacement' => 'floating',
            'a11yposition' => 'bottom-right', 'a11ymobileposition' => 'top-left', 'a11ycolour' => '#111111',
            'a11ytextcolour' => '#eeeeee',
            // Sizes are not settings of the theme.
            'size' => '96', 'a11ysize' => '96',
        ]);
        foreach (['enabled', 'showlogin', 'showadmin', 'persist', 'shortcut'] as $name) {
            $this->assertFalse($config[$name], $name);
        }
        $this->assertSame([4, 5], $config['excludedcourses']);
        $this->assertSame(['bold', 'links'], $config['tools']);
        $this->assertSame('floating', $config['placement']);
        $this->assertSame('bottom-right', $config['position']);
        $this->assertSame('top-left', $config['mobileposition']);
        $this->assertSame('#111111', $config['colour']);
        $this->assertSame('#eeeeee', $config['textcolour']);
        $this->assertSame(56, $config['size']);
    }

    public function test_button_colours_follow_the_brand_colour_when_left_empty(): void {
        $config = configuration::from_theme((object) ['maincolor' => '#fc0', 'a11ycolour' => '', 'a11ytextcolour' => '']);
        $this->assertSame('#ffcc00', $config['colour']);
        $this->assertGreaterThanOrEqual(4.5, configuration::contrast_ratio($config['colour'], $config['textcolour']));
        $short = configuration::from_theme((object) ['a11ycolour' => '#123', 'a11ytextcolour' => '#FFF']);
        $this->assertSame('#112233', $short['colour']);
        $this->assertSame('#ffffff', strtolower($short['textcolour']));
    }
}
