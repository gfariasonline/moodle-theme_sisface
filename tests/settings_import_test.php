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

use theme_sisface\local\settings_export;
use theme_sisface\local\settings_import;

/**
 * Tests for importing the settings file of theme_sisface.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \theme_sisface\local\settings_import
 * @covers     \theme_sisface\local\settings_registry
 */
final class settings_import_test extends \advanced_testcase {
    /**
     * An administrator, who may import.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Builds the text of a settings file.
     *
     * @param array $settings Setting name => value.
     * @param array $changes Fields of the document to replace.
     * @return string
     */
    private function file(array $settings, array $changes = []): string {
        $document = $changes + [
            'component' => 'theme_sisface',
            'format' => 1,
            'release' => '0.1.0',
            'version' => 2026121707,
            'moodle' => '5.3',
            'exported' => '2026-12-17T10:00:00Z',
            'settings' => (object) $settings,
        ];
        return json_encode($document, JSON_THROW_ON_ERROR);
    }

    /**
     * Previews a file.
     *
     * @param array $settings Setting name => value.
     * @return array The plan.
     */
    private function plan(array $settings): array {
        return settings_import::plan(settings_import::parse($this->file($settings))['settings']);
    }

    /**
     * What the exception of a bad file says.
     *
     * @param string $content The file.
     * @param string $identifier Lang string expected.
     */
    private function assert_refused(string $content, string $identifier): void {
        try {
            settings_import::parse($content);
            $this->fail('The file was accepted.');
        } catch (\moodle_exception $exception) {
            $this->assertSame($identifier, $exception->errorcode);
        }
    }

    /**
     * The file a site exports shows nothing to do on the same site.
     */
    public function test_a_fresh_export_has_nothing_to_change(): void {
        $parsed = settings_import::parse(settings_export::json());
        $plan = settings_import::plan($parsed['settings']);
        $this->assertSame([], $plan['changes']);
        $this->assertSame([], $plan['invalid']);
        $this->assertSame([], $plan['ignored']);
        $this->assertSame(count($parsed['settings']), $plan['unchanged']);
        $this->assertSame('0.1.0', $parsed['meta']['release'] === '' ? '0.1.0' : $parsed['meta']['release']);
    }

    /**
     * Export, change the site, import: the values come back.
     */
    public function test_round_trip_restores_the_values(): void {
        $original = [
            'maincolor' => '#112233',
            'slidercount' => '2',
            'sliderautoplay' => '1',
            'faqtitle' => 'Questions, with "quotes" and ção',
            'a11ytools' => 'bold,links',
            'scss' => '.sf-test { color: red; }',
            'introtext' => '<p>Hello <strong>world</strong></p>',
        ];
        foreach ($original as $name => $value) {
            set_config($name, $value, 'theme_sisface');
        }
        $json = settings_export::json();

        set_config('maincolor', '#ffeedd', 'theme_sisface');
        set_config('slidercount', '1', 'theme_sisface');
        set_config('sliderautoplay', '0', 'theme_sisface');
        set_config('faqtitle', 'Other', 'theme_sisface');
        set_config('a11ytools', 'cursor', 'theme_sisface');
        set_config('scss', '', 'theme_sisface');
        set_config('introtext', '', 'theme_sisface');

        $plan = settings_import::plan(settings_import::parse($json)['settings']);
        $this->assertCount(count($original), $plan['changes']);
        $result = settings_import::apply($plan['values']);

        $this->assertSame([], $result['failed']);
        $this->assertSame(count($original), $result['changed']);
        foreach ($original as $name => $value) {
            $this->assertSame($value, get_config('theme_sisface', $name), $name);
        }
    }

