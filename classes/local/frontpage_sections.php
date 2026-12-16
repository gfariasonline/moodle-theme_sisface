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

namespace theme_sisface\local;

/**
 * Data of the front page sections that sit around the native content: banner, introduction, resources, text with image,
 * call to action and FAQ.
 *
 * Every text goes through the Moodle filters. Short texts are escaped, long texts are cleaned HTML, so the templates
 * print the exported strings with triple braces and never escape twice. Every key is exported on every section and
 * card, so that a template never reads a value from the section around it.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class frontpage_sections {
    /** @var int Cards of the introduction and resources sections. */
    public const CARDS = 4;

    /** @var string[][] Default icon of each card, by section; icons are not text, so they are not language strings. */
    public const DEFAULT_ICONS = [
        'intro' => [1 => 'fa-book-open', 2 => 'fa-clock', 3 => 'fa-list-check', 4 => 'fa-comments'],
        'resources' => [1 => 'fa-file-lines', 2 => 'fa-pen-to-square', 3 => 'fa-chart-line', 4 => 'fa-bell'],
    ];

    /** @var int Slides the banner can have. */
    public const SLIDES = 5;

    /** @var int Questions the FAQ can have. */
    public const FAQ_ITEMS = 10;

    /** @var int Questions shown when no number was ever saved; the same as the default of the setting. */
    private const DEFAULT_FAQ_ITEMS = 3;

    /** @var int Seconds between slides when nothing valid is saved. */
    private const DEFAULT_INTERVAL = 8;

    /** @var int[] Shortest and longest time between slides, in seconds. */
    private const INTERVAL_RANGE = [5, 30];

    /** @var string[] Sections that are switched on until an administrator saves the setting. */
    private const ENABLED_BY_DEFAULT = ['intro', 'resources', 'cta', 'faq'];

    /** @var \theme_config Theme configuration, for the settings and the uploaded files. */
    private \theme_config $theme;

    /** @var \core_renderer Renderer of the page, for the default image. */
    private \core_renderer $output;

    /**
     * Creates the data source.
     *
     * @param \theme_config $theme Theme configuration.
     * @param \core_renderer $output Renderer of the page.
     */
    public function __construct(\theme_config $theme, \core_renderer $output) {
        $this->theme = $theme;
        $this->output = $output;
    }

    /**
     * Whether the sections are shown to the current user: only to who is not logged in, or to everybody.
     *
     * @return bool A guest user counts as not logged in.
     */
    public function is_visible(): bool {
        // Anything but "all", a setting that was never saved included, is the default: only who is not logged in.
        return $this->setting('sectionsaudience') === 'all' || !isloggedin() || isguestuser();
    }

    /**
     * Returns the template context of every section.
     *
     * @return array Keys hero, intro, resources, split, cta and faq; every one is null when the sections are hidden.
     */
    public function export(): array {
        $visible = $this->is_visible();
        return [
            'hero' => $visible ? $this->hero() : null,
            'intro' => $visible ? $this->intro() : null,
            'resources' => $visible ? $this->resources() : null,
            'split' => $visible ? $this->split() : null,
            'cta' => $visible ? $this->cta() : null,
            'faq' => $visible ? $this->faq() : null,
        ];
    }

    /**
     * Returns the banner: the slides that have something to show, and how they behave.
     *
     * The number of slides comes from the setting, slides above it are never read, and a slide with no text, no button and
     * no uploaded picture is skipped. Controls and automatic change only exist when more than one slide is left.
     *
     * @return array|null Null when the banner has no slide to show.
     */
    public function hero(): ?array {
        $count = $this->setting('slidercount');
        $count = is_numeric($count) ? (int) $count : 1;
        $count = max(0, min(self::SLIDES, $count));

        $slides = [];
        for ($number = 1; $number <= $count; $number++) {
            $slide = $this->slide($number);
            if ($slide !== null) {
                $slides[] = $slide;
            }
        }
        if (!$slides) {
            return null;
        }
        $total = count($slides);
        foreach ($slides as $index => $slide) {
            $slides[$index] = [
                'index' => $index,
                'number' => $index + 1,
                'total' => $total,
                'first' => $index === 0,
                'loading' => $index === 0 ? 'eager' : 'lazy',
                'slideid' => 'sf-hero-slide-' . ($index + 1),
            ] + $slide;
        }

        $seconds = $this->setting('sliderinterval');
        $seconds = is_numeric($seconds) ? (int) $seconds : self::DEFAULT_INTERVAL;
        $seconds = max(self::INTERVAL_RANGE[0], min(self::INTERVAL_RANGE[1], $seconds));
        $multiple = $total > 1;
        return [
            'carouselid' => 'sf-hero',
            'slides' => $slides,
            'total' => $total,
            'multiple' => $multiple,
            'autoplay' => $multiple && (bool) $this->setting('sliderautoplay'),
            'interval' => $seconds * 1000,
        ];
    }

    /**
     * Builds one slide from its settings.
     *
     * @param int $number Slide number in the settings, 1 to 5.
     * @return array|null Null when the slide has nothing to show.
     */
    private function slide(int $number): ?array {
        $name = 'slide' . $number;
        $title = $this->short($this->setting($name . 'title'));
        $text = $this->short($this->setting($name . 'text'));
        $button1 = $this->button($name, 'btn1');
        $button2 = $this->button($name, 'btn2');
        $image = (string) $this->theme->setting_file_url($name . 'image', $name . 'image');
        if ($title === '' && $text === '' && !$button1 && !$button2 && $image === '') {
            return null;
        }

        $bgimage = (string) $this->theme->setting_file_url($name . 'bgimage', $name . 'bgimage');
        // The colour is printed in a style attribute, so only a valid hex colour is ever passed on. Over a picture the
        // text sits on a panel and the colour is not used.
        $colour = $this->setting($name . 'bgcolor');
        $hascolour = $bgimage === '' && palette::is_valid($colour);
        $colour = $hascolour ? (string) $colour : '';
        $buttons = [$button1, $button2];
        return [
            'title' => $title,
            'hastitle' => $title !== '',
            'text' => $text,
            'hastext' => $text !== '',
            'button1' => $button1,
            'button2' => $button2,
            'hasbuttons' => !empty(array_filter($buttons)),
            'hascopy' => $title !== '' || $text !== '' || !empty(array_filter($buttons)),
            // Without an upload the theme draws its own picture, which carries no information.
            'imageurl' => $image !== '' ? $image : $this->output->image_url('hero', 'theme_sisface')->out(false),
            'imagealt' => $image !== '' ? $this->short($this->setting($name . 'imagealt')) : '',
            'imageisdefault' => $image === '',
            'hasbgimage' => $bgimage !== '',
            'bgimageurl' => $bgimage,
            'hasbgcolor' => $hascolour,
            'bgcolor' => $colour,
            // A mid-tone can fit neither white nor dark grey; black or white always reads on it.
            'textcolour' => $hascolour ? palette::readable(palette::text_on($colour), $colour) : '',
        ];
    }

    /**
     * Returns the introduction: badge, title, text and up to four cards with an optional link.
     *
     * @return array|null Null when the section is off or has nothing to show.
     */
    public function intro(): ?array {
        if (!$this->enabled('intro')) {
            return null;
        }
        $cards = $this->cards('intro', true);
        return $this->section('intro', [], $cards);
    }

    /**
     * Returns the resources section: badge, title, text, a button and up to four cards.
     *
     * @return array|null Null when the section is off or has nothing to show.
     */
    public function resources(): ?array {
        if (!$this->enabled('resources')) {
            return null;
        }
        return $this->section('resources', ['button' => $this->button('resources', 'btn')], $this->cards('resources', false));
    }

    /**
     * Returns the text with image section.
     *
     * @return array|null Null when the section is off (the default) or has nothing to show.
     */
    public function split(): ?array {
        if (!$this->enabled('split')) {
            return null;
        }
        $image = (string) $this->theme->setting_file_url('splitimage', 'splitimage');
        $alt = $this->short($this->setting('splitimagealt'));
        $side = $this->setting('splitside') === 'left' ? 'left' : 'right';
        $extra = [
            'button' => $this->button('split', 'btn'),
            'hasimage' => $image !== '',
            // Without an upload the theme draws its own picture, which carries no information.
            'imageurl' => $image !== '' ? $image : $this->output->image_url('section_split', 'theme_sisface')->out(false),
            'imagealt' => $image !== '' ? $alt : '',
            'side' => $side,
            'imagefirst' => $side === 'left',
        ];
        return $this->section('split', $extra, []);
    }

    /**
     * Returns the call to action: badge, title, text and up to two buttons.
     *
     * @return array|null Null when the section is off or has nothing to show.
     */
    public function cta(): ?array {
        if (!$this->enabled('cta')) {
            return null;
        }
        $buttons = array_values(array_filter([$this->button('cta', 'btn1'), $this->button('cta', 'btn2')]));
        $extra = [
            'buttons' => $buttons,
            'hasbuttons' => !empty($buttons),
            'button' => null,
        ];
        return $this->section('cta', $extra, []);
    }

    /**
     * Returns the FAQ: a title and the questions that have both a text and an answer.
     *
     * The number of questions comes from the setting and the ones above it are never read. The question is escaped
     * text; the answer is cleaned HTML, and an answer holding only empty markup counts as no answer.
     *
     * @return array|null Null when the section is off, the number is 0 or no question is complete.
     */
    public function faq(): ?array {
        if (!$this->enabled('faq')) {
            return null;
        }
        $count = $this->setting('faqcount');
        $count = is_numeric($count) ? (int) $count : self::DEFAULT_FAQ_ITEMS;
        $count = max(0, min(self::FAQ_ITEMS, $count));

        $items = [];
        for ($number = 1; $number <= $count; $number++) {
            $question = $this->short($this->setting('faqquestion' . $number));
            $answer = $this->long($this->setting('faqanswer' . $number));
            if ($question === '' || $answer === '') {
                continue;
            }
            $items[] = ['question' => $question, 'answer' => $answer];
        }
        if (!$items) {
            return null;
        }
        $title = $this->short($this->setting('faqtitle'));
        return [
            'id' => 'sf-faq',
            'title' => $title,
            'hastitle' => $title !== '',
            'items' => $items,
        ];
    }

    /**
     * Returns an address that may be used as the target of a link.
     *
     * Allowed: http, https, mailto, tel and a site path starting with one slash, which gets the site address in front.
     * Anything else, javascript: and data: included, gives null.
     *
     * @param string $raw Address as stored.
     * @return string|null Address ready for an href, or null.
     */
    public static function link_url(string $raw): ?string {
        global $CFG;

        // An address typed as in HTML (&amp;) is stored decoded; the template escapes it when printing.
        $url = html_entity_decode(trim($raw), ENT_QUOTES | ENT_HTML5);
        if ($url === '' || !footer_columns::is_allowed_url($url)) {
            return null;
        }
        return $url[0] === '/' ? $CFG->wwwroot . $url : $url;
    }

    /**
     * Returns the icon class for a stored value.
     *
     * @param string $raw Value as stored, for example fa-book.
     * @return string The class, or an empty string when it is not in the format fa-name.
     */
    public static function icon_class(string $raw): string {
        $raw = trim($raw);
        return preg_match('/^fa-[a-z0-9-]+$/D', $raw) === 1 ? $raw : '';
    }

    /**
     * Builds the common part of a section.
     *
     * @param string $name Section name, the prefix of its settings.
     * @param array $extra Keys that only this kind of section has.
     * @param array $cards Cards already built.
     * @return array|null Null when there is nothing to show.
     */
    private function section(string $name, array $extra, array $cards): ?array {
        $badge = $this->short($this->setting($name . 'badge'));
        $title = $this->short($this->setting($name . 'title'));
        $text = $this->long($this->setting($name . 'text'));
        $button = $extra['button'] ?? null;
        $buttons = $extra['buttons'] ?? [];

        // An uploaded picture is content too; the default one is only decoration and does not count.
        $hasimage = $extra['hasimage'] ?? false;
        if ($badge === '' && $title === '' && $text === '' && !$cards && !$button && !$buttons && !$hasimage) {
            return null;
        }
        $hashead = $badge !== '' || $title !== '' || $text !== '' || $button || $buttons;
        return $extra + [
            'name' => $name,
            'id' => 'sf-' . $name,
            'hashead' => (bool) $hashead,
            'badge' => $badge,
            'hasbadge' => $badge !== '',
            'title' => $title,
            'hastitle' => $title !== '',
            'text' => $text,
            'hastext' => $text !== '',
            'cards' => $cards,
            'hascards' => !empty($cards),
            'button' => $button,
            'buttons' => $buttons,
            'hasbuttons' => !empty($buttons),
            'hasimage' => false,
            'imageurl' => '',
            'imagealt' => '',
            'side' => '',
            'imagefirst' => false,
        ];
    }

    /**
     * Builds the cards of a section, leaving out the ones that are empty.
     *
     * @param string $name Section name.
     * @param bool $withlink Whether the cards may carry a link.
     * @return array[] Cards; every key is present on every card.
     */
    private function cards(string $name, bool $withlink): array {
        $cards = [];
        for ($number = 1; $number <= self::CARDS; $number++) {
            $prefix = $name . 'card' . $number;
            $title = $this->short($this->setting($prefix . 'title'));
            $text = $this->short($this->setting($prefix . 'text'));
            if ($title === '' && $text === '') {
                continue;
            }
            $icon = self::icon_class((string) $this->setting($prefix . 'icon'));
            $linktext = $withlink ? $this->short($this->setting($prefix . 'linktext')) : '';
            $linkurl = $withlink ? self::link_url((string) $this->setting($prefix . 'linkurl')) : null;
            $haslink = $linktext !== '' && $linkurl !== null;
            $cards[] = [
                'icon' => $icon,
                'hasicon' => $icon !== '',
                'title' => $title,
                'hastitle' => $title !== '',
                'text' => $text,
                'hastext' => $text !== '',
                'linktext' => $haslink ? $linktext : '',
                'linkurl' => $haslink ? $linkurl : '',
                'haslink' => $haslink,
            ];
        }
        return $cards;
    }

    /**
     * Builds a button, which needs both a text and a valid address.
     *
     * @param string $name Section name.
     * @param string $prefix Start of the setting names: btn, btn1 or btn2.
     * @return array|null Keys text and url, or null.
     */
    private function button(string $name, string $prefix): ?array {
        $text = $this->short($this->setting($name . $prefix . 'text'));
        $url = self::link_url((string) $this->setting($name . $prefix . 'url'));
        if ($text === '' || $url === null) {
            return null;
        }
        return ['text' => $text, 'url' => $url];
    }

    /**
     * Whether a section is switched on.
     *
     * @param string $name Section name.
     * @return bool
     */
    private function enabled(string $name): bool {
        $value = $this->setting($name . 'enabled');
        if ($value === null) {
            return in_array($name, self::ENABLED_BY_DEFAULT, true);
        }
        return (bool) $value;
    }

    /**
     * Reads a theme setting.
     *
     * @param string $name Setting name.
     * @return mixed The stored value, null when never stored.
     */
    private function setting(string $name): mixed {
        return $this->theme->settings->{$name} ?? null;
    }

    /**
     * Formats a short text: the multi-language filters run, then the result is escaped whatever formatstringstriptags says.
     *
     * @param mixed $value Stored text.
     * @return string Escaped text for triple braces; empty when there is none.
     */
    private function short(mixed $value): string {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        $options = ['context' => \context_system::instance(), 'escape' => false];
        return s(trim(format_string($value, true, $options)));
    }

    /**
     * Formats a long text as cleaned HTML.
     *
     * @param mixed $value Stored text, HTML from the editor.
     * @return string Cleaned HTML; empty when the editor holds nothing but empty tags and spaces.
     */
    private function long(mixed $value): string {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        $html = trim(format_text($value, FORMAT_HTML, [
            'context' => \context_system::instance(),
            'noclean' => false,
            'overflowdiv' => false,
        ]));
        // An editor that was opened and emptied leaves <p></p>, <br> or &nbsp;. Pictures and the like count as content.
        $visible = strip_tags($html, '<img><video><audio><iframe><object><embed><svg>');
        $visible = trim(str_replace("\xC2\xA0", ' ', html_entity_decode($visible, ENT_QUOTES | ENT_HTML5)));
        return $visible === '' ? '' : $html;
    }
}
