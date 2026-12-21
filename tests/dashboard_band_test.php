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

use theme_sisface\local\dashboard_band;

/**
 * Tests for the dashboard band of theme_sisface.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \theme_sisface\local\dashboard_band
 * @covers     \theme_sisface\output\core_renderer
 */
final class dashboard_band_test extends \advanced_testcase {
    /**
     * Creates a student and logs them in.
     *
     * @return \stdClass
     */
    private function student(): \stdClass {
        $this->resetAfterTest();
        set_config('enablemyhome', 1);
        set_config('enabledashboard', 1);
        set_config('enablemycourses', 1);
        set_config('defaulthomepage', HOMEPAGE_MY);
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Ana', 'lastname' => 'Souza']);
        $this->setUser($user);
        return $user;
    }

    /**
     * Enrols the user in a new course and records an access to it.
     *
     * @param \stdClass $user User.
     * @param int $timeaccess Time of the access.
     * @param array $record Course fields.
     * @param array $enrolment timestart, timeend and status of the enrolment.
     * @return \stdClass Course.
     */
    private function visit(\stdClass $user, int $timeaccess, array $record = [], array $enrolment = []): \stdClass {
        global $DB;
        $course = $this->getDataGenerator()->create_course($record);
        $this->getDataGenerator()->enrol_user(
            $user->id,
            $course->id,
            'student',
            'manual',
            $enrolment['timestart'] ?? 0,
            $enrolment['timeend'] ?? 0,
            $enrolment['status'] ?? null
        );
        $DB->insert_record('user_lastaccess', ['userid' => $user->id, 'courseid' => $course->id, 'timeaccess' => $timeaccess]);
        return $course;
    }

    /**
     * Sets up a page like the dashboard script does and returns the header of the theme.
     *
     * @param string $layout Page layout.
     * @param \context|null $context Page context; by default that of the current user.
     * @param string $pagetype Page type.
     * @return string HTML.
     */
    private function header_html(
        string $layout = 'mydashboard',
        ?\context $context = null,
        string $pagetype = 'my-index'
    ): string {
        global $PAGE, $USER;
        $PAGE = new \moodle_page();
        $PAGE->set_context($context ?? \context_user::instance($USER->id));
        $PAGE->set_url('/my/index.php');
        $PAGE->set_pagelayout($layout);
        $PAGE->set_pagetype($pagetype);
        $PAGE->set_heading('Dashboard');
        $PAGE->force_theme('sisface');
        $renderer = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertInstanceOf(\theme_sisface\output\core_renderer::class, $renderer);
        return $renderer->full_header();
    }

