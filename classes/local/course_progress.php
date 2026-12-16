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

/**
 * Progress of one user in one course.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_progress {
    /**
     * Returns the completed share of the course as a whole number, rounded down.
     *
     * Ask it for the current user: core counts the activities the logged in person sees.
     *
     * @param \stdClass $course Course as returned by get_course(): completion needs enablecompletion and cacherev.
     * @param int $userid User.
     * @return int|null Null when the progress of this user is not tracked in the course.
     */
    public static function percentage(\stdClass $course, int $userid): ?int {
        return self::floor_percentage(\core_completion\progress::get_course_progress_percentage($course, $userid));
    }

    /**
     * Rounds a percentage of core down, so that 100 only shows when everything is done.
     *
     * The small addition keeps a value such as 28.999999999999996, which stands for 29, from becoming 28.
     *
     * @param float|int|null $value Percentage of core.
     * @return int|null
     */
    public static function floor_percentage(float|int|null $value): ?int {
        return $value === null ? null : (int) floor($value + 1e-9);
    }
}
