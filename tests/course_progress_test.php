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

use theme_sisface\local\course_progress;

/**
 * Tests for the course progress shown by theme_sisface.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \theme_sisface\local\course_progress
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
}
