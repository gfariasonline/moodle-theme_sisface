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

use theme_sisface\local\course_prices;

/**
 * Tests for the course prices of the front page cards.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \theme_sisface\local\course_prices
 */
final class course_prices_test extends \advanced_testcase {
    /**
     * Enables the fee method and creates a course.
     *
     * @return \stdClass The course.
     */
    private function setup_course(): \stdClass {
        \core\plugininfo\enrol::enable_plugin('fee', 1);
        return $this->getDataGenerator()->create_course();
    }

    /**
     * Adds an enrolment instance straight to the table, so that any value, even a malformed one, can be stored.
     *
     * @param \stdClass $course Course.
     * @param array $fields Fields to override.
     * @return int Instance id.
     */
    private function add_instance(\stdClass $course, array $fields = []): int {
        global $DB;
        return $DB->insert_record('enrol', (object) ($fields + [
            'enrol' => 'fee',
            'courseid' => $course->id,
            'status' => ENROL_INSTANCE_ENABLED,
            'cost' => '100.00',
            'currency' => 'BRL',
            'enrolstartdate' => 0,
            'enrolenddate' => 0,
            'sortorder' => 1,
            'timecreated' => time(),
            'timemodified' => time(),
        ]));
    }

    /**
     * Without a paid method there is no price, and an empty list does not touch the database.
     */
    public function test_no_paid_method_means_no_price(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->setup_course();
        $this->assertSame([], course_prices::for_courses([$course->id]));

        $reads = $DB->perf_get_reads();
        $this->assertSame([], course_prices::for_courses([]));
        $this->assertSame($reads, $DB->perf_get_reads());
    }

    /**
     * Several methods in the same currency give the lowest value; two currencies give two texts, sorted by code.
     */
    public function test_lowest_per_currency_sorted_by_code(): void {
        $this->resetAfterTest();
        $course = $this->setup_course();
        $this->add_instance($course, ['cost' => '200.00']);
        $this->add_instance($course, ['cost' => '100.00']);
        $this->assertSame(
            [$course->id => [\core_payment\helper::get_cost_as_string(100, 'BRL')]],
            course_prices::for_courses([$course->id])
        );

        $this->add_instance($course, ['cost' => '15.50', 'currency' => 'USD']);
        $this->assertSame(
            [$course->id => [
                \core_payment\helper::get_cost_as_string(100, 'BRL'),
                \core_payment\helper::get_cost_as_string(15.5, 'USD'),
            ]],
            course_prices::for_courses([$course->id])
        );
    }

    /**
     * The text is the one of the payment helper, in English.
     */
    public function test_price_is_formatted_in_english(): void {
        $this->resetAfterTest();
        $course = $this->setup_course();
        $this->add_instance($course, ['cost' => '1234.5']);
        $english = course_prices::for_courses([$course->id])[$course->id][0];
        $this->assertStringContainsString('1,234.50', $english);
    }

    /**
     * The text follows the language of the user: reais with the Brazilian separators.
     */
    public function test_price_is_formatted_in_brazilian_portuguese(): void {
        $this->resetAfterTest();
        if (!get_string_manager()->translation_exists('pt_br')) {
            $this->markTestSkipped('The pt_br language pack is not installed.');
        }
        $course = $this->setup_course();
        $this->add_instance($course, ['cost' => '1234.5']);
        force_current_language('pt_br');
        $text = course_prices::for_courses([$course->id])[$course->id][0];
        $this->assertSame(\core_payment\helper::get_cost_as_string(1234.5, 'BRL'), $text);
        $this->assertStringContainsString('R$', $text);
        $this->assertStringContainsString('1.234,50', $text);
    }

    /**
     * A NULL enrolment window means no limit, as in the enrolment pages of the paid methods.
     */
    public function test_null_dates_mean_no_limit(): void {
        $this->resetAfterTest();
        $course = $this->setup_course();
        $this->add_instance($course, ['enrolstartdate' => null, 'enrolenddate' => null]);
        $this->assertCount(1, course_prices::for_courses([$course->id]));
    }

    /**
     * Below one cent the paid methods say "no cost", so there is no price; a cent is one.
     */
    public function test_cost_under_one_cent_is_no_price(): void {
        $this->resetAfterTest();
        $course = $this->setup_course();
        $this->add_instance($course, ['cost' => '0.004']);
        $this->assertSame([], course_prices::for_courses([$course->id]));
        $this->add_instance($course, ['cost' => '0.01']);
        $this->assertSame(
            [$course->id => [\core_payment\helper::get_cost_as_string(0.01, 'BRL')]],
            course_prices::for_courses([$course->id])
        );
    }

    /**
     * A NULL or empty cost takes the default of the method, like a cost of zero does.
     *
     * @dataProvider empty_cost_provider
     * @param string|null $cost Stored cost.
     */
    public function test_null_or_empty_cost_uses_the_default(?string $cost): void {
        $this->resetAfterTest();
        $course = $this->setup_course();
        set_config('cost', '25', 'enrol_fee');
        $this->add_instance($course, ['cost' => $cost]);
        $this->assertSame(
            [$course->id => [\core_payment\helper::get_cost_as_string(25, 'BRL')]],
            course_prices::for_courses([$course->id])
        );
    }

