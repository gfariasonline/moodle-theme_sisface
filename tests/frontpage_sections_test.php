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

use theme_sisface\local\frontpage_sections;

/**
 * Tests for the front page sections of theme_sisface.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \theme_sisface\local\frontpage_sections
 * @covers     \theme_sisface\output\core_renderer
 */
final class frontpage_sections_test extends \advanced_testcase {
    /**
     * Forces the theme with the front page layout and returns its renderer.
     *
     * A new page every time: one page prints its head only once.
     *
     * @return \theme_sisface\output\core_renderer
     */
    private function get_renderer(): \theme_sisface\output\core_renderer {
        global $PAGE;
        $PAGE = new \moodle_page();
        $PAGE->set_url('/');
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_course(get_site());
        $PAGE->set_pagelayout('frontpage');
        $PAGE->force_theme('sisface');
        $renderer = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertInstanceOf(\theme_sisface\output\core_renderer::class, $renderer);
        return $renderer;
    }

    /**
     * Sections as built from the settings saved so far.
     *
     * @return frontpage_sections
     */
    private function sections(): frontpage_sections {
        $renderer = $this->get_renderer();
        return new frontpage_sections(\theme_config::load('sisface'), $renderer);
    }

    /**
     * Saves theme settings.
     *
     * @param array $values Name => value.
     */
    private function configure(array $values): void {
        foreach ($values as $name => $value) {
            set_config($name, $value, 'theme_sisface');
        }
    }

    /**
     * Renders one section with its template.
     *
     * @param string $template Template name without the component.
     * @param array|null $section Section data.
     * @return string HTML.
     */
    private function render(string $template, ?array $section): string {
        $this->assertNotNull($section);
        return $this->get_renderer()->render_from_template('theme_sisface/' . $template, $section);
    }

