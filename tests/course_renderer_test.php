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

/**
 * Tests for the course renderer of theme_sisface: cards on the front page only.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \theme_sisface\output\core\course_renderer
 */
final class course_renderer_test extends \advanced_testcase {
    /**
     * Forces the theme before anything else: the data generators fire events that read the theme of the page, and the
     * theme can no longer be forced after that.
     */
    protected function setUp(): void {
        global $PAGE, $OUTPUT;
        parent::setUp();
        $this->resetAfterTest();
        $PAGE->set_url('/');
        $PAGE->set_context(\context_system::instance());
        $PAGE->force_theme('sisface');
        // Filters and templates print through the global output, which is the bootstrap one until the page sets it up.
        $OUTPUT = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
    }

    /**
     * Returns the course renderer for a page layout.
     *
     * @param string $layout Page layout.
     * @return \theme_sisface\output\core\course_renderer
     */
    private function get_renderer(string $layout = 'frontpage'): \theme_sisface\output\core\course_renderer {
        global $PAGE;
        $PAGE->set_pagelayout($layout);
        $renderer = $PAGE->get_renderer('core', 'course', RENDERER_TARGET_GENERAL);
        $this->assertInstanceOf(\theme_sisface\output\core\course_renderer::class, $renderer);
        return $renderer;
    }

    /**
     * Removes the random parts of the markup (generated element ids) so that two renderings can be compared.
     *
     * @param string $html Markup.
     * @return string
     */
    private function stable(string $html): string {
        $html = preg_replace('/action-menu-(toggle-)?\d+/', 'action-menu-N', $html);
        return preg_replace('/[0-9a-f]{13,}/', 'ID', $html);
    }

    /**
     * Adds a paid fee instance to a course.
     *
     * @param \stdClass $course Course.
     * @param string $cost Cost.
     */
    private function make_paid(\stdClass $course, string $cost = '100.00'): void {
        global $DB;
        \core\plugininfo\enrol::enable_plugin('fee', 1);
        $DB->insert_record('enrol', (object) [
            'enrol' => 'fee', 'courseid' => $course->id, 'status' => ENROL_INSTANCE_ENABLED, 'cost' => $cost,
            'currency' => 'BRL', 'enrolstartdate' => 0, 'enrolenddate' => 0, 'sortorder' => 5,
            'timecreated' => time(), 'timemodified' => time(),
        ]);
    }

    /**
     * On the front page the available courses are cards with a price; the course is linked, the image is decorative.
     */
    public function test_front_page_available_courses_are_cards_with_price(): void {
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Alpha course', 'summary' => '<p>About alpha</p>']);
        $free = $this->getDataGenerator()->create_course(['fullname' => 'Free course']);
        $this->make_paid($course);
        $this->setAdminUser();
        $renderer = $this->get_renderer();

        $html = $renderer->frontpage_available_courses();
        $this->assertStringContainsString('sf-course-card', $html);
        $this->assertStringContainsString('data-courseid="' . $course->id . '"', $html);
        $this->assertStringContainsString('data-type="1"', $html);
        $this->assertStringContainsString('coursebox', $html);
        $this->assertStringContainsString('<h3', $html);
        $this->assertStringContainsString('/course/view.php?id=' . $course->id, $html);
        $this->assertStringContainsString('Alpha course', $html);
        $this->assertStringContainsString('About alpha', $html);
        $this->assertStringContainsString('loading="lazy"', $html);
        $this->assertStringContainsString('alt=""', $html);
        $this->assertStringContainsString(\core_payment\helper::get_cost_as_string(100, 'BRL'), $html);
        $this->assertStringContainsString(get_string('price', 'theme_sisface'), $html);
        // Only the paid course has a price: the free one prints no price block.
        $this->assertSame(1, substr_count($html, 'sf-course-price"'));
        $this->assertStringContainsString('Free course', $html);
    }

    /**
     * Outside the front page layout the output is the one of core, byte for byte.
     */
    public function test_other_layouts_keep_the_core_output(): void {
        global $PAGE;
        $course = $this->getDataGenerator()->create_course(['summary' => 'Some summary']);
        $this->make_paid($course);
        $this->setAdminUser();
        $renderer = $this->get_renderer('standard');
        $core = new \core_course_renderer($PAGE, RENDERER_TARGET_GENERAL);

        $html = $renderer->frontpage_available_courses();
        $this->assertStringNotContainsString('sf-course-card', $html);
        $this->assertSame($core->frontpage_available_courses(), $html);
        $this->assertSame($core->frontpage_my_courses(), $renderer->frontpage_my_courses());
        $this->assertSame($this->stable($core->course_search_form('')), $this->stable($renderer->course_search_form('')));
        $this->assertSame(
            $this->stable($core->search_courses(['search' => 'Some'])),
            $this->stable($renderer->search_courses(['search' => 'Some']))
        );
    }