    /**
     * Files that are not a settings file of this theme are refused with a clear reason.
     */
    public function test_bad_files_are_refused(): void {
        $this->assert_refused('{"component": "theme_sisface", "format": 1, "settings": {', 'errornotjson');
        $this->assert_refused('', 'errornotjson');
        $this->assert_refused('not json at all', 'errornotjson');
        $this->assert_refused('[1, 2]', 'errornotobject');
        $this->assert_refused('"text"', 'errornotobject');
        $this->assert_refused($this->file([], ['component' => 'theme_boost']), 'errorcomponent');
        $this->assert_refused($this->file([], ['component' => null]), 'errorcomponent');
        $this->assert_refused($this->file([], ['format' => 2]), 'errorformat');
        $this->assert_refused($this->file([], ['format' => '1']), 'errorformat');
        $this->assert_refused($this->file([], ['settings' => ['maincolor', '#fff']]), 'errornosettings');
        $this->assert_refused($this->file([], ['settings' => null]), 'errornosettings');
        $this->assert_refused('{"component": "theme_sisface", "format": 1}', 'errornosettings');
        // Nested deeper than a settings file ever is.
        $this->assert_refused(
            '{"component": "theme_sisface", "format": 1, "settings": {"a": {"b": {"c": {"d": 1}}}}}',
            'errornotjson'
        );
    }

    /**
     * A file over the size limit, or with too many settings, is not even read.
     */
    public function test_size_limits(): void {
        $big = $this->file(['faqtitle' => str_repeat('a', settings_import::MAX_BYTES)]);
        $this->assert_refused($big, 'errorfiletoolarge');

        $many = [];
        for ($i = 0; $i <= settings_import::MAX_KEYS; $i++) {
            $many['unknown' . $i] = '1';
        }
        $this->assert_refused($this->file($many), 'errortoomanykeys');

        // Exactly at the limit is fine.
        $many = array_slice($many, 0, settings_import::MAX_KEYS);
        $parsed = settings_import::parse($this->file($many));
        $this->assertCount(settings_import::MAX_KEYS, $parsed['settings']);
    }

    /**
     * A byte order mark in front of the text is skipped.
     */
    public function test_byte_order_mark_is_skipped(): void {
        $parsed = settings_import::parse("\xEF\xBB\xBF" . $this->file(['maincolor' => '#123456']));
        $this->assertSame(['maincolor' => '#123456'], $parsed['settings']);
    }

    /**
     * Names the theme does not register, and settings that hold files, are listed and ignored.
     */
    public function test_unknown_and_file_settings_are_ignored(): void {
        $theme = get_config('core', 'theme');
        $admins = get_config('core', 'siteadmins');
        $plan = $this->plan([
            'maincolor' => '#0a0a0a',
            'nosuchsetting' => 'x',
            'navbarlogo' => '/logo.png',
            'slide1image' => '/s.png',
            'theme' => 'boost',
            'siteadmins' => '2',
            '../etc' => '1',
        ]);
        $this->assertSame(['maincolor'], array_column($plan['changes'], 'name'));
        $ignored = array_column($plan['ignored'], 'name');
        sort($ignored);
        $this->assertSame(['../etc', 'navbarlogo', 'nosuchsetting', 'siteadmins', 'slide1image', 'theme'], $ignored);
        $this->assertNotEmpty($plan['ignored'][0]['reason']);
        $this->assertSame([], $plan['invalid']);

        $result = settings_import::apply($plan['values']);
        $this->assertSame(1, $result['changed']);
        $this->assertFalse(get_config('theme_sisface', 'nosuchsetting'));
        $this->assertNotSame('/logo.png', get_config('theme_sisface', 'navbarlogo'));
        $this->assertSame($theme, get_config('core', 'theme'));
        $this->assertSame($admins, get_config('core', 'siteadmins'));
    }

    /**
     * A value its own setting refuses is listed with a reason and never saved.
     */
    public function test_invalid_values_are_listed_and_never_saved(): void {
        $bad = [
            'slidercount' => '99',
            'sliderautoplay' => '2',
            'maincolor' => 'red; } body { display: none',
            'slide1btn1url' => 'javascript:alert(1)',
            'a11ytools' => 'bold,nosuchtool',
            'faqtitle' => ['array'],
            'footersitename' => null,
            'faqcount' => 3.5,
            'splitside' => 'diagonal',
            'introtext' => "bad\0byte",
            'scss' => '.a { color: ',
        ];
        $plan = $this->plan($bad + ['loginbgcolor' => '#abcdef']);
        $this->assertSame(['loginbgcolor'], array_column($plan['changes'], 'name'));
        $invalid = array_column($plan['invalid'], 'reason', 'name');
        $this->assertEqualsCanonicalizing(array_keys($bad), array_keys($invalid));
        foreach ($invalid as $name => $reason) {
            $this->assertNotSame('', $reason, $name);
        }

        $before = $this->snapshot();
        settings_import::apply($plan['values']);
        $after = $this->snapshot();
        $this->assertSame(['loginbgcolor'], array_keys(array_diff_assoc($after, $before)));
    }

