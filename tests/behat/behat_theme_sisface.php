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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ExpectationException;

/**
 * Behat steps of theme_sisface.
 *
 * @package    theme_sisface
 * @category   test
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_theme_sisface extends behat_base {
    /**
     * Stores a real image as the site logo, so that it renders.
     *
     * @Given /^the site logo is a real image$/
     */
    public function the_site_logo_is_a_real_image(): void {
        global $CFG;

        $context = context_system::instance();
        $storage = get_file_storage();
        $storage->delete_area_files($context->id, 'core_admin', 'logo');
        $storage->create_file_from_pathname([
            'contextid' => $context->id,
            'component' => 'core_admin',
            'filearea' => 'logo',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'logo.png',
        ], $CFG->dirroot . '/lib/tests/fixtures/gd-logo.png');
        set_config('logo', '/logo.png', 'core_admin');
    }

    /**
     * Stores the custom menu of the site; a table of config values cannot hold its several lines.
     *
     * @Given /^the custom menu items are:$/
     * @param \Behat\Gherkin\Node\PyStringNode $items One item per line.
     */
    public function the_custom_menu_items_are(\Behat\Gherkin\Node\PyStringNode $items): void {
        set_config('custommenuitems', $items->getRaw());
    }

    /**
     * Compiles the stylesheet again, as saving a setting of the theme does; setting the config value alone does not.
     *
     * @Given /^the stylesheet of the theme is built again$/
     */
    public function the_stylesheet_of_the_theme_is_built_again(): void {
        theme_reset_all_caches();
    }

    /**
     * Checks the name of the toggle of the side menu: the text it renders, which the narrow menu keeps out of sight.
     *
     * @Then /^the toggle of the side menu is named "(?P<name_string>[^"]*)"$/
     * @param string $name Expected name.
     */
    public function the_toggle_of_the_side_menu_is_named(string $name): void {
        $actual = $this->evaluate_script(
            "return document.querySelector('[data-action=\"sf-rail-toggle\"]').innerText.trim();"
        );
        if ($actual !== $name) {
            throw new ExpectationException("The toggle is named \"$actual\" instead of \"$name\"", $this->getSession());
        }
    }

    /**
     * Checks the background colour of the native drawer of the primary menu.
     *
     * @Then /^the drawer of the primary menu has the background "(?P<colour_string>[^"]*)"$/
     * @param string $colour Computed colour, as rgb(r, g, b).
     */
    public function the_drawer_of_the_primary_menu_has_the_background(string $colour): void {
        $actual = $this->evaluate_script(
            "return getComputedStyle(document.getElementById('theme_boost-drawers-primary')).backgroundColor;"
        );
        if ($actual !== $colour) {
            throw new ExpectationException("The drawer background is $actual instead of $colour", $this->getSession());
        }
    }

    /**
     * Checks the frame of a login model: its class is present, Boost's left panel is not, and exactly one logo is
     * printed, and it is the frame's, loaded and visible (the native templates print none), and there is one h1.
     *
     * @Then /^I should see the login frame "(?P<variant_string>(?:centre|left|split))" with a single logo$/
     * @param string $variant Model name.
     */
    public function i_should_see_the_login_frame_with_a_single_logo(string $variant): void {
        $this->execute('behat_general::should_exist', ['body.pagelayout-login #page.sf-login-' . $variant, 'css_element']);
        $this->execute('behat_general::should_not_exist', ['.login-layout-left', 'css_element']);
        $this->execute('behat_general::should_exist', ['#page .sf-login-logo img', 'css_element']);
        $this->execute('behat_general::should_be_visible', ['#page .sf-login-logo img', 'css_element']);
        $this->execute('behat_general::should_not_exist', [
            "(//div[@id='page']//*[contains(@class, 'sf-login-logo')]//img)[2]",
            'xpath_element',
        ]);
        $this->execute('behat_general::should_not_exist', ['#loginlogo', 'css_element']);
        $this->execute('behat_general::should_not_exist', ['#logoimage', 'css_element']);
        $loaded = $this->evaluate_script(
            "return document.querySelector('#page .sf-login-logo img').naturalWidth > 0;"
        );
        if (!$loaded) {
            throw new ExpectationException('The login logo did not load', $this->getSession());
        }
        // One h1 in the rendered page: the frame's own is hidden with display: none when the content brings one.
        $headings = $this->evaluate_script(
            "return Array.from(document.querySelectorAll('h1')).filter(function(h) {"
            . " return getComputedStyle(h).display !== 'none'; }).length;"
        );
        if ((int) $headings !== 1) {
            throw new ExpectationException("The page has $headings visible h1 headings instead of one", $this->getSession());
        }
    }

    /**
     * Checks the front page: no horizontal scroll and exactly one h1, the site name.
     *
     * @Then /^the front page has no horizontal scroll and one h1$/
     */
    public function the_front_page_has_no_horizontal_scroll_and_one_h1(): void {
        $scroll = $this->evaluate_script(
            "return document.documentElement.scrollWidth - document.documentElement.clientWidth;"
        );
        if ((int) $scroll > 0) {
            throw new ExpectationException("The page scrolls horizontally by $scroll px", $this->getSession());
        }
        $headings = $this->evaluate_script("return document.querySelectorAll('h1').length;");
        if ((int) $headings !== 1) {
            throw new ExpectationException("The page has $headings h1 headings instead of one", $this->getSession());
        }
    }
    /**
     * Reads the state of the banner: the active slide, what is visible and the indicator in use.
     *
     * @return array Keys active (1-based number of the active slide), count, visible (numbers of the slides that are
     *     visible), title (text of the h2 of the active slide), indicator (1-based number of the indicator in use).
     */
    private function banner_state(): array {
        $json = $this->evaluate_script(
            "return JSON.stringify((function() {"
            . " var root = document.getElementById('sf-hero'); if (!root) { return {}; }"
            . " var slides = Array.from(root.querySelectorAll('.sf-hero-slide'));"
            . " var active = slides.findIndex(function(s) { return s.classList.contains('active'); });"
            . " var visible = [];"
            . " slides.forEach(function(s, i) { if (getComputedStyle(s).visibility === 'visible') { visible.push(i + 1); } });"
            . " var h = active >= 0 ? slides[active].querySelector('h2') : null;"
            . " var dots = Array.from(root.querySelectorAll('.carousel-indicators [data-bs-slide-to]'));"
            . " var current = dots.findIndex(function(d) { return d.getAttribute('aria-current') === 'true'; });"
            . " var sliding = !!root.querySelector('.carousel-item-next, .carousel-item-prev');"
            . " return {active: active + 1, count: slides.length, visible: visible, title: h ? h.textContent.trim() : '',"
            . " indicator: current + 1, sliding: sliding};"
            . "})());"
        );
        return json_decode((string) $json, true) ?: [];
    }

    /**
     * Checks that the banner is at rest on a slide: that slide is the only one visible and has its title, and its
     * indicator is the one marked as current. Slides that are hidden are not in the tab order or read out.
     *
     * @Then /^the banner shows slide (?P<number>\d+) of (?P<total>\d+) titled "(?P<title_string>(?:[^"]|\\")*)"$/
     * @param int $number Slide number.
     * @param int $total Slides in the banner.
     * @param string $title Title of the slide.
     */
    public function the_banner_shows_slide(int $number, int $total, string $title): void {
        $this->the_banner_shows_slide_within($number, $total, $title, 5);
    }

    /**
     * The same, waiting up to some seconds for the slide to come.
     *
     * @Then /^the banner shows slide (?P<n>\d+) of (?P<t>\d+) titled "(?P<title_string>[^"]*)" within (?P<secs>\d+) seconds$/
     * @param int $n Slide number.
     * @param int $t Slides in the banner.
     * @param string $title Title of the slide.
     * @param int $secs Longest wait.
     */
    public function the_banner_shows_slide_within(int $n, int $t, string $title, int $secs): void {
        $until = microtime(true) + $secs;
        do {
            $state = $this->banner_state();
            $done = ($state['active'] ?? 0) === $n && empty($state['sliding']);
            if (!$done) {
                usleep(250000);
            }
        } while (!$done && microtime(true) < $until);

        if (($state['count'] ?? 0) !== $t || ($state['active'] ?? 0) !== $n) {
            throw new ExpectationException(
                'The banner shows slide ' . ($state['active'] ?? '?') . ' of ' . ($state['count'] ?? '?')
                . " instead of slide $n of $t",
                $this->getSession()
            );
        }
        if (($state['title'] ?? '') !== $title) {
            throw new ExpectationException(
                'The title of the slide is "' . ($state['title'] ?? '') . "\" instead of \"$title\"",
                $this->getSession()
            );
        }
        if (($state['visible'] ?? []) !== [$n]) {
            throw new ExpectationException(
                'The slides that are visible are ' . json_encode($state['visible'] ?? []) . " instead of only $n",
                $this->getSession()
            );
        }
        if (($state['indicator'] ?? 0) !== $n) {
            throw new ExpectationException(
                'The indicator in use is ' . ($state['indicator'] ?? '?') . " instead of $n",
                $this->getSession()
            );
        }
    }

    /**
     * Checks that the banner does not move for some seconds, which is how a pause that sticks is told from one that does not.
     *
     * @Then /^the banner stays on slide (?P<number>\d+) for (?P<seconds>\d+) seconds$/
     * @param int $number Slide number.
     * @param int $seconds Time to watch.
     */
    public function the_banner_stays_on_slide(int $number, int $seconds): void {
        $until = microtime(true) + $seconds;
        do {
            $state = $this->banner_state();
            if (($state['active'] ?? 0) !== $number) {
                throw new ExpectationException(
                    'The banner moved to slide ' . ($state['active'] ?? '?') . " while it should stay on slide $number",
                    $this->getSession()
                );
            }
            usleep(500000);
        } while (microtime(true) < $until);
    }

    /**
     * Checks whether screen readers are told about slide changes: not while the slides change by themselves.
     *
     * @Then /^the banner announces slide changes "(?P<answer>yes|no)"$/
     * @param string $answer yes for aria-live polite, no for off.
     */
    public function the_banner_announces_slide_changes(string $answer): void {
        $live = $this->evaluate_script("return document.querySelector('#sf-hero .carousel-inner').getAttribute('aria-live');");
        $expected = $answer === 'yes' ? 'polite' : 'off';
        if ($live !== $expected) {
            throw new ExpectationException("aria-live is \"$live\" instead of \"$expected\"", $this->getSession());
        }
    }

    /**
     * Checks that the arrows, indicators and pause button are at least 24 by 24 pixels, and each has a name.
     *
     * @Then /^the banner controls are at least 24 pixels wide and high$/
     */
    public function the_banner_controls_are_big_enough(): void {
        $small = $this->evaluate_script(
            "return Array.from(document.querySelectorAll('#sf-hero .sf-hero-controls button')).filter(function(b) {"
            . " var r = b.getBoundingClientRect();"
            . " return r.width < 24 || r.height < 24 || !b.getAttribute('aria-label'); }).length;"
        );
        $total = $this->evaluate_script("return document.querySelectorAll('#sf-hero .sf-hero-controls button').length;");
        if ((int) $total < 5 || (int) $small !== 0) {
            throw new ExpectationException("$small of $total banner controls are too small or have no name", $this->getSession());
        }
    }

    /**
     * Checks that the picture of the banner is only decoration (empty alt text) and that it loaded.
     *
     * @Then /^the banner image is decoration and loaded$/
     */
    public function the_banner_image_is_decoration_and_loaded(): void {
        $image = $this->evaluate_script(
            "return (function() { var i = document.querySelector('#sf-hero .sf-hero-image');"
            . " return i ? JSON.stringify({alt: i.getAttribute('alt'), ok: i.complete && i.naturalWidth > 0,"
            . " loading: i.getAttribute('loading')}) : ''; })();"
        );
        $image = json_decode((string) $image, true);
        if (!$image || $image['alt'] !== '' || !$image['ok'] || $image['loading'] !== 'eager') {
            throw new ExpectationException('The banner image is not a loaded, decorative, eager picture', $this->getSession());
        }
    }

    /**
     * Adds a paid enrolment instance (enrol_fee) to a course, straight in the table.
     *
     * @Given /^I set the paid enrolment "(?P<cost_string>[^"]*)" "(?P<currency_string>[A-Z]{3})" in "(?P<shortname_string>[^"]*)"$/
     * @param string $cost Cost.
     * @param string $currency Currency code.
     * @param string $shortname Course short name.
     */
    public function i_set_the_paid_enrolment_in_the_course(string $cost, string $currency, string $shortname): void {
        global $DB;
        $course = $DB->get_record('course', ['shortname' => $shortname], '*', MUST_EXIST);
        $DB->insert_record('enrol', (object) [
            'enrol' => 'fee', 'courseid' => $course->id, 'status' => ENROL_INSTANCE_ENABLED, 'cost' => $cost,
            'currency' => $currency, 'enrolstartdate' => 0, 'enrolenddate' => 0, 'sortorder' => 10,
            'timecreated' => time(), 'timemodified' => time(),
        ]);
    }

    /**
     * Checks that the browser is on the enrolment page of a course (a student is sent there by the course address).
     *
     * @Then /^the current page is the enrolment page of the course "(?P<shortname_string>[^"]*)"$/
     * @param string $shortname Course short name.
     */
    public function the_current_page_is_the_enrolment_page_of_the_course(string $shortname): void {
        global $DB;
        $course = $DB->get_record('course', ['shortname' => $shortname], '*', MUST_EXIST);
        $url = $this->getSession()->getCurrentUrl();
        if (!preg_match('~/enrol/index\.php\?id=' . $course->id . '$~', $url)) {
            throw new ExpectationException('Unexpected page: ' . $url, $this->getSession());
        }
    }

    /**
     * Checks whether a question of the FAQ is open: the native open state of its details element.
     *
     * @Then /^FAQ question (?P<number>\d+) should be (?P<state>open|closed)$/
     * @param int $number Position of the question, from 1.
     * @param string $state Open or closed.
     */
    public function faq_question_should_be(int $number, string $state): void {
        $open = $this->evaluate_script(
            "return (function() { var d = document.querySelectorAll('#sf-faq details.sf-faq-item')[" . ($number - 1) . "];"
            . " return d ? d.open : null; })();"
        );
        if ($open === null) {
            throw new ExpectationException("There is no FAQ question $number", $this->getSession());
        }
        if ((bool) $open !== ($state === 'open')) {
            throw new ExpectationException("FAQ question $number is not $state", $this->getSession());
        }
    }

    /**
     * Checks that a question of the FAQ shows its answer: the answer is rendered and has a size when open.
     *
     * @Then /^FAQ question (?P<number>\d+) should show the answer "(?P<text_string>[^"]*)"$/
     * @param int $number Position of the question, from 1.
     * @param string $text Text of the answer.
     */
    public function faq_question_should_show_the_answer(int $number, string $text): void {
        $json = $this->evaluate_script(
            "return (function() { var a = document.querySelectorAll('#sf-faq details.sf-faq-item')[" . ($number - 1) . "];"
            . " a = a ? a.querySelector('.sf-faq-answer') : null;"
            . " return JSON.stringify(a ? {text: a.textContent, height: a.getBoundingClientRect().height} : null); })();"
        );
        $answer = json_decode((string) $json, true);
        if (!$answer || strpos($answer['text'], $text) === false || $answer['height'] <= 0) {
            throw new ExpectationException("FAQ question $number does not show \"$text\"", $this->getSession());
        }
    }

    /**
     * Checks that every question of the FAQ is a target of at least 44 pixels high and wide, and that the whole
     * section stays inside the window.
     *
     * @Then /^the FAQ questions are at least 44 pixels high and stay inside the window$/
     */
    public function the_faq_questions_are_big_enough(): void {
        $json = $this->evaluate_script(
            "return JSON.stringify(Array.from(document.querySelectorAll('#sf-faq summary')).map(function(s) {"
            . " var r = s.getBoundingClientRect(); var d = s.closest('details').getBoundingClientRect();"
            . " return {h: r.height, w: r.width, right: d.right, left: d.left, view: document.documentElement.clientWidth};"
            . "}));"
        );
        $summaries = json_decode((string) $json, true);
        if (!$summaries) {
            throw new ExpectationException('There are no FAQ questions', $this->getSession());
        }
        foreach ($summaries as $summary) {
            if ($summary['h'] < 44 || $summary['w'] < 44 || $summary['left'] < 0 || $summary['right'] > $summary['view']) {
                throw new ExpectationException('A FAQ question is too small or sticks out: ' . $json, $this->getSession());
            }
        }
    }

    /**
     * Skips a scenario on sites without the plugin whose bar the theme gives way to.
     *
     * @Given the plugin local_sisaccessibility is installed
     */
    public function the_accessibility_plugin_is_installed(): void {
        if (\core_component::get_component_directory('local_sisaccessibility') === null) {
            throw new \Moodle\BehatExtension\Exception\SkippedException();
        }
    }

    /**
     * Scrolls the whole page and fails if a floating button of the page ever lies over a link or control of its content.
     *
     * @Then /^no floating button covers a control of the page$/
     */
    public function no_floating_button_covers_a_control(): void {
        // The top bar is absolute on Behat sites only, which would move everything up.
        $script = <<<'JS'
(function() {
    document.body.classList.remove('behat-site');
    const seen = e => e.getBoundingClientRect().width > 2 && getComputedStyle(e).visibility !== 'hidden';
    const floats = [...document.querySelectorAll('.btn-footer-popover, .drawer-toggles .drawer-toggler button')];
    const targets = [...document.querySelectorAll('#page-content a, #page-content button, .collapsesections')];
    const page = document.getElementById('page');
    const scroller = page.scrollHeight > page.clientHeight + 5 ? page : document.scrollingElement;
    const hits = [];
    for (let y = 0; y <= scroller.scrollHeight; y += 20) {
        scroller.scrollTop = y;
        floats.filter(seen).forEach(f => targets.filter(seen).forEach(t => {
            const a = f.getBoundingClientRect(), b = t.getBoundingClientRect();
            if (Math.min(a.right, b.right) - Math.max(a.left, b.left) > 1 &&
                    Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top) > 1) {
                hits.push(t.textContent.trim().slice(0, 40) || t.className);
            }
        }));
    }
    scroller.scrollTop = 0;
    return [...new Set(hits)].join(' | ');
})()
JS;
        $hits = $this->evaluate_script('return ' . $script . ';');
        if ($hits !== '') {
            throw new \Behat\Mink\Exception\ExpectationException("Covered controls: {$hits}", $this->getSession());
        }
    }

    /**
     * Fails unless the first visible element that matches lies where the shell of the side menu puts it, whole inside the
     * window: beside the side menu, in the foot of the side menu, in the bar at the bottom of small screens or above it.
     *
     * @Then /^"(?P<selector_string>(?:[^"]|\\")*)" "css_element" lies (?P<place>[a-z ]+) and inside the window$/
     * @param string $selector CSS selector.
     * @param string $place Where it should be.
     */
    public function element_lies_in_the_shell(string $selector, string $place): void {
        $places = [
            'beside the side menu', 'in the foot of the side menu', 'in the bar at the bottom', 'above the bar at the bottom',
        ];
        if (!in_array($place, $places, true)) {
            throw new \coding_exception("Unknown place: {$place}");
        }
        $script = <<<'JS'
(function(selector, place) {
    const box = e => e.getBoundingClientRect();
    const seen = e => box(e).width > 0 && getComputedStyle(e).visibility !== 'hidden';
    const element = [...document.querySelectorAll(selector)].find(seen);
    if (!element) {
        return 'no visible element';
    }
    const e = box(element);
    const out = [];
    if (e.left < 0 || e.top < 0 || e.right > innerWidth + 0.5 || e.bottom > innerHeight + 0.5) {
        out.push('outside the window ' + JSON.stringify(e));
    }
    const rail = document.querySelector('.sf-rail');
    const bar = box(document.querySelector('nav.navbar.fixed-top'));
    const within = (a, b) => a.left >= b.left - 1 && a.right <= b.right + 1 && a.top >= b.top - 1 && a.bottom <= b.bottom + 1;
    if (place === 'beside the side menu' && (!rail || e.left < box(rail).right)) {
        out.push('not beside the side menu');
    }
    if (place === 'in the foot of the side menu' && (!rail || !within(e, bar) || !within(bar, box(rail)))) {
        out.push('not in the foot of the side menu');
    }
    if (place === 'in the bar at the bottom' && (!within(e, bar) || bar.top < innerHeight / 2)) {
        out.push('not in the bar at the bottom');
    }
    if (place === 'above the bar at the bottom' && (e.bottom > bar.top + 1 || bar.top < innerHeight / 2)) {
        out.push('not above the bar at the bottom');
    }
    return out.join('; ');
})
JS;
        $error = $this->evaluate_script('return ' . $script . '(' . json_encode($selector) . ', ' . json_encode($place) . ');');
        if ($error !== '') {
            throw new \Behat\Mink\Exception\ExpectationException("{$selector}: {$error}", $this->getSession());
        }
    }

    /**
     * Fails if the content of the page starts lower than the given distance from the top of the window.
     *
     * @Then /^the content of the page starts within (?P<pixels>\d+) pixels of the top of the window$/
     * @param int $pixels Largest distance.
     */
    public function content_starts_at_the_top(int $pixels): void {
        $top = $this->evaluate_script("return Math.round(document.getElementById('topofscroll').getBoundingClientRect().top);");
        if ($top > $pixels) {
            throw new \Behat\Mink\Exception\ExpectationException("The content starts {$top}px from the top", $this->getSession());
        }
    }
}
