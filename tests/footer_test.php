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
     * The tests start from an empty footer, without the example one of a new installation.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $names = ['footertagline', 'social_facebook', 'social_instagram', 'social_linkedin', 'social_youtube'];
        foreach ([1, 2, 3] as $number) {
            array_push($names, 'footercol' . $number . 'title', 'footercol' . $number . 'links');
        }
        foreach ($names as $name) {
            unset_config($name, 'theme_sisface');
        }
    }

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
     * With nothing configured and the site name line off only the line of the theme's author is left.
     */
    public function test_footer_null_when_empty(): void {
        global $PAGE;
        $this->resetAfterTest();
        set_config('footersitename', 0, 'theme_sisface');
        $renderer = $this->get_renderer();
        $this->assertNull($renderer->sisface_footer());
        $boost = new \theme_boost\output\core_renderer($PAGE, RENDERER_TARGET_GENERAL);
        $html = $renderer->standard_after_main_region_html();
        $parent = $boost->standard_after_main_region_html();
        $this->assertSame($parent, substr($html, 0, strlen($parent)));
        $this->assertStringContainsString('sf-footer-author', $html);
        $this->assertStringNotContainsString('sf-footer-main', $html);
        $this->assertStringNotContainsString('sf-footer-bottom', $html);
    }

    /**
     * Until the setting is saved the footer shows on the default layouts; once saved, only on the selected ones.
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
     * The line of the theme's author closes the footer, also when the footer is off for the layout.
     */
    public function test_author_line(): void {
        $this->resetAfterTest();
        foreach (['standard,course', 'course'] as $layouts) {
            set_config('footerlayouts', $layouts, 'theme_sisface');
            $html = $this->get_renderer()->standard_after_main_region_html();
            $this->assertStringContainsString('class="sf-footer-author"', $html);
            $this->assertStringContainsString('href="https://gfarias.com"', $html);
            $this->assertStringContainsString('alt="GFARIAS"', $html);
            $this->assertStringContainsString(get_string('author_developedby', 'theme_sisface'), $html);
        }
        $this->assertStringNotContainsString(
            'sf-footer-author',
            $this->get_renderer('embedded')->standard_after_main_region_html()
        );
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
        // The line of the theme's author is the only one that opens a new window.
        $this->assertSame(1, substr_count($html, 'target='));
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

    /**
     * An uploaded footer logo renders as an image with the site name as alternative text.
     */
    public function test_footer_logo(): void {
        $this->resetAfterTest();
        $file = get_file_storage()->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => 'theme_sisface',
            'filearea' => 'footerlogo',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'logo.png',
        ], 'png-bytes');
        set_config('footerlogo', $file->get_filepath() . $file->get_filename(), 'theme_sisface');
        $renderer = $this->get_renderer();

        $context = $renderer->sisface_footer();
        $this->assertNotNull($context);
        $this->assertTrue($context['haslogo']);
        $this->assertStringContainsString('/theme_sisface/footerlogo/', $context['logo']);
        $html = $renderer->standard_after_main_region_html();
        $pattern = '~<img class="sf-footer-logo" src="[^"]+/theme_sisface/footerlogo/[^"]+/logo\.png"~';
        $this->assertMatchesRegularExpression($pattern, $html);
    }

    /**
     * A quote or tag in the site short name cannot break out of the alt attribute.
     */
    public function test_logo_alt_is_escaped_once(): void {
        global $SITE;
        $this->resetAfterTest();
        $file = get_file_storage()->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => 'theme_sisface',
            'filearea' => 'footerlogo',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'logo.png',
        ], 'png-bytes');
        set_config('footerlogo', '/logo.png', 'theme_sisface');
        $SITE->shortname = 'A" onx="1 & B';
        $html = $this->get_renderer()->standard_after_main_region_html();
        $this->assertStringContainsString('alt="A&quot; onx=&quot;1 &amp; B"', $html);
        $this->assertStringNotContainsString('" onx="1', $html);
    }

    /**
     * With tag stripping off in format_string, markup in any footer text is still escaped.
     */
    public function test_markup_is_neutralised_without_tag_stripping(): void {
        $this->resetAfterTest();
        set_config('formatstringstriptags', 0);
        $evil = '<script>alert(1)</script><img src=x onerror=alert(2)>';
        foreach (['footertagline', 'footercol1title', 'footercopyright', 'bottombartext'] as $name) {
            set_config($name, $evil, 'theme_sisface');
        }
        set_config('footercol1links', 'Link ' . $evil . '|https://example.com', 'theme_sisface');
        $html = $this->get_renderer()->standard_after_main_region_html();
        $this->assertStringNotContainsString('<script', $html);
        // The only image is the placeholder logo of the theme.
        // The footer logo and the one of the theme's author are the only images.
        $own = '~<img (class="sf-footer-logo"|src="[^"]+gfarias_white)[^>]+>~';
        $this->assertStringNotContainsString('<img', preg_replace($own, '', $html));
        $this->assertStringNotContainsString('onerror', $html);
    }

    /**
     * The text may contain a pipe: the address is what follows the last one.
     */
    public function test_parse_splits_on_last_pipe(): void {
        $expected = [['text' => 'News | Events', 'url' => 'https://example.com/n']];
        $this->assertSame($expected, footer_columns::parse('News | Events|https://example.com/n'));
    }

    /**
     * An address typed with &amp; is stored decoded, so the template escapes it only once.
     */
    public function test_parse_decodes_ampersands(): void {
        $this->resetAfterTest();
        $expected = [['text' => 'Q', 'url' => 'https://example.com/?a=1&b=2']];
        $this->assertSame($expected, footer_columns::parse('Q|https://example.com/?a=1&amp;b=2'));
        set_config('footercol1links', 'Q|https://example.com/?a=1&amp;b=2', 'theme_sisface');
        $html = $this->get_renderer()->standard_after_main_region_html();
        $this->assertStringContainsString('href="https://example.com/?a=1&amp;b=2"', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
    }

    /**
     * Out of the box the bottom strip says the year and the site name, also when the setting was never saved.
     */
    public function test_site_name_line_by_default(): void {
        global $SITE;
        $this->resetAfterTest();
        $this->assertEquals(1, get_config('theme_sisface', 'footersitename'));
        $SITE->fullname = 'Cats & <b>dogs</b>';
        $line = '© ' . userdate(time(), '%Y') . ' Cats &amp; dogs';
        foreach ([true, false] as $saved) {
            if (!$saved) {
                unset_config('footersitename', 'theme_sisface');
            }
            $context = $this->get_renderer()->sisface_footer();
            $this->assertSame($line, $context['bottombartext']);
            $this->assertFalse((bool) $context['hasmain']);
            $this->assertStringContainsString($line, $this->get_renderer('login')->login_strip());
        }
    }

    /**
     * The administrator's bottom text replaces the line, and a copyright text makes it redundant in the footer.
     */
    public function test_site_name_line_never_doubles(): void {
        $this->resetAfterTest();
        set_config('bottombartext', 'Own strip', 'theme_sisface');
        $this->assertSame('Own strip', $this->get_renderer()->sisface_footer()['bottombartext']);

        set_config('bottombartext', '', 'theme_sisface');
        set_config('footercopyright', '2026 Example', 'theme_sisface');
        $context = $this->get_renderer()->sisface_footer();
        $this->assertSame('', $context['bottombartext']);
        $this->assertSame('2026 Example', $context['copyright']);
        // The login page does not print the copyright text, so the line stays there.
        $this->assertStringContainsString('©', $this->get_renderer('login')->login_strip());
    }

    /**
     * A new installation has an example footer: a description, three columns of pages of the site and social links.
     */
    public function test_example_footer_by_default(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $theme = admin_get_root(true, true)->locate('themesettingsisface');
        foreach ($theme->get_tabs() as $tab) {
            if ($tab->name !== 'theme_sisface_footer') {
                continue;
            }
            foreach ($tab->settings as $setting) {
                $default = $setting->get_defaultsetting();
                if ($default !== null && !is_array($default)) {
                    set_config($setting->name, $default, 'theme_sisface');
                }
            }
        }

        $context = $this->get_renderer()->sisface_footer();
        $this->assertNotSame('', $context['tagline']);
        $this->assertCount(3, $context['columns']);
        foreach ($context['columns'] as $column) {
            $this->assertNotSame('', $column['title']);
            // No line of the example is dropped as badly written.
            $this->assertCount(3, $column['links']);
            foreach ($column['links'] as $link) {
                $this->assertStringStartsWith($CFG->wwwroot . '/', $link['url']);
            }
        }
        $this->assertSame(['Facebook', 'Instagram', 'LinkedIn', 'YouTube'], array_column($context['social'], 'name'));
        foreach ($context['social'] as $social) {
            // Reserved for examples: nothing points to a real account.
            $this->assertStringStartsWith('https://example.com/', $social['url']);
        }
        $this->assertStringContainsString('©', $context['bottombartext']);
    }
}
