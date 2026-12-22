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
        if (preg_match(self::SECRET_NAME, (string) $setting->name)) {
            return null;
        }
        // The exact class, not instanceof: a subclass nobody has looked at (a password box, an upload) is not moved.
        return self::allowed_classes()[get_class($setting)] ?? null;
    }

    /**
     * The only classes of setting whose values travel, with the kind of each.
     *
     * Everything else is left out: headings, uploaded files, passwords and any class that is not listed here. A new
     * kind of setting in the tabs is excluded until it is added on purpose.
     *
     * @return string[] Real class name => KIND_ constant.
     */
    public static function allowed_classes(): array {
        static $allowed = null;
        if ($allowed === null) {
            global $CFG;
            require_once($CFG->libdir . '/adminlib.php');
            // Core renamed its classes and kept the old names as aliases: the real name is what get_class() gives.
            $map = [
                \admin_setting_configselect::class => self::KIND_SELECT,
                \admin_setting_configcheckbox::class => self::KIND_CHECKBOX,
                \admin_setting_configmulticheckbox::class => self::KIND_MULTI,
                \admin_setting_configcolourpicker::class => self::KIND_COLOUR,
                \admin_setting_configtext::class => self::KIND_TEXT,
                \admin_setting_configtextarea::class => self::KIND_TEXT,
                \admin_setting_confightmleditor::class => self::KIND_TEXT,
                \admin_setting_scsscode::class => self::KIND_TEXT,
                admin_setting_colour::class => self::KIND_COLOUR,
                admin_setting_linkurl::class => self::KIND_TEXT,
                a11y\course_ids_setting::class => self::KIND_TEXT,
            ];
            $allowed = [];
            foreach ($map as $class => $kind) {
                $allowed[(new \ReflectionClass($class))->getName()] = $kind;
            }
        }
        return $allowed;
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
        try {
            $prepared = self::prepare($setting, $value);
        } catch (\Throwable $exception) {
            return get_string('reasoninvalid', 'theme_sisface', trim(strip_tags($exception->getMessage())));
        }
        if (is_string($prepared['error'])) {
            return $prepared['error'];
        }
        return self::without_compiler_warnings(fn(): ?string => self::check_prepared($setting, $value, $prepared['data']));
    }

    /**
     * The part of {@see self::check()} that asks the setting, and the compiler for SCSS.
     *
     * @param \admin_setting $setting The setting.
     * @param string $value The value, as a string.
     * @param mixed $data The value as write_setting() takes it.
     * @return string|null The reason the value is not accepted, or null when it is.
     */
    private static function check_prepared(\admin_setting $setting, string $value, $data): ?string {
        $before = $setting->nosave;
        $setting->nosave = true;
        try {
            $error = $setting->write_setting($data);
        } catch (\Throwable $exception) {
            $error = $exception->getMessage();
        } finally {
            $setting->nosave = $before;
        }
        if ($error !== '') {
            return get_string('reasoninvalid', 'theme_sisface', trim(strip_tags($error)));
        }
        if (self::is_scss($setting) && $value !== '' && $value !== self::current_value($setting)) {
            // The check of core ignores a compiler error in this code, and the whole stylesheet is lost when it happens.
            $failure = self::compile_failure($setting->name, $value);
            if ($failure !== null) {
                return get_string('reasonscss', 'theme_sisface', $failure);
            }
        }
        return null;
    }

    /**
     * Runs an action without the PHP warnings of the SCSS compiler of core.
     *
     * With assertions off, as on production sites, scssphp raises a warning for some broken SCSS (an @extend with no
     * target at the top level) before it throws. The value is refused with a reason anyway, so the warning would only be
     * printed on the page. Every other error keeps going to the handler that was in place.
     *
     * @param callable $action The action.
     * @return mixed What the action returns.
     */
    private static function without_compiler_warnings(callable $action) {
        $previous = null;
        $handler = function (int $level, string $message, string $file = '', int $line = 0) use (&$previous): bool {
            if ($level === E_WARNING && str_contains(str_replace('\\', '/', $file), '/lib/scssphp/')) {
                return true;
            }
            return $previous ? (bool) $previous($level, $message, $file, $line) : false;
        };
        // No level mask: with one, PHP would keep the other levels from the handler that was in place.
        $previous = set_error_handler($handler);
        try {
            return $action();
        } finally {
            restore_error_handler();
        }
    }

    /**
     * Whether a setting holds SCSS that is compiled into the stylesheet of the theme.
     *
     * @param \admin_setting $setting The setting.
     * @return bool
     */
    public static function is_scss(\admin_setting $setting): bool {
        return $setting instanceof \admin_setting_scsscode;
    }

    /**
     * Compiles the whole stylesheet of the theme with a value in place of the saved one, and saves nothing.
     *
     * The theme is read again with the candidate in its settings, so no global state changes. The result of a candidate
     * is kept for the rest of the request: the preview asks several times about the same value.
     *
     * @param string $name Name of the SCSS setting.
     * @param string $value The candidate SCSS.
     * @return string|null A short, plain text reason when the compiler refuses it, or null when it compiles.
     */
    public static function compile_failure(string $name, string $value): ?string {
        static $seen = [];
        $key = sha1($name . "\0" . $value . "\0" . json_encode(get_config(self::COMPONENT)));
        if (array_key_exists($key, $seen)) {
            return $seen[$key];
        }
        $seen[$key] = self::compile_failure_uncached($name, $value);
        return $seen[$key];
    }

    /**
     * Does the compilation of {@see self::compile_failure()}.
     *
     * @param string $name Name of the SCSS setting.
     * @param string $value The candidate SCSS.
     * @return string|null
     */
    private static function compile_failure_uncached(string $name, string $value): ?string {
        try {
            $theme = \core\output\theme_config::load('sisface');
            $theme->settings = clone $theme->settings;
            $theme->settings->$name = $value;
            [$paths, $scss] = $theme->get_scss_property();
            raise_memory_limit(MEMORY_EXTRA);
            \core_php_time_limit::raise(300);

            $compiler = new \core_scss();
            $compiler->prepend_raw_scss($theme->get_pre_scss_code());
            if (is_string($scss)) {
                $compiler->set_file($scss);
            } else {
                $compiler->append_raw_scss($scss($theme));
                $compiler->setImportPaths($paths);
            }
            $compiler->append_raw_scss($theme->get_extra_scss_code());
            $compiler->to_css();
            unset($compiler);
            gc_collect_cycles();
            return null;
        } catch (\Throwable $exception) {
            // An AssertionError (for instance of an @extend with no target) is an Error, not an Exception.
            $message = trim(preg_replace('/\s+/', ' ', strip_tags($exception->getMessage())));
            return \core_text::substr($message === '' ? get_class($exception) : $message, 0, 200);
        }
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