    /**
     * Applying values straight, bypassing the preview, still refuses the bad ones.
     */
    public function test_apply_checks_again(): void {
        $before = $this->snapshot();
        $result = settings_import::apply([
            'maincolor' => 'javascript:alert(1)',
            'slidercount' => '99',
            'navbarlogo' => 'x',
            'nosuchsetting' => 'x',
            'sliderautoplay' => '1',
        ]);
        $this->assertSame(1, $result['changed']);
        $this->assertEqualsCanonicalizing(
            ['maincolor', 'slidercount', 'navbarlogo', 'nosuchsetting'],
            array_column($result['failed'], 'name')
        );
        $this->assertSame(['sliderautoplay'], array_keys(array_diff_assoc($this->snapshot(), $before)));
    }

    /**
     * An over long value is refused.
     */
    public function test_too_long_value(): void {
        $plan = $this->plan(['scss' => str_repeat('a', 100001)]);
        $this->assertSame(['scss'], array_column($plan['invalid'], 'name'));
        $this->assertSame([], $plan['changes']);
    }

    /**
     * The preview saves nothing and writes no log.
     */
    public function test_preview_saves_nothing(): void {
        global $DB;

        $before = $this->snapshot();
        $logs = $DB->count_records('config_log');
        $marker = $this->theme_cache_marker();

        $plan = $this->plan([
            'maincolor' => '#010203',
            'slidercount' => '3',
            'slide3title' => 'Third',
            'scss' => '.sf { color: blue; }',
            'sliderautoplay' => '1',
            'a11ytools' => 'bold',
        ]);
        $this->assertCount(6, $plan['changes']);

        $this->assertSame($before, $this->snapshot());
        $this->assertSame($logs, $DB->count_records('config_log'));
        $this->assertFileExists($marker);
        // The setting objects are left as they were.
        foreach (\theme_sisface\local\settings_registry::load() as $setting) {
            $this->assertFalse($setting->nosave);
        }
    }

    /**
     * Confirming saves, logs each change in the configuration log and rebuilds the theme caches.
     */
    public function test_apply_saves_logs_and_resets_the_caches(): void {
        global $DB;

        $marker = $this->theme_cache_marker();
        $logs = $DB->count_records('config_log');
        $plan = $this->plan(['maincolor' => '#010203', 'sliderautoplay' => '1']);
        $this->assertFileExists($marker, 'The preview leaves the caches alone.');
        $result = settings_import::apply($plan['values']);

        $this->assertSame(2, $result['changed']);
        $this->assertSame('#010203', get_config('theme_sisface', 'maincolor'));
        $this->assertSame('1', get_config('theme_sisface', 'sliderautoplay'));
        $this->assertSame($logs + 2, $DB->count_records('config_log'));
        $entries = $DB->get_records('config_log', ['plugin' => 'theme_sisface', 'name' => 'maincolor'], 'id DESC', '*', 0, 1);
        $this->assertSame('#010203', reset($entries)->value);
        $this->assertFileDoesNotExist($marker, 'The theme caches were rebuilt.');
    }

    /**
     * Nothing to change leaves the caches alone.
     */
    public function test_nothing_changed_keeps_the_caches(): void {
        $marker = $this->theme_cache_marker();
        $result = settings_import::apply(['maincolor' => get_config('theme_sisface', 'maincolor')]);
        $this->assertSame(0, $result['changed']);
        $this->assertFileExists($marker);
    }

