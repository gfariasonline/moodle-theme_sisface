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

use theme_sisface\output\import_preview;

/**
 * Tests for the pages and the tab of the export and import of theme_sisface.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \theme_sisface\output\import_preview
 * @covers     \theme_sisface\local\admin_setting_transfer
 */
final class settings_transfer_ui_test extends \advanced_testcase {
    /**
     * The tab comes last, after the tabs that were already there.
     */
    public function test_the_tab_is_the_last_one(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        $page = \admin_get_root(true, true)->locate('themesettingsisface');
        $names = array_map(fn($tab) => $tab->name, $page->get_tabs());
        $this->assertSame('theme_sisface_exportimport', end($names));
        $this->assertSame(
            ['theme_sisface_general', 'theme_sisface_login', 'theme_sisface_slider', 'theme_sisface_frontpage',
                'theme_sisface_faq', 'theme_sisface_student', 'theme_sisface_accessibility', 'theme_sisface_footer'],
            array_slice($names, 0, 8)
        );
    }

    /**
     * Both pages are registered for people who can configure the site, and are not menu entries.
     */
    public function test_the_pages_are_registered_and_hidden(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        $root = \admin_get_root(true, false);
        foreach (['theme_sisface_export' => 'export.php', 'theme_sisface_import' => 'import.php'] as $name => $script) {
            $page = $root->locate($name);
            $this->assertInstanceOf(\admin_externalpage::class, $page, $name);
            $this->assertSame(['moodle/site:config'], $page->req_capability);
            $this->assertTrue($page->hidden);
            $this->assertStringEndsWith('/theme/sisface/' . $script, (string) $page->url);
        }
    }

    /**
     * The block of the tab names the two pages and says that files are not exported.
     */
    public function test_the_tab_body_links_to_the_pages(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $html = (new \theme_sisface\local\admin_setting_transfer())->output_html('');
        $this->assertStringContainsString('/theme/sisface/export.php', $html);
        $this->assertStringContainsString('/theme/sisface/import.php', $html);
        $this->assertStringContainsString(get_string('transferfiles', 'theme_sisface'), $html);
        $this->assertStringContainsString('role="note"', $html);
    }

    /**
     * Whatever the file says is escaped on the preview, and the table is labelled.
     */
    public function test_the_preview_escapes_the_content_of_the_file(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();

        $evil = '<script>alert(1)</script>';
        $plan = [
            'changes' => [['name' => $evil, 'label' => $evil, 'current' => '<img src=x onerror=alert(2)>', 'new' => '', 'x' => 1]],
            'unchanged' => 0,
            'ignored' => [['name' => $evil, 'reason' => $evil]],
            'invalid' => [['name' => '"><b>', 'reason' => $evil]],
            'values' => [],
        ];
        $meta = ['release' => $evil, 'version' => '', 'moodle' => '', 'exported' => ''];
        $renderer = $PAGE->get_renderer('core');
        $html = $renderer->render(new import_preview($plan, $meta, new \moodle_url('/theme/sisface/import.php'), 'tokentoken'));

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('<caption>', $html);
        $this->assertStringContainsString('scope="col"', $html);
        $this->assertStringContainsString('scope="row"', $html);
        $this->assertStringContainsString('name="sesskey" value="' . sesskey() . '"', $html);
        $this->assertStringContainsString('name="token" value="tokentoken"', $html);
        $this->assertStringContainsString('name="confirm"', $html);
        $this->assertStringContainsString('name="cancel"', $html);
    }

    /**
     * With nothing to change there is no confirm button.
     */
    public function test_nothing_to_change_has_no_confirm_button(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();

        $plan = ['changes' => [], 'unchanged' => 3, 'ignored' => [], 'invalid' => [], 'values' => []];
        $meta = ['release' => '', 'version' => '', 'moodle' => '', 'exported' => ''];
        $html = $PAGE->get_renderer('core')->render(
            new import_preview($plan, $meta, new \moodle_url('/theme/sisface/import.php'), 'tokentoken')
        );
        $this->assertStringNotContainsString('name="confirm"', $html);
        $this->assertStringContainsString('name="cancel"', $html);
        $this->assertStringContainsString(get_string('importnothing', 'theme_sisface'), $html);
    }

    /**
     * The whole value is in a details block, the risky ones are marked, and no static message is a live region.
     */
    public function test_the_preview_shows_the_whole_value_and_warns_about_risky_ones(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();

        $full = "<b>line one</b>\n" . str_repeat('x', 300) . ' url(https://example.com/a.png)';
        $plan = [
            'changes' => [[
                'name' => 'scss', 'label' => 'Extra SCSS', 'current' => '', 'new' => substr($full, 0, 200) . '…',
                'currentfull' => '', 'newfull' => $full, 'risky' => true,
            ], [
                'name' => 'faqtitle', 'label' => 'Title', 'current' => 'Old', 'new' => 'New',
                'currentfull' => 'Old', 'newfull' => 'New', 'risky' => false,
            ]],
            'unchanged' => 0, 'ignored' => [], 'invalid' => [], 'values' => [],
        ];
        $meta = ['release' => '', 'version' => '', 'moodle' => '', 'exported' => ''];
        $html = $PAGE->get_renderer('core')->render(
            new import_preview($plan, $meta, new \moodle_url('/theme/sisface/import.php'), 'tokentoken')
        );

        $this->assertStringContainsString('<details', $html);
        $this->assertStringContainsString('<pre class="text-wrap mb-0">&lt;b&gt;line one&lt;/b&gt;', $html);
        $this->assertStringContainsString(str_repeat('x', 300) . ' url(https://example.com/a.png)', $html);
        $this->assertStringNotContainsString('<b>line one', $html);
        $this->assertSame(1, substr_count($html, get_string('importriskyvalue', 'theme_sisface')), 'Only the risky value.');
        $this->assertSame(1, substr_count($html, '<details'), 'A short value needs no details.');
        $this->assertStringNotContainsString('role="status"', $html);
    }
}
