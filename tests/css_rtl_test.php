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

/**
 * Tests that the right-to-left stylesheet of theme_sisface keeps every rule of the left-to-right one.
 *
 * Core flips the stylesheet through a CSS parser that does not know every at-rule of current browsers.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::theme_sisface_process_css
 * @covers     ::theme_sisface_process_css_tree
 */
final class css_rtl_test extends \advanced_testcase {
    /**
     * Compiles the stylesheet of the theme (Boost's preset and the theme's partials) through core's post processing.
     *
     * The styles.css files of core and of installed plugins are left out: core's parser also drops some of their own
     * syntax (nested rules, rgb() with a slash), which no theme can prevent.
     *
     * @param bool $rtl Right-to-left.
     * @return string CSS.
     */
    private function css(bool $rtl): string {
        $theme = \theme_config::load('sisface');
        $theme->force_svg_use(true);
        $theme->plugins_exclude_sheets = true;
        $theme->set_rtl_mode($rtl);
        return $theme->get_css_content();
    }

    /**
     * The shape of a stylesheet: each block that has declarations, with the at-rules around it. The theme's own blocks
     * and the container queries also carry their number of declarations.
     *
     * Flipping changes properties and values, never this. Elsewhere in Bootstrap the number does change, in every
     * theme: its right-to-left directives remove some declarations and core's parser drops empty custom properties.
     *
     * @param string $css CSS.
     * @return string[]
     */
    private function outline(string $css): array {
        // Comments and strings may hold braces and semicolons.
        $css = preg_replace('~/\*.*?\*/~s', '', $css);
        preg_match_all('~"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'|[{};]|[^{};"\']+~s', $css, $matches);
        $stack = [];
        $count = [0];
        $text = '';
        $outline = [];
        foreach ($matches[0] as $token) {
            if ($token === '{') {
                $stack[] = strtolower(preg_replace('/[\s"\']+/', '', $text));
                $count[] = 0;
                $text = '';
            } else if ($token === ';' || $token === '}') {
                if (trim($text) !== '') {
                    $count[count($count) - 1]++;
                }
                $text = '';
                if ($token === '}') {
                    $declarations = array_pop($count);
                    if ($declarations) {
                        $block = implode(' > ', $stack);
                        $outline[] = preg_match('/sf-|@container/', $block) ? $block . ' #' . $declarations : $block;
                    }
                    array_pop($stack);
                }
            } else {
                $text .= $token;
            }
        }
        return $outline;
    }

    /**
     * No rule is lost by the flip or moved out of its at-rule, and the theme's rules keep every declaration.
     */
    public function test_rtl_keeps_every_rule(): void {
        $this->resetAfterTest();
        $ltr = $this->outline($this->css(false));
        $rtl = $this->outline($this->css(true));
        // The theme has container queries to protect.
        $this->assertNotEmpty(preg_grep('/^@container.*#frontpage-course-list/', $ltr));
        // One way only: Bootstrap's right-to-left directives add a couple of rules of their own.
        $lost = array_values(array_diff($ltr, $rtl));
        $message = count($lost) . ' rules missing or out of place right-to-left.';
        $this->assertSame([], array_slice($lost, 0, 10), $message);
    }

    /**
     * The left-to-right stylesheet is not parsed again, and the flip is done inside container queries too.
     */
    public function test_flip_reaches_container_queries(): void {
        $this->resetAfterTest();
        $theme = \theme_config::load('sisface');
        $theme->set_rtl_mode(false);
        $css = '@container x (min-width:900px){.a{margin-left:1px}}.b{left:0}';
        $this->assertSame($css, theme_sisface_process_css($css, $theme));
        $this->assertNull($theme->get_css_tree_post_processor());

        $theme->set_rtl_mode(true);
        $tree = (new \core_cssparser(theme_sisface_process_css($css, $theme)))->parse();
        (new \core_rtlcss($tree))->flip();
        $theme->get_css_tree_post_processor()($tree, $theme);
        $this->assertSame(
            '@containerx(min-width:900px){.a{margin-right:1px;}}.b{right:0;}',
            preg_replace('/\s+/', '', $tree->render())
        );
    }
}
