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
     * Without a navbar logo the site's compact logo (or none) is used, as in Boost.
     */
    public function test_no_navbar_logo_falls_back_to_parent(): void {
        $this->resetAfterTest();
        $renderer = $this->get_renderer();
        $this->assertSame(
            \theme_boost\output\core_renderer::class,
            get_parent_class(\theme_sisface\output\core_renderer::class)
        );
        $this->assertFalse($renderer->get_compact_logo_url());
        $this->assertFalse($renderer->should_display_navbar_logo());

        // The site's compact logo still works when the theme has none.
        set_config('logocompact', '/sitelogo.png', 'core_admin');
        $url = $renderer->get_compact_logo_url();
        $this->assertStringContainsString('/core_admin/logocompact/', (string) $url);
        $this->assertTrue($renderer->should_display_navbar_logo());
    }

    /**
     * The uploaded navbar logo is served from the theme file area and makes the navbar show it.
     */
    public function test_navbar_logo_is_used(): void {
        $this->resetAfterTest();
        // The site has no compact logo, so only the theme logo can make the navbar display one.
        $this->assertEmpty(get_config('core_admin', 'logocompact'));
        set_config('navbarlogo', '/logo.png', 'theme_sisface');
        $renderer = $this->get_renderer();

        $url = (string) $renderer->get_compact_logo_url();
        $this->assertStringContainsString('/theme_sisface/navbarlogo/', $url);
        $this->assertStringEndsWith('/logo.png', $url);
        $this->assertTrue($renderer->should_display_navbar_logo());
    }
}
