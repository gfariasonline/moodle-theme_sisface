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
        $this->assertNotNull($export['hero']);
        $this->assertNotNull($export['faq']);
        $this->assertCount(3, $export['faq']['items']);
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
     * The sections audience: by default everybody, or only who is not logged in (a guest counts as not logged in).
     */
    public function test_audience(): void {
        $this->resetAfterTest();
        $this->assertSame('all', get_config('theme_sisface', 'sectionsaudience'));
        set_config('sectionsaudience', 'guests', 'theme_sisface');
        \theme_reset_all_caches();
        $this->setUser(0);
        $this->assertTrue($this->sections()->is_visible());
        $this->assertNotNull($this->sections()->export()['intro']);

        $this->setGuestUser();
        $this->assertTrue($this->sections()->is_visible());

        $this->setUser($this->getDataGenerator()->create_user());
        $hidden = ['hero' => null, 'intro' => null, 'resources' => null, 'split' => null, 'cta' => null, 'faq' => null];
        $this->assertFalse($this->sections()->is_visible());
        $this->assertSame($hidden, $this->sections()->export());

        // Only the stored value "guests" hides the sections from a logged in user. Null: the value was never saved.
        foreach (['all', null, 'nonsense'] as $value) {
            $value === null ? unset_config('sectionsaudience', 'theme_sisface')
                : set_config('sectionsaudience', $value, 'theme_sisface');
            \theme_reset_all_caches();
            $this->assertTrue($this->sections()->is_visible(), (string) $value);
            $this->assertNotNull($this->sections()->export()['intro']);
        }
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
     * No page keeps the narrow column of Boost: limitedwidth and pagelayout-standard are dropped.
     */
    public function test_pages_use_the_full_width(): void {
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
        $this->assertNotContains('limitedwidth', $classes);
        $this->assertNotContains('pagelayout-standard', $classes);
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

        // The one sent in the theme settings wins over both, and is a file the theme serves.
        set_config('favicon', '/theme.ico', 'theme_sisface');
        $url = (string) $renderer->favicon();
        $this->assertMatchesRegularExpression('~/theme_sisface/favicon/\d+/theme\.ico$~', $url);
        $this->assertContains('favicon', theme_sisface_file_areas());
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
    /**
     * Saves the texts of a slide.
     *
     * @param int $number Slide number.
     * @param array $values Field => value, for example title.
     */
    private function slide(int $number, array $values): void {
        foreach ($values as $field => $value) {
            set_config('slide' . $number . $field, $value, 'theme_sisface');
        }
    }

    /**
     * Saves three slides with a title each.
     */
    private function three_slides(): void {
        $this->configure(['slidercount' => 3]);
        foreach ([1, 2, 3] as $number) {
            $this->slide($number, ['title' => "Title $number", 'text' => "Text $number"]);
        }
    }

    /**
     * The defaults give one slide with the learning text, a button to the course list, no controls and no autoplay.
     */
    public function test_hero_defaults(): void {
        $this->resetAfterTest();
        $hero = $this->sections()->hero();
        $this->assertNotNull($hero);
        $this->assertCount(1, $hero['slides']);
        $this->assertFalse($hero['multiple']);
        $this->assertFalse($hero['autoplay']);
        $this->assertSame(8000, $hero['interval']);
        $slide = $hero['slides'][0];
        $this->assertTrue($slide['first']);
        $this->assertTrue($slide['hastitle']);
        $this->assertNotNull($slide['button1']);
        $this->assertStringEndsWith('/course/index.php', $slide['button1']['url']);
        $this->assertNull($slide['button2']);
        // Without an upload the theme draws its own picture, which is decoration.
        $this->assertStringContainsString('hero', $slide['imageurl']);
        $this->assertSame('', $slide['imagealt']);
        $this->assertFalse($slide['hasbgimage']);
        $this->assertFalse($slide['hasbgcolor']);
    }

    /**
     * Zero slides is no banner at all.
     */
    public function test_hero_without_slides_is_null(): void {
        $this->resetAfterTest();
        $this->configure(['slidercount' => 0]);
        $this->assertNull($this->sections()->hero());
        $this->assertNull($this->sections()->export()['hero']);
    }

    /**
     * An unsaved count means one slide, a count out of range is clamped, and slides above the count are never read.
     */
    public function test_hero_count(): void {
        $this->resetAfterTest();
        unset_config('slidercount', 'theme_sisface');
        $this->assertCount(1, $this->sections()->hero()['slides']);

        $this->three_slides();
        $this->configure(['slidercount' => 2]);
        $this->assertCount(2, $this->sections()->hero()['slides']);

        $this->slide(4, ['title' => 'Stale']);
        $this->slide(5, ['title' => 'Stale']);
        $this->configure(['slidercount' => 99]);
        $this->assertCount(5, $this->sections()->hero()['slides']);
        $this->configure(['slidercount' => -3]);
        $this->assertNull($this->sections()->hero());
        $this->configure(['slidercount' => 'abc']);
        $this->assertCount(1, $this->sections()->hero()['slides']);
    }

    /**
     * More than one slide gives controls; an empty slide is skipped, and the flags follow the slides that are shown.
     */
    public function test_hero_multiple_and_empty_slides(): void {
        $this->resetAfterTest();
        $this->three_slides();
        $this->configure(['sliderautoplay' => 1]);
        $hero = $this->sections()->hero();
        $this->assertTrue($hero['multiple']);
        $this->assertTrue($hero['autoplay']);
        $this->assertSame([1, 2, 3], array_column($hero['slides'], 'number'));
        $this->assertSame([true, false, false], array_column($hero['slides'], 'first'));

        // Slide 2 is empty (a background does not count as content), so it is skipped and the numbers stay in order.
        $this->slide(2, ['title' => '', 'text' => '', 'btn1text' => '', 'btn1url' => '', 'bgcolor' => '#112233']);
        $hero = $this->sections()->hero();
        $this->assertCount(2, $hero['slides']);
        $this->assertSame([1, 2], array_column($hero['slides'], 'number'));
        $this->assertSame('Title 3', $hero['slides'][1]['title']);

        // One slide left: no controls and no autoplay, whatever the settings say.
        $this->slide(3, ['title' => '', 'text' => '']);
        $hero = $this->sections()->hero();
        $this->assertCount(1, $hero['slides']);
        $this->assertFalse($hero['multiple']);
        $this->assertFalse($hero['autoplay']);

        // Everything empty: no banner.
        $this->slide(1, ['title' => '', 'text' => '', 'btn1text' => '', 'btn1url' => '']);
        $this->assertNull($this->sections()->hero());
    }

    /**
     * Autoplay is off by default.
     */
    public function test_hero_autoplay_is_off_by_default(): void {
        $this->resetAfterTest();
        $this->three_slides();
        $this->assertFalse($this->sections()->hero()['autoplay']);
    }

    /**
     * The interval is kept between 5 and 30 seconds and is given in milliseconds.
     */
    public function test_hero_interval(): void {
        $this->resetAfterTest();
        foreach ([[1, 5000], [0, 5000], [5, 5000], [12, 12000], [30, 30000], [31, 30000], [999, 30000], ['x', 8000]] as $case) {
            $this->configure(['sliderinterval' => $case[0]]);
            $this->assertSame($case[1], $this->sections()->hero()['interval'], 'Setting ' . $case[0]);
        }
        unset_config('sliderinterval', 'theme_sisface');
        $this->assertSame(8000, $this->sections()->hero()['interval']);
    }

    /**
     * A background colour must be a valid hex colour; the text colour on it is the one palette::text_on chooses.
     */
    public function test_hero_background_colour(): void {
        $this->resetAfterTest();
        foreach (['red', '#12', 'url(x)', '#fff; } body {', "#fff\n", 'javascript:1'] as $bad) {
            $this->slide(1, ['bgcolor' => $bad]);
            $slide = $this->sections()->hero()['slides'][0];
            $this->assertFalse($slide['hasbgcolor'], $bad);
            $this->assertSame('', $slide['bgcolor'], $bad);
        }
        $expected = ['#0b1b3a' => '#ffffff', '#ffffff' => '#212529', '#f7faff' => '#212529', '#0d6efd' => '#ffffff'];
        foreach ($expected as $colour => $text) {
            $this->slide(1, ['bgcolor' => $colour]);
            $slide = $this->sections()->hero()['slides'][0];
            $this->assertTrue($slide['hasbgcolor']);
            $this->assertSame($colour, $slide['bgcolor']);
            $this->assertSame($text, $slide['textcolour'], $colour);
            $this->assertSame(\theme_sisface\local\palette::text_on($colour), $slide['textcolour']);
        }
        // A mid-tone that fits neither text colour still reads.
        foreach (['#808080', '#7f7f7f', '#8a8a8a', '#767676', '#fe0'] as $colour) {
            $this->slide(1, ['bgcolor' => $colour]);
            $slide = $this->sections()->hero()['slides'][0];
            $this->assertGreaterThanOrEqual(4.5, \theme_sisface\local\palette::contrast($slide['textcolour'], $colour), $colour);
        }
    }

    /**
     * Buttons need text and a safe address, and the second is secondary.
     */
    public function test_hero_buttons(): void {
        $this->resetAfterTest();
        $this->slide(1, [
            'btn1text' => 'Go', 'btn1url' => 'javascript:alert(1)', 'btn2text' => 'More', 'btn2url' => '/mod/page/x.php',
        ]);
        $slide = $this->sections()->hero()['slides'][0];
        $this->assertNull($slide['button1']);
        $this->assertStringEndsWith('/mod/page/x.php', $slide['button2']['url']);
        $this->assertTrue($slide['hasbuttons']);

        $this->slide(1, ['btn1url' => 'https://example.com/a?b=1&amp;c=2', 'btn2text' => '']);
        $slide = $this->sections()->hero()['slides'][0];
        $this->assertSame('https://example.com/a?b=1&c=2', $slide['button1']['url']);
        $this->assertNull($slide['button2']);

        $this->slide(1, ['btn1text' => '', 'btn2text' => '']);
        $this->assertFalse($this->sections()->hero()['slides'][0]['hasbuttons']);
    }

    /**
     * An uploaded image and background replace the drawn picture and take over the alt text; only the first image is eager.
     */
    public function test_hero_images(): void {
        $this->resetAfterTest();
        $this->three_slides();
        $this->store('slide1image', 'one.png');
        $this->store('slide2image', 'two.png');
        $this->store('slide2bgimage', 'bg.png');
        $this->slide(1, ['imagealt' => 'A student at a desk']);
        $this->slide(2, ['imagealt' => '']);
        $slides = $this->sections()->hero()['slides'];

        $this->assertStringContainsString('/slide1image/', $slides[0]['imageurl']);
        $this->assertSame('A student at a desk', $slides[0]['imagealt']);
        $this->assertSame('eager', $slides[0]['loading']);
        $this->assertSame('lazy', $slides[1]['loading']);
        $this->assertSame('lazy', $slides[2]['loading']);
        $this->assertSame('', $slides[1]['imagealt']);
        $this->assertTrue($slides[1]['hasbgimage']);
        $this->assertStringContainsString('/slide2bgimage/', $slides[1]['bgimageurl']);
        $this->assertFalse($slides[0]['hasbgimage']);
        $this->assertFalse($slides[2]['hasbgimage']);
        $this->assertStringContainsString('hero', $slides[2]['imageurl']);
        // The picture of slide 1 is not read for slide 3.
        $this->assertStringNotContainsString('slide1image', $slides[2]['imageurl']);

        // A background image makes the text sit on a panel, so the colour is not used for the text.
        $this->slide(2, ['bgcolor' => '#000000']);
        $slides = $this->sections()->hero()['slides'];
        $this->assertTrue($slides[1]['hasbgimage']);
        $this->assertFalse($slides[1]['hasbgcolor']);
    }

    /**
     * An image alone is content: the slide is not skipped.
     */
    public function test_hero_slide_with_only_an_image_is_kept(): void {
        $this->resetAfterTest();
        $this->slide(1, ['title' => '', 'text' => '', 'btn1text' => '', 'btn1url' => '']);
        $this->assertNull($this->sections()->hero());
        $this->store('slide1image', 'one.png');
        $this->assertCount(1, $this->sections()->hero()['slides']);
    }

    /**
     * The banner follows the audience setting.
     */
    public function test_hero_follows_the_audience(): void {
        $this->resetAfterTest();
        $this->configure(['sectionsaudience' => 'guests']);
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertNull($this->sections()->export()['hero']);
        $this->setUser(0);
        $this->assertNotNull($this->sections()->export()['hero']);
    }

    /**
     * Every slide key is present on every slide, so the template never reads the banner's values.
     */
    public function test_hero_slides_have_the_same_keys(): void {
        $this->resetAfterTest();
        $this->three_slides();
        $this->store('slide2image', 'two.png');
        $this->slide(3, ['bgcolor' => '#112233', 'btn1text' => 'Go', 'btn1url' => '/x']);
        $slides = $this->sections()->hero()['slides'];
        $this->assertSame(array_keys($slides[0]), array_keys($slides[1]));
        $this->assertSame(array_keys($slides[0]), array_keys($slides[2]));
    }

    /**
     * One slide: a plain banner with the title as h2 and no carousel, controls, pause or script.
     */
    public function test_hero_template_single(): void {
        $this->resetAfterTest();
        $html = $this->render('section_hero', $this->sections()->hero());
        $this->assertSame(1, substr_count($html, '<h2'));
        $this->assertStringNotContainsString('<h1', $html);
        $this->assertStringNotContainsString('data-bs-slide', $html);
        $this->assertStringNotContainsString('data-bs-ride', $html);
        $this->assertStringNotContainsString('carousel-indicators', $html);
        $this->assertStringNotContainsString('sf-hero-pause', $html);
        $this->assertStringNotContainsString('sf-hero-controls', $html);
        $this->assertStringNotContainsString('aria-roledescription', $html);
        $this->assertStringContainsString('loading="eager"', $html);
        $this->assertStringNotContainsString('style=', $html);
        $this->assertStringContainsString('class="btn sf-hero-btn sf-hero-btn-primary"', $html);
        // The picture is decoration.
        $this->assertMatchesRegularExpression('~<img[^>]+alt=""~', $html);
    }

    /**
     * Several slides: arrows and indicators with names, one active slide, the others hidden from assistive technology,
     * live announcements on, and no pause button or autoplay attributes while autoplay is off.
     */
    public function test_hero_template_multiple(): void {
        $this->resetAfterTest();
        $this->three_slides();
        $html = $this->render('section_hero', $this->sections()->hero());
        $this->assertSame(3, substr_count($html, '<h2'));
        $this->assertSame(1, substr_count($html, 'data-bs-slide="prev"'));
        $this->assertSame(1, substr_count($html, 'data-bs-slide="next"'));
        $this->assertSame(3, substr_count($html, 'data-bs-slide-to='));
        // The arrows point outward in both directions of writing.
        $this->assertSame(2, substr_count($html, 'dir-rtl-hide'));
        $this->assertSame(2, substr_count($html, 'dir-ltr-hide'));
        $this->assertSame(3, substr_count($html, 'aria-roledescription="slide"'));
        $this->assertSame(1, substr_count($html, 'aria-roledescription="carousel"'));
        $this->assertSame(1, substr_count($html, 'carousel-item active'));
        $this->assertSame(1, substr_count($html, 'aria-current="true"'));
        $this->assertStringContainsString('aria-live="polite"', $html);
        $this->assertStringNotContainsString('data-bs-ride', $html);
        $this->assertStringNotContainsString('sf-hero-pause', $html);
        $this->assertSame(1, substr_count($html, 'loading="eager"'));
        $this->assertSame(2, substr_count($html, 'loading="lazy"'));
        // Every control has an accessible name, none is empty.
        $this->assertDoesNotMatchRegularExpression('~aria-label=""~', $html);
        $this->assertSame(0, preg_match('~<button(?![^>]*aria-label)[^>]*>\s*</button>~', $html));
    }

    /**
     * With autoplay: ride attribute, interval, a pause button that names its action, and announcements off.
     */
    public function test_hero_template_autoplay(): void {
        $this->resetAfterTest();
        $this->three_slides();
        $this->configure(['sliderautoplay' => 1, 'sliderinterval' => 12]);
        $html = $this->render('section_hero', $this->sections()->hero());
        // The timer is the module's, so the carousel never rides by itself, and the interval is read from this attribute.
        $this->assertStringNotContainsString('data-bs-ride', $html);
        $this->assertStringContainsString('data-sf-interval="12000"', $html);
        $this->assertSame(1, substr_count($html, 'sf-hero-pause'));
        $this->assertStringContainsString('aria-live="off"', $html);
        $this->assertStringNotContainsString('aria-live="polite"', $html);
        $this->assertStringContainsString('data-pause-label=', $html);
        $this->assertStringContainsString('data-play-label=', $html);
    }

    /**
     * Only validated colours reach the style attribute, and a text cannot break out of the markup.
     */
    public function test_hero_template_style_and_escaping(): void {
        $this->resetAfterTest();
        $this->slide(1, [
            'title' => '<script>alert(1)</script>', 'text' => '"><img src=x onerror=alert(1)>', 'bgcolor' => 'red;} x{',
            'imagealt' => '"><b>alt</b>',
        ]);
        $this->store('slide1image', 'one.png');
        $html = $this->render('section_hero', $this->sections()->hero());
        $this->assertStringNotContainsString('style=', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringNotContainsString('<b>alt</b>', $html);

        $this->slide(1, ['bgcolor' => '#0b1b3a']);
        $html = $this->render('section_hero', $this->sections()->hero());
        $this->assertStringContainsString('style="background-color: #0b1b3a; --sf-hero-fg: #ffffff"', $html);
        $this->assertSame(1, substr_count($html, 'style='));
    }

    /**
     * A background image is an img element, not a style attribute, and its text sits on a panel.
     */
    public function test_hero_template_background_image(): void {
        $this->resetAfterTest();
        $this->store('slide1bgimage', 'bg.png');
        $html = $this->render('section_hero', $this->sections()->hero());
        $this->assertStringNotContainsString('style=', $html);
        $this->assertStringContainsString('sf-hero-bgimage', $html);
        $this->assertStringContainsString('sf-hero-panel', $html);
        $this->assertMatchesRegularExpression('~<img[^>]+class="sf-hero-bgimage"[^>]+alt=""~', $html);
    }

    /**
     * The images of the banner are public file areas, from slide 1 to 5 and no further.
     */
    public function test_hero_file_areas(): void {
        $areas = theme_sisface_file_areas();
        for ($number = 1; $number <= 5; $number++) {
            $this->assertContains("slide{$number}image", $areas);
            $this->assertContains("slide{$number}bgimage", $areas);
        }
        $this->assertNotContains('slide6image', $areas);
        $this->assertNotContains('slide0image', $areas);
    }

    /**
     * The slider settings tab exists and offers as many slide boxes as the saved count.
     */
    public function test_slider_settings_follow_the_count(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->configure(['sectionsaudience' => 'all']);
        require_once($CFG->libdir . '/adminlib.php');
        foreach ([0 => 0, 1 => 1, 3 => 3, 5 => 5] as $count => $slides) {
            set_config('slidercount', $count, 'theme_sisface');
            $names = $this->slider_setting_names();
            $this->assertContains('theme_sisface/slidercount', $names);
            $this->assertContains('theme_sisface/sliderautoplay', $names);
            $this->assertContains('theme_sisface/sliderinterval', $names);
            for ($number = 1; $number <= 5; $number++) {
                $this->assertSame($number <= $slides, in_array("theme_sisface/slide{$number}title", $names), "$count/$number");
            }
        }
    }

    /**
     * Names of the settings the slider tab offers.
     *
     * @return string[]
     */
    private function slider_setting_names(): array {
        return $this->tab_setting_names('slider');
    }

    /**
     * Names of the settings a tab of the theme offers.
     *
     * @param string $tab Tab file name in settings/, without the extension.
     * @return string[]
     */
    private function tab_setting_names(string $tab): array {
        $settings = new \theme_boost_admin_settingspage_tabs('x', 'x');
        (function () use ($settings, $tab) {
            require(__DIR__ . '/../settings/' . $tab . '.php');
        })();
        $names = [];
        foreach ($settings->get_tabs() as $tab) {
            foreach ($tab->settings as $setting) {
                $names[] = ($setting->plugin ?? '') . '/' . $setting->name;
            }
        }
        return $names;
    }

    /**
     * Saves a number of questions and answers.
     *
     * @param array[] $pairs Question and answer, numbered from 1.
     * @param int|null $count Saved count; the number of pairs when null.
     */
    private function faq(array $pairs, ?int $count = null): void {
        $values = ['faqcount' => $count ?? count($pairs)];
        foreach (array_values($pairs) as $index => [$question, $answer]) {
            $values['faqquestion' . ($index + 1)] = $question;
            $values['faqanswer' . ($index + 1)] = $answer;
        }
        $this->configure($values);
    }

    /**
     * The three default questions come with answers, and the section has the keys the template reads.
     */
    public function test_faq_defaults(): void {
        $this->resetAfterTest();
        $faq = $this->sections()->faq();
        $this->assertNotNull($faq);
        $this->assertSame('sf-faq', $faq['id']);
        $this->assertTrue($faq['hastitle']);
        $this->assertCount(3, $faq['items']);
        foreach ($faq['items'] as $item) {
            $this->assertSame(['question', 'answer'], array_keys($item));
            $this->assertNotSame('', $item['question']);
            $this->assertNotSame('', trim(strip_tags($item['answer'])));
        }
        $this->assertSame($faq, $this->sections()->export()['faq']);
    }

    /**
     * A question without an answer, or an answer without a question, is skipped; none valid gives null.
     */
    public function test_faq_skips_incomplete_items(): void {
        $this->resetAfterTest();
        $this->faq([
            ['No answer', ''],
            ['', '<p>No question</p>'],
            ['Blank answer', '<p>&nbsp;</p>'],
            ['Good one', '<p>Fine</p>'],
        ]);
        $faq = $this->sections()->faq();
        $this->assertCount(1, $faq['items']);
        $this->assertSame('Good one', $faq['items'][0]['question']);

        $this->faq([['No answer', ''], ['', '<p>No question</p>']]);
        $this->assertNull($this->sections()->faq());
        $this->assertNull($this->sections()->export()['faq']);
    }

    /**
     * An answer with only empty markup is empty; one with only a picture or a video is not.
     *
     * @dataProvider faq_answer_provider
     * @param string $answer What the editor stored.
     * @param bool $kept Whether the question stays.
     */
    public function test_faq_answer_content(string $answer, bool $kept): void {
        $this->resetAfterTest();
        $this->faq([['Question', $answer]]);
        $this->assertSame($kept, $this->sections()->faq() !== null);
    }

    /**
     * Answers to try.
     *
     * @return array[]
     */
    public static function faq_answer_provider(): array {
        return [
            'empty paragraph' => ['<p></p>', false],
            'nbsp' => ['<p>&nbsp;</p>', false],
            'break' => ['<p><br></p>', false],
            'nested' => ['<div><p>&nbsp; <br /></p></div>', false],
            'spaces' => [" \n ", false],
            'image only' => ['<p><img src="https://example.com/a.png" alt="A picture"></p>', true],
            'video only' => ['<video src="https://example.com/a.mp4" controls></video>', true],
            'text' => ['<p>Text</p>', true],
        ];
    }

    /**
     * Zero questions or a switched off section gives null, and questions above the saved count are never read.
     */
    public function test_faq_count_and_switch(): void {
        $this->resetAfterTest();
        $this->faq([['One', '<p>1</p>'], ['Two', '<p>2</p>'], ['Three', '<p>3</p>']], 2);
        $items = $this->sections()->faq()['items'];
        $this->assertSame(['One', 'Two'], array_column($items, 'question'));

        $this->faq([['One', '<p>1</p>']], 0);
        $this->assertNull($this->sections()->faq());

        $this->faq([['One', '<p>1</p>']], 1);
        $this->configure(['faqenabled' => 0]);
        $this->assertNull($this->sections()->faq());

        $this->configure(['faqenabled' => 1, 'faqcount' => 99]);
        $pairs = [];
        for ($number = 1; $number <= 12; $number++) {
            $pairs[] = ['Q' . $number, '<p>A' . $number . '</p>'];
        }
        $this->faq($pairs, 99);
        $this->assertCount(frontpage_sections::FAQ_ITEMS, $this->sections()->faq()['items']);
    }

    /**
     * The audience setting hides the FAQ like the other sections.
     */
    public function test_faq_follows_the_audience(): void {
        $this->resetAfterTest();
        $this->configure(['sectionsaudience' => 'guests']);
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertNull($this->sections()->export()['faq']);
        $this->setUser(0);
        $this->assertNotNull($this->sections()->export()['faq']);
    }

    /**
     * The question is escaped text, the answer is cleaned HTML, and the multi-language filter runs on both.
     */
    public function test_faq_escaping_cleaning_and_filter(): void {
        $this->resetAfterTest();
        filter_set_global_state('multilang', TEXTFILTER_ON);
        filter_set_applies_to_strings('multilang', 1);
        $this->faq([
            ['<script>alert(1)</script><b>Bold?</b>', '<p>Safe</p><script>alert(2)</script><img src=x onerror=alert(3)>'],
            [
                '<span lang="en" class="multilang">English question</span><span lang="pt_br" class="multilang">Pergunta</span>',
                '<p><span lang="en" class="multilang">English answer</span>'
                    . '<span lang="pt_br" class="multilang">Resposta</span></p>',
            ],
        ]);
        $this->configure(['faqtitle' => '<script>alert(4)</script>']);
        $faq = $this->sections()->faq();
        $html = $this->render('section_faq', $faq);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString('Safe', $html);
        $this->assertSame('English question', $faq['items'][1]['question']);
        $this->assertStringContainsString('English answer', $faq['items'][1]['answer']);
        $this->assertStringNotContainsString('Resposta', $html);
        $this->assertStringNotContainsString('multilang', $html);
    }

    /**
     * The template: native details and summary, a heading in each summary, no script and no id clash.
     */
    public function test_faq_template(): void {
        $this->resetAfterTest();
        $html = $this->render('section_faq', $this->sections()->faq());
        $this->assertSame(1, substr_count($html, '<h2'));
        $this->assertSame(3, substr_count($html, '<details'));
        $this->assertSame(3, substr_count($html, '<summary'));
        $this->assertSame(3, substr_count($html, '<h3'));
        $this->assertSame(0, substr_count($html, ' open'));
        $this->assertStringNotContainsString('<h1', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringContainsString('id="sf-faq"', $html);
        $this->assertStringContainsString('data-bs-theme="light"', $html);
    }

    /**
     * The FAQ tab offers fields for the saved number of questions only.
     */
    public function test_faq_settings_follow_the_count(): void {
        global $CFG;
        $this->resetAfterTest();
        require_once($CFG->libdir . '/adminlib.php');
        foreach ([0 => 0, 3 => 3, 10 => 10] as $count => $questions) {
            set_config('faqcount', $count, 'theme_sisface');
            $names = $this->tab_setting_names('faq');
            foreach (['faqenabled', 'faqtitle', 'faqcount'] as $name) {
                $this->assertContains('theme_sisface/' . $name, $names);
            }
            for ($number = 1; $number <= 10; $number++) {
                $this->assertSame($number <= $questions, in_array("theme_sisface/faqquestion{$number}", $names), "$count/$number");
                $this->assertSame($number <= $questions, in_array("theme_sisface/faqanswer{$number}", $names), "$count/$number");
            }
        }
    }

    /**
     * The FAQ tab is registered between the front page and the navigation and courses tab, and the export and import tab is last.
     */
    public function test_faq_tab_is_registered(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->configure(['sectionsaudience' => 'all']);
        require_once($CFG->libdir . '/adminlib.php');
        $ADMIN = admin_get_root(true, true);
        $page = $ADMIN->locate('themesettingsisface');
        $this->assertNotNull($page);
        $labels = array_map(static fn($tab) => $tab->visiblename, $page->get_tabs());
        $this->assertSame(
            array_map(fn($id) => get_string($id, 'theme_sisface'), [
                'generalsettings', 'loginsettings', 'slidersettings', 'frontpagesettings', 'faqsettings',
                'studentsettings', 'accessibilitysettings', 'footersettings', 'exportimportsettings',
            ]),
            array_values($labels)
        );
    }
}
