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
}
