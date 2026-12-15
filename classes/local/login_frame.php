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

use theme_sisface\output\core_renderer;

/**
 * Data of the login frame: the model, the background, the logo and the page specific texts.
 *
 * The frame replaces Boost's two-column login layout. The forms inside it stay the native ones.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class login_frame {
    /** @var string[] The models: a card in the middle, a card on the left and a screen split in two halves. */
    public const VARIANTS = ['centre', 'left', 'split'];

    /** @var string Background colour used when the setting is empty or invalid. */
    public const DEFAULT_BACKGROUND_COLOUR = '#a6cbf7';

    /**
     * Returns a valid model name.
     *
     * @param mixed $value Stored setting value.
     * @return string One of {@see self::VARIANTS}; the centre model for anything else.
     */
    public static function variant(mixed $value): string {
        return is_string($value) && in_array($value, self::VARIANTS, true) ? $value : 'centre';
    }

    /**
     * Returns the template context of the frame.
     *
     * @param \theme_config $theme Theme configuration, for the settings and the uploaded files.
     * @param core_renderer $output Renderer of the page.
     * @param string $pagetype Page type, for example login-index.
     * @return array Keys variant, backgroundurl, backgroundcss (the same address for a CSS custom property), bgcolor,
     *               logourl, sitename, issignup, recoverytitle (visible h1 of the recovery page), hiddentitle (the
     *               page title, for a visually hidden h1 everywhere else) and instructions.
     */
    public static function context(\theme_config $theme, core_renderer $output, string $pagetype): array {
        global $CFG, $PAGE, $SITE;

        $variant = self::variant($theme->settings->loginvariant ?? null);
        $background = $theme->setting_file_url('loginbg_' . $variant, 'loginbg_' . $variant);
        $backgroundurl = $background
            ? (string) $background
            : $output->image_url('login_' . $variant, 'theme_sisface')->out(false);

        $colour = $theme->settings->loginbgcolor ?? null;
        $bgcolor = palette::is_valid($colour) ? $colour : self::DEFAULT_BACKGROUND_COLOUR;

        $logo = $output->login_logo_url();

        $issignup = $pagetype === 'login-signup';
        $instructions = trim((string) ($CFG->auth_instructions ?? ''));
        if ($instructions !== '' && !$issignup) {
            $instructions = format_text($instructions, FORMAT_MOODLE, [
                'context' => \context_system::instance(),
                'overflowdiv' => true,
            ]);
        } else {
            $instructions = '';
        }

        // The frame prints one h1. The layout runs before the content exists, so it cannot know whether the native
        // content has its own; the stylesheet hides the frame's h1 when it does (see _login.scss).
        $recovery = $pagetype === 'login-forgot_password';
        $hidden = $recovery ? '' : (trim(strip_tags((string) $PAGE->title)) ?: trim(strip_tags((string) $PAGE->heading)));

        return [
            'variant' => $variant,
            'backgroundurl' => $backgroundurl,
            'backgroundcss' => self::css_url($backgroundurl),
            'bgcolor' => $bgcolor,
            'logourl' => $logo ? $logo->out(false) : '',
            'sitename' => trim(strip_tags(format_string($SITE->fullname, true, [
                'context' => \context_course::instance(SITEID),
                'escape' => false,
            ]))),
            'issignup' => $issignup,
            'recoverytitle' => $recovery ? get_string('passwordforgotten') : '',
            'hiddentitle' => $hidden,
            'instructions' => $instructions,
        ];
    }

    /**
     * Returns the value of the CSS custom property that carries a background image.
     *
     * Characters that could end the url() or the style attribute are percent-encoded.
     *
     * @param string $url Image address.
     * @return string For example url("https://example.com/a.png").
     */
    public static function css_url(string $url): string {
        $encoded = strtr($url, [
            '"' => '%22', "'" => '%27', '(' => '%28', ')' => '%29', '\\' => '%5C', ';' => '%3B',
            '<' => '%3C', '>' => '%3E', "\n" => '%0A', "\r" => '%0D', "\t" => '%09', ' ' => '%20',
        ]);
        return 'url("' . $encoded . '")';
    }
}
