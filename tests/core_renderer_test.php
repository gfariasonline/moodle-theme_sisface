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

    /**
     * Stores an image in a file area of the theme and saves it in the setting of that name.
     *
     * @param string $area File area and setting.
     * @param string $name File name.
     * @param int $width Width in pixels.
     * @param int $height Height in pixels.
     */
    private function upload_logo(string $area, string $name, int $width = 100, int $height = 40): void {
        $image = imagecreatetruecolor($width, $height);
        ob_start();
        imagepng($image);
        $content = ob_get_clean();
        $file = get_file_storage()->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => 'theme_sisface',
            'filearea' => $area,
            'itemid' => 0,
            'filepath' => '/',
            'filename' => $name,
        ], $content);
        set_config($area, $file->get_filepath() . $file->get_filename(), 'theme_sisface');
    }

    /**
     * Returns the renderer of a new page, so that the settings saved since the last one are read.
     *
     * @return \theme_sisface\output\core_renderer
     */
    private function fresh_renderer(): \theme_sisface\output\core_renderer {
        global $PAGE;
        $PAGE = new \moodle_page();
        return $this->get_renderer();
    }

    /**
     * The logo for dark backgrounds is served from the public areas of the theme.
     */
    public function test_dark_logo_area_is_public(): void {
        $this->assertContains('navbarlogodark', theme_sisface_file_areas());
    }

    /**
     * On the blue top bar the logo for dark backgrounds is used, when there is one; else the ordinary logo.
     */
    public function test_navbar_logo_for_dark_background(): void {
        $this->resetAfterTest();
        $this->upload_logo('navbarlogo', 'normal.png');
        $this->assertStringEndsWith('/normal.png', (string) $this->fresh_renderer()->get_compact_logo_url());

        $this->upload_logo('navbarlogodark', 'white.png');
        $url = (string) $this->fresh_renderer()->get_compact_logo_url();
        $this->assertStringContainsString('/theme_sisface/navbarlogodark/', $url);
        $this->assertStringEndsWith('/white.png', $url);

        // A light bar asks for dark text: the ordinary logo.
        set_config('navbarcolor', '#ffffff', 'theme_sisface');
        $this->assertStringEndsWith('/normal.png', (string) $this->fresh_renderer()->get_compact_logo_url());
    }

    /**
     * Only a logo for dark backgrounds, with a dark bar: it is the one shown; on a light bar the theme has none.
     */
    public function test_dark_logo_alone(): void {
        $this->resetAfterTest();
        $this->upload_logo('navbarlogodark', 'white.png');
        $this->assertStringEndsWith('/white.png', (string) $this->fresh_renderer()->get_compact_logo_url());
        set_config('navbarcolor', '#ffffff', 'theme_sisface');
        $this->assertStringEndsWith('/logo', (string) $this->fresh_renderer()->get_compact_logo_url());
    }

    /**
     * The phone drawer is light, so the white logo made for the blue top bar is not used in it.
     */
    public function test_drawer_logo_is_seen_on_the_drawer(): void {
        global $PAGE;
        $this->resetAfterTest();
        $renderer = $this->get_renderer();
        $this->assertStringEndsWith('/logo_white', (string) $renderer->get_compact_logo_url());
        $this->assertStringEndsWith('/logo', (string) $renderer->sf_drawer_logo_url());

        set_config('navposition', 'top', 'theme_sisface');
        // The theme of a page is read once.
        $PAGE = new \moodle_page();
        $this->assertStringEndsWith('/logo', (string) $this->get_renderer()->sf_drawer_logo_url());
    }

    /**
     * The course image is shown to whoever reads the course. While editing, and without an image, the band is flat.
     */
    public function test_course_band_image(): void {
        global $PAGE, $USER;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $band = function (bool $editing) use ($course): string {
            global $PAGE, $USER;
            $PAGE = new \moodle_page();
            $PAGE->set_course($course);
            $PAGE->set_pagelayout('course');
            $PAGE->set_pagetype('course-view-topics');
            $USER->editing = (int) $editing;
            return $this->get_renderer()->full_header();
        };

        $html = $band(false);
        $this->assertStringContainsString('sf-courseband', $html);
        $this->assertStringNotContainsString('sf-courseband-photo', $html);

        get_file_storage()->create_file_from_string([
            'contextid' => \context_course::instance($course->id)->id,
            'component' => 'course',
            'filearea' => 'overviewfiles',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'cover.png',
        ], base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        \cache_helper::purge_by_definition('core', 'course_image');

        $html = $band(false);
        $this->assertStringContainsString('sf-courseband-photo', $html);
        $this->assertStringContainsString('class="sf-courseband-image"', $html);

        $html = $band(true);
        $this->assertStringContainsString('sf-courseband-editing', $html);
        $this->assertStringNotContainsString('sf-courseband-photo', $html);
        $this->assertStringNotContainsString('class="sf-courseband-image"', $html);
    }

    /**
     * The menu of the drawer of small screens is that of the side menu, and nothing while the menu is on top.
     */
    public function test_drawer_menu(): void {
        global $PAGE;
        $this->resetAfterTest();
        set_config('enablemycourses', 1);
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Course one']);
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        $drawer = function (): string {
            global $PAGE;
            $PAGE = new \moodle_page();
            // Core's user menu renders through $OUTPUT, which must be this page's renderer, as in a real page.
            $GLOBALS['OUTPUT'] = $this->get_renderer();
            return $GLOBALS['OUTPUT']->sf_drawer_menu();
        };

        $html = $drawer();
        $this->assertStringContainsString('class="sf-drawer-menu"', $html);
        $this->assertStringContainsString('fa-gauge', $html);
        $this->assertStringContainsString('Course one', $html);
        $this->assertStringContainsString('id="sf-drawer-courses-title"', $html);
        $this->assertStringNotContainsString('sf-rail-toggle', $html);

        set_config('railcourses', 0, 'theme_sisface');
        $this->assertStringNotContainsString('Course one', $drawer());

        set_config('navposition', 'top', 'theme_sisface');
        $this->assertSame('', $drawer());
    }
}
