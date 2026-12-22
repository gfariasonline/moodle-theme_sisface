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

use theme_sisface\local\side_rail;

/**
 * Tests for the side rail menu of theme_sisface.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \theme_sisface\local\side_rail
 * @covers     \theme_sisface\output\core_renderer
 */
final class side_rail_test extends \advanced_testcase {
    /**
     * Forces the theme on a fresh page and returns its renderer.
     *
     * @param string $layout Page layout.
     * @param \stdClass|null $course Course of the page.
     * @return \theme_sisface\output\core_renderer
     */
    private function get_renderer(string $layout = 'standard', ?\stdClass $course = null): \theme_sisface\output\core_renderer {
        global $PAGE;
        $PAGE = new \moodle_page();
        if ($course) {
            $PAGE->set_course($course);
        } else {
            $PAGE->set_context(\context_system::instance());
        }
        $PAGE->set_url('/user/preferences.php');
        $PAGE->set_pagelayout($layout);
        $PAGE->force_theme('sisface');
        $renderer = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        // Core's user menu renders through $OUTPUT, which must be this page's renderer, as in a real page.
        $GLOBALS['OUTPUT'] = $renderer;
        $this->assertInstanceOf(\theme_sisface\output\core_renderer::class, $renderer);
        return $renderer;
    }

    /**
     * Whether the rail is on for the current page and user.
     *
     * @return bool
     */
    private function enabled(): bool {
        global $PAGE;
        return side_rail::is_enabled($PAGE, $PAGE->theme);
    }

    /**
     * The exported items indexed by their text.
     *
     * @return array
     */
    private function items(): array {
        global $PAGE;
        $output = $this->get_renderer();
        return array_column(side_rail::export($PAGE, $output)['items'], null, 'text');
    }

    /**
     * A logged in user has the rail on every listed layout, whether the setting is saved as side or never saved.
     */
    public function test_enabled_on_listed_layouts(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame(['base', 'standard', 'course', 'coursecategory', 'incourse', 'admin', 'mycourses',
            'mydashboard', 'mypublic', 'report'], side_rail::LAYOUTS);
        foreach (side_rail::LAYOUTS as $layout) {
            $this->get_renderer($layout);
            $this->assertTrue($this->enabled(), $layout);
        }
        unset_config('navposition', 'theme_sisface');
        $this->get_renderer();
        $this->assertTrue($this->enabled());
        set_config('navposition', 'side', 'theme_sisface');
        $this->get_renderer();
        $this->assertTrue($this->enabled());
    }

    /**
     * No rail for visitors, guests, the top position or the other layouts.
     */
    public function test_disabled(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setUser(0);
        $this->get_renderer();
        $this->assertFalse($this->enabled());
        $this->setGuestUser();
        $this->get_renderer();
        $this->assertFalse($this->enabled());

        $this->setUser($this->getDataGenerator()->create_user());
        foreach (['frontpage', 'login', 'popup', 'embedded', 'secure', 'maintenance'] as $layout) {
            // No renderer here: the maintenance layout would give the command line one.
            $this->get_renderer();
            $PAGE = new \moodle_page();
            $PAGE->set_context(\context_system::instance());
            $PAGE->set_pagelayout($layout);
            $PAGE->force_theme('sisface');
            $this->assertFalse($this->enabled(), $layout);
        }
        set_config('navposition', 'top', 'theme_sisface');
        $this->get_renderer();
        $this->assertFalse($this->enabled());
    }

    /**
     * Only people who may administer the site get the site administration item.
     */
    public function test_site_administration_only_for_admins(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $student = $this->items();
        $this->assertArrayHasKey('Dashboard', $student);
        $this->assertArrayNotHasKey('Site administration', $student);

        $this->setAdminUser();
        $admin = $this->items();
        $this->assertArrayHasKey('Site administration', $admin);
        $this->assertSame('siteadminnode', $admin['Site administration']['key']);
        $this->assertStringContainsString('fa-screwdriver-wrench', $admin['Site administration']['icon']);
        $this->assertStringContainsString('fa-gauge', $admin['Dashboard']['icon']);
        $this->assertStringContainsString('/my/', $admin['Dashboard']['url']);
    }

