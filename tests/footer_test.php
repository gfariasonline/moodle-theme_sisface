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

use theme_sisface\local\footer_columns;

/**
 * Tests for the site footer of theme_sisface.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \theme_sisface\local\footer_columns
 * @covers     \theme_sisface\output\core_renderer
 */
final class footer_test extends \advanced_testcase {
    /**
     * Forces the theme and returns its renderer for a page layout.
     *
     * @param string $layout Page layout.
     * @return \theme_sisface\output\core_renderer
     */
    private function get_renderer(string $layout = 'standard'): \theme_sisface\output\core_renderer {
        global $PAGE;
        $PAGE->reset_theme_and_output();
        $PAGE->set_url('/');
        $PAGE->set_pagelayout($layout);
        $PAGE->force_theme('sisface');
        $renderer = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertInstanceOf(\theme_sisface\output\core_renderer::class, $renderer);
        return $renderer;
    }

    /**
     * Lines without a text, a separator or a safe address are dropped.
     */
    public function test_parse_ignores_bad_lines(): void {
        $raw = "Help|https://example.com/help\n\nno separator\nBad|javascript:alert(1)\n|https://example.com"
            . "\nCourses|/course/index.php";
        $this->assertSame([
            ['text' => 'Help', 'url' => 'https://example.com/help'],
            ['text' => 'Courses', 'url' => '/course/index.php'],
        ], footer_columns::parse($raw));
    }

    /**
     * Only http, https, mailto, tel and single-slash paths are accepted, in any letter case, with CRLF lines.
     */
    public function test_parse_schemes(): void {
        $raw = "A|HTTP://example.com\r\nB|mailto:help@example.com\r\nC|tel:+55 11 4002-8922\r\nD|//evil.example\r\n"
            . "E|data:text/html,x\r\nF|ftp://example.com\r\nG|java\tscript:alert(1)\r\n"
            . "H|https://example.com/a\"onmouseover=\"x\r\n I | tel:+551140028922 \r\nJ|/a b";
        $this->assertSame([
            ['text' => 'A', 'url' => 'HTTP://example.com'],
            ['text' => 'B', 'url' => 'mailto:help@example.com'],
            ['text' => 'I', 'url' => 'tel:+551140028922'],
        ], footer_columns::parse($raw));
    }

    /**
     * An empty setting gives no links.
     */
    public function test_parse_empty(): void {
        $this->assertSame([], footer_columns::parse(''));
    }

    /**
     * With nothing configured there is no footer.
     */
    public function test_footer_null_when_empty(): void {
        global $PAGE;
        $this->resetAfterTest();
        $renderer = $this->get_renderer();
        $this->assertNull($renderer->sisface_footer());
        $boost = new \theme_boost\output\core_renderer($PAGE, RENDERER_TARGET_GENERAL);
        $this->assertSame($boost->standard_after_main_region_html(), $renderer->standard_after_main_region_html());
    }

    /**
     * The footer follows the selected layouts; none are selected until the setting is saved.
     */
    public function test_footer_layouts(): void {
        $this->resetAfterTest();
        set_config('footertagline', 'Learn here', 'theme_sisface');

        // Never saved: every layout.
        $this->assertNotNull($this->get_renderer('standard')->sisface_footer());

        set_config('footerlayouts', 'course,mydashboard', 'theme_sisface');
        $this->assertNull($this->get_renderer('standard')->sisface_footer());
        $this->assertNotNull($this->get_renderer('course')->sisface_footer());

        set_config('footerlayouts', '', 'theme_sisface');
        $this->assertNull($this->get_renderer('course')->sisface_footer());
    }

    /**
     * The popup layout never gets the footer, even when it is the only thing configured.
     */
    public function test_footer_null_on_popup(): void {
        $this->resetAfterTest();
        set_config('footertagline', 'Learn here', 'theme_sisface');
        set_config('footerlayouts', 'standard', 'theme_sisface');
        $this->assertNull($this->get_renderer('popup')->sisface_footer());
    }

    /**
     * Markup in a text is escaped, and the footer is appended to the parent's output.
     */
    public function test_footer_escapes_and_appends(): void {
        global $CFG, $PAGE;
        $this->resetAfterTest();
        set_config('footertagline', '<script>alert(1)</script>Welcome 5 < 6 & 7', 'theme_sisface');
        set_config('footercol1title', 'Quick <b>links</b>', 'theme_sisface');
        set_config('footercol1links', "Home|/\nBad|javascript:alert(1)\nDocs|https://example.com/?a=1&b=2", 'theme_sisface');
        set_config('bottombartext', 'Made <i>with</i> care', 'theme_sisface');
        $renderer = $this->get_renderer();
        $boost = new \theme_boost\output\core_renderer($PAGE, RENDERER_TARGET_GENERAL);

        $html = $renderer->standard_after_main_region_html();
        $parent = $boost->standard_after_main_region_html();
        $this->assertSame($parent, substr($html, 0, strlen($parent)));
        $this->assertGreaterThan(strlen($parent), strlen($html));
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringNotContainsString('<i>', $html);
        // Tags are stripped by format_string; what is left is escaped once.
        $this->assertStringContainsString('Welcome 5 &lt; 6 &amp; 7', $html);
        $this->assertStringContainsString('data-region="sf-footer"', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        // A path gets the site address; a query string is escaped once.
        $this->assertStringContainsString('href="' . $CFG->wwwroot . '/"', $html);
        $this->assertStringContainsString('href="https://example.com/?a=1&amp;b=2"', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
    }

    /**
     * Social links keep only http and https addresses and carry an accessible name.
     */
    public function test_social_links(): void {
        $this->resetAfterTest();
        set_config('social_facebook', 'https://facebook.com/example', 'theme_sisface');
        set_config('social_instagram', 'javascript:alert(1)', 'theme_sisface');
        set_config('social_youtube', 'mailto:a@example.com', 'theme_sisface');
        set_config('social_x', 'http://x.com/example', 'theme_sisface');
        $context = $this->get_renderer()->sisface_footer();
        $this->assertNotNull($context);
        $this->assertSame(['Facebook', 'X'], array_column($context['social'], 'name'));
        $this->assertSame(['https://facebook.com/example', 'http://x.com/example'], array_column($context['social'], 'url'));
        $html = $this->get_renderer()->standard_after_main_region_html();
        $this->assertStringContainsString('<span class="visually-hidden">Facebook</span>', $html);
        $this->assertStringNotContainsString('target=', $html);
    }

    /**
     * Only the bottom strip text is enough to render the template, as the login page does.
     */
    public function test_template_with_only_the_strip(): void {
        global $PAGE;
        $this->resetAfterTest();
        $PAGE->set_url('/');
        $html = $this->get_renderer()->render_from_template('theme_sisface/sitefooter', ['bottombartext' => 'Only strip']);
        $this->assertStringContainsString('Only strip', $html);
        $this->assertStringNotContainsString('sf-footer-main', $html);
    }
}
