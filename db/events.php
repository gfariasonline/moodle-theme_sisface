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

/**
 * Events that change the course list of the side menu.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [];
foreach (
    [
        \core\event\user_enrolment_created::class,
        \core\event\user_enrolment_updated::class,
        \core\event\user_enrolment_deleted::class,
        \core\event\enrol_instance_updated::class,
        \core\event\course_updated::class,
        \core\event\course_deleted::class,
        \core\event\course_category_updated::class,
    ] as $event
) {
    $observers[] = ['eventname' => $event, 'callback' => \theme_sisface\observer::class . '::courses_changed'];
}