    /**
     * The header of the dashboard after something is done to the page.
     *
     * @param callable $change Receives the page.
     * @return string HTML.
     */
    private function header_html_with(callable $change): string {
        global $PAGE, $USER;
        $PAGE = new \moodle_page();
        $PAGE->set_context(\context_user::instance($USER->id));
        $PAGE->set_url('/my/index.php');
        $PAGE->set_pagelayout('mydashboard');
        $PAGE->set_pagetype('my-index');
        $PAGE->force_theme('sisface');
        $change($PAGE);
        return $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL)->full_header();
    }

    /**
     * Without any access the band has no course.
     */
    public function test_export_without_access(): void {
        $user = $this->student();
        $data = dashboard_band::export($user->id);
        $this->assertNull($data['course']);
        $this->assertStringContainsString('/my/courses.php', $data['mycoursesurl']);
    }

    /**
     * No link to the courses page when the site has none.
     */
    public function test_export_without_my_courses_page(): void {
        $user = $this->student();
        set_config('enablemycourses', 0);
        $this->assertNull(dashboard_band::export($user->id)['mycoursesurl']);
    }

    /**
     * The last course accessed is the one shown.
     */
    public function test_export_picks_last_accessed(): void {
        $user = $this->student();
        $this->visit($user, 1000, ['fullname' => 'Older']);
        $newest = $this->visit($user, 3000, ['fullname' => 'Newest']);
        $this->visit($user, 2000, ['fullname' => 'Middle']);
        $course = dashboard_band::export($user->id)['course'];
        $this->assertSame('Newest', $course['name']);
        $this->assertStringContainsString('/course/view.php?id=' . $newest->id, $course['url']);
        $this->assertNull($course['progress']);
        $this->assertFalse($course['hasprogress']);
    }

    /**
     * Hidden courses and ended or suspended enrolments are passed over.
     */
    public function test_export_skips_courses_out_of_reach(): void {
        $user = $this->student();
        $this->visit($user, 1000, ['fullname' => 'Still open']);
        $this->visit($user, 2000, ['fullname' => 'Hidden', 'visible' => 0]);
        $this->visit($user, 3000, ['fullname' => 'Ended'], ['timeend' => time() - DAYSECS]);
        $this->visit($user, 4000, ['fullname' => 'Suspended'], ['status' => ENROL_USER_SUSPENDED]);
        $this->assertSame('Still open', dashboard_band::export($user->id)['course']['name']);
    }

    /**
     * A course with tracking and nothing done shows 0 percent, not the absence of progress.
     */
    public function test_export_zero_progress(): void {
        set_config('enablecompletion', 1);
        $user = $this->student();
        $course = $this->visit($user, 1000, ['enablecompletion' => 1]);
        $this->getDataGenerator()->create_module('page', ['course' => $course->id], ['completion' => COMPLETION_TRACKING_MANUAL]);
        $data = dashboard_band::export($user->id)['course'];
        $this->assertSame(0, $data['progress']);
        $this->assertTrue($data['hasprogress']);
        $html = $this->header_html();
        $this->assertStringContainsString('role="progressbar"', $html);
        $this->assertStringContainsString('aria-valuenow="0"', $html);
        // The name of the bar says which course it measures.
        $this->assertStringContainsString('aria-labelledby="sf-dashband-name sf-dashband-percent"', $html);
    }

    /**
     * The course name is escaped once.
     */
    public function test_name_is_escaped(): void {
        global $CFG;
        $user = $this->student();
        $CFG->formatstringstriptags = false;
        $this->visit($user, 1000, ['fullname' => 'Cats & dogs <script>alert(1)</script>']);
        $html = $this->header_html();
        $this->assertStringContainsString('Cats &amp; dogs', $html);
        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
    }

    /**
     * The band follows the native header, greeting once: the site's message first, the theme's own later.
     */
    public function test_band_greets_once(): void {
        global $USER;
        $this->student();
        $first = $this->header_html();
        $this->assertStringContainsString('sf-dashband', $first);
        $this->assertSame(1, substr_count($first, '<h1'));
        $this->assertSame(1, substr_count($first, 'Welcome, Ana!'));
        $this->assertMatchesRegularExpression('~<h2[^>]*sf-dashband-greeting[^>]*>\s*Welcome, Ana!~', $first);
        $this->assertTrue($USER->core_welcome_message);

        $second = $this->header_html();
        $this->assertSame(1, substr_count($second, '<h1'));
        $this->assertStringNotContainsString('Welcome, Ana!', $second);
        $this->assertSame(1, substr_count($second, 'Hello, Ana!'));
    }

    /**
     * The messages page shares the layout and the context of the dashboard: no band there, and no message consumed.
     */
    public function test_no_band_on_the_messages_page(): void {
        global $USER;
        $this->student();
        $html = $this->header_html('mydashboard', null, 'message-index');
        $this->assertStringNotContainsString('sf-dashband', $html);
        $this->assertTrue(empty($USER->core_welcome_message));
    }

    /**
     * With another home page the session message is left for that page.
     */
    public function test_other_home_page_keeps_the_message(): void {
        global $USER;
        $this->student();
        set_config('defaulthomepage', HOMEPAGE_SITE);
        $html = $this->header_html();
        $this->assertStringContainsString('Hello, Ana!', $html);
        $this->assertTrue(empty($USER->core_welcome_message));
    }

    /**
     * No band on my courses, on the default dashboard editor, for guests, nor with the setting off.
     */
    public function test_band_only_on_the_own_dashboard(): void {
        global $USER;
        $this->student();
        $this->assertStringContainsString('sf-dashband', $this->header_html());

        $USER->core_welcome_message = false;
        $html = $this->header_html('mycourses');
        $this->assertStringNotContainsString('sf-dashband', $html);

        set_config('dashboardband', 0, 'theme_sisface');
        set_config('defaulthomepage', HOMEPAGE_SITE);
        $this->assertStringNotContainsString('sf-dashband', $this->header_html());
        unset_config('dashboardband', 'theme_sisface');
        $this->assertStringContainsString('sf-dashband', $this->header_html());

        $this->setAdminUser();
        $this->assertStringNotContainsString('sf-dashband', $this->header_html('mydashboard', \context_system::instance()));

        $this->setGuestUser();
        $this->assertStringNotContainsString('sf-dashband', $this->header_html());
    }

    /**
     * The page title repeats the greeting: with the band and nothing else in the header it is hidden from sight only.
     */
    public function test_title_hidden_only_when_alone(): void {
        global $PAGE;
        $this->student();
        $html = $this->header_html();
        $this->assertStringContainsString('<div class="sf-header-titleonly">', $html);
        $this->assertSame(1, substr_count($html, '<h1'));

        // A button in the header, as the one that resets the dashboard while editing.
        $html = $this->header_html_with(fn(\moodle_page $page) => $page->set_button('<button>Reset</button>'));
        $this->assertStringNotContainsString('sf-header-titleonly', $html);
        $html = $this->header_html_with(fn(\moodle_page $page) => $page->add_header_action('<button>Do</button>'));
        $this->assertStringNotContainsString('sf-header-titleonly', $html);
        // A layout with the breadcrumb.
        $this->assertStringNotContainsString('sf-header-titleonly', $this->header_html('standard'));

        set_config('dashboardband', 0, 'theme_sisface');
        $this->assertStringNotContainsString('sf-header-titleonly', $this->header_html());
    }

    /**
     * One filled button in the colours of the band; my courses is the button only when there is no course.
     */
    public function test_band_buttons(): void {
        set_config('enablecompletion', 1);
        $user = $this->student();
        $html = $this->header_html();
        $this->assertMatchesRegularExpression('~<a class="btn sf-dashband-button" href="[^"]+/my/courses.php">~', $html);
        $this->assertStringNotContainsString('sf-dashband-all', $html);

        $this->visit($user, 1000);
        $html = $this->header_html();
        $this->assertMatchesRegularExpression('~<a class="btn sf-dashband-button" href="[^"]+/course/view.php~', $html);
        $this->assertMatchesRegularExpression('~<a class="btn sf-dashband-all" href="[^"]+/my/courses.php">~', $html);
        $this->assertStringNotContainsString('btn-primary', $html);
    }
}
