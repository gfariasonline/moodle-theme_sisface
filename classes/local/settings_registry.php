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
 * The settings of the theme as the admin tree registers them, and the rules to move their values in and out.
 *
 * The list is never written by hand: settings.php is run again on a private admin tree, so a setting added to a tab is
 * exported and imported with no other change. Only the kinds of setting listed in {@see self::kind()} travel; uploaded
 * files, passwords and anything unknown are left out, so a new kind of setting is excluded until it is allowed here.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class settings_registry {
    /** @var string Component that owns the settings. */
    public const COMPONENT = 'theme_sisface';

    /** @var int Longest value accepted, in characters. */
    public const MAX_VALUE_LENGTH = 100000;

    /** @var string A choice among options. */
    public const KIND_SELECT = 'select';

    /** @var string A yes or no box. */
    public const KIND_CHECKBOX = 'checkbox';

    /** @var string Several boxes, stored as a comma separated list. */
    public const KIND_MULTI = 'multi';

    /** @var string A colour. */
    public const KIND_COLOUR = 'colour';

    /** @var string Text of any length, plain, code or HTML. */
    public const KIND_TEXT = 'text';

    /** @var string Names that look like a secret are never moved, whatever their class. */
    private const SECRET_NAME = '/pass(word|wd)?|secret|token|apikey|api_key|private/i';

    /**
     * Loads every setting of the theme, from the same files the admin tree reads.
     *
     * Some tabs list their boxes by a saved number, such as the slides. The overrides stand in for the saved values
     * while the files run, so the boxes of a number that is about to be imported exist too. Nothing is saved.
     *
     * @param string[] $overrides Setting name => value to use in place of the saved one while the tree is built.
     * @return \admin_setting[] Setting name (without the component) => setting, headings excluded.
     */
    public static function load(array $overrides = []): array {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');

        $forced = $CFG->forced_plugin_settings ?? [];
        if ($overrides) {
            // A value fixed in config.php stays as it is.
            $CFG->forced_plugin_settings[self::COMPONENT] = ($forced[self::COMPONENT] ?? []) + $overrides;
        }
        try {
            $loaded = self::run_settings_files();
        } finally {
            $CFG->forced_plugin_settings = $forced;
        }

        $settings = [];
        foreach ($loaded as $setting) {
            if ($setting instanceof \admin_setting_heading || $setting->plugin !== self::COMPONENT) {
                continue;
            }
            $settings[$setting->name] = $setting;
        }
        return $settings;
    }

    /**
     * The settings that can be exported and imported.
     *
     * @param \admin_setting[]|null $settings Result of {@see self::load()}, or null to load it.
     * @return \admin_setting[] Setting name => setting, in alphabetical order.
     */
    public static function transferable(?array $settings = null): array {
        $settings = $settings ?? self::load();
        $settings = array_filter($settings, fn(\admin_setting $setting) => self::kind($setting) !== null);
        ksort($settings, SORT_STRING);
        return $settings;
    }

    /**
     * Tells how a setting is validated and written, or null when its value must not travel.
     *
     * @param \admin_setting $setting The setting.
     * @return string|null One of the KIND_ constants.
     */
    public static function kind(\admin_setting $setting): ?string {
        // Checked before the text classes, because the password classes extend them.
        $excluded = [
            \admin_setting_heading::class,
            \admin_setting_configstoredfile::class,
            \admin_setting_configpasswordunmask::class,
            \admin_setting_encryptedpassword::class,
        ];
        foreach ($excluded as $class) {
            if ($setting instanceof $class) {
                return null;
            }
        }
        if (preg_match(self::SECRET_NAME, (string) $setting->name)) {
            return null;
        }
        if ($setting instanceof \admin_setting_configselect) {
            return self::KIND_SELECT;
        }
        if ($setting instanceof \admin_setting_configcheckbox) {
            return self::KIND_CHECKBOX;
        }
        if ($setting instanceof \admin_setting_configmulticheckbox) {
            return self::KIND_MULTI;
        }
        if ($setting instanceof \admin_setting_configcolourpicker) {
            return self::KIND_COLOUR;
        }
        if ($setting instanceof \admin_setting_configtext) {
            // The text area, HTML editor and SCSS settings extend it.
            return self::KIND_TEXT;
        }
        return null;
    }

    /**
     * Whether config.php fixes the value of a setting, so that nothing can change it here.
     *
     * @param \admin_setting $setting The setting.
     * @return bool
     */
    public static function is_locked(\admin_setting $setting): bool {
        return $setting->is_readonly();
    }

    /**
     * The value now in force, as a string the way get_config keeps it.
     *
     * A setting never saved shows its default, so a fresh site exports a complete file.
     *
     * @param \admin_setting $setting The setting.
     * @return string
     */
    public static function current_value(\admin_setting $setting): string {
        $stored = get_config(self::COMPONENT, $setting->name);
        if ($stored !== false && $stored !== null) {
            return (string) $stored;
        }
        $default = $setting->defaultsetting;
        if (is_array($default)) {
            // A list of boxes: the keys that are on.
            return implode(',', array_keys(array_filter($default)));
        }
        return $default === null ? '' : (string) $default;
    }

    /**
     * Checks a value against the rules of its setting, without saving anything.
     *
     * The choice, yes or no and list kinds are checked here, because their write_setting() ignores a bad value without
     * a word. The rest goes through write_setting() itself with saving switched off, so the exact rule of the class
     * (parameter type, colour, address, SCSS) is the one the form uses. A transaction is no use for this: rolling back
     * does not undo the configuration cache.
     *
     * @param \admin_setting $setting The setting.
     * @param string $value The value, as a string.
     * @return string|null The reason the value is not accepted, or null when it is.
     */
    public static function check(\admin_setting $setting, string $value): ?string {
        $prepared = self::prepare($setting, $value);
        if (is_string($prepared['error'])) {
            return $prepared['error'];
        }
        $before = $setting->nosave;
        $setting->nosave = true;
        try {
            $error = $setting->write_setting($prepared['data']);
        } finally {
            $setting->nosave = $before;
        }
        return $error === '' ? null : get_string('reasoninvalid', 'theme_sisface', trim(strip_tags($error)));
    }

    /**
     * Saves a value the way the settings form does, which also writes the configuration log.
     *
     * @param \admin_setting $setting The setting.
     * @param string $value The value, checked with {@see self::check()} first.
     * @return string|null The reason it was not saved, or null when it was.
     */
    public static function save(\admin_setting $setting, string $value): ?string {
        $prepared = self::prepare($setting, $value);
        if (is_string($prepared['error'])) {
            return $prepared['error'];
        }
        $error = $setting->write_setting($prepared['data']);
        return $error === '' ? null : get_string('reasoninvalid', 'theme_sisface', trim(strip_tags($error)));
    }

    /**
     * The value that will be stored when an accepted value is saved.
     *
     * The classes tidy some values before storing them: a colour gets its #, an empty colour becomes the default, HTML
     * with no text becomes empty and an empty number is zero. The preview must show that, not what the file says.
     *
     * @param \admin_setting $setting The setting.
     * @param string $value A value accepted by {@see self::check()}.
     * @return string
     */
    public static function predict(\admin_setting $setting, string $value): string {
        switch (self::kind($setting)) {
            case self::KIND_COLOUR:
                $validate = new \ReflectionMethod($setting, 'validate');
                $tidy = $validate->invoke($setting, $value);
                return is_string($tidy) ? $tidy : $value;
            case self::KIND_CHECKBOX:
                return $value === (string) $setting->yes ? (string) $setting->yes : (string) $setting->no;
            case self::KIND_TEXT:
                if ($setting instanceof \admin_setting_confightmleditor && trim(html_to_text($value)) === '') {
                    return '';
                }
                if ($setting->paramtype === PARAM_INT && $value === '') {
                    return '0';
                }
                return $value;
            case self::KIND_MULTI:
                // Repeated keys collapse, as in the array write_setting() receives.
                return implode(',', array_unique($value === '' ? [] : explode(',', $value)));
            default:
                return $value;
        }
    }

    /**
     * Turns a string into what write_setting() of the class expects, and refuses what it would ignore.
     *
     * @param \admin_setting $setting The setting.
     * @param string $value The value.
     * @return array With the keys data (string or list) and error (null or the reason).
     */
    private static function prepare(\admin_setting $setting, string $value): array {
        $kind = self::kind($setting);
        if ($kind === null) {
            return ['data' => null, 'error' => get_string('reasonfile', 'theme_sisface')];
        }
        if (str_contains($value, "\0") || !mb_check_encoding($value, 'UTF-8')) {
            return ['data' => null, 'error' => get_string('reasoncharacters', 'theme_sisface')];
        }
        if (\core_text::strlen($value) > self::MAX_VALUE_LENGTH) {
            return ['data' => null, 'error' => get_string('reasontoolong', 'theme_sisface', self::MAX_VALUE_LENGTH)];
        }

        switch ($kind) {
            case self::KIND_SELECT:
                $setting->load_choices();
                if (!is_array($setting->choices) || !array_key_exists($value, $setting->choices)) {
                    return ['data' => null, 'error' => get_string('reasonoption', 'theme_sisface')];
                }
                return ['data' => $value, 'error' => null];
            case self::KIND_CHECKBOX:
                if ($value !== (string) $setting->yes && $value !== (string) $setting->no) {
                    return ['data' => null, 'error' => get_string('reasoncheckbox', 'theme_sisface')];
                }
                return ['data' => $value, 'error' => null];
            case self::KIND_MULTI:
                $setting->load_choices();
                $data = [];
                foreach ($value === '' ? [] : explode(',', $value) as $key) {
                    if (!is_array($setting->choices) || !array_key_exists($key, $setting->choices)) {
                        return ['data' => null, 'error' => get_string('reasonoption', 'theme_sisface')];
                    }
                    $data[$key] = 1;
                }
                return ['data' => $data, 'error' => null];
            default:
                return ['data' => $value, 'error' => null];
        }
    }

    /**
     * Runs settings.php on a private admin tree and returns the settings it registers.
     *
     * @return \admin_setting[] Every setting of the tabs, headings included.
     */
    private static function run_settings_files(): array {
        // The names settings.php expects. The shortcut links are skipped: they are only for the real admin tree.
        global $CFG, $OUTPUT, $PAGE, $DB, $USER;
        $ADMIN = new \admin_root(true);
        $hassiteconfig = false;
        $settings = null;
        require(\core_component::get_component_directory(self::COMPONENT) . '/settings.php');
        return $settings instanceof \admin_settingpage ? get_object_vars($settings->settings) : [];
    }
}
