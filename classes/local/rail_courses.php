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
 * The "My courses" list of the side rail: the courses in progress of the current user.
 *
 * The rail is on every page, so the list and its progress are kept in the session cache for a few minutes. Changes of
 * enrolments and courses empty it (db/events.php).
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class rail_courses {
    /** @var int Most courses listed. */
    public const LIMIT = 5;

    /**
     * Returns the context of the course list.
     *
     * @param \moodle_page $page Page being rendered.
     * @param int $userid The current user: enrolments and progress are read for the session user.
     * @return array Keys hascourses, courses and allcoursesurl (empty when My courses is off).
     */
    public static function export(\moodle_page $page, int $userid): array {
        global $CFG, $OUTPUT;

        $none = ['hascourses' => false, 'courses' => [], 'allcoursesurl' => ''];
        // A setting that was never saved is on, its default.
        if (get_config('theme_sisface', 'railcourses') === '0' || !isloggedin() || isguestuser()) {
            return $none;
        }
        // The progress of the current course is asked even when the list comes from the cache, and not every page
        // has loaded this.
        require_once($CFG->libdir . '/completionlib.php');
        $current = $page->course->id == SITEID ? 0 : (int) $page->course->id;
        $courses = self::cached($userid, $current);
        if (!$courses) {
            return $none;
        }

        $items = [];
        foreach ($courses as $course) {
            $context = \context_course::instance($course['id'], IGNORE_MISSING);
            if (!$context) {
                // Deleted since the list was built.
                continue;
            }
            $name = trim(format_string(
                get_course_display_name_for_list((object) $course),
                true,
                ['context' => $context, 'escape' => false]
            ));
            $progress = $course['progress'];
            $iscurrent = $course['id'] === $current;
            // The course page shows the progress of now in its band; core keeps the figure for the rest of the request.
            if ($iscurrent && $page->pagelayout === 'course') {
                $progress = course_progress::percentage($page->course, $userid);
            }
            $colour = (string) $OUTPUT->get_generated_color_for_id($course['id']);
            $colour = palette::is_valid($colour) ? $colour : palette::DEFAULTS['maincolor'];
            $items[] = [
                'name' => $name,
                'initial' => side_rail::initial($name),
                'url' => (new \moodle_url('/course/view.php', ['id' => $course['id']]))->out(false),
                'colour' => $colour,
                'oncolour' => palette::readable(palette::text_on($colour), $colour),
                'hasprogress' => $progress !== null,
                'progress' => $progress,
                'iscurrent' => $iscurrent,
                'ariacurrent' => $iscurrent ? ($page->pagelayout === 'course' ? 'page' : 'true') : '',
            ];
        }

        return [
            'hascourses' => !empty($items),
            'courses' => $items,
            // Off by default: without the page there is no link to offer.
            'allcoursesurl' => empty($CFG->enablemycourses) ? '' : (new \moodle_url('/my/courses.php'))->out(false),
        ];
    }

    /**
     * The list from the cache, built again when the user moved to another course, or removed one from the course
     * overview block or put it back.
     *
     * @param int $userid User.
     * @param int $current Course of the page, 0 outside courses.
     * @return array[] Keys id, fullname, shortname and progress.
     */
    private static function cached(int $userid, int $current): array {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        // A preference of the user, which raises no event.
        $hidden = implode(',', get_hidden_courses_on_timeline($userid));
        $cache = \cache::make('theme_sisface', 'railcourses');
        $entry = $cache->get($userid);
        if ($entry === false || $entry['hidden'] !== $hidden || ($current && $entry['visited'] !== $current)) {
            $entry = ['visited' => $current, 'hidden' => $hidden, 'courses' => self::load($userid)];
            $cache->set($userid, $entry);
        }
        return $entry['courses'];
    }

    /**
     * Reads the courses in progress, the last accessed first, those never accessed last.
     *
     * In progress as the course overview block counts it: not ended, not completed and already started. Courses the
     * user removed from that block, and hidden courses, are left out.
     *
     * @param int $userid User.
     * @return array[]
     */
    private static function load(int $userid): array {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');

        $enrolled = enrol_get_my_courses('enddate, enablecompletion', 'ul.timeaccess DESC, c.fullname ASC');
        $hidden = array_flip(get_hidden_courses_on_timeline($userid));
        $courses = [];
        foreach ($enrolled as $course) {
            if (
                !$course->visible || isset($hidden[$course->id])
                    || course_classify_for_timeline($course) !== COURSE_TIMELINE_INPROGRESS
            ) {
                continue;
            }
            $courses[] = [
                'id' => (int) $course->id,
                'fullname' => $course->fullname,
                'shortname' => $course->shortname,
                'progress' => course_progress::percentage($course, $userid),
            ];
            if (count($courses) === self::LIMIT) {
                break;
            }
        }
        return $courses;
    }
}
