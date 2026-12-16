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

    /**
     * The first activity, in the order of the course page, that the user can open and has not completed.
     *
     * The activities of a subsection come where the subsection sits. Ask it for the current user: for anybody else
     * core reads the completion of one activity at a time.
     *
     * @param \stdClass $course Course as returned by get_course().
     * @param int $userid User.
     * @return \cm_info|null Null without completion in the course, or with nothing to offer.
     */
    public static function next_activity(\stdClass $course, int $userid): ?\cm_info {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');

        $completion = new \completion_info($course);
        if (!$completion->is_enabled()) {
            return null;
        }
        foreach (get_fast_modinfo($course, $userid)->get_listed_section_info_all() as $section) {
            $cm = self::first_pending($section, $completion, $userid);
            if ($cm) {
                return $cm;
            }
        }
        return null;
    }

    /**
     * What the course page says about the progress of the current user.
     *
     * States: none (no progress is tracked for this user, or the format lists a single activity), start, continue,
     * complete, and blocked (something is still to be done, but no activity can be offered: restricted, or without a
     * page of its own).
     *
     * @param \stdClass $course Course as returned by get_course().
     * @param int $userid User: the current one, as in percentage().
     * @return array state, progress (whole number or null), nextname (HTML or null), nexturl (or null).
     */
    public static function band(\stdClass $course, int $userid): array {
        // The single activity format does not list the other activities, so there is nothing to send the user to.
        $raw = $course->format === 'singleactivity'
            ? null
            : \core_completion\progress::get_course_progress_percentage($course, $userid);
        $band = ['state' => 'none', 'progress' => self::floor_percentage($raw), 'nextname' => null, 'nexturl' => null];
        if ($raw === null) {
            return $band;
        }
        if ($band['progress'] === 100) {
            $band['state'] = 'complete';
            return $band;
        }
        $next = self::next_activity($course, $userid);
        if (!$next) {
            $band['state'] = 'blocked';
            return $band;
        }
        // Not the rounded number: one activity of two hundred is already a start.
        $band['state'] = $raw > 0 ? 'continue' : 'start';
        $band['nextname'] = $next->get_formatted_name();
        $band['nexturl'] = $next->get_url()->out(false);
        return $band;
    }

    /**
     * The first pending activity of a section, going into its subsections.
     *
     * @param \section_info $section Section.
     * @param \completion_info $completion Completion of the course.
     * @param int $userid User.
     * @return \cm_info|null
     */
    private static function first_pending(\section_info $section, \completion_info $completion, int $userid): ?\cm_info {
        foreach ($section->get_sequence_cm_infos() as $cm) {
            $delegated = $cm->get_delegated_section_info();
            if ($delegated) {
                // A subsection the user cannot open hides what is in it.
                $found = $cm->uservisible ? self::first_pending($delegated, $completion, $userid) : null;
                if ($found) {
                    return $found;
                }
                continue;
            }
            // Not is_visible_on_course_page(): that is true of a restricted activity, whose name must not show.
            if (
                !$cm->uservisible || $cm->deletioninprogress || $cm->is_stealth() || !$cm->is_of_type_that_can_display()
                    || $cm->completion == COMPLETION_TRACKING_NONE || !$cm->get_url()
            ) {
                continue;
            }
            // Done as core counts it for the percentage: a failing grade is not.
            $state = $completion->get_data($cm, true, $userid)->completionstate;
            if ($state != COMPLETION_COMPLETE && $state != COMPLETION_COMPLETE_PASS) {
                return $cm;
            }
        }
        return null;
    }
}