    /**
     * A custom menu item keeps its children and gets an icon, a folder with children and a link without, and addresses
     * and ampersands are not double escaped.
     */
    public function test_custom_menu_children_and_icons(): void {
        $this->resetAfterTest();
        set_config('custommenuitems', "édition & more\n-Manual|/local/manual.php?a=1&b=2\n-###\n-Help|/help.php");
        $this->setUser($this->getDataGenerator()->create_user());
        $items = $this->items();
        $item = $items['édition & more'];
        $this->assertSame('fa-solid fa-folder', $item['icon']);
        $this->assertSame('fa-solid fa-link', $item['children'][0]['icon']);
        $this->assertSame(['Manual', 'Help'], array_column($item['children'], 'text'));
        $this->assertStringEndsWith('/local/manual.php?a=1&b=2', $item['children'][0]['url']);

        $renderer = $this->get_renderer();
        $html = $renderer->standard_top_of_body_html();
        $this->assertStringNotContainsString('sf-rail-initial', $html);
        $this->assertStringContainsString('<details', $html);
        $this->assertStringContainsString('a=1&amp;b=2', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
    }

    /**
     * Markup typed into the custom menu comes out escaped, never as a tag.
     */
    public function test_custom_menu_script_is_escaped(): void {
        $this->resetAfterTest();
        set_config('custommenuitems', "&lt;script&gt;alert(1)&lt;/script&gt;|/a.php\nB <script>alert(2)</script>|/b.php");
        $this->setUser($this->getDataGenerator()->create_user());
        $html = $this->get_renderer()->standard_top_of_body_html();
        $rail = substr($html, strpos($html, 'class="sf-rail '));
        $rail = substr($rail, 0, strpos($rail, '</nav>'));
        $this->assertStringContainsString('&lt;script&gt;alert(1)', $rail);
        $this->assertStringNotContainsString('<script', $rail);
    }

    /**
     * An entry with neither address nor children is plain text, not a link that goes nowhere.
     */
    public function test_entry_without_address_is_not_a_link(): void {
        $this->resetAfterTest();
        set_config('custommenuitems', 'Just a label');
        $this->setUser($this->getDataGenerator()->create_user());
        $html = $this->get_renderer()->standard_top_of_body_html();
        $this->assertMatchesRegularExpression('~<span class="sf-rail-link[^>]*>(?:(?!</a>|</li>).)*Just a label~s', $html);
        $this->assertDoesNotMatchRegularExpression('~<a class="sf-rail-link(?![^>]*\shref=)[^>]*>~', $html);
    }

    /**
     * The rail has its own name, marks the current page and tells the state of its button.
     */
    public function test_markup(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $renderer = $this->get_renderer('mydashboard');
        $PAGE->set_primary_active_tab('myhome');
        $html = $renderer->standard_top_of_body_html();
        $this->assertStringContainsString('aria-label="Main menu"', $html);
        $this->assertStringContainsString('data-expanded="true"', $html);
        $this->assertSame(1, substr_count($html, 'aria-current="page"'));

        set_user_preference('theme_sisface_railcollapsed', 1);
        $this->assertStringContainsString('data-expanded="false"', $this->get_renderer()->standard_top_of_body_html());
        unset_user_preference('theme_sisface_railcollapsed');
        // The choice holds on course pages too.
        $this->assertStringContainsString('data-expanded="true"', $this->get_renderer('course')->standard_top_of_body_html());

        set_config('navposition', 'top', 'theme_sisface');
        $this->assertStringNotContainsString('sf-rail', $this->get_renderer()->standard_top_of_body_html());
    }

    /**
     * The body classes follow the rail, the preference and the page; without the rail there are none.
     */
    public function test_body_classes(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $classes = fn(string $layout): array => array_values(preg_grep(
            '/^sf-/',
            explode(' ', $this->get_renderer($layout)->body_css_classes())
        ));
        $this->assertSame(['sf-side-menu', 'sf-has-rail'], $classes('standard'));
        $this->assertSame(['sf-side-menu', 'sf-has-rail'], $classes('course'));
        set_user_preference('theme_sisface_railcollapsed', 1);
        $this->assertSame(['sf-side-menu', 'sf-has-rail', 'sf-rail-collapsed'], $classes('standard'));
        // The side menu class stays on layouts without the rail.
        $this->assertSame(['sf-side-menu'], $classes('login'));
        set_config('navposition', 'top', 'theme_sisface');
        $this->assertSame([], $classes('course'));
    }

    /**
     * Only the user can change their own preference, which is off by default.
     */
    public function test_preference_definition(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->assertTrue(\core_user::can_edit_preference('theme_sisface_railcollapsed', $user));
        $this->assertFalse(\core_user::can_edit_preference('theme_sisface_railcollapsed', $other));
        $this->setAdminUser();
        $this->assertFalse(\core_user::can_edit_preference('theme_sisface_railcollapsed', $user));
    }

    /**
     * The rail colour is part of the palette and reaches the stylesheet.
     */
    public function test_rail_colour(): void {
        $this->assertSame('#08265d', \theme_sisface\local\palette::DEFAULTS['railcolor']);
        $scss = \theme_sisface\local\palette::scss((object) ['railcolor' => '#ffffff']);
        $this->assertStringContainsString('$sf-rail: #ffffff;', $scss);
        $this->assertStringContainsString('$sf-on-rail: #212529;', $scss);
    }

    /**
     * The toggle is named after what it does, in both states, with no expanded state nor controlled list to
     * contradict the name: the list never hides, it only gets narrow.
     */
    public function test_toggle_name_follows_the_state(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $html = $this->get_renderer()->standard_top_of_body_html();
        preg_match('~<button[^>]*sf-rail-toggle.*?</button>~s', $html, $match);
        $button = $match[0];
        $this->assertStringContainsString('<span class="sf-rail-when-expanded">Collapse menu</span>', $button);
        $this->assertStringContainsString('<span class="sf-rail-when-collapsed">Expand menu</span>', $button);
        $this->assertStringNotContainsString('aria-expanded', $button);
        $this->assertStringNotContainsString('aria-controls', $button);
        $this->assertStringNotContainsString('fa-bars', $button);
    }

    /**
     * The body says that the site uses the side menu, on every layout, so that the drawer of small screens takes its
     * colours: not for guests, visitors nor with the menu on top.
     */
    public function test_side_menu_body_class(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        foreach (['frontpage', 'standard', 'course'] as $layout) {
            $this->assertStringContainsString('sf-side-menu', $this->get_renderer($layout)->body_css_classes());
        }

        set_config('navposition', 'top', 'theme_sisface');
        \theme_reset_all_caches();
        $this->assertStringNotContainsString('sf-side-menu', $this->get_renderer()->body_css_classes());

        set_config('navposition', 'side', 'theme_sisface');
        \theme_reset_all_caches();
        $this->setGuestUser();
        $this->assertStringNotContainsString('sf-side-menu', $this->get_renderer()->body_css_classes());
        $this->setUser(0);
        $this->assertStringNotContainsString('sf-side-menu', $this->get_renderer()->body_css_classes());
    }

    /**
     * Creates a course the user is enrolled in, last accessed at the given time.
     *
     * @param \stdClass $user User.
     * @param array $fields Course fields.
     * @param int $access Time of the last access; 0 for never.
     * @return \stdClass
     */
    private function enrolled_course(\stdClass $user, array $fields, int $access = 0): \stdClass {
        global $DB;
        $course = $this->getDataGenerator()->create_course($fields);
        $this->getDataGenerator()->enrol_user($user->id, $course->id, 'student');
        if ($access) {
            $DB->insert_record('user_lastaccess', ['userid' => $user->id, 'courseid' => $course->id, 'timeaccess' => $access]);
        }
        return $course;
    }

    /**
     * The exported context for the dashboard, or for the page of a course, with an empty cache unless asked.
     *
     * @param \stdClass|null $course Course of the page.
     * @param bool $purge Whether to empty the cache first.
     * @return array
     */
    private function export(?\stdClass $course = null, bool $purge = true): array {
        global $PAGE;
        if ($purge) {
            \cache::make('theme_sisface', 'railcourses')->purge();
        }
        $output = $this->get_renderer($course ? 'course' : 'mydashboard', $course);
        return side_rail::export($PAGE, $output);
    }

    /**
     * At most five courses in progress, the last accessed first; never accessed ones come last.
     */
    public function test_courses_order_and_limit(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->enrolled_course($user, ['fullname' => 'Never']);
        foreach (['One' => 100, 'Six' => 600, 'Three' => 300, 'Two' => 200] as $name => $access) {
            $this->enrolled_course($user, ['fullname' => $name], $access);
        }
        $data = $this->export();
        $this->assertTrue($data['hascourses']);
        $this->assertSame(['Six', 'Three', 'Two', 'One', 'Never'], array_column($data['courses'], 'name'));

        $this->enrolled_course($user, ['fullname' => 'Four'], 400);
        $this->enrolled_course($user, ['fullname' => 'Five'], 500);
        $this->assertSame(['Six', 'Five', 'Four', 'Three', 'Two'], array_column($this->export()['courses'], 'name'));
    }

    /**
     * Hidden courses, courses the user removed from view, ended and completed ones are left out.
     */
    public function test_courses_left_out(): void {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');
        $this->resetAfterTest();
        $CFG->enablecompletion = 1;
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->enrolled_course($user, ['fullname' => 'Kept'], 100);
        $this->enrolled_course($user, ['fullname' => 'Invisible', 'visible' => 0], 200);
        $hidden = $this->enrolled_course($user, ['fullname' => 'Removed by user'], 300);
        set_user_preference('block_myoverview_hidden_course_' . $hidden->id, true);
        $this->enrolled_course($user, ['fullname' => 'Ended', 'startdate' => time() - 20 * DAYSECS,
            'enddate' => time() - 10 * DAYSECS], 400);
        $done = $this->enrolled_course($user, ['fullname' => 'Completed', 'enablecompletion' => 1], 500);
        (new \completion_completion(['userid' => $user->id, 'course' => $done->id]))->mark_complete();
        $this->assertSame(['Kept'], array_column($this->export()['courses'], 'name'));
    }

    /**
     * No section without courses, with the setting off, or for guests.
     */
    public function test_courses_section_omitted(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->assertFalse($this->export()['hascourses']);
        $this->assertStringNotContainsString('sf-rail-courses', $this->get_renderer()->standard_top_of_body_html());

        $this->enrolled_course($user, ['fullname' => 'Kept'], 100);
        set_config('railcourses', 0, 'theme_sisface');
        $this->assertFalse($this->export()['hascourses']);
        $this->assertSame([], $this->export()['courses']);

        unset_config('railcourses', 'theme_sisface');
        $this->assertTrue($this->export()['hascourses']);
        $this->setGuestUser();
        $this->assertFalse($this->export()['hascourses']);
    }

    /**
     * Progress is a whole number when completion is tracked, 0 included, and absent otherwise.
     */
    public function test_courses_progress(): void {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');
        $this->resetAfterTest();
        $CFG->enablecompletion = 1;
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->enrolled_course($user, ['fullname' => 'Off', 'enablecompletion' => 0], 100);
        $half = $this->enrolled_course($user, ['fullname' => 'Half', 'enablecompletion' => 1], 200);
        $none = $this->enrolled_course($user, ['fullname' => 'Zero', 'enablecompletion' => 1], 300);
        foreach ([$half, $half, $half, $none] as $course) {
            $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id,
                'completion' => COMPLETION_TRACKING_MANUAL]);
            $last = [$course, $page];
            if ($course === $half) {
                $pages[] = $page;
            }
        }
        $completion = new \completion_info($half);
        $completion->update_state(get_fast_modinfo($half)->get_cm($pages[0]->cmid), COMPLETION_COMPLETE, $user->id);

