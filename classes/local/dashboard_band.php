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
 * Data of the band under the header of the dashboard: greeting and the course to continue.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dashboard_band {
    /**
     * Whether the page gets the band: the own dashboard of a logged in user, with the setting on.
     *
     * The layout alone is not enough: the editor of the default dashboard uses it too, in the system context, and the
     * messages page in the user context. The page type tells the dashboard from the messages.
     *
     * @param \moodle_page $page Page.
     * @return bool
     */
    public static function is_enabled(\moodle_page $page): bool {
        global $USER;

        return get_config('theme_sisface', 'dashboardband') !== '0'
            && $page->pagelayout === 'mydashboard' && $page->pagetype === 'my-index'
            && isloggedin() && !isguestuser()
            && $page->context->contextlevel == CONTEXT_USER
            && $page->context->instanceid == $USER->id;
    }

    /**
     * Returns the data of the band for the current user.
     *
     * The user id must be that of the current user: the greeting and the progress are read from the session.
     *
     * Call it only for a page that gets the band: the greeting may be the once-per-session message of the site.
     *
     * @param int $userid User.
     * @return array greeting, course (name, url, progress, hasprogress) or null, mycoursesurl or null.
     */
    public static function export(int $userid): array {
        global $CFG;

        return [
            'greeting' => self::greeting(),
            'course' => self::last_course($userid),
            // Off by default: without the page there is no link to offer.
            'mycoursesurl' => empty($CFG->enablemycourses) ? null : (new \moodle_url('/my/courses.php'))->out(false),
        ];
    }

    /**
     * The welcome message of the site where the native header would show it, otherwise a short greeting.
     *
     * Asking for the message marks it as shown, so the header of core does not repeat it. It is only asked for on the
     * sites whose header prints it on the dashboard; elsewhere it stays for the home page.
     *
     * @return string Plain text.
     */
    private static function greeting(): string {
        global $USER;

        if (in_array(get_home_page(), [HOMEPAGE_MY, HOMEPAGE_MYCOURSES])) {
            $message = \core_user::welcome_message();
            if ($message !== null) {
                return (string) $message;
            }
        }
        return get_string('dashboardgreeting', 'theme_sisface', $USER->firstname);
    }

    /**
     * The last course the user opened and can still reach.
     *
     * @param int $userid User.
     * @return array|null
     */
    private static function last_course(int $userid): ?array {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');

        $recent = course_get_recent_courses($userid, 1);
        if (!$recent) {
            return null;
        }
        // The recent list lacks the completion fields.
        $course = get_course(reset($recent)->id);
        $progress = course_progress::percentage($course, $userid);

        return [
            // Ready HTML, as the course name of the front page cards: the template prints it with triple braces.
            'name' => format_string(
                get_course_display_name_for_list($course),
                true,
                ['context' => \context_course::instance($course->id)]
            ),
            'url' => (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            'progress' => $progress,
            'hasprogress' => $progress !== null,
        ];
    }
}
