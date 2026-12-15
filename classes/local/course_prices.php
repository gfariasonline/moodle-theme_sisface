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
 * Prices of the courses listed as cards on the front page.
 *
 * The enrolment table is read once for all the courses of a list. An instance counts as a price when, together:
 * - it is enabled and its method is enabled in the site;
 * - today is inside its enrolment window (enrolstartdate and enrolenddate, 0 or NULL meaning no limit, as in the
 *   enrolment pages of fee and paypal);
 * - its cost is a finite number of at least 0.01 (below that the pages of fee and paypal show "no cost") and its
 *   currency is a 3 letter ISO code known to Moodle.
 *
 * The `cost` column is shared by every method and not every method means money by it, so no method is trusted by
 * name: the cost is accepted only together with a currency Moodle knows, which is what Moodle's own payment code and
 * third-party methods such as PayPal or Stripe store. An empty cost falls back to the default cost configured for the
 * method only for the methods whose own enrolment page does the same (see FALLBACK_METHODS).
 * The text is the one the enrolment page prints, without a gateway surcharge: enrol_fee shows its cost without it,
 * and the surcharge is only known after the user picks a gateway.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_prices {
    /** @var string[] Methods whose own code uses the configured default cost when the instance has none. */
    private const FALLBACK_METHODS = ['fee', 'paypal'];

    /** @var float Smallest cost that is a price: the enrolment pages of fee and paypal treat less as no cost. */
    private const MINIMUM = 0.01;

    /** @var int Course ids per query, below the limit of the IN list of the strictest database. */
    private const CHUNK = 500;

    /**
     * Returns the price texts of the courses that have one.
     *
     * @param int[] $courseids Course ids of the list.
     * @return array<int, string[]> Course id => one text per currency, in currency code order; courses without a price
     *     are left out.
     */
    public static function for_courses(array $courseids): array {
        global $DB;

        $courseids = array_values(array_unique(array_filter(array_map('intval', $courseids), fn($id) => $id > 0)));
        $methods = array_values(\core_plugin_manager::instance()->get_enabled_plugins('enrol'));
        if (!$courseids || !$methods) {
            return [];
        }
        $currencies = get_string_manager()->get_list_of_currencies();
        $now = time();

        // Lowest value per course and currency.
        $lowest = [];
        foreach (array_chunk($courseids, self::CHUNK) as $chunk) {
            [$coursesql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'course');
            [$methodsql, $methodparams] = $DB->get_in_or_equal($methods, SQL_PARAMS_NAMED, 'method');
            $params += $methodparams + ['enabled' => ENROL_INSTANCE_ENABLED, 'now1' => $now, 'now2' => $now];
            $instances = $DB->get_recordset_select(
                'enrol',
                "courseid $coursesql AND enrol $methodsql AND status = :enabled
                    AND currency IS NOT NULL AND COALESCE(enrolstartdate, 0) <= :now1
                    AND (COALESCE(enrolenddate, 0) = 0 OR enrolenddate >= :now2)",
                $params,
                '',
                'id, courseid, enrol, cost, currency'
            );
            foreach ($instances as $instance) {
                $amount = self::amount($instance, $currencies);
                if ($amount === null) {
                    continue;
                }
                $code = (string) $instance->currency;
                $current = $lowest[$instance->courseid][$code] ?? null;
                if ($current === null || $amount < $current) {
                    $lowest[$instance->courseid][$code] = $amount;
                }
            }
            $instances->close();
        }

        $prices = [];
        foreach ($lowest as $courseid => $bycurrency) {
            ksort($bycurrency);
            foreach ($bycurrency as $code => $amount) {
                try {
                    $prices[$courseid][] = \core_payment\helper::get_cost_as_string($amount, (string) $code);
                } catch (\Throwable $e) {
                    // A value that cannot be formatted is not a price: the page never breaks because of it.
                    debugging('Course price skipped: ' . $e->getMessage(), DEBUG_DEVELOPER);
                }
            }
        }
        return $prices;
    }

    /**
     * Returns the amount of an instance when it is a valid price.
     *
     * @param \stdClass $instance Row with enrol, cost and currency.
     * @param array $currencies Currency names indexed by code.
     * @return float|null Null when the instance has no valid price.
     */
    private static function amount(\stdClass $instance, array $currencies): ?float {
        if (!preg_match('/^[A-Z]{3}$/', (string) $instance->currency) || !isset($currencies[$instance->currency])) {
            return null;
        }
        // Same order as the enrolment page of fee and paypal: a cost of zero or less (or text, which reads as zero)
        // takes the default of the method, then a cost under one cent is no cost.
        $amount = self::number($instance->cost) ?? 0.0;
        if ($amount <= 0 && in_array($instance->enrol, self::FALLBACK_METHODS, true)) {
            $amount = self::number(get_config('enrol_' . $instance->enrol, 'cost')) ?? 0.0;
        }
        return $amount >= self::MINIMUM ? $amount : null;
    }

    /**
     * Reads a stored cost.
     *
     * @param mixed $value Stored value.
     * @return float|null Null when it is not a finite number.
     */
    private static function number(mixed $value): ?float {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return null;
        }
        $value = trim((string) $value);
        if ($value === '' || !is_numeric($value)) {
            return null;
        }
        $number = (float) $value;
        return is_finite($number) ? $number : null;
    }
}
