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

use theme_sisface\local\login_texts;

/**
 * Tests for the heading and the subtitle of the login form.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \theme_sisface\local\login_texts
 */
final class login_texts_test extends \advanced_testcase {
    /** @var string The part of core/loginform that the theme changes. */
    private const CORE = '<div class="loginform"><h1 class="h2">Welcome back</h1>'
        . '<p class="text-muted mb-4">Log in to Demo</p><form></form></div>';

    /**
     * Without settings the form is exactly what core printed.
     */
    public function test_defaults_keep_core_markup(): void {
        $this->resetAfterTest();
        $this->assertSame(self::CORE, login_texts::apply(self::CORE, (object) [], 'Demo'));
        $settings = (object) ['loginheadingshow' => '1', 'loginheading' => '', 'loginsubtitleshow' => '1', 'loginsubtitle' => ''];
        $this->assertSame(self::CORE, login_texts::apply(self::CORE, $settings, 'Demo'));
    }

    /**
     * Custom texts replace the ones of core; the subtitle takes the name of the site, HTML tags are removed and special
     * characters are escaped.
     */
    public function test_custom_texts(): void {
        $this->resetAfterTest();
        $settings = (object) ['loginheading' => 'Hi <b>you</b> & "them"', 'loginsubtitle' => 'Enter {sitename} now'];
        $html = login_texts::apply(self::CORE, $settings, 'My Site');
        $this->assertStringContainsString('<h1 class="h2">Hi you &amp; &quot;them&quot;</h1>', $html);
        $this->assertStringContainsString('<p class="text-muted mb-4">Enter My Site now</p>', $html);
    }

    /**
     * A hidden heading stays for screen readers; a hidden subtitle is removed.
     */
    public function test_hidden_texts(): void {
        $this->resetAfterTest();
        $html = login_texts::apply(self::CORE, (object) ['loginheadingshow' => '0', 'loginsubtitleshow' => '0'], 'Demo');
        $this->assertStringContainsString('<h1 class="h2 visually-hidden">Welcome back</h1>', $html);
        $this->assertStringNotContainsString('Log in to Demo', $html);
        $this->assertStringContainsString('<form></form>', $html);

        $html = login_texts::apply(self::CORE, (object) ['loginheadingshow' => '0', 'loginheading' => 'Sign in'], 'Demo');
        $this->assertStringContainsString('<h1 class="h2 visually-hidden">Sign in</h1>', $html);
    }

    /**
     * Markup that is not the one of core is left alone.
     */
    public function test_unknown_markup_is_untouched(): void {
        $this->resetAfterTest();
        $other = '<div><h2>Another form</h2></div>';
        $settings = (object) ['loginheadingshow' => '0', 'loginsubtitleshow' => '0', 'loginheading' => 'X'];
        $this->assertSame($other, login_texts::apply($other, $settings, 'Demo'));
    }
}