    /**
     * What the preview says will be stored is what is stored, for each kind of setting.
     */
    public function test_preview_predicts_the_stored_value(): void {
        $sample = [
            'maincolor' => 'ABCDEF',
            'accentcolor' => '#0F0',
            'introtext' => '<p> </p>',
            'faqtitle' => 'Plain title',
            'slidercount' => '2',
            'sliderautoplay' => '1',
            'a11ytools' => 'bold,links,bold',
            'scss' => '.x { y: z; }',
            'slide1btn1url' => '/course/index.php',
        ];
        set_config('introtext', '<p>old</p>', 'theme_sisface');
        $plan = $this->plan($sample);
        $this->assertSame([], $plan['invalid']);
        $predicted = array_column($plan['changes'], 'new', 'name');

        settings_import::apply($plan['values']);
        foreach ($predicted as $name => $value) {
            $this->assertSame(get_config('theme_sisface', $name), $value, $name);
        }
        $this->assertSame('', get_config('theme_sisface', 'introtext'));
        $this->assertSame('#ABCDEF', get_config('theme_sisface', 'maincolor'));
        $this->assertSame('bold,links', get_config('theme_sisface', 'a11ytools'));
    }

    /**
     * Boxes that exist only for a larger saved number, such as a third slide, are accepted with the number.
     */
    public function test_settings_of_a_larger_count_are_known(): void {
        set_config('slidercount', '1', 'theme_sisface');
        set_config('faqcount', '1', 'theme_sisface');
        $values = ['slidercount' => '3', 'slide3title' => 'Third slide', 'faqcount' => '2', 'faqquestion2' => 'Second?'];

        $plan = $this->plan($values);
        $this->assertSame([], $plan['ignored']);
        $this->assertSame([], $plan['invalid']);
        $this->assertEqualsCanonicalizing(array_keys($values), array_column($plan['changes'], 'name'));

        $result = settings_import::apply($plan['values']);
        $this->assertSame([], $result['failed']);
        $this->assertSame('Third slide', get_config('theme_sisface', 'slide3title'));
        $this->assertSame('Second?', get_config('theme_sisface', 'faqquestion2'));
        $this->assertSame('3', get_config('theme_sisface', 'slidercount'));
    }

    /**
     * A slide that the number of the file does not reach stays unknown.
     */
    public function test_settings_beyond_the_count_are_ignored(): void {
        set_config('slidercount', '1', 'theme_sisface');
        $plan = $this->plan(['slidercount' => '1', 'slide3title' => 'Third slide']);
        $this->assertSame(['slide3title'], array_column($plan['ignored'], 'name'));
        $this->assertFalse(get_config('theme_sisface', 'slide3title'));
    }

    /**
     * A value fixed in config.php is listed and left alone.
     */
    public function test_locked_settings_are_ignored(): void {
        global $CFG;

        $CFG->forced_plugin_settings['theme_sisface']['maincolor'] = '#000001';
        $plan = $this->plan(['maincolor' => '#0a0a0a', 'accentcolor' => '#0b0b0b']);
        $this->assertSame(['maincolor'], array_column($plan['ignored'], 'name'));
        $this->assertSame(['accentcolor'], array_column($plan['changes'], 'name'));

        $result = settings_import::apply(['maincolor' => '#0a0a0a']);
        $this->assertSame(0, $result['changed']);
        $this->assertSame(['maincolor'], array_column($result['failed'], 'name'));
        unset($CFG->forced_plugin_settings['theme_sisface']['maincolor']);
        $this->assertNotSame('#0a0a0a', get_config('theme_sisface', 'maincolor'));
    }

    /**
     * The reviewed import waits in the session of the person who sent it, under a key.
     */
    public function test_reviewed_import_is_kept_by_key(): void {
        global $SESSION;

        $values = ['maincolor' => '#010203'];
        $token = settings_import::remember($values);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{32}$/', $token);
        $this->assertSame($values, settings_import::recall($token));
        $this->assertNull(settings_import::recall(''));
        $this->assertNull(settings_import::recall(strrev($token)));

        $this->setAdminUser();
        $other = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('moodle/site:config', CAP_ALLOW, $roleid, \context_system::instance()->id);
        role_assign($roleid, $other->id, \context_system::instance()->id);
        $this->setUser($other);
        $this->assertNull(settings_import::recall($token), 'Not for another person.');

        $this->setAdminUser();
        $token = settings_import::remember($values);
        $SESSION->theme_sisface_import->time = time() - 7200;
        $this->assertNull(settings_import::recall($token), 'Not after an hour.');

        $token = settings_import::remember($values);
        settings_import::forget();
        $this->assertNull(settings_import::recall($token));
    }

