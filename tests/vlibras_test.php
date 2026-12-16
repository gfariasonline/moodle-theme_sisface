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

use theme_sisface\local\vlibras;

/**
 * Where VLibras is printed, and with which choices.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \theme_sisface\local\vlibras
 * @covers     \theme_sisface\output\core_renderer
 */
final class vlibras_test extends \advanced_testcase {
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('enabled', 0, 'local_vlibras');
        $this->setUser($this->getDataGenerator()->create_user());
    }

    /**
     * A new page of the site with its renderer.
     *
     * @param string $layout Page layout.
     * @param string $path Local path of the page.
     * @param string $theme Theme name.
     * @return array The page and its renderer.
     */
    private function page(string $layout = 'standard', string $path = '/index.php', string $theme = 'sisface'): array {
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
     * Off until the administrator turns it on.
     */
    public function test_off_by_default(): void {
        [$page, $output] = $this->page();
        $this->assertInstanceOf(\theme_sisface\output\core_renderer::class, $output);
        $this->assertFalse(vlibras::is_active($page));
        $this->assertStringNotContainsString('vlibras', $output->standard_end_of_body_html());
        $this->assertStringNotContainsString('sf-vlibras', $output->body_css_classes());
    }

    /**
     * Once on, the loader is printed with the fixed address and the chosen side and avatar.
     */
    public function test_prints_the_loader(): void {
        set_config('vlibrasenabled', 1, 'theme_sisface');
        set_config('vlibrasposition', 'L', 'theme_sisface');
        set_config('vlibrasavatar', 'guga', 'theme_sisface');
        [$page, $output] = $this->page();
        $this->assertTrue(vlibras::is_active($page));
        $html = $output->standard_end_of_body_html();
        $this->assertStringContainsString('data-position="L"', $html);
        $this->assertStringContainsString('data-avatar="guga"', $html);
        $this->assertStringContainsString('https://vlibras.gov.br/app/vlibras-plugin.js', $html);
        $this->assertStringContainsString('script.async = true', $html);
        $this->assertStringContainsString('script.onload', $html);
        $this->assertStringNotContainsString('integrity', $html);
        $this->assertStringContainsString('sf-vlibras-left', $output->body_css_classes());
    }

    /**
     * Pages that never have it: by layout.
     */
    public function test_excluded_layouts(): void {
        set_config('vlibrasenabled', 1, 'theme_sisface');
        foreach (['login', 'admin', 'secure', 'popup', 'embedded', 'maintenance', 'print', 'redirect', 'report'] as $layout) {
            [$page] = $this->page($layout);
            $this->assertFalse(vlibras::is_active($page), $layout);
        }
        foreach (vlibras::LAYOUTS as $layout) {
            [$page] = $this->page($layout);
            $this->assertTrue(vlibras::is_active($page), $layout);
        }
    }

    /**
     * Pages that never have it, whatever their layout: sign in, administration and the account of the user.
     */
    public function test_excluded_paths(): void {
        set_config('vlibrasenabled', 1, 'theme_sisface');
        $paths = ['/login/index.php', '/login/signup.php', '/login/change_password.php', '/admin/search.php',
            '/user/edit.php', '/user/editadvanced.php', '/user/profile.php', '/report/log/index.php', '/cohort/index.php',
            '/tag/manage.php', '/auth/oauth2/confirm-account.php', '/enrol/index.php', '/mod/quiz/startattempt.php'];
        foreach ($paths as $path) {
            [$page] = $this->page('standard', $path);
            $this->assertFalse(vlibras::is_active($page), $path);
        }
        // The user profile uses a listed layout, and is still left out by its path.
        [$page] = $this->page('mypublic', '/user/profile.php');
        $this->assertFalse(vlibras::is_active($page));
        [$page] = $this->page('standard', '/course/view.php?returnto=/admin/');
        $this->assertTrue(vlibras::is_active($page));
        $this->assertFalse(vlibras::allows('standard', ''), 'A page without address is left out.');
    }

    /**
     * An administration page declared elsewhere is known by its page type.
     */
    public function test_excluded_page_type(): void {
        set_config('vlibrasenabled', 1, 'theme_sisface');
        [$page] = $this->page('standard', '/blocks/html/manage.php');
        $page->set_pagetype('admin-setting-blocks');
        $this->assertFalse(vlibras::is_active($page));
    }

    /**
     * An error page takes the address of the site home, so the script being run is checked too.
     */
    public function test_excluded_script(): void {
        global $SCRIPT;
        set_config('vlibrasenabled', 1, 'theme_sisface');
        $original = $SCRIPT;
        foreach (['/login/signup.php', '/admin/index.php', '/user/edit.php'] as $script) {
            $SCRIPT = $script;
            [$page] = $this->page('base');
            $this->assertFalse(vlibras::is_active($page), $script);
        }
        $SCRIPT = $original;
    }

    /**
     * The installed and enabled local plugin keeps its own button.
     */
    public function test_local_plugin_wins(): void {
        $this->assertTrue(vlibras::plugin_is_active(true, '1'));
        $this->assertFalse(vlibras::plugin_is_active(true, '0'));
        $this->assertFalse(vlibras::plugin_is_active(true, false), 'Never saved counts as off, as in the plugin.');
        $this->assertFalse(vlibras::plugin_is_active(false, '1'));

        if (\core_component::get_component_directory('local_vlibras') === null) {
            return;
        }
        set_config('vlibrasenabled', 1, 'theme_sisface');
        set_config('version', 2026101800, 'local_vlibras');
        set_config('enabled', 1, 'local_vlibras');
        [$page] = $this->page();
        $this->assertFalse(vlibras::is_active($page));
    }

    /**
     * Unknown values go back to the defaults.
     */
    public function test_context(): void {
        $this->assertSame(['position' => 'R', 'avatar' => 'icaro'], vlibras::context(new \stdClass()));
        $bad = (object) ['vlibrasposition' => '"><script>', 'vlibrasavatar' => 'nobody'];
        $this->assertSame(['position' => 'R', 'avatar' => 'icaro'], vlibras::context($bad));
        foreach (['icaro', 'hosana', 'guga', 'random'] as $avatar) {
            $good = (object) ['vlibrasposition' => 'L', 'vlibrasavatar' => $avatar];
            $this->assertSame(['position' => 'L', 'avatar' => $avatar], vlibras::context($good));
        }
    }

    /**
     * Nothing with another theme.
     */
    public function test_other_theme(): void {
        set_config('vlibrasenabled', 1, 'theme_sisface');
        [, $output] = $this->page('standard', '/index.php', 'boost');
        $this->assertStringNotContainsString('vlibras', $output->standard_end_of_body_html());
    }

    /**
     * The privacy provider declares the external destination.
     */
    public function test_privacy_declares_the_external_service(): void {
        $items = privacy\provider::get_metadata(new \core_privacy\local\metadata\collection('theme_sisface'))
            ->get_collection();
        $items = array_filter($items, static fn($item) => $item->get_name() === 'vlibras');
        $this->assertCount(1, $items);
        $item = reset($items);
        $this->assertInstanceOf(\core_privacy\local\metadata\types\external_location::class, $item);
        foreach ([$item->get_summary(), ...array_values($item->get_privacy_fields())] as $string) {
            $this->assertTrue(get_string_manager()->string_exists($string, 'theme_sisface'), $string);
        }
    }
}
