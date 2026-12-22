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
 * Tests for the accessibility bar printed by the renderer of theme_sisface.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_sisface;

use theme_sisface\local\a11y\renderer_support;

/**
 * Where and when the bar is printed.
 *
 * @covers \theme_sisface\local\a11y\renderer_support
 * @covers \theme_sisface\output\core_renderer
 */
final class a11y_renderer_test extends \advanced_testcase {
    /**
     * A new page of the site with its renderer.
     *
     * @param string $theme Theme name.
     * @param string $layout Page layout.
     * @param string $path Local path of the page.
     * @return array The page and its renderer.
     */
    private function page(string $theme = 'sisface', string $layout = 'standard', string $path = '/index.php'): array {
        global $PAGE, $OUTPUT;
        $PAGE = new \moodle_page();
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_url($path);
        $PAGE->force_theme($theme);
        $PAGE->set_pagelayout($layout);
        $OUTPUT = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        return [$PAGE, $OUTPUT];
    }

    /**
     * Everything the renderer adds around a page.
     *
     * @param \core_renderer $output Renderer.
     * @return string HTML.
     */
    private function everything($output): string {
        return $output->standard_top_of_body_html() . $output->navbar_plugin_output() . $output->standard_end_of_body_html();
    }

    /**
     * The site of these tests: the local plugin, when the code is on disk, is off.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('enabled', 0, 'local_sisaccessibility');
        $this->setUser($this->getDataGenerator()->create_user());
    }

    /**
     * The early snippet, the icon and the mount point, each one once, and the module is called.
     */
    public function test_prints_the_bar_once(): void {
        [$page, $output] = $this->page();
        $this->assertInstanceOf(\theme_sisface\output\core_renderer::class, $output);
        $top = $output->standard_top_of_body_html();
        $this->assertStringContainsString('theme_sisface:a11y:v1:', $top);
        $this->assertStringContainsString('id="sf-a11y-filters"', $top);
        $this->assertStringContainsString('id="sf-a11y-navbar-launcher"', $output->navbar_plugin_output());
        $this->assertStringContainsString('id="sf-a11y-root"', $output->standard_end_of_body_html());
        $this->assertStringContainsString('theme_sisface/a11y/init', $page->requires->get_end_code());

        $this->assertStringNotContainsString('theme_sisface:a11y:v1:', $output->standard_top_of_body_html());
        $this->assertStringNotContainsString('sf-a11y', $output->navbar_plugin_output());
        $this->assertStringNotContainsString('sf-a11y-root', $output->standard_end_of_body_html());
    }

    /**
     * With the floating placement the top bar has no icon.
     */
    public function test_floating_placement_has_no_icon(): void {
        set_config('a11yplacement', 'floating', 'theme_sisface');
        [, $output] = $this->page();
        $this->assertStringNotContainsString('sf-a11y-navbar-launcher', $output->navbar_plugin_output());
        $this->assertStringContainsString('id="sf-a11y-root"', $output->standard_end_of_body_html());
    }

    /**
     * The disabled setting silences the bar.
     */
    public function test_disabled_setting(): void {
        set_config('a11yenabled', 0, 'theme_sisface');
        [, $output] = $this->page();
        $this->assertStringNotContainsString('sf-a11y', $this->everything($output));
    }

    /**
     * The installed and enabled local plugin keeps its own bar: the theme prints nothing.
     */
    public function test_local_plugin_wins(): void {
        $this->assertTrue(renderer_support::plugin_is_active(true, false), 'Never saved counts as enabled.');
        $this->assertTrue(renderer_support::plugin_is_active(true, '1'));
        $this->assertFalse(renderer_support::plugin_is_active(true, '0'));
        $this->assertFalse(renderer_support::plugin_is_active(false, false));
        $this->assertFalse(renderer_support::plugin_is_active(false, '1'));

        if (\core_component::get_component_directory('local_sisaccessibility') === null) {
            return;
        }
        set_config('version', 2026101800, 'local_sisaccessibility');
        set_config('enabled', 1, 'local_sisaccessibility');
        [, $output] = $this->page();
        $this->assertStringNotContainsString('sf-a11y', $this->everything($output));
        unset_config('enabled', 'local_sisaccessibility');
        [, $output] = $this->page();
        $this->assertStringNotContainsString('sf-a11y', $this->everything($output));
    }

    /**
     * Nothing of the bar with another theme.
     */
    public function test_other_theme_has_no_bar(): void {
        [, $output] = $this->page('boost');
        $this->assertStringNotContainsString('sf-a11y', $this->everything($output));
    }

    /**
     * Layouts without the bar, and the secure layout, which keeps it.
     */
    public function test_layouts(): void {
        foreach (['embedded', 'print', 'popup', 'maintenance'] as $layout) {
            [, $output] = $this->page('sisface', $layout);
            $this->assertStringNotContainsString('sf-a11y', $this->everything($output), $layout);
        }
        foreach (['secure', 'login'] as $layout) {
            [, $output] = $this->page('sisface', $layout);
            $this->assertStringContainsString('id="sf-a11y-root"', $output->standard_end_of_body_html(), $layout);
        }
    }

    /**
     * Login and administration pages and courses may be left out.
     */
    public function test_policy_settings(): void {
        set_config('a11yshowlogin', 0, 'theme_sisface');
        [, $output] = $this->page('sisface', 'login', '/login/index.php');
        $this->assertStringNotContainsString('sf-a11y', $this->everything($output));
        set_config('a11yshowadmin', 0, 'theme_sisface');
        [, $output] = $this->page('sisface', 'admin', '/admin/search.php');
        $this->assertStringNotContainsString('sf-a11y', $this->everything($output));
        set_config('a11yexcludedcourses', (string) SITEID, 'theme_sisface');
        [, $output] = $this->page();
        $this->assertStringNotContainsString('sf-a11y', $this->everything($output));
    }

    /**
     * Nothing that reaches the browser names the plugin, its logos or a website of the authors. The one exception is
     * the address of the authors in the services_ strings, shown to administrators in the support card.
     */
    public function test_nothing_sent_to_the_browser_carries_the_plugin_brand(): void {
        $root = dirname(__DIR__);
        $files = array_merge(
            glob($root . '/amd/src/a11y/*.js'),
            glob($root . '/templates/a11y/*.mustache'),
            [$root . '/scss/components/_a11y.scss', $root . '/lang/en/theme_sisface.php',
                $root . '/lang/pt_br/theme_sisface.php']
        );
        $this->assertNotEmpty(glob($root . '/amd/src/a11y/*.js'));
        [, $output] = $this->page();
        $contents = [$this->everything($output)];
        foreach ($files as $file) {
            $contents[] = file_get_contents($file);
        }
        foreach ($contents as $content) {
            foreach (['local_sisaccessibility', 'sis-logo', 'sis-a11y', 'gfarias-logo'] as $forbidden) {
                $this->assertStringNotContainsStringIgnoringCase($forbidden, $content);
            }
            // The support card of the administration, asked for by the owner, names the website in its own strings.
            $rest = preg_replace('~^\$string\[.services_\w+.\] = .*$~m', '', $content);
            $this->assertStringNotContainsStringIgnoringCase('gfarias.com', $rest);
        }
    }
}
