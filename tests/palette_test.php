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

use theme_sisface\local\palette;

/**
 * Tests for the colour palette of theme_sisface.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \theme_sisface\local\palette
 */
final class palette_test extends \advanced_testcase {
    /**
     * Invalid or missing colours fall back to the default.
     */
    public function test_value_rejects_invalid_colours(): void {
        $this->assertSame('#0d6efd', palette::value((object) [], 'maincolor'));
        $this->assertSame('#0d6efd', palette::value((object) ['maincolor' => 'red; } body {'], 'maincolor'));
        $this->assertSame('#0d6efd', palette::value((object) ['maincolor' => '#12'], 'maincolor'));
        $this->assertSame('#ffee00', palette::value((object) ['maincolor' => '#ffee00'], 'maincolor'));
        $this->assertSame('#fe0', palette::value((object) ['maincolor' => '#fe0'], 'maincolor'));
        $this->assertSame('#0d6efd', palette::value((object) ['maincolor' => "#fff\n"], 'maincolor'));
    }

    /**
     * Text colour on a background always keeps AA contrast.
     */
    public function test_text_on_keeps_aa_contrast(): void {
        $this->assertSame('#ffffff', palette::text_on('#0d6efd')); // 4.50:1.
        $this->assertSame('#212529', palette::text_on('#ffee00'));
        $this->assertSame('#212529', palette::text_on('#fe0'));
    }

    /**
     * Links on tinted sections are darkened only when they fail.
     */
    public function test_links_on_sections_are_darkened_when_needed(): void {
        $this->assertSame('#0053db', palette::link_on('#0053db', '#f1f7ff'));
        $darkened = palette::link_on('#0d6efd', '#f1f7ff'); // 4.18:1 fails.
        $this->assertNotSame('#0d6efd', $darkened);
        $this->assertGreaterThanOrEqual(4.5, palette::contrast($darkened, '#f1f7ff'));
    }

    /**
     * A light main colour reaches the SCSS with dark text on it.
     */
    public function test_light_main_colour_reaches_scss_with_dark_text(): void {
        $scss = palette::scss((object) ['maincolor' => '#ffee00']);
        $this->assertStringContainsString('$primary: #ffee00;', $scss);
        $this->assertStringContainsString('$sf-on-main: #212529;', $scss);
    }

    /**
     * Links on a white surface (the login card) stay at 4.5:1 whatever the main colour.
     */
    public function test_link_colour_on_white_keeps_aa_contrast(): void {
        foreach (['#0d6efd', '#4a98f2', '#ffee00', '#f0f0f0'] as $main) {
            $scss = palette::scss((object) ['maincolor' => $main]);
            $this->assertSame(1, preg_match('/\$sf-link-on-light: (#[0-9a-f]{6});/', $scss, $match), $main);
            $this->assertGreaterThanOrEqual(4.5, palette::contrast($match[1], '#ffffff'), $main);
        }
    }

    /**
     * Links sit on the grey page background too, so their colour holds 4.5:1 there; buttons and bars keep the brand.
     */
    public function test_page_link_colour_keeps_aa_contrast_on_grey(): void {
        foreach (['#0d6efd', '#ffee00', '#000000', '#2e9e4f'] as $main) {
            $scss = palette::scss((object) ['maincolor' => $main]);
            $this->assertSame(1, preg_match('/\$link-color: (#[0-9a-f]{6});/', $scss, $found), $main);
            $this->assertGreaterThanOrEqual(4.5, palette::contrast($found[1], palette::DEFAULTS['pagecolor']), $main);
            $this->assertStringContainsString('$primary: ' . $main . ";\n", $scss);
        }
    }