    /**
     * The file of the picker is read and its draft is discarded.
     */
    public function test_read_draft(): void {
        global $USER;

        $context = \context_user::instance($USER->id);
        $itemid = file_get_unused_draft_itemid();
        $record = [
            'contextid' => $context->id, 'component' => 'user', 'filearea' => 'draft',
            'itemid' => $itemid, 'filepath' => '/', 'filename' => 'settings.json',
        ];
        get_file_storage()->create_file_from_string($record, '{"a": 1}');
        $this->assertSame('{"a": 1}', settings_import::read_draft($itemid));
        $this->assertEmpty(get_file_storage()->get_area_files($context->id, 'user', 'draft', $itemid, 'id', false));

        try {
            settings_import::read_draft($itemid);
            $this->fail('The draft should be gone.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('errornofile', $exception->errorcode);
        }

        $itemid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string(
            ['itemid' => $itemid] + $record,
            str_repeat('a', settings_import::MAX_BYTES + 1)
        );
        try {
            settings_import::read_draft($itemid);
            $this->fail('The file is too large.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('errorfiletoolarge', $exception->errorcode);
        }
    }

    /**
     * Every step needs the capability to configure the site.
     */
    public function test_every_step_requires_the_capability(): void {
        $content = $this->file(['maincolor' => '#010203']);
        $before = $this->snapshot();
        $this->setUser($this->getDataGenerator()->create_user());
        foreach (
            [
                fn() => settings_import::parse($content),
                fn() => settings_import::plan(['maincolor' => '#010203']),
                fn() => settings_import::apply(['maincolor' => '#010203']),
                fn() => settings_import::remember(['maincolor' => '#010203']),
                fn() => settings_import::recall('abc'),
                fn() => settings_import::read_draft(1),
            ] as $step
        ) {
            try {
                $step();
                $this->fail('The step needs the capability.');
            } catch (\required_capability_exception $exception) {
                $this->assertInstanceOf(\required_capability_exception::class, $exception);
            }
        }
        $this->assertSame($before, $this->snapshot());
    }

    /**
     * SCSS that core accepts but the compiler refuses is not valid, in the preview and in the confirmation.
     *
     * @dataProvider broken_scss_provider
     * @param string $scss The SCSS.
     */
    public function test_scss_that_does_not_compile_is_invalid_and_not_saved(string $scss): void {
        $marker = $this->theme_cache_marker();
        $before = $this->snapshot();

        $plan = $this->plan(['scss' => $scss, 'sliderautoplay' => '1']);
        $this->assertSame(['sliderautoplay'], array_column($plan['changes'], 'name'));
        $this->assertSame(['scss'], array_column($plan['invalid'], 'name'));
        $this->assertNotSame('', $plan['invalid'][0]['reason']);
        $this->assertArrayNotHasKey('scss', $plan['values']);
        $this->assertSame($before, $this->snapshot());

        // A reviewed list that was tampered with is checked again when it is confirmed.
        $result = settings_import::apply(['scss' => $scss]);
        $this->assertSame(0, $result['changed']);
        $this->assertSame(['scss'], array_column($result['failed'], 'name'));
        $this->assertSame($before, $this->snapshot());
        $this->assertFileExists($marker, 'Nothing changed, so the caches stay.');
    }

    /**
     * SCSS that fail to compile in different ways, one of them an Error and not an Exception.
     *
     * @return array
     */
    public static function broken_scss_provider(): array {
        return [
            'undefined variable' => ['.sf-x{color:$nope;}'],
            'extend without a target, at the top' => ['@extend .nope;'],
            'extend without a target, in a rule' => ['.sf-a{@extend .nope;}'],
            'unknown mixin' => ['@include nomixin;'],
        ];
    }

    /** @var int Entries of the configuration log seen by {@see self::fail_on_the_second_log()}. */
    private static int $logged = 0;

    /**
     * Observer of the test of a failure half way: the second entry of the log breaks.
     *
     * @throws \Error An Error, because the event manager swallows an Exception.
     */
    public static function fail_on_the_second_log(): void {
        if (++self::$logged === 2) {
            throw new \Error('Broken on the second value');
        }
    }

    /**
     * SCSS that compiles is accepted, and stored as it is.
     */
    public function test_scss_that_compiles_is_accepted(): void {
        $plan = $this->plan(['scss' => '.sf-ok { color: red; }']);
        $this->assertSame([], $plan['invalid']);
        $this->assertSame(['scss'], array_column($plan['changes'], 'name'));
        $result = settings_import::apply($plan['values']);
        $this->assertSame(1, $result['changed']);
        $this->assertSame('.sf-ok { color: red; }', get_config('theme_sisface', 'scss'));
    }

    /**
     * An error of the compiler, not only an exception, is a reason and not a crash; saving is back on afterwards.
     */
    public function test_check_catches_errors_and_restores_the_no_save_switch(): void {
        $setting = \theme_sisface\local\settings_registry::load()['scss'];
        $this->assertFalse($setting->nosave);
        $reason = \theme_sisface\local\settings_registry::check($setting, '@extend .nope;');
        $this->assertIsString($reason);
        $this->assertFalse($setting->nosave);
        $this->assertNull(\theme_sisface\local\settings_registry::check($setting, '.sf-fine { color: red; }'));
        $this->assertFalse($setting->nosave);
        $this->assertSame('', (string) get_config('theme_sisface', 'scss'));
    }

    /**
     * The value that stays as it is on the site is not compiled again.
     */
    public function test_unchanged_scss_is_not_compiled(): void {
        set_config('scss', '.sf-same { color: red; }', 'theme_sisface');
        $setting = \theme_sisface\local\settings_registry::load()['scss'];
        $start = microtime(true);
        $this->assertNull(\theme_sisface\local\settings_registry::check($setting, '.sf-same { color: red; }'));
        $this->assertLessThan(0.5, microtime(true) - $start, 'No compilation of a value that does not change.');
    }

    /**
     * Whatever fails half way, the caches of the theme are rebuilt for what was already saved.
     */
    public function test_a_failure_while_saving_still_resets_the_caches(): void {
        $marker = $this->theme_cache_marker();
        self::$logged = 0;
        \core\event\manager::phpunit_replace_observers([[
            'eventname' => '\core\event\config_log_created',
            'callback' => '\theme_sisface\settings_import_test::fail_on_the_second_log',
        ]]);
        $setting = \theme_sisface\local\settings_registry::load()['sliderautoplay'];

        try {
            settings_import::apply(['maincolor' => '#010203', 'sliderautoplay' => '1']);
            $this->fail('The failure was swallowed.');
        } catch (\Error $exception) {
            $this->assertSame('Broken on the second value', $exception->getMessage());
        }
        $this->assertSame('#010203', get_config('theme_sisface', 'maincolor'));
        $this->assertFileDoesNotExist($marker, 'The caches were rebuilt although the import stopped.');
        $this->assertFalse($setting->nosave);
    }

    /**
     * The update callback of each setting that changed runs once, and the one of the theme always runs.
     */
    public function test_update_callbacks_run_once_each(): void {
        $marker = $this->theme_cache_marker();
        $result = settings_import::apply(['maincolor' => '#010203', 'sliderautoplay' => '1', 'faqtitle' => 'Other']);
        $this->assertSame(3, $result['changed']);
        $this->assertFileDoesNotExist($marker);

        // Not one callback runs when nothing changed.
        $marker = $this->theme_cache_marker();
        settings_import::apply(['maincolor' => '#010203']);
        $this->assertFileExists($marker);
    }

    /**
     * An old or wrong key does not drop the review that is waiting.
     */
    public function test_a_wrong_key_does_not_drop_the_waiting_review(): void {
        $values = ['maincolor' => '#010203'];
        $token = settings_import::remember($values);
        $this->assertNull(settings_import::recall('oldoldoldoldoldoldoldoldoldoldol'));
        $this->assertSame($values, settings_import::recall($token), 'Reading does not use the review up.');
    }

    /**
     * Only the classes that were looked at travel, and a new class in the tabs fails this test until it is decided.
     */
    public function test_only_the_known_classes_travel(): void {
        $allowed = array_keys(\theme_sisface\local\settings_registry::allowed_classes());
        sort($allowed);
        $expected = array_map(fn($class) => (new \ReflectionClass($class))->getName(), [
            \admin_setting_configselect::class, \admin_setting_configcheckbox::class,
            \admin_setting_configmulticheckbox::class, \admin_setting_configcolourpicker::class,
            \admin_setting_configtext::class, \admin_setting_configtextarea::class,
            \admin_setting_confightmleditor::class, \admin_setting_scsscode::class,
            \theme_sisface\local\admin_setting_colour::class, \theme_sisface\local\admin_setting_linkurl::class,
            \theme_sisface\local\a11y\course_ids_setting::class,
        ]);
        sort($expected);
        $this->assertSame($expected, $allowed);

        // Every setting of the tabs is either allowed or one of the kinds known to be left out.
        $leftout = [(new \ReflectionClass(\admin_setting_configstoredfile::class))->getName()];
        foreach (\theme_sisface\local\settings_registry::load() as $name => $setting) {
            $class = get_class($setting);
            if (\theme_sisface\local\settings_registry::kind($setting) === null) {
                $this->assertContains($class, $leftout, "$name is of a class nobody decided about: $class");
            } else {
                $this->assertContains($class, $allowed, $name);
            }
        }

        // A subclass nobody looked at, such as a password box, is not moved.
        $unknown = new class ('theme_sisface/anything', 'Anything', '', '') extends \admin_setting_configtext {
        };
        $this->assertNull(\theme_sisface\local\settings_registry::kind($unknown));
        $password = new \admin_setting_configpasswordunmask('theme_sisface/other', 'Other', '', '');
        $this->assertNull(\theme_sisface\local\settings_registry::kind($password));
    }

    /**
     * A name from the file is cut in the lists, and shown escaped by the page.
     */
    public function test_long_names_are_cut(): void {
        $name = str_repeat('é', 300);
        $plan = $this->plan([$name => 'x']);
        $this->assertCount(1, $plan['ignored']);
        $this->assertSame(str_repeat('é', 100) . '…', $plan['ignored'][0]['name']);
        $this->assertSame('short', settings_import::display_name('short'));
        $this->assertSame(str_repeat('a', 100), settings_import::display_name(str_repeat('a', 100)));
    }

    /**
     * The preview keeps the whole value, apart from the short text, and marks the ones that deserve a look.
     */
    public function test_the_plan_has_the_full_value_and_a_warning_for_risky_ones(): void {
        $long = str_repeat('Long text. ', 60) . "\nSecond line";
        $plan = $this->plan(['faqtitle' => $long]);
        $change = $plan['changes'][0];
        $this->assertSame($long, $change['newfull']);
        $this->assertSame(201, \core_text::strlen($change['new']));
        $this->assertFalse($change['risky']);

        foreach (['background: URL(x)', '@Import "x"', 'a <SCRIPT>', 'JavaScript:alert(1)'] as $value) {
            $plan = $this->plan(['introtext' => 'Text ' . $value]);
            $this->assertTrue($plan['changes'][0]['risky'], $value);
        }
        $plan = $this->plan(['introtext' => 'Plain words']);
        $this->assertFalse($plan['changes'][0]['risky']);
    }

    /**
     * Puts a file where the theme caches are kept, to see whether they are rebuilt.
     *
     * @return string Path of the file.
     */
    private function theme_cache_marker(): string {
        global $CFG;
        $directory = $CFG->localcachedir . '/theme/sisface_import_test';
        check_dir_exists($directory);
        $marker = $directory . '/marker.txt';
        file_put_contents($marker, 'x');
        return $marker;
    }

    /**
     * Every saved value of the theme.
     *
     * @return array Setting name => value.
     */
    private function snapshot(): array {
        $values = (array) get_config('theme_sisface');
        ksort($values);
        return $values;
    }
}
