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

use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;
use theme_sisface\privacy\provider;

/**
 * Tests for the privacy provider of theme_sisface.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \theme_sisface\privacy\provider
 */
final class privacy_provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * The side rail preference and the data of the accessibility bar are declared, with existing strings.
     */
    public function test_metadata(): void {
        $items = provider::get_metadata(new collection('theme_sisface'))->get_collection();
        $this->assertCount(4, $items);
        $names = array_map(static fn($item) => $item->get_name(), $items);
        $this->assertSame(['theme_sisface_railcollapsed', 'core_user', 'browser', 'vlibras'], $names);
        foreach ($items as $item) {
            $this->assertTrue(get_string_manager()->string_exists($item->get_summary(), 'theme_sisface'));
        }
    }

    /**
     * The preference of the user is exported, and nothing when it was never saved.
     */
    public function test_export_user_preferences(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $writer = writer::with_context(\context_system::instance());

        provider::export_user_preferences($user->id);
        $this->assertFalse($writer->has_any_data());

        set_user_preference('theme_sisface_railcollapsed', 1, $user);
        provider::export_user_preferences($user->id);
        $preference = $writer->get_user_preferences('theme_sisface')->theme_sisface_railcollapsed;
        $this->assertSame(get_string('yes'), $preference->value);
        $this->assertNotEmpty($preference->description);
    }
}