    /**
     * The colour setting rejects anything but hex colours when saved.
     */
    public function test_colour_setting_rejects_non_hex_values(): void {
        $this->resetAfterTest();
        $setting = new local\admin_setting_colour('theme_sisface/maincolor', 'x', 'x', '#0d6efd');
        $this->assertSame('', $setting->write_setting('#ffee00'));
        $this->assertSame('#ffee00', get_config('theme_sisface', 'maincolor'));
        $this->assertNotSame('', $setting->write_setting('red'));
        $this->assertNotSame('', $setting->write_setting('rgb(1,2,3)'));
        $this->assertNotSame('', $setting->write_setting("#fff\n#000"));
        // Surrounding whitespace is trimmed, so the stored value is always a clean hex colour.
        $this->assertSame('', $setting->write_setting("#fff\n"));
        $this->assertSame('#fff', get_config('theme_sisface', 'maincolor'));
        $this->assertSame('', $setting->write_setting('#ffee00'));
        $this->assertSame('#ffee00', get_config('theme_sisface', 'maincolor'));
    }

    /**
     * Every listed SCSS partial exists.
     */
    public function test_component_files_exist(): void {
        global $CFG;
        require_once($CFG->dirroot . '/theme/sisface/lib.php');
        foreach (theme_sisface_component_files() as $file) {
            $this->assertFileExists($CFG->dirroot . '/theme/sisface/scss/components/' . $file);
        }
    }

    /**
     * The raw SCSS reaches the stylesheet once: Boost already emits the child theme's setting.
     */
    public function test_raw_scss_is_emitted_once(): void {
        $this->resetAfterTest();
        $theme = \theme_config::load('sisface');
        $theme->settings->scss = '.sf-marker { order: 1; }';
        $this->assertSame(1, substr_count($theme->get_extra_scss_code(), '.sf-marker { order: 1; }'));
    }

    /**
     * An invalid stored main colour never reaches the SCSS compiler.
     */
    public function test_invalid_main_colour_is_not_compiled(): void {
        $this->resetAfterTest();
        $theme = \theme_config::load('sisface');
        $theme->settings->maincolor = 'red; } body {';
        $scss = $theme->get_pre_scss_code();
        $this->assertStringNotContainsString('red; } body {', $scss);
        $this->assertStringContainsString('$primary: #0d6efd;', $scss);
    }

    /**
     * The call to action gradient holds AA contrast with its text colour on every stop, whatever the base colour.
     *
     * @dataProvider cta_base_provider
     * @param string $base Configured colour.
     */
    public function test_cta_gradient_keeps_aa_contrast(string $base): void {
        $gradient = palette::cta_gradient($base);
        $this->assertCount(3, $gradient['stops']);
        $this->assertContains($gradient['text'], [palette::LIGHT_TEXT, palette::DARK_TEXT]);
        foreach ($gradient['stops'] as $stop) {
            $this->assertTrue(palette::is_valid($stop), $stop);
            $this->assertGreaterThanOrEqual(4.5, palette::contrast($stop, $gradient['text']), "$base -> $stop");
        }
        // The hover and focus state of the buttons: filled with the text colour, text in the first stop.
        $this->assertGreaterThanOrEqual(4.5, palette::contrast($gradient['text'], $gradient['stops'][0]), $base);
    }

    /**
     * Colours an administrator may choose for the call to action, including the mid-tones that fit neither text colour.
     *
     * @return array[]
     */
    public static function cta_base_provider(): array {
        $colours = ['#1e2e5c', '#0d6efd', '#000000', '#ffffff', '#808080', '#767676', '#7f7f7f', '#8a8a8a', '#ffd400',
            '#2f9e44', '#e8590c', '#d6336c', '#3a58a8', '#f1f7ff', '#fe0', '#5c7cfa', '#ff6b6b', '#868e96', '#00ff00'];
        return array_combine($colours, array_map(fn($colour) => [$colour], $colours));
    }