    /**
     * Search results and the category list keep the core output even on the front page layout, and so does the combo list.
     */
    public function test_front_page_search_and_combo_list_keep_the_core_output(): void {
        global $PAGE;
        $category = $this->getDataGenerator()->create_category();
        $this->getDataGenerator()->create_course(['category' => $category->id, 'summary' => 'Searchable summary']);
        $this->setAdminUser();
        $renderer = $this->get_renderer();
        $core = new \core_course_renderer($PAGE, RENDERER_TARGET_GENERAL);

        $this->assertSame(
            $this->stable($core->search_courses(['search' => 'Searchable'])),
            $this->stable($renderer->search_courses(['search' => 'Searchable']))
        );
        $this->assertSame($core->frontpage_combo_list(), $renderer->frontpage_combo_list());
        $this->assertSame($core->frontpage_categories_list(), $renderer->frontpage_categories_list());
        $this->assertSame(
            $this->stable($core->course_category($category->id)),
            $this->stable($renderer->course_category($category->id))
        );
        $this->assertStringNotContainsString('sf-course-card', $renderer->search_courses(['search' => 'Searchable']));
    }

    /**
     * A student does not get the name or the price of a hidden course; a teacher sees it dimmed with a text badge.
     */
    public function test_hidden_courses(): void {
        $hidden = $this->getDataGenerator()->create_course(['fullname' => 'Secret course', 'visible' => 0]);
        $this->make_paid($hidden, '77');
        $student = $this->getDataGenerator()->create_user();
        $this->setUser($student);
        $renderer = $this->get_renderer();
        $html = $renderer->frontpage_available_courses();
        $this->assertStringNotContainsString('Secret course', $html);
        $this->assertStringNotContainsString(\core_payment\helper::get_cost_as_string(77, 'BRL'), $html);

        $this->setAdminUser();
        $html = $this->get_renderer()->frontpage_available_courses();
        $this->assertStringContainsString('Secret course', $html);
        $this->assertStringContainsString('sf-course-card-hidden', $html);
        $this->assertStringContainsString(get_string('hiddenfromstudents'), $html);
    }

    /**
     * The enrolled list has cards but no price.
     */
    public function test_enrolled_list_has_no_price(): void {
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Mine']);
        $this->make_paid($course);
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->setUser($student);
        $renderer = $this->get_renderer();

        $html = $renderer->frontpage_my_courses();
        $this->assertStringContainsString('sf-course-card', $html);
        $this->assertStringContainsString('frontpage-course-list-enrolled', $html);
        $this->assertStringNotContainsString(\core_payment\helper::get_cost_as_string(100, 'BRL'), $html);
        $this->assertStringNotContainsString('sf-course-price', $html);
        // The same course in the available list keeps its price.
        $this->assertStringContainsString(
            \core_payment\helper::get_cost_as_string(100, 'BRL'),
            $renderer->frontpage_available_courses()
        );
    }

