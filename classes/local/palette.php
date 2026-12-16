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
 * Colour settings of the theme: defaults, validation, WCAG contrast and the SCSS they produce.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class palette {
    /** @var string[] Default colour of every colour setting. */
    public const DEFAULTS = [
        'maincolor' => '#0d6efd',
        'navbarcolor' => '#0d6efd',
        'headingcolor' => '#08265d',
        'sectioncolor' => '#f1f7ff',
        'ctacolor' => '#1e2e5c',
        'footercolor' => '#08265d',
        'bottombarcolor' => '#18181b',
        'railcolor' => '#08265d',
        'pagecolor' => '#eef3fa',
        'accentcolor' => '#f5b301',
    ];

    /** @var string Second end of the banner button gradient for the default brand colour, as in the design. */
    public const DEFAULT_BUTTON_END = '#0053db';

    /** @var string Darkest stop of the default banner gradient, which the banner text colours are checked against. */
    public const HERO_BACKGROUND = '#dceaff';

    /** @var string Supporting text colour of the design: 5.9:1 on white. Not configurable. */
    public const MUTED = '#4c6384';

    /** @var string Text colour used on light backgrounds. */
    public const DARK_TEXT = '#212529';

    /** @var string Text colour used on dark backgrounds. */
    public const LIGHT_TEXT = '#ffffff';

    /** @var float Minimum contrast ratio for text (WCAG 2.1 AA). */
    public const MIN_CONTRAST = 4.5;

    /** @var float Minimum contrast ratio for graphics, such as the fill of a progress bar. */
    public const MIN_GRAPHIC_CONTRAST = 3;

    /** @var float Black laid over the course image behind the text of the band: white holds 4.5:1 over any picture. */
    public const BAND_SCRIM = 0.6;

    /** @var string[] Surfaces of the light side menu in the light scheme: neutral, whatever the brand colour. */
    private const PANEL_LIGHT = ['bg' => '#ffffff', 'text' => '#2b3140', 'border' => '#e2e6ee', 'hover' => '#f1f3f7'];

    /** @var string[] Its counterpart in the dark colour mode, on the raised surface of Boost (gray-800). */
    private const PANEL_DARK = ['bg' => '#343a40', 'text' => '#dee2e6', 'border' => '#495057', 'hover' => '#3f464d'];

    /**
     * Whether a value is a hex colour, #rgb or #rrggbb.
     *
     * @param mixed $value
     * @return bool
     */
    public static function is_valid(mixed $value): bool {
        return is_string($value) && preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/Di', $value) === 1;
    }

    /**
     * Returns the configured colour for a setting, or its default when missing or invalid.
     *
     * @param \stdClass $settings Theme settings.
     * @param string $key Setting name, a key of {@see self::DEFAULTS}.
     * @return string Hex colour.
     */
    public static function value(\stdClass $settings, string $key): string {
        $value = $settings->{$key} ?? null;
        return self::is_valid($value) ? $value : self::DEFAULTS[$key];
    }

    /**
     * Returns the text colour that keeps AA contrast on a background.
     *
     * @param string $hex Background colour.
     * @return string White when its contrast with the background is at least 4.5:1, otherwise dark grey.
     */
    public static function text_on(string $hex): string {
        $white = self::contrast($hex, self::LIGHT_TEXT);
        return $white >= self::MIN_CONTRAST ? self::LIGHT_TEXT : self::DARK_TEXT;
    }

    /**
     * Returns a text colour that reads on a background: the wanted one when it holds 4.5:1, else the text colour for
     * that background, else black or white, whichever reads better (one of them always holds 4.5:1).
     *
     * @param string $wanted Wanted text colour.
     * @param string $background Background colour.
     * @return string Hex colour.
     */
    public static function readable(string $wanted, string $background): string {
        if (self::contrast($wanted, $background) >= self::MIN_CONTRAST) {
            return $wanted;
        }
        $fallback = self::text_on($background);
        if (self::contrast($fallback, $background) >= self::MIN_CONTRAST) {
            return $fallback;
        }
        return self::contrast('#000000', $background) >= self::contrast('#ffffff', $background) ? '#000000' : '#ffffff';
    }

    /**
     * Returns a link colour that reads on a background, darkening the colour in 5% steps if needed.
     *
     * @param string $hex Wanted link colour.
     * @param string $background Background colour.
     * @return string The colour itself when it passes, otherwise the first darker colour that does.
     */
    public static function link_on(string $hex, string $background): string {
        if (self::contrast($hex, $background) >= self::MIN_CONTRAST) {
            return $hex;
        }
        [$h, $s, $l] = self::rgb_to_hsl(self::rgb($hex));
        while ($l > 0) {
            $l = max(0, $l - 0.05);
            $candidate = self::hsl_to_hex($h, $s, $l);
            if (self::contrast($candidate, $background) >= self::MIN_CONTRAST) {
                return $candidate;
            }
        }
        return self::hsl_to_hex($h, $s, 0);
    }

    /**
     * Returns the colours of the side menu panel, in the light and dark colour modes.
     *
     * The light style (setting railstyle, the default) is neutral with the brand colour marking the active entry. The
     * colour style uses the side menu colour and does not change with the colour mode.
     *
     * @param \stdClass $settings Theme settings.
     * @return array[] Keys light and dark, each with bg, text, border, hover, activebg and activetext (hex).
     */
    public static function panel(\stdClass $settings): array {
        if (($settings->railstyle ?? '') === 'colour') {
            $bg = self::value($settings, 'railcolor');
            $text = self::readable(self::text_on($bg), $bg);
            $shade = $text === self::LIGHT_TEXT ? '#000000' : self::LIGHT_TEXT;
            $active = self::mix($shade, $bg, 0.24);
            $panel = [
                'bg' => $bg,
                'text' => $text,
                'border' => self::mix($text, $bg, 0.16),
                'hover' => self::mix($shade, $bg, 0.16),
                'activebg' => $active,
                'activetext' => self::readable($text, $active),
            ];
            $panel['progress'] = self::accent_on($settings, $bg, $panel['activetext']);
            return ['light' => $panel, 'dark' => $panel];
        }
        $main = self::value($settings, 'maincolor');
        $light = self::mix($main, self::PANEL_LIGHT['bg'], 0.12);
        $dark = self::mix($main, self::PANEL_DARK['bg'], 0.25);
        $panels = [
            'light' => self::PANEL_LIGHT + ['activebg' => $light, 'activetext' => self::link_on($main, $light)],
            'dark' => self::PANEL_DARK + ['activebg' => $dark, 'activetext' => self::lighten_on($main, $dark)],
        ];
        foreach ($panels as $mode => $panel) {
            // No accent on a white surface: it is for dark ones.
            $panels[$mode]['progress'] = $mode === 'dark'
                ? self::accent_on($settings, $panel['bg'], $panel['activetext'])
                : $panel['activetext'];
        }
        return $panels;
    }

    /**
     * The accent colour, where it reads as a graphic on a background, else another colour.
     *
     * @param \stdClass $settings Theme settings.
     * @param string $background Colour behind the graphic.
     * @param string $fallback Colour used when the accent does not reach 3:1.
     * @return string Hex colour.
     */
    public static function accent_on(\stdClass $settings, string $background, string $fallback): string {
        $accent = self::value($settings, 'accentcolor');
        return self::contrast($accent, $background) >= self::MIN_GRAPHIC_CONTRAST ? $accent : $fallback;
    }

    /**
     * The counterpart of link_on() for dark backgrounds: lightens the colour in 5% steps until it reads.
     *
     * @param string $hex Wanted colour.
     * @param string $background Background colour.
     * @return string The colour itself when it passes, otherwise the first lighter colour that does, at most white.
     */
    private static function lighten_on(string $hex, string $background): string {
        [$h, $s, $l] = self::rgb_to_hsl(self::rgb($hex));
        $candidate = $hex;
        while (self::contrast($candidate, $background) < self::MIN_CONTRAST && $l < 1) {
            $l = min(1.0, $l + 0.05);
            $candidate = self::hsl_to_hex($h, $s, $l);
        }
        return $candidate;
    }

    /**
     * Mixes two colours into an opaque one, so that the contrast is checked on the colour the page shows.
     *
     * @param string $colour Colour laid on top.
     * @param string $base Colour below.
     * @param float $share Share of the top colour, 0 to 1.
     * @return string
     */
    private static function mix(string $colour, string $base, float $share): string {
        $mixed = array_map(
            fn(int $top, int $bottom): int => (int) round($top * $share + $bottom * (1 - $share)),
            self::rgb($colour),
            self::rgb($base)
        );
        return sprintf('#%02x%02x%02x', ...$mixed);
    }

    /**
     * Returns the three stops of the call to action gradient and the text colour that holds AA contrast on all of them.
     *
     * The stops go from the configured colour to lighter shades. Text is white when white holds 4.5:1 on the colour,
     * else dark grey when that holds it. A mid-tone colour that fits neither is darkened until white does, because
     * neither text colour could be read on it. With white text the lighter stops stop getting lighter at the last
     * shade that still holds 4.5:1, so the lightest stop is never the one that fails.
     *
     * @param string $base Configured colour, hex.
     * @return array Keys stops (three hex colours, first to last) and text (hex).
     */
    public static function cta_gradient(string $base): array {
        $text = self::text_on($base);
        if (self::contrast($base, $text) < self::MIN_CONTRAST) {
            $base = self::link_on($base, self::LIGHT_TEXT);
            $text = self::LIGHT_TEXT;
        }
        [$h, $s, $l] = self::rgb_to_hsl(self::rgb($base));
        $stops = [$base];
        foreach ([0.07, 0.16] as $step) {
            $lightness = min(1.0, $l + $step);
            $candidate = self::hsl_to_hex($h, $s, $lightness);
            // Lighter shades only lose contrast against white text; step back until it holds.
            while ($text === self::LIGHT_TEXT && $lightness > $l && self::contrast($candidate, $text) < self::MIN_CONTRAST) {
                $lightness = max($l, $lightness - 0.01);
                $candidate = self::hsl_to_hex($h, $s, $lightness);
            }
            $stops[] = $candidate;
        }
        return ['stops' => $stops, 'text' => $text];
    }

    /**
     * Returns the two ends of the banner button gradient and the text colour that holds AA contrast on both.
     *
     * The gradient goes from the brand colour to a darker shade, which is the colour of the design for the default brand
     * colour. A brand colour that fits neither text colour is darkened until white does. With dark text, which a light
     * brand colour needs, the second end gets lighter instead, because a darker one would lose the contrast.
     *
     * @param string $base Brand colour, hex.
     * @return array Keys start, end and text (hex colours).
     */
    public static function button_gradient(string $base): array {
        $text = self::text_on($base);
        if (self::contrast($base, $text) < self::MIN_CONTRAST) {
            $base = self::link_on($base, self::LIGHT_TEXT);
            $text = self::LIGHT_TEXT;
        }
        if (strtolower($base) === self::DEFAULTS['maincolor']) {
            return ['start' => $base, 'end' => self::DEFAULT_BUTTON_END, 'text' => $text];
        }
        [$h, $s, $l] = self::rgb_to_hsl(self::rgb($base));
        $end = self::hsl_to_hex($h, $s, $text === self::LIGHT_TEXT ? max(0.0, $l - 0.09) : min(1.0, $l + 0.09));
        return ['start' => $base, 'end' => $end, 'text' => $text];
    }

    /**
     * Returns the SCSS variables that carry the palette into the stylesheet.
     *
     * @param \stdClass $settings Theme settings.
     * @return string
     */
    public static function scss(\stdClass $settings): string {
        $scss = '';
        $colours = [];
        foreach (array_keys(self::DEFAULTS) as $key) {
            $colours[$key] = self::value($settings, $key);
            $name = str_replace('color', '', $key);
            $scss .= '$sf-' . $name . ': ' . $colours[$key] . ";\n";
            if ($name !== 'cta') {
                // The call to action text colour is chosen below, against every stop of its gradient.
                $on = self::text_on($colours[$key]);
                // The side menu and the dashboard band carry much text: a mid tone that neither white nor dark grey
                // can be read on gets black or white.
                $on = $name === 'rail' ? self::readable($on, $colours[$key]) : $on;
                $scss .= '$sf-on-' . $name . ': ' . $on . ";\n";
            }
        }
        // The progress fill of the bands: over the flat rail colour, and over the shade of a course image, taken as if
        // the image were white, the worst case.
        $onrail = self::readable(self::text_on($colours['railcolor']), $colours['railcolor']);
        $scss .= '$sf-accent-on-rail: ' . self::accent_on($settings, $colours['railcolor'], $onrail) . ";\n";
        $shade = self::mix('#000000', self::LIGHT_TEXT, self::BAND_SCRIM);
        $onscrim = self::accent_on($settings, $shade, self::LIGHT_TEXT);
        // Over a black picture the shade is black: the fill has to read there too.
        $onscrim = self::contrast($onscrim, '#000000') >= self::MIN_GRAPHIC_CONTRAST ? $onscrim : self::LIGHT_TEXT;
        $scss .= '$sf-accent-on-scrim: ' . $onscrim . ";\n";
        $scss .= '$sf-band-scrim: ' . self::BAND_SCRIM . ";\n";
        foreach (self::panel($settings) as $mode => $panel) {
            $prefix = $mode === 'dark' ? '$sf-panel-dark-' : '$sf-panel-';
            foreach ($panel as $name => $colour) {
                $scss .= $prefix . $name . ': ' . $colour . ";\n";
            }
        }
        $cta = self::cta_gradient($colours['ctacolor']);
        $scss .= '$sf-cta-start: ' . $cta['stops'][0] . ";\n";
        $scss .= '$sf-cta-mid: ' . $cta['stops'][1] . ";\n";
        $scss .= '$sf-cta-end: ' . $cta['stops'][2] . ";\n";
        $scss .= '$sf-on-cta: ' . $cta['text'] . ";\n";
        // Headings and supporting text on the section background fall back to its text colour when they would fail.
        $scss .= '$sf-heading-on-section: ' . self::readable($colours['headingcolor'], $colours['sectioncolor']) . ";\n";
        $scss .= '$sf-muted-on-section: ' . self::readable(self::MUTED, $colours['sectioncolor']) . ";\n";
        $button = self::button_gradient($colours['maincolor']);
        $scss .= '$sf-hero-btn-start: ' . $button['start'] . ";\n";
        $scss .= '$sf-hero-btn-end: ' . $button['end'] . ";\n";
        $scss .= '$sf-on-hero-btn: ' . $button['text'] . ";\n";
        // Title and text of the banner sit on the light gradient or on the panel (95% white, so #f2f2f2 over a black
        // picture); both are lighter than the darkest stop of the gradient, so what reads on that stop reads on them too.
        $scss .= '$sf-hero-title: ' . self::readable($colours['headingcolor'], self::HERO_BACKGROUND) . ";\n";
        $scss .= '$sf-hero-text: ' . self::readable(self::MUTED, self::HERO_BACKGROUND) . ";\n";
        $scss .= '$sf-link-on-section: ' . self::link_on($colours['maincolor'], $colours['sectioncolor']) . ";\n";
        $scss .= '$sf-link-on-light: ' . self::link_on($colours['maincolor'], '#ffffff') . ";\n";
        $scss .= '$primary: ' . $colours['maincolor'] . ";\n";
        // Page links sit on white and on the page background; the brand colour stays on buttons and bars.
        $link = self::link_on($colours['maincolor'], $colours['pagecolor']);
        $scss .= '$link-color: ' . self::link_on($link, '#ffffff') . ";\n";
        $scss .= '$sf-page-bg: ' . $colours['pagecolor'] . ";\n";
        $scss .= '$sf-muted-on-page: ' . self::readable(self::MUTED, $colours['pagecolor']) . ";\n";
        return $scss;
    }

    /**
     * Returns the WCAG contrast ratio between two colours.
     *
     * @param string $first Hex colour.
     * @param string $second Hex colour.
     * @return float Ratio from 1 to 21.
     */
    public static function contrast(string $first, string $second): float {
        $a = self::luminance($first);
        $b = self::luminance($second);
        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }

    /**
     * Returns the WCAG relative luminance of a colour.
     *
     * @param string $hex Hex colour.
     * @return float
     */
    private static function luminance(string $hex): float {
        $channels = array_map(function (int $value): float {
            $value /= 255;
            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));
        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    /**
     * Splits a hex colour into its channels.
     *
     * @param string $hex #rgb or #rrggbb.
     * @return int[] Red, green and blue from 0 to 255.
     */
    private static function rgb(string $hex): array {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    /**
     * Converts channels to hue, saturation and lightness.
     *
     * @param int[] $rgb Red, green and blue from 0 to 255.
     * @return float[] Hue 0 to 360, saturation and lightness 0 to 1.
     */
    private static function rgb_to_hsl(array $rgb): array {
        [$r, $g, $b] = array_map(fn($v) => $v / 255, $rgb);
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;
        if ($max === $min) {
            return [0.0, 0.0, $l];
        }
        $d = $max - $min;
        $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
        if ($max === $r) {
            $h = ($g - $b) / $d + ($g < $b ? 6 : 0);
        } else if ($max === $g) {
            $h = ($b - $r) / $d + 2;
        } else {
            $h = ($r - $g) / $d + 4;
        }
        return [$h * 60, $s, $l];
    }

    /**
     * Converts hue, saturation and lightness to a #rrggbb colour.
     *
     * @param float $h Hue 0 to 360.
     * @param float $s Saturation 0 to 1.
     * @param float $l Lightness 0 to 1.
     * @return string
     */
    private static function hsl_to_hex(float $h, float $s, float $l): string {
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;
        $sector = (int) floor($h / 60) % 6;
        $rgb = [[$c, $x, 0], [$x, $c, 0], [0, $c, $x], [0, $x, $c], [$x, 0, $c], [$c, 0, $x]][$sector];
        return sprintf('#%02x%02x%02x', ...array_map(fn($v) => (int) round(($v + $m) * 255), $rgb));
    }
}
