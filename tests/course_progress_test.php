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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/completionlib.php');

use theme_sisface\local\course_progress;

/**
 * Tests for the course progress shown by theme_sisface.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \theme_sisface\local\course_progress
 * @covers     \theme_sisface\output\core_renderer
 */
final class course_progress_test extends \advanced_testcase {
    /**
     * A course with three activities tracked by hand, one student and one teacher.
     *
     * @param int $enablecompletion Course completion setting.
     * @return array [course, student, teacher, course modules]
     */
    private function scenario(int $enablecompletion = 1): array {
        $this->resetAfterTest();
        set_config('enablecompletion', 1);
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['enablecompletion' => $enablecompletion]);
        $student = $generator->create_and_enrol($course, 'student');
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $cms = [];
        for ($i = 0; $i < 3; $i++) {
            $options = ['completion' => $enablecompletion ? COMPLETION_TRACKING_MANUAL : 0];
            $page = $generator->create_module('page', ['course' => $course->id], $options);
            $cms[] = get_coursemodule_from_id('page', $page->cmid);
        }
        return [get_course($course->id), $student, $teacher, $cms];
    }

    /**
     * The percentage is rounded down.
     */
    public function test_percentage_of_real_data_is_rounded_down(): void {
        [$course, $student, , $cms] = $this->scenario();
        $this->setUser($student);
        $this->assertSame(0, course_progress::percentage($course, $student->id));
        $completion = new \completion_info($course);
        $completion->update_state($cms[0], COMPLETION_COMPLETE, $student->id);
        $completion->update_state($cms[1], COMPLETION_COMPLETE, $student->id);
        $this->assertSame(66, course_progress::percentage($course, $student->id));
        $completion->update_state($cms[2], COMPLETION_COMPLETE, $student->id);
        $this->assertSame(100, course_progress::percentage($course, $student->id));
    }

    /**
     * Never rounds up, and a binary fraction just under a whole number is that number.
     */
    public function test_floor(): void {
        $this->assertSame(99, course_progress::floor_percentage(99.6));
        $this->assertSame(29, course_progress::floor_percentage(29 / 100 * 100));
        $this->assertSame(0, course_progress::floor_percentage(0.0));
        $this->assertNull(course_progress::floor_percentage(null));
    }

    /**
     * No progress without completion tracking, nor for a teacher.
     */
    public function test_no_progress_without_tracking(): void {
        [$course, $student] = $this->scenario(0);
        $this->setUser($student);
        $this->assertNull(course_progress::percentage($course, $student->id));
        [$course, , $teacher] = $this->scenario();
        $this->setUser($teacher);
        $this->assertNull(course_progress::percentage($course, $teacher->id));
    }

    /**
     * A course with tracking and one student, who is logged in.
     *
     * @param array $record Course fields.
     * @return array [course, student]
     */
    private function tracked_course(array $record = []): array {
        $this->resetAfterTest();
        set_config('enablecompletion', 1);
        set_config('enableavailability', 1);
        set_config('allowstealth', 1);
        $course = $this->getDataGenerator()->create_course($record + ['enablecompletion' => 1, 'numsections' => 3]);
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);
        return [get_course($course->id), $student];
    }

    /**
     * Adds an activity tracked by hand.
     *
     * @param \stdClass $course Course.
     * @param string $name Name.
     * @param array $record Fields of the module.
     * @param string $modname Module.
     * @return \stdClass The module instance, with cmid.
     */
    private function activity(\stdClass $course, string $name, array $record = [], string $modname = 'page'): \stdClass {
        return $this->getDataGenerator()->create_module(
            $modname,
            $record + ['course' => $course->id, 'name' => $name, 'section' => 1],
            ['completion' => $record['completion'] ?? COMPLETION_TRACKING_MANUAL]
        );
    }

    /**
     * Marks activities as done by the user.
     *
     * @param \stdClass $course Course.
     * @param \stdClass $user User.
     * @param \stdClass ...$modules Module instances.
     */
    private function complete(\stdClass $course, \stdClass $user, \stdClass ...$modules): void {
        $completion = new \completion_info(get_course($course->id));
        $cms = get_fast_modinfo($course->id, $user->id)->get_cms();
        foreach ($modules as $module) {
            $completion->update_state($cms[$module->cmid], COMPLETION_COMPLETE, $user->id);
        }
    }

    /**
     * Name of the next activity.
     *
     * @param \stdClass $course Course.
     * @param \stdClass $user User.
     * @return string|null
     */
    private function next_name(\stdClass $course, \stdClass $user): ?string {
        return course_progress::next_activity(get_course($course->id), $user->id)?->name;
    }

    /**
     * The order is that of the course page, with the activities of a subsection where the subsection sits.
     */
    public function test_next_follows_course_order_and_subsections(): void {
        [$course, $student] = $this->tracked_course();
        \core\plugininfo\mod::enable_plugin('subsection', 1);
        $later = $this->activity($course, 'Later', ['section' => 2]);
        $first = $this->activity($course, 'First');
        $subsection = $this->getDataGenerator()->create_module('subsection', ['course' => $course->id, 'section' => 1]);
        $after = $this->activity($course, 'After the subsection');
        $delegated = get_fast_modinfo($course->id)->get_cm($subsection->cmid)->get_delegated_section_info();
        $inside = $this->activity($course, 'Inside', ['section' => $delegated->section]);

        $this->assertSame('First', $this->next_name($course, $student));
        $this->complete($course, $student, $first);
        $this->assertSame('Inside', $this->next_name($course, $student));
        $this->complete($course, $student, $inside);
        $this->assertSame('After the subsection', $this->next_name($course, $student));
        $this->complete($course, $student, $after);
        $this->assertSame('Later', $this->next_name($course, $student));
        $this->complete($course, $student, $later);
        $this->assertNull($this->next_name($course, $student));
    }

    /**
     * Nothing inside a hidden subsection is offered.
     */
    public function test_next_skips_a_hidden_subsection(): void {
        [$course, $student] = $this->tracked_course();
        \core\plugininfo\mod::enable_plugin('subsection', 1);
        $subsection = $this->getDataGenerator()->create_module(
            'subsection',
            ['course' => $course->id, 'section' => 1, 'visible' => 0]
        );
        $delegated = get_fast_modinfo($course->id)->get_cm($subsection->cmid)->get_delegated_section_info();
        $this->activity($course, 'Inside', ['section' => $delegated->section]);
        $this->activity($course, 'Outside');
        $this->assertSame('Outside', $this->next_name($course, $student));
    }

    /**
     * Activities that are not to be offered, each for its own reason.
     *
     * @return array
     */
    public static function skipped_provider(): array {
        $future = ['op' => '&', 'c' => [['type' => 'date', 'd' => '>=', 't' => 4000000000]], 'showc' => [true]];
        return [
            'hidden' => ['page', ['visible' => 0]],
            'restricted' => ['page', ['availability' => json_encode($future)]],
            'without address' => ['label', []],
            'without tracking' => ['page', ['completion' => COMPLETION_TRACKING_NONE]],
            'stealth' => ['page', ['visibleoncoursepage' => 0]],
        ];
    }

    /**
     * The activity is passed over in favour of the one after it.
     *
     * @param string $modname Module.
     * @param array $record Fields of the module.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('skipped_provider')]
    public function test_next_skips(string $modname, array $record): void {
        [$course, $student] = $this->tracked_course();
        $this->activity($course, 'Skipped', $record, $modname);
        $this->activity($course, 'Offered');
        $this->assertSame('Offered', $this->next_name($course, $student));
    }

    /**
     * A completed activity is passed over.
     */
    public function test_next_skips_done(): void {
        [$course, $student] = $this->tracked_course();
        $done = $this->activity($course, 'Done');
        $this->activity($course, 'Offered');
        $this->complete($course, $student, $done);
        $this->assertSame('Offered', $this->next_name($course, $student));
    }

    /**
     * An activity being deleted is passed over.
     */
    public function test_next_skips_deletion_in_progress(): void {
        global $DB;
        [$course, $student] = $this->tracked_course();
        $deleted = $this->activity($course, 'Deleted');
        $this->activity($course, 'Offered');
        $DB->set_field('course_modules', 'deletioninprogress', 1, ['id' => $deleted->cmid]);
        rebuild_course_cache($course->id, true);
        $this->assertSame('Offered', $this->next_name($course, $student));
    }

    /**
     * An activity of a type that the course page does not show is passed over, even if it has all the rest.
     */
    public function test_next_skips_undisplayable_type(): void {
        global $DB;
        [$course, $student] = $this->tracked_course();
        $bank = $this->activity($course, 'Bank', [], 'qbank');
        $this->activity($course, 'Offered');
        $DB->set_field('course_modules', 'completion', COMPLETION_TRACKING_MANUAL, ['id' => $bank->cmid]);
        // Core puts banks in the general section: move it where the search passes before the activity offered.
        $section = $DB->get_record('course_sections', ['course' => $course->id, 'section' => 1], '*', MUST_EXIST);
        foreach ($DB->get_records('course_sections', ['course' => $course->id]) as $other) {
            $sequence = array_diff(explode(',', (string) $other->sequence), [$bank->cmid, '']);
            if ($other->id == $section->id) {
                array_unshift($sequence, $bank->cmid);
            }
            $DB->set_field('course_sections', 'sequence', implode(',', $sequence), ['id' => $other->id]);
        }
        $DB->set_field('course_modules', 'section', $section->id, ['id' => $bank->cmid]);
        // Students cannot open banks: allowed here, so that only the type is left to keep it out.
        $role = $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('mod/qbank:view', CAP_ALLOW, $role, \context_module::instance($bank->cmid));
        rebuild_course_cache($course->id, true);
        $cm = get_fast_modinfo($course->id, $student->id)->get_cm($bank->cmid);
        $this->assertNotNull($cm->get_url());
        $this->assertTrue($cm->uservisible);
        $this->assertSame('Offered', $this->next_name($course, $student));
    }

    /**
     * A failing grade does not complete an activity, as in the percentage of core.
     */
    public function test_next_keeps_a_failed_activity(): void {
        [$course, $student] = $this->tracked_course();
        $failed = $this->activity($course, 'Failed');
        $this->activity($course, 'Other');
        $completion = new \completion_info($course);
        $cm = get_fast_modinfo($course->id, $student->id)->get_cm($failed->cmid);
        $data = $completion->get_data($cm, false, $student->id);
        $data->completionstate = COMPLETION_COMPLETE_FAIL;
        $completion->internal_set_data($cm, $data);
        $this->assertSame(0, course_progress::percentage($course, $student->id));
        $this->assertSame('Failed', $this->next_name($course, $student));
    }

    /**
     * Start, continue and complete.
     */
    public function test_band_states(): void {
        [$course, $student] = $this->tracked_course();
        $one = $this->activity($course, 'One');
        $two = $this->activity($course, 'Two & three');
        $band = course_progress::band($course, $student->id);
        $this->assertSame(['state', 'progress', 'nextname', 'nexturl'], array_keys($band));
        $this->assertSame('start', $band['state']);
        $this->assertSame(0, $band['progress']);
        $this->assertSame('One', $band['nextname']);
        $this->assertStringContainsString('/mod/page/view.php?id=' . $one->cmid, $band['nexturl']);

        $this->complete($course, $student, $one);
        $band = course_progress::band($course, $student->id);
        $this->assertSame('continue', $band['state']);
        $this->assertSame(50, $band['progress']);
        $this->assertSame('Two &amp; three', $band['nextname']);

        $this->complete($course, $student, $two);
        $band = course_progress::band($course, $student->id);
        $this->assertSame(['state' => 'complete', 'progress' => 100, 'nextname' => null, 'nexturl' => null], $band);
    }

    /**
     * With one activity of many done the percentage is still 0, but the course has been started.
     */
    public function test_band_continue_below_one_percent(): void {
        [$course, $student] = $this->tracked_course();
        $first = $this->activity($course, 'First');
        for ($i = 0; $i < 100; $i++) {
            $this->activity($course, "Activity $i");
        }
        $this->complete($course, $student, $first);
        $band = course_progress::band(get_course($course->id), $student->id);
        $this->assertSame(0, $band['progress']);
        $this->assertSame('continue', $band['state']);
    }

    /**
     * Only restricted activities, or ones without an address, are left.
     */
    public function test_band_blocked(): void {
        [$course, $student] = $this->tracked_course();
        $done = $this->activity($course, 'Done');
        $this->activity($course, 'Locked', ['availability' => self::skipped_provider()['restricted'][1]['availability']]);
        $this->activity($course, 'Label', [], 'label');
        $this->complete($course, $student, $done);
        $band = course_progress::band(get_course($course->id), $student->id);
        $this->assertSame(['state' => 'blocked', 'progress' => 33, 'nextname' => null, 'nexturl' => null], $band);
    }

    /**
     * No progress without completion, for a teacher, or in a course with nothing tracked.
     */
    public function test_band_none(): void {
        $none = ['state' => 'none', 'progress' => null, 'nextname' => null, 'nexturl' => null];
        [$course, $student] = $this->tracked_course(['enablecompletion' => 0]);
        $this->assertSame($none, course_progress::band($course, $student->id));
        [$course, $student] = $this->tracked_course();
        $this->activity($course, 'Untracked', ['completion' => COMPLETION_TRACKING_NONE]);
        $this->assertSame($none, course_progress::band(get_course($course->id), $student->id));
        $this->activity($course, 'Tracked');
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);
        $this->assertSame($none, course_progress::band(get_course($course->id), $teacher->id));
    }

    /**
     * The single activity format lists one activity only: no status that would point at another.
     */
    public function test_no_status_in_the_single_activity_format(): void {
        [$course, $student] = $this->tracked_course(['format' => 'singleactivity', 'activitytype' => 'page']);
        // Outside section 0, so that the course page stays instead of redirecting to the activity.
        $this->activity($course, 'Not listed');
        $none = ['state' => 'none', 'progress' => null, 'nextname' => null, 'nexturl' => null];
        $this->assertSame($none, course_progress::band(get_course($course->id), $student->id));
        $html = $this->header_html($course, 'course-view-singleactivity');
        $this->assertStringContainsString('sf-courseband', $html);
        $this->assertStringNotContainsString('sf-courseband-status', $html);
        $this->assertStringNotContainsString('Not listed', $html);
    }

    /**
     * Once the caches are warm the number of reads does not grow with the number of activities.
     */
    public function test_band_reads_do_not_grow_with_activities(): void {
        $reads = [];
        foreach ([10, 50] as $number) {
            [$course, $student] = $this->tracked_course();
            $modules = [];
            for ($i = 0; $i < $number; $i++) {
                $modules[] = $this->activity($course, "Activity $i");
            }
            // All but the last are done, so that the search goes through the whole course.
            $this->complete($course, $student, ...array_slice($modules, 0, -1));
            $course = get_course($course->id);
            $this->assertSame('Activity ' . ($number - 1), course_progress::band($course, $student->id)['nextname']);
            $reads[$number] = $this->band_reads($course, $student);
        }
        $this->assertSame($reads[10], $reads[50]);
    }

    /**
     * Database reads of one call, without the copies kept for the request.
     *
     * @param \stdClass $course Course.
     * @param \stdClass $user User.
     * @return int
     */
    private function band_reads(\stdClass $course, \stdClass $user): int {
        global $DB;
        \course_modinfo::clear_instance_cache();
        \cache::make_from_params(\cache_store::MODE_REQUEST, 'core', 'course_progress')->purge();
        $before = $DB->perf_get_reads();
        course_progress::band($course, $user->id);
        return $DB->perf_get_reads() - $before;
    }

    /**
     * Sets up a page like a course script does and returns the header of the theme.
     *
     * @param \stdClass $course Course.
     * @param string $pagetype Page type.
     * @param string $layout Page layout.
     * @return string HTML.
     */
    private function header_html(\stdClass $course, string $pagetype = 'course-view-topics', string $layout = 'course'): string {
        global $PAGE;
        $PAGE = new \moodle_page();
        $PAGE->set_course(get_course($course->id));
        $PAGE->set_url('/course/view.php', ['id' => $course->id]);
        $PAGE->set_pagelayout($layout);
        $PAGE->set_pagetype($pagetype);
        $PAGE->set_heading($course->fullname);
        $PAGE->force_theme('sisface');
        $renderer = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertInstanceOf(\theme_sisface\output\core_renderer::class, $renderer);
        return $renderer->full_header();
    }

    /**
     * The band holds the native header, with one h1, the progress and the button.
     */
    public function test_course_band(): void {
        [$course] = $this->tracked_course();
        $this->activity($course, 'Locked secret', ['availability' => self::skipped_provider()['restricted'][1]['availability']]);
        $this->activity($course, 'Open one');
        $html = $this->header_html($course);
        $this->assertStringContainsString('sf-courseband', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('id="page-header"', $html);
        $this->assertStringContainsString('id="page-navbar"', $html);
        $this->assertStringContainsString('role="progressbar"', $html);
        $this->assertMatchesRegularExpression('~>\s*Start\s*</a>~', $html);
        $this->assertStringContainsString('Open one', $html);
        $this->assertStringNotContainsString('Locked secret', $html);
        $this->assertStringNotContainsString('sf-courseband-image', $html);
    }

    /**
     * The course image, when there is one.
     */
    public function test_course_band_image(): void {
        global $CFG;
        [$course] = $this->tracked_course();
        get_file_storage()->create_file_from_string([
            'contextid' => \context_course::instance($course->id)->id, 'component' => 'course',
            'filearea' => 'overviewfiles', 'itemid' => 0, 'filepath' => '/', 'filename' => 'a cover.png',
        ], file_get_contents($CFG->dirroot . '/lib/tests/fixtures/gd-logo.png'));
        \cache::make('core', 'course_image')->delete($course->id);
        $this->assertMatchesRegularExpression(
            '~<img class="sf-courseband-image" src="[^"]+/course/overviewfiles/a%20cover\.png" alt="">~',
            $this->header_html($course)
        );
    }

    /**
     * While editing only the image and the title remain.
     */
    public function test_course_band_while_editing(): void {
        global $USER;
        [$course] = $this->tracked_course();
        $this->activity($course, 'Open one');
        $this->setAdminUser();
        $USER->editing = 1;
        $html = $this->header_html($course);
        $this->assertStringContainsString('sf-courseband-editing', $html);
        $this->assertStringNotContainsString('sf-courseband-status', $html);
    }

    /**
     * No band on a section page, on an activity, on the front page, nor with the setting off.
     */
    public function test_course_band_only_on_the_course_page(): void {
        [$course] = $this->tracked_course();
        $this->assertStringNotContainsString('sf-courseband', $this->header_html($course, 'course-view-section-topics'));
        $this->assertStringNotContainsString('sf-courseband', $this->header_html($course, 'mod-page-view', 'incourse'));
        $this->assertStringNotContainsString('sf-courseband', $this->header_html(get_site(), 'site-index', 'frontpage'));
        $this->assertStringNotContainsString('sf-courseband', $this->header_html(get_site(), 'course-view-site'));
        set_config('courseband', 0, 'theme_sisface');
        $this->assertStringNotContainsString('sf-courseband', $this->header_html($course));
    }

    /**
     * The section cards are a class of the body, on unless switched off.
     */
    public function test_section_cards_class(): void {
        [$course] = $this->tracked_course();
        $this->header_html($course);
        global $PAGE;
        $renderer = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertStringContainsString('sf-section-cards', $renderer->body_css_classes());
        set_config('sectioncards', 0, 'theme_sisface');
        $this->assertStringNotContainsString('sf-section-cards', $renderer->body_css_classes());
        unset_config('sectioncards', 'theme_sisface');
        [$course] = $this->tracked_course(['format' => 'social']);
        $this->header_html($course, 'course-view-social');
        $renderer = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertStringNotContainsString('sf-section-cards', $renderer->body_css_classes());
    }
}