    /**
     * Empty costs.
     *
     * @return array
     */
    public static function empty_cost_provider(): array {
        return ['null' => [null], 'empty' => ['']];
    }

    /**
     * Disabled instances, disabled methods and enrolment windows that are closed or not yet open give no price.
     */
    public function test_inactive_methods_are_ignored(): void {
        $this->resetAfterTest();
        $course = $this->setup_course();
        $this->add_instance($course, ['status' => ENROL_INSTANCE_DISABLED]);
        $this->add_instance($course, ['enrolenddate' => time() - DAYSECS]);
        $this->add_instance($course, ['enrolstartdate' => time() + DAYSECS]);
        $this->assertSame([], course_prices::for_courses([$course->id]));

        // A window that is open now counts.
        $this->add_instance($course, ['enrolstartdate' => time() - DAYSECS, 'enrolenddate' => time() + DAYSECS, 'cost' => '9']);
        $this->assertCount(1, course_prices::for_courses([$course->id]));

        // A method switched off in the site hides all of its instances.
        $other = $this->setup_course();
        $this->add_instance($other);
        \core\plugininfo\enrol::enable_plugin('fee', 0);
        $this->assertSame([], course_prices::for_courses([$other->id]));
    }

    /**
     * Zero, negative, text and out of range costs, and unknown or malformed currencies, give no price and no error.
     *
     * @dataProvider malformed_provider
     * @param string|null $cost Stored cost.
     * @param string|null $currency Stored currency.
     */
    public function test_malformed_data_gives_no_price(?string $cost, ?string $currency): void {
        $this->resetAfterTest();
        $course = $this->setup_course();
        $this->add_instance($course, ['cost' => $cost, 'currency' => $currency]);
        $this->assertSame([], course_prices::for_courses([$course->id]));
    }

    /**
     * Malformed values.
     *
     * @return array
     */
    public static function malformed_provider(): array {
        return [
            'zero' => ['0', 'BRL'],
            'zero text' => ['0.00', 'BRL'],
            'negative' => ['-5', 'BRL'],
            'text' => ['abc', 'BRL'],
            'infinite' => ['1e999', 'BRL'],
            'null cost' => [null, 'BRL'],
            'no currency' => ['10', null],
            'empty currency' => ['10', ''],
            'short currency' => ['10', 'BR'],
            'lower currency' => ['10', 'brl'],
            'unknown currency' => ['10', 'ZZZ'],
            'a number as currency' => ['10', '123'],
        ];
    }

    /**
     * An empty cost uses the default of the method, as the method itself does; other methods do not.
     */
    public function test_empty_cost_uses_the_default_only_for_methods_that_do(): void {
        $this->resetAfterTest();
        $course = $this->setup_course();
        set_config('cost', '49.9', 'enrol_fee');
        $this->add_instance($course, ['cost' => '0']);
        $this->assertSame(
            [$course->id => [\core_payment\helper::get_cost_as_string(49.9, 'BRL')]],
            course_prices::for_courses([$course->id])
        );

        // The cost column belongs to every method: a method whose code does not read a default never gets one.
        $other = $this->getDataGenerator()->create_course();
        \core\plugininfo\enrol::enable_plugin('self', 1);
        set_config('cost', '30', 'enrol_self');
        $this->add_instance($other, ['enrol' => 'self', 'cost' => '0', 'currency' => 'BRL']);
        $this->assertSame([], course_prices::for_courses([$other->id]));
    }

    /**
     * A method that is not a paid one but fills the cost column with a valid cost and currency still counts: the rule
     * is generic, so that third-party methods such as PayPal or Stripe work without a list.
     */
    public function test_generic_rule_counts_other_methods(): void {
        $this->resetAfterTest();
        $course = $this->setup_course();
        \core\plugininfo\enrol::enable_plugin('paypal', 1);
        $this->add_instance($course, ['enrol' => 'paypal', 'cost' => '30', 'currency' => 'USD']);
        $this->assertSame(
            [$course->id => [\core_payment\helper::get_cost_as_string(30, 'USD')]],
            course_prices::for_courses([$course->id])
        );
    }

    /**
     * Twenty courses cost as many reads as one, once the configuration caches are warm: the number of reads of a
     * query depends on the database driver, but never on the number of courses.
     */
    public function test_one_query_for_many_courses(): void {
        global $DB;
        $this->resetAfterTest();
        $ids = [];
        for ($i = 0; $i < 20; $i++) {
            $course = $this->setup_course();
            $ids[] = $course->id;
            $this->add_instance($course, ['cost' => (string) (10 + $i)]);
        }
        course_prices::for_courses($ids);

        $reads = $DB->perf_get_reads();
        course_prices::for_courses([$ids[0]]);
        $onecourse = $DB->perf_get_reads() - $reads;

        $reads = $DB->perf_get_reads();
        $prices = course_prices::for_courses($ids);
        $this->assertSame($onecourse, $DB->perf_get_reads() - $reads);
        $this->assertGreaterThan(0, $onecourse);
        $this->assertCount(20, $prices);
    }
}