    /**
     * The default call to action colour gives the gradient of the design, and the SCSS carries the stops and the text colour.
     */
    public function test_cta_gradient_default_and_scss(): void {
        $gradient = palette::cta_gradient('#1e2e5c');
        $this->assertSame('#1e2e5c', $gradient['stops'][0]);
        $this->assertSame('#ffffff', $gradient['text']);
        $scss = palette::scss((object) []);
        $this->assertStringContainsString('$sf-cta-start: #1e2e5c;', $scss);
        $this->assertStringContainsString('$sf-cta-mid: ', $scss);
        $this->assertStringContainsString('$sf-cta-end: ', $scss);
        $this->assertStringContainsString('$sf-on-cta: #ffffff;', $scss);

        // A mid-tone base gets a text colour that reads on all three stops.
        $scss = palette::scss((object) ['ctacolor' => '#808080']);
        preg_match('/\$sf-on-cta: (#[0-9a-f]{6});/', $scss, $text);
        foreach (['start', 'mid', 'end'] as $stop) {
            preg_match('/\$sf-cta-' . $stop . ': (#[0-9a-f]{6});/', $scss, $colour);
            $this->assertGreaterThanOrEqual(4.5, palette::contrast($colour[1], $text[1]));
        }
    }

    /**
     * Headings and supporting text on the section background keep 4.5:1 whatever the section colour.
     *
     * @dataProvider section_colour_provider
     * @param string $section Configured section colour.
     */
    public function test_text_on_section_keeps_aa_contrast(string $section): void {
        $scss = palette::scss((object) ['sectioncolor' => $section]);
        foreach (['heading', 'muted'] as $name) {
            $this->assertSame(1, preg_match('/\$sf-' . $name . '-on-section: (#[0-9a-f]{6});/', $scss, $found), $name);
            $this->assertGreaterThanOrEqual(4.5, palette::contrast($found[1], $section), "$name on $section");
        }
    }

    /**
     * Section colours: the default, the main blue, a pale blue, very dark ones and mid-tones.
     *
     * @return array[]
     */
    public static function section_colour_provider(): array {
        $colours = ['#f1f7ff', '#0d6efd', '#b5cdee', '#0a0a14', '#000000', '#ffffff', '#808080', '#7f7f7f', '#3a58a8'];
        return array_combine($colours, array_map(fn($colour) => [$colour], $colours));
    }

    /**
     * The configured text colour is kept when it already reads on the section.
     */
    public function test_readable_keeps_a_good_colour(): void {
        $this->assertSame('#08265d', palette::readable('#08265d', '#f1f7ff'));
        $this->assertNotSame('#08265d', palette::readable('#08265d', '#0a0a14'));
        $this->assertSame('#4c6384', palette::readable(palette::MUTED, '#ffffff'));
    }
    /**
     * The banner button gradient holds AA contrast between its text and both ends, whatever the brand colour.
     *
     * @dataProvider cta_base_provider
     * @param string $base Brand colour.
     */
    public function test_button_gradient_keeps_aa_contrast(string $base): void {
        $gradient = palette::button_gradient($base);
        $this->assertContains($gradient['text'], [palette::LIGHT_TEXT, palette::DARK_TEXT]);
        foreach (['start', 'end'] as $end) {
            $this->assertTrue(palette::is_valid($gradient[$end]), $gradient[$end]);
            $this->assertGreaterThanOrEqual(4.5, palette::contrast($gradient[$end], $gradient['text']), "$base $end");
        }
    }

    /**
     * The default brand colour gives the gradient of the design, and the SCSS carries it.
     */
    public function test_button_gradient_default_and_scss(): void {
        $gradient = palette::button_gradient('#0d6efd');
        $this->assertSame(['start' => '#0d6efd', 'end' => '#0053db', 'text' => '#ffffff'], $gradient);
        $scss = palette::scss((object) []);
        $this->assertStringContainsString('$sf-hero-btn-start: #0d6efd;', $scss);
        $this->assertStringContainsString('$sf-hero-btn-end: #0053db;', $scss);
        $this->assertStringContainsString('$sf-on-hero-btn: #ffffff;', $scss);

        // A darker brand colour darkens further; a light one keeps dark text and ends lighter, never darker.
        $dark = palette::button_gradient('#1e2e5c');
        $this->assertSame('#ffffff', $dark['text']);
        $this->assertGreaterThan(palette::contrast('#1e2e5c', '#ffffff') - 0.001, palette::contrast($dark['end'], '#ffffff'));
        $light = palette::button_gradient('#ffd400');
        $this->assertSame('#212529', $light['text']);
    }