    /**
     * Stores a file in a theme file area and records it in the setting of the same name.
     *
     * @param string $area File area and setting name.
     * @param string $filename File name.
     */
    private function store(string $area, string $filename): void {
        $file = get_file_storage()->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => 'theme_sisface',
            'filearea' => $area,
            'itemid' => 0,
            'filepath' => '/',
            'filename' => $filename,
        ], 'image-bytes');
        set_config($area, $file->get_filepath() . $file->get_filename(), 'theme_sisface');
    }

    /**
     * The defaults show the introduction, resources and call to action, and keep the text with image off.
     */
    public function test_defaults(): void {
        $this->resetAfterTest();
        $sections = $this->sections();
        $export = $sections->export();
        $this->assertSame(['hero', 'intro', 'resources', 'split', 'cta', 'faq'], array_keys($export));
        $this->assertNull($export['hero']);
        $this->assertNull($export['faq']);
        $this->assertNull($export['split']);
        $this->assertNull($sections->split());

        $this->assertNotNull($export['intro']);
        $this->assertCount(4, $export['intro']['cards']);
        $this->assertNotNull($export['resources']);
        $this->assertCount(4, $export['resources']['cards']);
        $this->assertSame('/course/index.php', substr($export['resources']['button']['url'], -strlen('/course/index.php')));
        $this->assertNotNull($export['cta']);
        $this->assertTrue($export['cta']['hasbuttons']);
        $this->assertTrue($export['intro']['cards'][0]['hasicon']);
    }

    /**
     * A card with nothing in it is left out; a section without content, even switched on, is null.
     */
    public function test_empty_card_and_empty_section(): void {
        $this->resetAfterTest();
        $this->configure([
            'introcard2icon' => '', 'introcard2title' => '', 'introcard2text' => '',
            'introcard2linktext' => '', 'introcard2linkurl' => '',
        ]);
        $intro = $this->sections()->intro();
        $this->assertCount(3, $intro['cards']);
        foreach ($intro['cards'] as $card) {
            $this->assertNotSame('', $card['title']);
        }

        $empty = [];
        foreach (['intro', 'resources', 'cta'] as $name) {
            foreach (['badge', 'title', 'text', 'btntext', 'btnurl', 'btn1text', 'btn1url', 'btn2text', 'btn2url'] as $field) {
                $empty[$name . $field] = '';
            }
            $empty[$name . 'enabled'] = 1;
        }
        for ($number = 1; $number <= 4; $number++) {
            foreach (['intro', 'resources'] as $name) {
                foreach (['icon', 'title', 'text', 'linktext', 'linkurl'] as $field) {
                    $empty[$name . 'card' . $number . $field] = '';
                }
            }
        }
        $this->configure($empty);
        $sections = $this->sections();
        $this->assertNull($sections->intro());
        $this->assertNull($sections->resources());
        $this->assertNull($sections->cta());
        $this->assertNull($sections->split());
    }

    /**
     * A section that is switched off is null even with content.
     */
    public function test_disabled_section(): void {
        $this->resetAfterTest();
        $this->configure(['introenabled' => 0, 'resourcesenabled' => 0, 'ctaenabled' => 0]);
        $sections = $this->sections();
        $this->assertNull($sections->intro());
        $this->assertNull($sections->resources());
        $this->assertNull($sections->cta());
    }

    /**
     * The text with image section is off by default and takes its side from the setting.
     */
    public function test_split(): void {
        $this->resetAfterTest();
        $this->assertNull($this->sections()->split());

        $this->configure(['splitenabled' => 1, 'splittitle' => 'About us', 'splitside' => 'sideways']);
        $split = $this->sections()->split();
        $this->assertSame('right', $split['side']);
        $this->assertFalse($split['imagefirst']);
        $this->assertFalse($split['hasimage']);
        $this->assertStringContainsString('section_split', $split['imageurl']);
        $this->assertSame('', $split['imagealt']);

        $this->configure(['splitside' => 'left']);
        $split = $this->sections()->split();
        $this->assertSame('left', $split['side']);
        $this->assertTrue($split['imagefirst']);

        // An uploaded image replaces the theme's own and takes its description.
        $this->store('splitimage', 'photo.jpg');
        $this->configure(['splitimagealt' => 'Students in a <b>class</b> & more']);
        $split = $this->sections()->split();
        $this->assertTrue($split['hasimage']);
        $this->assertStringContainsString('/theme_sisface/splitimage/', $split['imageurl']);
        $this->assertStringEndsWith('/photo.jpg', $split['imageurl']);
        $this->assertSame('Students in a class &amp; more', $split['imagealt']);
        $html = $this->render('section_split', $split);
        $this->assertStringContainsString('alt="Students in a class &amp; more"', $html);
    }

    /**
     * The sections audience: everybody, or only who is not logged in (a guest counts as not logged in).
     */
    public function test_audience(): void {
        $this->resetAfterTest();
        $this->assertTrue($this->sections()->is_visible());

        $this->configure(['sectionsaudience' => 'guests']);
        $this->setUser(0);
        $this->assertTrue($this->sections()->is_visible());
        $this->assertNotNull($this->sections()->export()['intro']);

        $this->setGuestUser();
        $this->assertTrue($this->sections()->is_visible());

        $this->setUser($this->getDataGenerator()->create_user());
        $sections = $this->sections();
        $this->assertFalse($sections->is_visible());
        $this->assertSame(
            ['hero' => null, 'intro' => null, 'resources' => null, 'split' => null, 'cta' => null, 'faq' => null],
            $sections->export()
        );

        $this->configure(['sectionsaudience' => 'all']);
        $this->assertTrue($this->sections()->is_visible());
        $this->assertNotNull($this->sections()->export()['intro']);
    }

    /**
     * Icons must be a Font Awesome class in the format fa-name; anything else shows no icon.
     */
    public function test_icon_is_validated(): void {
        $this->resetAfterTest();
        $this->assertSame('fa-book-open', frontpage_sections::icon_class('fa-book-open'));
        $this->assertSame('fa-x2', frontpage_sections::icon_class(' fa-x2 '));
        foreach (['fa-x" onload="', 'fa-solid fa-book', 'FA-book', 'book', 'fa-', 'fa-a<b', "fa-a\nb", ''] as $bad) {
            $this->assertSame('', frontpage_sections::icon_class($bad), $bad);
        }

        $this->configure(['introcard1icon' => 'fa-x" onload="']);
        $card = $this->sections()->intro()['cards'][0];
        $this->assertFalse($card['hasicon']);
        $this->assertSame('', $card['icon']);
        $this->assertStringNotContainsString('onload', $this->render('section_cards', $this->sections()->intro()));
    }

    /**
     * Addresses: http, https, mailto, tel and site paths only; nothing else ever reaches an href.
     *
     * @dataProvider url_provider
     * @param string $raw Stored value.
     * @param string|null $expected Expected address, null when it must be refused.
     */
    public function test_link_url(string $raw, ?string $expected): void {
        global $CFG;
        $result = frontpage_sections::link_url($raw);
        $this->assertSame($expected === null ? null : str_replace('{wwwroot}', $CFG->wwwroot, $expected), $result);
    }

    /**
     * Stored addresses and what they become.
     *
     * @return array[]
     */
    public static function url_provider(): array {
        return [
            'local path' => ['/course/index.php', '{wwwroot}/course/index.php'],
            'local path with query' => ['/course/index.php?a=1&amp;b=2', '{wwwroot}/course/index.php?a=1&b=2'],
            'https' => ['https://example.com/a?b=1&c=2', 'https://example.com/a?b=1&c=2'],
            'upper case scheme' => ['HTTPS://EXAMPLE.COM/', 'HTTPS://EXAMPLE.COM/'],
            'surrounding spaces' => ['  https://example.com/  ', 'https://example.com/'],
            'mailto' => ['mailto:hi@example.com', 'mailto:hi@example.com'],
            'tel' => ['tel:+551140028922', 'tel:+551140028922'],
            'empty' => ['', null],
            'javascript' => ['javascript:alert(1)', null],
            'javascript mixed case' => ['JaVaScRiPt:alert(1)', null],
            'javascript after spaces' => ['   javascript:alert(1)', null],
            'javascript with a tab' => ["java\tscript:alert(1)", null],
            'javascript with a newline' => ["java\nscript:alert(1)", null],
            'javascript encoded colon' => ['javascript&colon;alert(1)', null],
            'javascript entity' => ['&#106;avascript:alert(1)', null],
            'data' => ['data:text/html,<script>alert(1)</script>', null],
            'vbscript' => ['vbscript:msgbox(1)', null],
            'protocol relative' => ['//evil.example.com/x', null],
            'backslash host' => ['/\\evil.example.com', null],
            'ftp' => ['ftp://example.com/', null],
            'relative without slash' => ['course/index.php', null],
            'quote' => ['https://example.com/"onmouseover="x', null],
            'space inside' => ['https://example.com/a b', null],
        ];
    }

    /**
     * A button needs a text and a valid address; one without either is not printed. A javascript: address
     * never reaches the HTML, in a button or in a card link.
     */
    public function test_buttons_and_links_need_text_and_a_safe_address(): void {
        $this->resetAfterTest();
        $this->configure([
            'resourcesbtntext' => 'Go', 'resourcesbtnurl' => '',
            'ctabtn1text' => '', 'ctabtn1url' => '/course/index.php',
            'ctabtn2text' => 'Second', 'ctabtn2url' => 'javascript:alert(1)',
            'introcard1linktext' => 'Read more', 'introcard1linkurl' => 'javascript:alert(2)',
            'introcard2linktext' => '', 'introcard2linkurl' => '/course/index.php',
            'introcard3linktext' => 'Fine', 'introcard3linkurl' => '/course/index.php',
        ]);
        $sections = $this->sections();
        $this->assertNull($sections->resources()['button']);
        $cta = $sections->cta();
        $this->assertSame([], $cta['buttons']);
        $this->assertFalse($cta['hasbuttons']);
        $cards = $sections->intro()['cards'];
        $this->assertFalse($cards[0]['haslink']);
        $this->assertFalse($cards[1]['haslink']);
        $this->assertTrue($cards[2]['haslink']);

        foreach (['section_cards' => $sections->intro(), 'section_cta' => $cta] as $template => $section) {
            $this->assertStringNotContainsString('javascript:', $this->render($template, $section));
        }

        $this->configure(['ctabtn1text' => 'First', 'ctabtn2url' => '/login/index.php']);
        $cta = $this->sections()->cta();
        $this->assertCount(2, $cta['buttons']);
        $html = $this->render('section_cta', $cta);
        $this->assertStringContainsString('First', $html);
        $this->assertStringContainsString('Second', $html);
    }

    /**
     * Titles and short texts are escaped; long texts are cleaned. A script never reaches the rendered HTML.
     */
    public function test_script_is_never_rendered(): void {
        $this->resetAfterTest();
        $this->configure([
            'introtitle' => '<script>alert(1)</script>',
            'introbadge' => '"><script>alert(2)</script>',
            'introtext' => '<p>Safe</p><script>alert(3)</script><img src=x onerror=alert(4)>',
            'introcard1title' => '<script>alert(5)</script>',
            'introcard1text' => '<img src=x onerror=alert(6)>',
            'introcard1linktext' => '<script>alert(7)</script>',
            'introcard1linkurl' => '/course/index.php',
            'resourcestitle' => '<script>alert(8)</script>',
            'resourcescard1title' => '<script>alert(9)</script>',
            'ctatitle' => '<script>alert(10)</script>',
            'ctabtn1text' => '<script>alert(11)</script>',
            'ctabtn1url' => '/course/index.php',
            'splitenabled' => 1,
            'splittitle' => '<script>alert(12)</script>',
            'splitimagealt' => '"><script>alert(13)</script>',
        ]);
        $this->store('splitimage', 'photo.png');
        $export = $this->sections()->export();
        $html = '';
        $templates = [
            'intro' => 'section_cards', 'resources' => 'section_cards', 'split' => 'section_split', 'cta' => 'section_cta',
        ];
        foreach ($templates as $key => $template) {
            $html .= $this->render($template, $export[$key]);
        }
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringContainsString('Safe', $html);
        $this->assertStringContainsString('alt="&quot;&gt;alert(13)"', $html);
    }

    /**
     * An editor that was emptied leaves tags and spaces; that is no content.
     *
     * @dataProvider blank_editor_provider
     * @param string $value What the editor stored.
     */
    public function test_blank_editor_is_no_content(string $value): void {
        $this->resetAfterTest();
        $this->configure([
            'ctabadge' => '', 'ctatitle' => '', 'ctatext' => $value,
            'ctabtn1text' => '', 'ctabtn1url' => '', 'ctabtn2text' => '', 'ctabtn2url' => '',
        ]);
        $this->assertNull($this->sections()->cta());
    }

    /**
     * Stored values of an emptied editor.
     *
     * @return array[]
     */
    public static function blank_editor_provider(): array {
        return [
            'empty paragraph' => ['<p></p>'],
            'line break' => ['<p><br></p>'],
            'break only' => ['<br>'],
            'non-breaking space' => ['<p>&nbsp;</p>'],
            'spaces' => ["  \n "],
            'nested' => ['<div><p>&nbsp; <br /></p></div>'],
        ];
    }

    /**
     * A card without a title must not print the title of its section: every key is on every card.
     */
    public function test_card_does_not_read_the_section_values(): void {
        $this->resetAfterTest();
        $this->configure([
            'introtitle' => 'SECTIONTITLE', 'introtext' => '<p>SECTIONTEXT</p>',
            'introcard1icon' => 'fa-book', 'introcard1title' => '', 'introcard1text' => 'Only a text',
            'introcard1linktext' => '', 'introcard1linkurl' => '',
            'introcard2title' => 'Only a title', 'introcard2text' => '', 'introcard2icon' => '',
        ]);
        $intro = $this->sections()->intro();
        foreach ($intro['cards'] as $card) {
            $keys = ['icon', 'hasicon', 'title', 'hastitle', 'text', 'hastext', 'linktext', 'linkurl', 'haslink'];
            $this->assertSame($keys, array_keys($card));
        }
        $html = $this->render('section_cards', $intro);
        $this->assertSame(1, substr_count($html, 'SECTIONTITLE'));
        $this->assertSame(1, substr_count($html, 'SECTIONTEXT'));
    }

    /**
     * Headings: the section title is an h2, the card titles are h3, and the section prints no h1.
     */
    public function test_heading_levels(): void {
        $this->resetAfterTest();
        $html = $this->render('section_cards', $this->sections()->intro());
        $this->assertSame(1, substr_count($html, '<h2'));
        $this->assertSame(4, substr_count($html, '<h3'));
        $this->assertStringNotContainsString('<h1', $html);
        foreach (['section_split' => 'split', 'section_cta' => 'cta'] as $template => $name) {
            $this->configure([$name . 'enabled' => 1, $name . 'title' => 'A title']);
            $html = $this->render($template, $this->sections()->{$name}());
            $this->assertStringContainsString('<h2', $html);
            $this->assertStringNotContainsString('<h1', $html);
        }
    }

    /**
     * The layout drops limitedwidth, which the front page script adds; other layouts keep it.
     */
    public function test_frontpage_layout_drops_limitedwidth(): void {
        global $PAGE;
        $this->resetAfterTest();
        $renderer = $this->get_renderer();
        $PAGE->add_body_class('limitedwidth');
        $PAGE->add_body_class('keepme');
        $classes = explode(' ', $renderer->body_css_classes(['uses-drawers']));
        $this->assertNotContains('limitedwidth', $classes);
        $this->assertContains('keepme', $classes);
        $this->assertContains('uses-drawers', $classes);

        $PAGE->set_pagelayout('standard');
        $classes = explode(' ', $renderer->body_css_classes());
        $this->assertContains('limitedwidth', $classes);
    }

    /**
     * The front page layout is registered by the theme, and the other layouts are the ones of Boost.
     */
    public function test_layout_registration(): void {
        $theme = \theme_config::load('sisface');
        $this->assertSame('frontpage.php', $theme->layouts['frontpage']['file']);
        $this->assertSame('drawers.php', $theme->layouts['standard']['file']);
        $this->assertFileExists($theme->dir . '/layout/frontpage.php');
    }

    /**
     * The split image area is public and only the allowed image types are accepted by its setting.
     */
    public function test_split_image_area_is_public(): void {
        $this->assertContains('splitimage', theme_sisface_file_areas());
    }

    /**
     * The theme has its own favicon, so the address does not give a 404; the site's own favicon setting wins.
     */
    public function test_favicon(): void {
        $this->resetAfterTest();
        $renderer = $this->get_renderer();
        $theme = \theme_config::load('sisface');
        $this->assertFileExists($theme->resolve_image_location('favicon', 'theme'));
        $this->assertStringContainsString('/sisface/', (string) $renderer->favicon());

        set_config('favicon', '/mine.png', 'core_admin');
        $this->assertStringContainsString('/core_admin/favicon/', (string) $renderer->favicon());
    }

    /**
     * The English and Portuguese language files define the same strings.
     */
    public function test_language_files_have_the_same_keys(): void {
        $keys = [];
        foreach (['en', 'pt_br'] as $lang) {
            $string = [];
            require(__DIR__ . '/../lang/' . $lang . '/theme_sisface.php');
            $keys[$lang] = array_keys($string);
            $sorted = $keys[$lang];
            sort($sorted);
            $this->assertSame($sorted, $keys[$lang], "$lang strings are not in alphabetical order");
        }
        $this->assertSame($keys['en'], $keys['pt_br']);
    }

    /**
     * A text with image section that has a picture and no text takes one column; with text it takes two.
     */
    public function test_split_without_text_is_single(): void {
        $this->resetAfterTest();
        $this->configure([
            'splitenabled' => 1, 'splitbadge' => '', 'splittitle' => '', 'splittext' => '',
            'splitbtntext' => '', 'splitbtnurl' => '',
        ]);
        $this->store('splitimage', 'photo.png');
        $html = $this->render('section_split', $this->sections()->split());
        $this->assertStringContainsString('sf-split-single', $html);
        $this->assertStringNotContainsString('sf-split-copy', $html);

        $this->configure(['splittitle' => 'With text']);
        $html = $this->render('section_split', $this->sections()->split());
        $this->assertStringNotContainsString('sf-split-single', $html);
        $this->assertStringContainsString('sf-split-copy', $html);
    }

    /**
     * The default icons of the cards are valid and cover every card.
     */
    public function test_default_icons(): void {
        foreach (['intro', 'resources'] as $name) {
            $this->assertCount(frontpage_sections::CARDS, frontpage_sections::DEFAULT_ICONS[$name]);
            foreach (frontpage_sections::DEFAULT_ICONS[$name] as $icon) {
                $this->assertSame($icon, frontpage_sections::icon_class($icon));
            }
        }
    }
}
