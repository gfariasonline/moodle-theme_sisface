<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Validated settings and anonymous browser scope.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_sisface\local\a11y;

use theme_sisface\local\palette;

/**
 * Settings boundary; no administrator-provided CSS or URLs reach the browser.
 */
final class configuration {
    /** @var string[] Bundled tool identifiers. */
    public const TOOLS = [
        'fontsize', 'bold', 'lineheight', 'letterspacing', 'dyslexia', 'links', 'headings',
        'monochrome', 'lowsaturation', 'highsaturation', 'highcontrast', 'lightcontrast',
        'darkcontrast', 'cursor', 'guide', 'animations',
        'hideimages', 'imagetooltips',
        'protanopia', 'deuteranopia', 'tritanopia', 'pausemedia', 'silencemedia',
    ];

    /** @var string[] Mutually exclusive colour tools, in the order the browser resolves conflicts. */
    public const COLOURS = [
        'monochrome', 'lowsaturation', 'highsaturation', 'highcontrast', 'lightcontrast', 'darkcontrast',
        'protanopia', 'deuteranopia', 'tritanopia',
    ];

    /** @var string[] Interface labels sent to the browser besides the tool names. */
    public const LABELS = [
        'title', 'open', 'close', 'reset', 'increase', 'decrease', 'status',
        'profilesgroup', 'contentgroup', 'visualgroup', 'colourgroup', 'toolsgroup',
        'language', 'language_en', 'language_pt_br',
        'profile_seizure_safe', 'profile_seizure_safe_desc',
        'profile_visually_impaired', 'profile_visually_impaired_desc', 'profile_adhd_friendly',
        'profile_adhd_friendly_desc', 'profile_cognitive_learning', 'profile_cognitive_learning_desc',
        'profile_dyslexia', 'profile_dyslexia_desc', 'profile_colour_blind', 'profile_colour_blind_desc',
        'profile_senior', 'profile_senior_desc', 'profile_motor', 'profile_motor_desc',
        'profile_night', 'profile_night_desc', 'shortcut_hint',
    ];

    /** @var string[] Where the launcher is shown: floating over the page or in the top navigation bar. */
    public const PLACEMENTS = ['floating', 'navbar'];

    /** @var string[] Allowed trigger positions. */
    public const POSITIONS = ['center-left', 'center-right', 'bottom-left', 'bottom-right', 'top-left', 'top-right'];

    /**
     * The settings of the theme (keys a11y*) in the format of normalise(). The theme has its own defaults (icon in the top
     * bar, button in the centre left, colours of the brand) and no settings for the size and the distances of the button.
     *
     * @param \stdClass $settings Settings of theme_sisface.
     * @return array Validated settings
     */
    public static function from_theme(\stdClass $settings): array {
        $raw = new \stdClass();
        foreach (
            ['enabled', 'showlogin', 'showadmin', 'persist', 'shortcut', 'excludedcourses', 'tools', 'placement',
                'position', 'mobileposition'] as $name
        ) {
            if (isset($settings->{'a11y' . $name})) {
                $raw->$name = $settings->{'a11y' . $name};
            }
        }
        if (!in_array($raw->placement ?? '', self::PLACEMENTS, true)) {
            $raw->placement = 'navbar';
        }
        foreach (['position', 'mobileposition'] as $name) {
            if (!in_array($raw->$name ?? '', self::POSITIONS, true)) {
                $raw->$name = 'center-right';
            }
        }
        $raw->colour = self::hex($settings->a11ycolour ?? '') ?? self::hex(palette::value($settings, 'maincolor'));
        $raw->textcolour = self::hex($settings->a11ytextcolour ?? '') ?? palette::text_on($raw->colour);
        return self::normalise($raw);
    }

    /**
     * A colour as six hexadecimal digits, the only form the browser takes.
     *
     * @param mixed $colour Stored value.
     * @return string|null Null when it is not a colour.
     */
    private static function hex(mixed $colour): ?string {
        if (!palette::is_valid($colour)) {
            return null;
        }
        return strlen($colour) === 4 ? '#' . $colour[1] . $colour[1] . $colour[2] . $colour[2] . $colour[3] . $colour[3] : $colour;
    }