        $courses = array_column($this->export()['courses'], null, 'name');
        $this->assertFalse($courses['Off']['hasprogress']);
        $this->assertTrue($courses['Zero']['hasprogress']);
        $this->assertSame(0, $courses['Zero']['progress']);
        $this->assertSame(33, $courses['Half']['progress']);
    }

    /**
     * The course of the page is marked, on its page as the current page, and is not added when it is not listed.
     */
    public function test_current_course(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $listed = $this->enrolled_course($user, ['fullname' => 'Listed'], 900);
        $old = $this->enrolled_course($user, ['fullname' => 'Old'], 100);
        foreach ([800, 700, 600, 500] as $access) {
            $this->enrolled_course($user, ['fullname' => 'Course ' . $access], $access);
        }
        $courses = array_column($this->export($listed)['courses'], null, 'name');
        $this->assertTrue($courses['Listed']['iscurrent']);
        $this->assertSame('page', $courses['Listed']['ariacurrent']);
        $this->assertFalse($courses['Course 800']['iscurrent']);

        $names = array_column($this->export($old)['courses'], 'name');
        $this->assertCount(5, $names);
        $this->assertNotContains('Old', $names);
    }

    /**
     * The list is kept for the session and built again when the user moves to another course.
     */
    public function test_courses_cache(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $first = $this->enrolled_course($user, ['fullname' => 'First'], 100);
        $this->assertCount(1, $this->export()['courses']);
        // A change that raises no event of those watched stays out of the list until it is built again.
        $DB->set_field('course', 'fullname', 'Renamed quietly', ['id' => $first->id]);
        $this->assertSame('First', $this->export(null, false)['courses'][0]['name']);
        $definition = \cache::make('theme_sisface', 'railcourses');
        $this->assertInstanceOf(\cache_session::class, $definition);
    }

    /**
     * Enrolling, suspending, unenrolling, renaming, hiding and deleting a course show in the list at once.
     */
    public function test_courses_cache_follows_changes(): void {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $names = fn(): array => array_column($this->export(null, false)['courses'], 'name');
        $this->enrolled_course($user, ['fullname' => 'First'], 100);
        $this->assertSame(['First'], array_column($this->export()['courses'], 'name'));

        $second = $this->enrolled_course($user, ['fullname' => 'Second'], 200);
        $this->assertSame(['Second', 'First'], $names());

        update_course((object) ['id' => $second->id, 'fullname' => 'Renamed']);
        $this->assertSame(['Renamed', 'First'], $names());

        course_change_visibility($second->id, false);
        $this->assertSame(['First'], $names());
        course_change_visibility($second->id, true);
        $this->assertSame(['Renamed', 'First'], $names());

        $manual = enrol_get_plugin('manual');
        $instances = array_filter(enrol_get_instances($second->id, true), fn($i) => $i->enrol === 'manual');
        $instance = reset($instances);
        $manual->update_user_enrol($instance, $user->id, ENROL_USER_SUSPENDED);
        $this->assertSame(['First'], $names());
        $manual->update_user_enrol($instance, $user->id, ENROL_USER_ACTIVE);
        $this->assertSame(['Renamed', 'First'], $names());

        $manual->unenrol_user($instance, $user->id);
        $this->assertSame(['First'], $names());

        $third = $this->enrolled_course($user, ['fullname' => 'Third'], 300);
        $this->assertSame(['Third', 'First'], $names());
        delete_course($third, false);
        $this->assertSame(['First'], $names());
    }

    /**
     * A course removed from, or put back in, the course overview block shows at once.
     */
    public function test_courses_cache_follows_hidden_courses(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $course = $this->enrolled_course($user, ['fullname' => 'First'], 100);
        $this->assertCount(1, $this->export()['courses']);
        set_user_preference('block_myoverview_hidden_course_' . $course->id, 1);
        $this->assertCount(0, $this->export(null, false)['courses']);
        unset_user_preference('block_myoverview_hidden_course_' . $course->id);
        $this->assertCount(1, $this->export(null, false)['courses']);
    }

    /**
     * Names are escaped once, each tile has a readable colour and the link to all courses follows My courses.
     */
    public function test_courses_markup(): void {
        global $CFG, $DB, $SITE;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $course = $this->enrolled_course($user, ['fullname' => 'R&D basics'], 100);
        $DB->set_field('course', 'fullname', 'R&D <script>alert(1)</script> basics', ['id' => $course->id]);
        $SITE->shortname = 'A & B';
        set_config('coursecolor' . ($course->id % 10 + 1), '#808080', 'core_admin');
        $CFG->enablemycourses = 1;

        $data = $this->export();
        $item = $data['courses'][0];
        $this->assertSame('#808080', $item['colour']);
        $this->assertGreaterThanOrEqual(4.5, \theme_sisface\local\palette::contrast($item['oncolour'], $item['colour']));
        $this->assertSame('R', $item['initial']);
        $this->assertStringContainsString('/my/courses.php', $data['allcoursesurl']);
        $html = $this->get_renderer()->standard_top_of_body_html();
        $rail = substr($html, strpos($html, 'class="sf-rail '));
        $rail = substr($rail, 0, strpos($rail, '</nav>'));
        $this->assertStringContainsString('R&amp;D', $rail);
        $this->assertStringContainsString('A &amp; B', $rail);
        $this->assertStringNotContainsString('&amp;amp;', $rail);
        $this->assertStringNotContainsString('<script', $rail);
        $this->assertStringContainsString('All courses', $rail);

        $CFG->enablemycourses = 0;
        $this->assertSame('', $this->export()['allcoursesurl']);
        $this->assertStringNotContainsString('All courses', $this->get_renderer()->standard_top_of_body_html());
    }

    /**
     * The header links to the site home, with the compact logo or else the placeholder symbol of the theme.
     */
    public function test_header(): void {
        global $SITE;
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $SITE->shortname = 'école';
        $data = $this->export();
        $this->assertSame('école', $data['sitename']);
        $this->assertSame('É', $data['siteinitial']);
        $this->assertStringEndsWith('/logo_mark', $data['logourl']);
        $this->assertStringContainsString('redirect=0', $data['homeurl']);
        $html = $this->get_renderer()->standard_top_of_body_html();
        $this->assertStringContainsString('sf-rail-brand', $html);
        $this->assertStringContainsString('sf-rail-logo', $html);
    }

    /**
     * Alone, the placeholder is the whole logo, in white on a dark panel.
     */
    public function test_header_placeholder(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        set_config('railbrand', 'logo', 'theme_sisface');
        $this->assertStringEndsWith('/logo', $this->export()['logourl']);
        set_config('railstyle', 'colour', 'theme_sisface');
        $this->assertStringEndsWith('/logo_white', $this->export()['logourl']);
    }

    /**
     * The search field looks for courses, or through the site-wide search when it is on and the user may use it.
     */
    public function test_search(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $search = $this->export()['search'];
        $this->assertStringEndsWith('/course/search.php', $search['action']);
        $this->assertSame('search', $search['inputname']);
        $this->assertSame('Search courses', $search['label']);
        $this->assertFalse($search['hascontext']);

        set_config('enableglobalsearch', 1);
        $search = $this->export()['search'];
        $this->assertStringEndsWith('/search/index.php', $search['action']);
        $this->assertSame('q', $search['inputname']);
        $this->assertSame('Site-wide search', $search['label']);
        $this->assertTrue($search['hascontext']);
        $this->assertSame(\context_system::instance()->id, $search['contextid']);

        // Without the capability, back to the courses.
        $role = $this->getDataGenerator()->create_role();
        assign_capability('moodle/search:query', CAP_PROHIBIT, $role, \context_system::instance()->id);
        role_assign($role, $GLOBALS['USER']->id, \context_system::instance()->id);
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertSame('search', $this->export()['search']['inputname']);
    }

    /**
     * The rail and the drawer of small screens each have the search form, with ids of their own, and the native field
     * of the top bar is left out on the pages with the rail.
     */
    public function test_search_markup(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        set_config('enableglobalsearch', 1);

        $renderer = $this->get_renderer();
        $rail = $renderer->standard_top_of_body_html();
        $this->assertStringContainsString('role="search"', $rail);
        $this->assertStringContainsString('id="sf-rail-search-input"', $rail);
        $this->assertStringContainsString('name="q"', $rail);
        $this->assertStringContainsString('data-action="sf-rail-search"', $rail);
        $this->assertSame('', $renderer->search_box());

        $drawer = $renderer->sf_drawer_menu();
        $this->assertStringContainsString('id="sf-drawer-search-input"', $drawer);
        $this->assertStringNotContainsString('id="sf-rail-search-input"', $drawer);

        // Pages without the rail, such as the front page, and the menu on top keep the native field.
        $this->assertStringContainsString('name="q"', $this->get_renderer('frontpage')->search_box());
        set_config('navposition', 'top', 'theme_sisface');
        $this->assertStringContainsString('name="q"', $this->get_renderer()->search_box());
    }

    /**
     * The bar of small screens adds links to the site home and to My courses, only on the pages with the side menu.
     */
    public function test_bar_links(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        set_config('enablemycourses', 1);

        $html = $this->get_renderer()->page_heading_menu();
        $this->assertStringContainsString('sf-bar-link', $html);
        $this->assertStringContainsString('redirect=0', $html);
        $this->assertStringContainsString('/my/courses.php', $html);
        $this->assertStringContainsString('<span class="visually-hidden">Home</span>', $html);
        $this->assertStringContainsString('<span class="visually-hidden">My courses</span>', $html);

        set_config('enablemycourses', 0);
        $this->assertStringNotContainsString('/my/courses.php', $this->get_renderer()->page_heading_menu());

        // Not on pages without the rail, nor with the menu on top.
        $this->assertStringNotContainsString('sf-bar-link', $this->get_renderer('login')->page_heading_menu());
        set_config('navposition', 'top', 'theme_sisface');
        $this->assertStringNotContainsString('sf-bar-link', $this->get_renderer()->page_heading_menu());
    }

    /**
     * Where the side menu is, a logged-in user gets Boost's language menu among the tools of the top bar, which Boost
     * prints only for guests and visitors; only when the site offers more than one language.
     */
    public function test_rail_language_menu(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        // A single language: no menu.
        $this->assertSame('', $this->get_renderer()->rail_language_menu());

        // A second language pack.
        make_writable_directory($CFG->dataroot . '/lang/xx');
        $langconfig = "<?php\n\$string['thislanguage'] = 'Xx';\n\$string['parentlanguage'] = '';\n";
        file_put_contents($CFG->dataroot . '/lang/xx/langconfig.php', $langconfig);
        \cache::make('core', 'langmenu')->purge();
        get_string_manager(true);

        $html = $this->get_renderer()->rail_language_menu();
        $this->assertStringContainsString('id="lang-menu-toggle"', $html);
        $this->assertStringContainsString('Xx', $html);
        $this->assertStringContainsString($html, $this->get_renderer()->navbar_plugin_output());

        // Not for guests (Boost prints it), nor without the rail, nor with the menu on top, nor with the menu turned off.
        $this->assertSame('', $this->get_renderer('login')->rail_language_menu());
        set_config('langmenu', 0);
        $this->assertSame('', $this->get_renderer()->rail_language_menu());
        set_config('langmenu', 1);
        set_config('navposition', 'top', 'theme_sisface');
        $this->assertSame('', $this->get_renderer()->rail_language_menu());
        set_config('navposition', 'side', 'theme_sisface');
        $this->setGuestUser();
        $this->assertSame('', $this->get_renderer()->rail_language_menu());

        remove_dir($CFG->dataroot . '/lang/xx');
        \cache::make('core', 'langmenu')->purge();
        get_string_manager(true);
    }

    /**
     * The top of the panel shows the logo and the name, only the logo or only the name, as chosen.
     */
    public function test_header_brand(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        set_config('logocompact', '/logo.png', 'core_admin');

        foreach (['' => 'both', 'both' => 'both', 'logo' => 'logo', 'text' => 'text', 'other' => 'both'] as $saved => $used) {
            set_config('railbrand', $saved, 'theme_sisface');
            $data = $this->export();
            $this->assertSame($used, $data['brand'], $saved);
            // Only the name: no image, the initial stands for the site in the narrow panel.
            $this->assertSame($used === 'text', $data['logourl'] === '', $saved);
            $html = $this->get_renderer()->standard_top_of_body_html();
            $this->assertStringContainsString('sf-rail-brand-' . $used, $html);
            // The link keeps the name of the site in every case.
            $this->assertMatchesRegularExpression('~sf-rail-brand-.*?<span class="sf-rail-text">[^<]+</span>~s', $html);
        }
    }

    /**
     * Stores an image in a file area and saves it in the setting of that name.
     *
     * @param string $area File area and setting of the theme.
     * @param int $width Width in pixels.
     * @param int $height Height in pixels.
     */
    private function upload_logo(string $area, int $width, int $height): void {
        $image = imagecreatetruecolor($width, $height);
        ob_start();
        imagepng($image);
        $content = ob_get_clean();
        get_file_storage()->delete_area_files(\context_system::instance()->id, 'theme_sisface', $area);
        $file = get_file_storage()->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => 'theme_sisface',
            'filearea' => $area,
            'itemid' => 0,
            'filepath' => '/',
            'filename' => $area . '.png',
        ], $content);
        set_config($area, $file->get_filepath() . $file->get_filename(), 'theme_sisface');
    }

    /**
     * An uploaded logo twice as wide as high is wide: the open menu gives it the room of the name, the narrow one the
     * initial. A square one, a placeholder and the name alone are not.
     */
    public function test_wide_logo(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $this->assertFalse($this->export()['logowide']);

        $this->upload_logo('navbarlogo', 80, 80);
        $this->assertFalse($this->export()['logowide']);

        $this->upload_logo('navbarlogo', 200, 100);
        $data = $this->export();
        $this->assertTrue($data['logowide']);
        $html = $this->get_renderer()->standard_top_of_body_html();
        $this->assertStringContainsString('sf-rail-brand-both sf-rail-brand-wide', $html);
        $this->assertStringContainsString('sf-rail-mark-wide', $html);

        // Only the name: no image, so nothing is wide.
        set_config('railbrand', 'text', 'theme_sisface');
        $this->assertFalse($this->export()['logowide']);

        // Narrower than twice: not wide.
        set_config('railbrand', 'both', 'theme_sisface');
        $this->upload_logo('navbarlogo', 190, 100);
        $this->assertFalse($this->export()['logowide']);
        $this->assertStringNotContainsString('sf-rail-mark-wide', $this->get_renderer()->standard_top_of_body_html());
    }

    /**
     * The small logo stands beside the name in the place of the logo, and alone in the narrow menu with the other choices.
     */
    public function test_small_logo(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertContains('logosmall', theme_sisface_file_areas());
        $this->upload_logo('navbarlogo', 300, 100);
        $this->assertSame('', $this->export()['smallurl']);

        $this->upload_logo('logosmall', 64, 64);
        $data = $this->export();
        $this->assertStringContainsString('/logosmall/', $data['logourl']);
        $this->assertFalse($data['logowide']);
        $this->assertSame('', $data['smallurl']);

        foreach (['logo', 'text'] as $brand) {
            set_config('railbrand', $brand, 'theme_sisface');
            $this->assertStringContainsString('/logosmall/', $this->export()['smallurl'], $brand);
            $html = $this->get_renderer()->standard_top_of_body_html();
            $this->assertStringContainsString('sf-rail-brand-hassmall', $html);
            $this->assertStringContainsString('class="sf-rail-small"', $html);
        }
    }

    /**
     * The site logo is also measured, when the theme has none.
     */
    public function test_wide_site_logo(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $image = imagecreatetruecolor(300, 100);
        ob_start();
        imagepng($image);
        $content = ob_get_clean();
        get_file_storage()->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => 'core_admin',
            'filearea' => 'logocompact',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'site.png',
        ], $content);
        set_config('logocompact', '/site.png', 'core_admin');
        $this->assertTrue($this->export()['logowide']);
    }

    /**
     * The panel is dark in the light mode of a dark colour: the logo for dark backgrounds is used, and Moodle's dark mode
     * has its own copy of it only when the light mode did not use it already.
     */
    public function test_logo_for_dark_background(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->upload_logo('navbarlogo', 100, 40);
        $this->upload_logo('navbarlogodark', 100, 40);

        // Light panel: the ordinary logo; the dark colour mode has the one for dark backgrounds, and both are in the markup.
        $data = $this->export();
        $this->assertStringContainsString('/navbarlogo/', $data['logourl']);
        $this->assertStringContainsString('/navbarlogodark/', $data['logodarkurl']);
        $html = $this->get_renderer()->standard_top_of_body_html();
        $this->assertStringContainsString('sf-rail-logo sf-rail-logo-dark', $html);
        $this->assertStringContainsString('sf-rail-logo sf-rail-logo-light', $html);

        // A coloured panel is the same in both modes, and dark: one logo, the one for dark backgrounds.
        set_config('railstyle', 'colour', 'theme_sisface');
        set_config('railcolor', '#0a1f44', 'theme_sisface');
        $data = $this->export();
        $this->assertStringContainsString('/navbarlogodark/', $data['logourl']);
        $this->assertSame('', $data['logodarkurl']);

        // Without the logo for dark backgrounds the ordinary one is kept in the two modes.
        set_config('navbarlogodark', '', 'theme_sisface');
        set_config('railstyle', 'light', 'theme_sisface');
        $data = $this->export();
        $this->assertStringContainsString('/navbarlogo/', $data['logourl']);
        $this->assertSame('', $data['logodarkurl']);
    }
}
