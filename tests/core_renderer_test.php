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

/**
 * Tests for the core renderer of theme_sisface.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \theme_sisface\output\core_renderer
 */
final class core_renderer_test extends \advanced_testcase {
    /**
     * Forces the theme and returns its renderer.
     *
     * @return \theme_sisface\output\core_renderer
     */
    private function get_renderer(): \theme_sisface\output\core_renderer {
        global $PAGE;
        $PAGE->set_url('/');
        $PAGE->force_theme('sisface');
        $renderer = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertInstanceOf(\theme_sisface\output\core_renderer::class, $renderer);
        return $renderer;
    }

    /**
     * Without a navbar logo the site logo is used, and without that the placeholder of the theme.
     */
    public function test_no_navbar_logo_falls_back_to_parent(): void {
        global $PAGE;
        $this->resetAfterTest();
        $renderer = $this->get_renderer();
        $boost = new \theme_boost\output\core_renderer($PAGE, RENDERER_TARGET_GENERAL);

        $this->assertFalse($boost->get_compact_logo_url());
        // The placeholder of the theme, white on the blue top bar and dark on a light one.
        $this->assertStringEndsWith('/logo_white', (string) $renderer->get_compact_logo_url());
        $this->assertTrue($renderer->should_display_navbar_logo());

        // The site's compact logo still works when the theme has none, at any requested size.
        set_config('logocompact', '/sitelogo.png', 'core_admin');
        $expected = $boost->get_compact_logo_url(120, 40);
        $this->assertStringContainsString('/core_admin/logocompact/120x40/', (string) $expected);
        $this->assertEquals($expected, $renderer->get_compact_logo_url(120, 40));
        $this->assertTrue($renderer->should_display_navbar_logo());
    }

    /**
     * The uploaded navbar logo is stored in the theme file area, served from it, and shown by the navbar.
     */
    public function test_navbar_logo_is_used(): void {
        $this->resetAfterTest();
        // The site has no compact logo, so only the theme logo can make the navbar display one.
        $this->assertEmpty(get_config('core_admin', 'logocompact'));

        $file = get_file_storage()->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => 'theme_sisface',
            'filearea' => 'navbarlogo',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'logo.png',
        ], 'png-bytes');
        set_config('navbarlogo', $file->get_filepath() . $file->get_filename(), 'theme_sisface');
        $renderer = $this->get_renderer();

        $url = (string) $renderer->get_compact_logo_url();
        $this->assertStringContainsString('/theme_sisface/navbarlogo/', $url);
        $this->assertStringEndsWith('/logo.png', $url);
        $this->assertTrue($renderer->should_display_navbar_logo());

        // The URL resolves back to the stored file: area, item and path as the theme serves them.
        $this->assertTrue(get_file_storage()->file_exists(
            \context_system::instance()->id,
            'theme_sisface',
            'navbarlogo',
            0,
            '/',
            'logo.png'
        ));
    }
}