    /**
     * Normalise stored settings, including values changed outside the settings UI.
     * @param \stdClass $raw Stored values
     * @return array Validated settings
     */
    public static function normalise(\stdClass $raw): array {
        $result = [];
        foreach (['enabled', 'showlogin', 'showadmin', 'persist', 'shortcut'] as $name) {
            $result[$name] = !isset($raw->$name) || (string) $raw->$name === '1';
        }
        $selected = isset($raw->tools) && is_string($raw->tools) ? explode(',', $raw->tools) : self::TOOLS;
        $result['tools'] = array_values(array_intersect(self::TOOLS, array_map('trim', $selected)));
        $result['placement'] = in_array($raw->placement ?? '', self::PLACEMENTS, true) ? $raw->placement : 'floating';
        foreach (['position', 'mobileposition'] as $name) {
            $result[$name] = in_array($raw->$name ?? '', self::POSITIONS, true) ? $raw->$name : 'center-right';
        }
        $result += self::dimensions($raw);
        $result += self::colours($raw);
        try {
            $result['excludedcourses'] = self::course_ids((string) ($raw->excludedcourses ?? ''));
        } catch (\invalid_parameter_exception $exception) {
            // Reject the entire malformed exclusion list; never coerce "123invalid" to course 123.
            $result['excludedcourses'] = [];
        }
        return $result;
    }

    /**
     * Validate launcher dimensions and offsets independently of the other settings.
     * @param \stdClass $raw Stored values
     * @return array Bounded sizes and offsets
     */
    private static function dimensions(\stdClass $raw): array {
        $result = [];
        $defaults = [
            'size' => 56,
            'mobilesize' => 56,
            'offsetx' => 20,
            'offsety' => 20,
            'mobileoffsetx' => 12,
            'mobileoffsety' => 12,
        ];
        foreach ($defaults as $name => $default) {
            $min = strpos($name, 'size') !== false ? 48 : 0;
            $max = $min === 48 ? 96 : 200;
            $value = filter_var($raw->$name ?? $default, FILTER_VALIDATE_INT);
            $result[$name] = $value === false ? $default : max($min, min($max, $value));
        }
        return $result;
    }

    /**
     * Validate the two launcher colours and preserve readable foreground contrast.
     * @param \stdClass $raw Stored values
     * @return array Validated colours
     */
    private static function colours(\stdClass $raw): array {
        $result = [];
        foreach (['colour' => '#0848CA', 'textcolour' => '#FFFFFF'] as $name => $default) {
            $value = $raw->$name ?? '';
            $result[$name] = is_string($value) && preg_match('/^#[a-f0-9]{6}$/iD', $value) ? $value : $default;
        }
        if (self::contrast_ratio($result['colour'], $result['textcolour']) < 4.5) {
            $result['textcolour'] = self::contrast_ratio($result['colour'], '#000000') >=
                self::contrast_ratio($result['colour'], '#FFFFFF') ? '#000000' : '#FFFFFF';
        }
        return $result;
    }

    /**
     * Parse course IDs without partial integer coercion.
     * @param string $raw Comma/whitespace separated positive IDs
     * @return int[] Unique IDs
     */
    public static function course_ids(string $raw): array {
        $ids = [];
        foreach (preg_split('/[\s,]+/', trim($raw), -1, PREG_SPLIT_NO_EMPTY) as $value) {
            if (!ctype_digit($value) || (int) $value < 1 || filter_var($value, FILTER_VALIDATE_INT) === false) {
                throw new \invalid_parameter_exception('Course IDs must be positive integers.');
            }
            $ids[] = (int) $value;
        }
        return array_values(array_unique($ids));
    }

    /**
     * Compute WCAG relative luminance contrast for validated hexadecimal colours.
     * @param string $first Six-digit hexadecimal colour
     * @param string $second Six-digit hexadecimal colour
     * @return float Contrast ratio from 1 to 21
     */
    public static function contrast_ratio(string $first, string $second): float {
        $luminance = static function (string $colour): float {
            $components = [];
            foreach ([1, 3, 5] as $offset) {
                $channel = hexdec(substr($colour, $offset, 2)) / 255;
                $components[] = $channel <= 0.04045 ? $channel / 12.92 : pow(($channel + 0.055) / 1.055, 2.4);
            }
            return 0.2126 * $components[0] + 0.7152 * $components[1] + 0.0722 * $components[2];
        };
        $a = $luminance($first);
        $b = $luminance($second);
        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }
}