    /**
     * Title and text of the banner on its default light gradient, and on the panel behind a background image, hold 4.5:1
     * even with an unlucky heading colour.
     */
    public function test_hero_text_colours(): void {
        foreach (['#08265d', '#ffffff', '#0d6efd', '#000000', '#aaaaaa', '#f1f7ff'] as $heading) {
            $scss = palette::scss((object) ['headingcolor' => $heading]);
            foreach (['title', 'text'] as $name) {
                $this->assertSame(1, preg_match('/\$sf-hero-' . $name . ': (#[0-9a-f]{6});/', $scss, $found), $name);
                // The darkest stop of the gradient, and the darkest the panel can be over a black picture.
                foreach (['#f7faff', '#eaf3ff', '#dceaff', '#f2f2f2'] as $background) {
                    $ratio = palette::contrast($found[1], $background);
                    $this->assertGreaterThanOrEqual(4.5, $ratio, "$name $heading on $background");
                }
            }
        }
        $scss = palette::scss((object) []);
        $this->assertStringContainsString('$sf-hero-title: #08265d;', $scss);
        $this->assertStringContainsString('$sf-hero-text: #4c6384;', $scss);
    }

    /**
     * The text of the side menu and of the dashboard band holds 4.5:1 on any colour, mid tones included.
     *
     * @dataProvider rail_colour_provider
     * @param string $rail Configured colour.
     */
    public function test_rail_text_keeps_aa_contrast(string $rail): void {
        $scss = palette::scss((object) ['railcolor' => $rail]);
        $this->assertMatchesRegularExpression('~\$sf-on-rail: #[0-9a-f]{3,6};~i', $scss);
        preg_match('~\$sf-on-rail: (#[0-9a-f]+);~i', $scss, $match);
        $this->assertGreaterThanOrEqual(palette::MIN_CONTRAST, palette::contrast($match[1], $rail));
    }

    /**
     * Rail colours: default, very light, black and mid tones that neither white nor dark grey can be read on.
     *
     * @return array[]
     */
    public static function rail_colour_provider(): array {
        return [['#08265d'], ['#ffffff'], ['#000000'], ['#808080'], ['#777777'], ['#e0445a'], ['#0d8a8a']];
    }

    /**
     * The footer is dark navy unless chosen otherwise, and the accent colour is gold.
     */
    public function test_footer_and_accent_defaults(): void {
        $this->assertSame(palette::DEFAULTS['headingcolor'], palette::DEFAULTS['footercolor']);
        $this->assertSame('#f5b301', palette::DEFAULTS['accentcolor']);
        $scss = palette::scss((object) []);
        $this->assertStringContainsString('$sf-footer: #08265d;', $scss);
        $this->assertStringContainsString('$sf-on-footer: #ffffff;', $scss);
    }

    /**
     * The accent fills the progress of the bands only while it reads at 3:1 there, else the band text colour does.
     *
     * @dataProvider accent_provider
     * @param array $settings Theme settings.
     * @param string $onrail Expected fill on the flat band.
     * @param string $onscrim Expected fill on the shade over a picture.
     */
    public function test_accent_on_the_bands(array $settings, string $onrail, string $onscrim): void {
        $scss = palette::scss((object) $settings);
        $this->assertStringContainsString('$sf-accent-on-rail: ' . $onrail . ';', $scss);
        $this->assertStringContainsString('$sf-accent-on-scrim: ' . $onscrim . ';', $scss);
    }

    /**
     * Accent and band colours: the defaults, a light band, a mid tone band and a dark accent.
     *
     * @return array[]
     */
    public static function accent_provider(): array {
        return [
            'defaults' => [[], '#f5b301', '#f5b301'],
            'white band' => [['railcolor' => '#ffffff'], '#212529', '#f5b301'],
            'blue band' => [['railcolor' => '#0d6efd'], '#ffffff', '#f5b301'],
            'dark accent' => [['accentcolor' => '#08265d'], '#ffffff', '#ffffff'],
            // Reads on the shade over a white picture, and vanishes over a black one.
            'black accent' => [['accentcolor' => '#000000'], '#ffffff', '#ffffff'],
        ];
    }

