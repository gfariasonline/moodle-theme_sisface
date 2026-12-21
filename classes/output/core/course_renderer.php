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

namespace theme_sisface\output\core;

use theme_sisface\local\course_image;
use theme_sisface\local\course_prices;

/**
 * Course renderer of theme_sisface: the course lists of the front page are shown as cards.
 *
 * The "available courses" and "my courses" lists of the front page layout, and the list of the courses of a category in
 * /course/index.php, change. Capabilities, hidden courses,
 * limits, the "view more" link, paging and search are the ones of core: every method calls the parent and only the
 * markup of one course box and the heading of the available list are replaced. Search results, the combo list and
 * the enrolment page print core's output.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_renderer extends \core_course_renderer {
    /** @var string Page layout whose lists become cards. */
    private const LAYOUT = 'frontpage';

    /** @var string Page layout of /course/index.php, where the list of the courses of a category becomes cards too. */
    private const CATEGORY_LAYOUT = 'coursecategory';

    /** @var int Characters of the summary kept; the rest would never be seen with three lines. */
    private const SUMMARY_LENGTH = 400;

    /** @var string|null List being printed: 'available', 'enrolled', or null when the lists are not cards. */
    private ?string $list = null;

    /** @var array<int, string[]> Price texts of the available list, by course id. */
    private array $prices = [];

    /**
     * Prints the list of available courses; on the front page layout its boxes are cards with prices.
     *
     * @return string
     */
    public function frontpage_available_courses() {
        return $this->with_list('available', fn() => parent::frontpage_available_courses());
    }

    /**
     * Prints the list of the courses of the user; on the front page layout its boxes are cards without prices.
     *
     * @return string
     */
    public function frontpage_my_courses() {
        return $this->with_list('enrolled', fn() => parent::frontpage_my_courses());
    }

    /**
     * Loads the prices of the courses of the list, then lets core print it.
     *
     * @param \coursecat_helper $chelper Display options.
     * @param array $courses Courses to display.
     * @param int|null $totalcount Total number of courses.
     * @return string
     */
    protected function coursecat_courses(\coursecat_helper $chelper, $courses, $totalcount = null) {
        $this->prices = [];
        $category = $this->list === null && $this->page->pagelayout === self::CATEGORY_LAYOUT;
        if ($category) {
            $this->list = 'available';
        }
        if ($this->list === 'available' && $courses) {
            $this->prices = course_prices::for_courses(array_map(fn($course) => (int) $course->id, $courses));
        }
        try {
            return parent::coursecat_courses($chelper, $courses, $totalcount);
        } finally {
            if ($category) {
                $this->list = null;
                $this->prices = [];
            }
        }
    }

    /**
     * Prints one course as a card in the front page lists; everywhere else it is core's course box.
     *
     * @param \coursecat_helper $chelper Display options.
     * @param \core_course_list_element|\stdClass $course Course.
     * @param string $additionalclasses Position classes of core (odd, even, first, last).
     * @return string
     */
    protected function coursecat_coursebox(\coursecat_helper $chelper, $course, $additionalclasses = '') {
        if ($this->list === null || $chelper->get_show_courses() < self::COURSECAT_SHOW_COURSES_EXPANDED) {
            return parent::coursecat_coursebox($chelper, $course, $additionalclasses);
        }
        if ($course instanceof \stdClass) {
            $course = new \core_course_list_element($course);
        }
        return $this->render_from_template('theme_sisface/course_card', $this->card_context($chelper, $course, $additionalclasses));
    }

    /**
     * Replaces the heading of the available list with the one of the theme settings and adds its text under it.
     *
     * @param string $skipdivid Id of the skip link target.
     * @param string $contentsdivid Id of the part.
     * @param string $header Heading text.
     * @param string $contents Content of the part; an empty one still prints nothing. Heading and text change only
     *     when it holds cards, not for the lone "add a new course" button.
     * @return string
     */
    protected function frontpage_part($skipdivid, $contentsdivid, $header, $contents) {
        if (
            $contentsdivid === 'frontpage-available-course-list' && $this->page->pagelayout === self::LAYOUT
            && str_contains((string) $contents, 'sf-course-card')
        ) {
            $title = $this->setting('coursestitle');
            if ($title !== '') {
                $header = $title;
            }
            $text = $this->setting('coursestext');
            if ($text !== '') {
                $contents = \html_writer::tag('p', $text, ['class' => 'sf-courses-text']) . $contents;
            }
        }
        return parent::frontpage_part($skipdivid, $contentsdivid, $header, $contents);
    }

    /**
     * Runs a front page list with the card mode on, only when the page uses the front page layout.
     *
     * @param string $list 'available' or 'enrolled'.
     * @param callable $print Prints the list through the parent.
     * @return string
     */
    private function with_list(string $list, callable $print): string {
        if ($this->page->pagelayout !== self::LAYOUT) {
            return $print();
        }
        $this->list = $list;
        try {
            return $print();
        } finally {
            $this->list = null;
            $this->prices = [];
        }
    }

    /**
     * Formats a short text of the theme settings: filters run, then the result is escaped.
     *
     * @param string $name Setting name.
     * @return string Escaped text, empty when the setting is empty.
     */
    private function setting(string $name): string {
        $value = trim((string) ($this->page->theme->settings->{$name} ?? ''));
        if ($value === '') {
            return '';
        }
        $options = ['context' => \context_system::instance(), 'escape' => false];
        return s(trim(format_string($value, true, $options)));
    }

    /**
     * Builds the data of the card template.
     *
     * @param \coursecat_helper $chelper Display options.
     * @param \core_course_list_element $course Course.
     * @param string $additionalclasses Position classes of core.
     * @return array
     */
    private function card_context(\coursecat_helper $chelper, \core_course_list_element $course, string $additionalclasses): array {
        $name = $chelper->get_course_formatted_name($course);
        $image = course_image::card_url($course)
            ?: \core_course\external\course_summary_exporter::get_course_image($course)
            ?: $this->output->get_generated_image_for_id($course->id);
        $summary = $this->summary($chelper, $course);
        $prices = $this->prices[$course->id] ?? [];
        $hidden = !$course->visible;
        $category = '';
        if ($this->page->pagelayout === self::CATEGORY_LAYOUT) {
            $coursecategory = \core_course_category::get((int) $course->category, IGNORE_MISSING);
            $category = $coursecategory ? $coursecategory->get_formatted_name() : '';
        }

        return [
            'id' => $course->id,
            'type' => self::COURSECAT_TYPE_COURSE,
            'classes' => trim('coursebox sf-course-card ' . $additionalclasses . ($hidden ? ' sf-course-card-hidden' : '')),
            'url' => (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            'name' => $name,
            'image' => $image,
            'hascategory' => $category !== '',
            'category' => $category,
            'hidden' => $hidden,
            'hiddentext' => get_string('hiddenfromstudents'),
            'hassummary' => $summary !== '',
            'summary' => $summary,
            'hasprice' => !empty($prices),
            'prices' => array_values($prices),
            'pricelabel' => get_string('price', 'theme_sisface'),
            'viewcourse' => get_string('viewcourse', 'theme_sisface'),
        ];
    }

    /**
     * Returns the summary as escaped plain text: the formatted (and cleaned) summary with its tags removed.
     *
     * @param \coursecat_helper $chelper Display options.
     * @param \core_course_list_element $course Course.
     * @return string Escaped text, empty when the course has no summary.
     */
    private function summary(\coursecat_helper $chelper, \core_course_list_element $course): string {
        if (!$course->has_summary()) {
            return '';
        }
        $html = $chelper->get_course_formatted_summary($course, ['overflowdiv' => false, 'noclean' => false, 'para' => false]);
        // Block ends and line breaks become spaces, so that "one</p><p>two" does not read "onetwo".
        $html = preg_replace('~</?(p|div|li|ul|ol|br|h[1-6]|tr|td|blockquote)\b[^>]*>~i', ' ', $html) ?? '';
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5);
        $text = trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text) ?? '');
        return s(\core_text::substr($text, 0, self::SUMMARY_LENGTH));
    }
}