    /**
     * The summary is plain text: no tag, no script, and a course without summary has no summary block.
     */
    public function test_summary_is_plain_text(): void {
        $this->getDataGenerator()->create_course([
            'fullname' => 'With summary',
            'summary' => '<p>Hello <b>bold</b></p><script>alert(1)</script><img src=x onerror=alert(2)>'
                . '<a href="javascript:alert(3)">link</a>',
        ]);
        $this->getDataGenerator()->create_course(['fullname' => 'Bare', 'summary' => '']);
        $this->setAdminUser();
        $html = $this->get_renderer()->frontpage_available_courses();

        $this->assertStringContainsString('Hello bold', $html);
        $this->assertStringNotContainsString('alert', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertSame(1, substr_count($html, 'class="sf-course-summary'));
    }

    /**
     * A course with an overview image uses it; one without gets the pattern generated by Moodle.
     */
    public function test_image_is_the_overview_file_or_the_generated_pattern(): void {
        global $CFG;
        $with = $this->getDataGenerator()->create_course(['fullname' => 'Has image']);
        $this->getDataGenerator()->create_course(['fullname' => 'No image']);
        get_file_storage()->create_file_from_pathname([
            'contextid' => \context_course::instance($with->id)->id,
            'component' => 'course',
            'filearea' => 'overviewfiles',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'cover.png',
        ], $CFG->dirroot . '/lib/tests/fixtures/gd-logo.png');
        $this->setAdminUser();
        $html = $this->get_renderer()->frontpage_available_courses();

        $this->assertStringContainsString('/course/overviewfiles/cover.png', $html);
        $this->assertStringContainsString('src="data:image/svg+xml;base64,', $html);
    }

    /**
     * The course name in the card is escaped, and the link text names the course for screen readers.
     */
    public function test_name_is_escaped_and_the_more_link_names_the_course(): void {
        $this->getDataGenerator()->create_course(['fullname' => 'Tom & <i>Jerry</i>']);
        $this->setAdminUser();
        $html = $this->get_renderer()->frontpage_available_courses();
        $this->assertStringNotContainsString('<i>Jerry', $html);
        // One real link per course, named after it; the "view course" copy is out of the tab order and the tree.
        $this->assertMatchesRegularExpression(
            '~<h3[^>]*><a [^>]*href="[^"]*course/view\.php\?id=\d+">Tom &amp; Jerry</a></h3>~',
            $html
        );
        $this->assertMatchesRegularExpression(
            '~<a class="sf-course-more"[^>]* tabindex="-1" aria-hidden="true">'
                . preg_quote(get_string('viewcourse', 'theme_sisface'), '~') . '</a>~',
            $html
        );
    }

    /**
     * The heading and text of the available list come from the theme settings, filtered and escaped; empty falls back to core.
     */
    public function test_courses_title_and_text(): void {
        global $CFG, $PAGE;
        $this->getDataGenerator()->create_course();
        $this->setAdminUser();
        $CFG->frontpage = (string) FRONTPAGEALLCOURSELIST;
        $PAGE->theme->settings->coursestitle = 'Our <b>courses</b> & more';
        $PAGE->theme->settings->coursestext = 'Pick one <script>alert(1)</script>';
        $html = $this->get_renderer()->frontpage();

        $this->assertStringContainsString('<h2', $html);
        $this->assertStringContainsString('<h2>Our courses &amp; more</h2>', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString('Pick one', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString(get_string('availablecourses'), strip_tags($html));
        $this->assertSame(1, substr_count($html, 'id="frontpage-available-course-list"'));

        $PAGE->theme->settings->coursestitle = '';
        $PAGE->theme->settings->coursestext = '';
        $html = $this->get_renderer()->frontpage();
        $this->assertStringContainsString(get_string('availablecourses'), $html);
        $this->assertStringNotContainsString('sf-courses-text', $html);
    }

    /**
     * The labels follow the language of the user.
     */
    public function test_labels_in_brazilian_portuguese(): void {
        $course = $this->getDataGenerator()->create_course();
        $this->make_paid($course);
        $this->setAdminUser();
        if (!get_string_manager()->translation_exists('pt_br')) {
            $this->markTestSkipped('The pt_br language pack is not installed.');
        }
        force_current_language('pt_br');
        $html = $this->get_renderer()->frontpage_available_courses();
        $this->assertStringContainsString('Preço', $html);
        $this->assertStringContainsString('Saiba mais', $html);
        $this->assertStringContainsString('R$', $html);
    }

    /**
     * The text under the heading is printed only with cards: not for the lone "add a new course" button.
     */
    public function test_text_is_not_printed_without_cards(): void {
        global $CFG, $PAGE;
        $CFG->frontpage = (string) FRONTPAGEALLCOURSELIST;
        $PAGE->theme->settings->coursestitle = 'Our courses';
        $PAGE->theme->settings->coursestext = 'Pick one';
        $this->setAdminUser();
        $html = $this->get_renderer()->frontpage();
        $this->assertStringContainsString(get_string('addnewcourse'), $html);
        $this->assertStringNotContainsString('Pick one', $html);
        $this->assertStringNotContainsString('sf-courses-text', $html);
        $this->assertStringNotContainsString('Our courses', $html);
    }

    /**
     * With no courses the list prints nothing, no heading either.
     */
    public function test_empty_list_prints_no_heading(): void {
        global $CFG, $PAGE;
        $this->getDataGenerator()->create_user();
        $this->setUser($this->getDataGenerator()->create_user());
        $CFG->frontpage = (string) FRONTPAGEALLCOURSELIST;
        $PAGE->theme->settings->coursestitle = 'Our courses';
        $html = $this->get_renderer()->frontpage();
        $this->assertStringNotContainsString('Our courses', $html);
        $this->assertStringNotContainsString('frontpage-available-course-list', $html);
    }
}