    /**
     * The shade over a picture is strong enough for white text, and for the default accent as a graphic, on white.
     */
    public function test_band_scrim_contrast(): void {
        $this->assertSame(1, preg_match('/\$sf-band-scrim: (0\.\d+);/', palette::scss((object) []), $found));
        $channel = (int) round(255 * (1 - (float) $found[1]));
        $overwhite = sprintf('#%02x%02x%02x', $channel, $channel, $channel);
        $this->assertGreaterThanOrEqual(palette::MIN_CONTRAST, palette::contrast('#ffffff', $overwhite));
        $this->assertGreaterThanOrEqual(3, palette::contrast(palette::DEFAULTS['accentcolor'], $overwhite));
    }

    /**
     * The progress of the side menu takes the accent on dark panels only: never gold on a white one.
     */
    public function test_accent_on_the_side_menu(): void {
        $light = palette::panel((object) []);
        $this->assertSame($light['light']['activetext'], $light['light']['progress']);
        $this->assertSame('#f5b301', $light['dark']['progress']);
        $colour = palette::panel((object) ['railstyle' => 'colour']);
        $this->assertSame('#f5b301', $colour['light']['progress']);
        $white = palette::panel((object) ['railstyle' => 'colour', 'railcolor' => '#ffffff']);
        $this->assertSame($white['light']['activetext'], $white['light']['progress']);
    }

    /**
     * The side menu panel is light unless the colour style is chosen.
     */
    public function test_panel_style(): void {
        foreach ([[], ['railstyle' => 'light'], ['railstyle' => 'nonsense']] as $settings) {
            $scss = palette::scss((object) $settings);
            $this->assertStringContainsString('$sf-panel-bg: #ffffff;', $scss);
        }
        $scss = palette::scss((object) ['railstyle' => 'colour']);
        $this->assertStringContainsString('$sf-panel-bg: #08265d;', $scss);
        $this->assertStringContainsString('$sf-panel-text: #ffffff;', $scss);
        $this->assertStringContainsString('$sf-panel-dark-bg: #08265d;', $scss);
        $this->assertStringContainsString('$sf-rail: #08265d;', $scss);
    }

    /**
     * Every text of the panel holds 4.5:1 on its surface, in both styles and colour modes, whatever the colours.
     *
     * @dataProvider panel_colour_provider
     * @param string $colour Colour used as brand colour and as side menu colour.
     */
    public function test_panel_keeps_aa_contrast(string $colour): void {
        foreach (['light', 'colour'] as $style) {
            $scss = palette::scss((object) ['railstyle' => $style, 'maincolor' => $colour, 'railcolor' => $colour]);
            foreach (['', 'dark-'] as $mode) {
                $value = function (string $name) use ($scss, $mode): string {
                    $pattern = '/\$sf-panel-' . $mode . $name . ': (#[0-9a-f]{3,6});/i';
                    $this->assertSame(1, preg_match($pattern, $scss, $found), $mode . $name);
                    return $found[1];
                };
                $pairs = [['text', 'bg'], ['text', 'hover'], ['activetext', 'activebg'], ['activetext', 'bg']];
                foreach ($pairs as [$text, $background]) {
                    $ratio = palette::contrast($value($text), $value($background));
                    // The progress bar uses the active text colour on the surface: a graphic needs 3:1.
                    $min = [$text, $background] === ['activetext', 'bg'] ? 3 : palette::MIN_CONTRAST;
                    $this->assertGreaterThanOrEqual($min, $ratio, "$style $mode$text on $mode$background");
                }
            }
        }
    }

    /**
     * Colours that are hard to read on or with.
     *
     * @return array[]
     */
    public static function panel_colour_provider(): array {
        return [['#0d6efd'], ['#ffffff'], ['#ffff00'], ['#000000'], ['#808080'], ['#777777'], ['#e0445a'], ['#0d8a8a'],
            ['#08265d']];
    }
}
