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
 * Reads a settings file, tells what importing it would do and, once confirmed, does it.
 *
 * Nothing in the file is trusted. Each name must be a setting this theme registers, and each value must pass the rule of
 * its own setting; whatever fails is listed and never saved. The file is read once: the preview keeps only the accepted
 * values in the session of the person who sent it, under a random key, and saving checks everything again.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class settings_import {
    /** @var int Largest file accepted, in bytes. */
    public const MAX_BYTES = 524288;

    /** @var int Most settings a file may hold. */
    public const MAX_KEYS = 1000;

    /** @var int Nesting allowed in the file: the document, its settings and one level of mistakes. */
    private const JSON_DEPTH = 4;

    /** @var int Seconds a reviewed import waits for the confirmation. */
    private const WAIT = 3600;

    /** @var int Characters of a value shown in the preview. */
    private const EXCERPT = 200;

    /** @var int Characters of a name from the file shown in a list. */
    private const NAME_LENGTH = 100;

    /** @var string What makes a value worth a second look: an address, an import, a script. */
    private const RISKY = '/url\(|@import|<script|javascript:/i';

    /** @var string Name of the session slot of the reviewed import. */
    private const SESSION = 'theme_sisface_import';

    /**
     * Reads the file the person chose, and discards the draft.
     *
     * @param int $itemid Draft area of the file picker.
     * @return string The content.
     * @throws \moodle_exception When there is no file or it is too large.
     */
    public static function read_draft(int $itemid): string {
        global $USER;
        require_capability('moodle/site:config', \context_system::instance());

        $context = \context_user::instance($USER->id);
        $storage = get_file_storage();
        $files = $storage->get_area_files($context->id, 'user', 'draft', $itemid, 'id DESC', false);
        try {
            if (!$files) {
                throw new \moodle_exception('errornofile', 'theme_sisface');
            }
            $file = reset($files);
            if ($file->get_filesize() > self::MAX_BYTES) {
                throw new \moodle_exception('errorfiletoolarge', 'theme_sisface', '', self::MAX_BYTES / 1024);
            }
            return $file->get_content();
        } finally {
            $storage->delete_area_files($context->id, 'user', 'draft', $itemid);
        }
    }

    /**
     * Checks the shape of the file and returns its settings, without looking at their values.
     *
     * @param string $content Text of the file.
     * @return array With the keys meta (release, version, moodle and exported, as text) and settings (name => value).
     * @throws \moodle_exception When the file is not a settings file of this theme.
     */
    public static function parse(string $content): array {
        require_capability('moodle/site:config', \context_system::instance());

        if (strlen($content) > self::MAX_BYTES) {
            throw new \moodle_exception('errorfiletoolarge', 'theme_sisface', '', self::MAX_BYTES / 1024);
        }
        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            // Some editors put a byte order mark in front of the text.
            $content = substr($content, 3);
        }
        try {
            $document = json_decode($content, false, self::JSON_DEPTH, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new \moodle_exception('errornotjson', 'theme_sisface');
        }
        if (!$document instanceof \stdClass) {
            throw new \moodle_exception('errornotobject', 'theme_sisface');
        }
        if (($document->component ?? null) !== settings_registry::COMPONENT) {
            throw new \moodle_exception('errorcomponent', 'theme_sisface');
        }
        if (($document->format ?? null) !== settings_export::FORMAT) {
            throw new \moodle_exception('errorformat', 'theme_sisface');
        }
        if (!($document->settings ?? null) instanceof \stdClass) {
            throw new \moodle_exception('errornosettings', 'theme_sisface');
        }
        $values = get_object_vars($document->settings);
        if (count($values) > self::MAX_KEYS) {
            throw new \moodle_exception('errortoomanykeys', 'theme_sisface', '', self::MAX_KEYS);
        }

        $meta = [];
        foreach (['release', 'version', 'moodle', 'exported'] as $field) {
            $meta[$field] = is_scalar($document->$field ?? null) ? \core_text::substr((string) $document->$field, 0, 40) : '';
        }
        $settings = [];
        foreach ($values as $name => $value) {
            $settings[(string) $name] = $value;
        }
        return ['meta' => $meta, 'settings' => $settings];
    }

    /**
     * Compares the values of a file with the site, and saves nothing.
     *
     * @param array $values Setting name => value, from {@see self::parse()}.
     * @return array With the keys changes (name, label, current and new as short texts, currentfull and newfull whole,
     *               risky), unchanged (count), ignored and invalid (name and reason) and values (name => value to
     *               save, for the changes only).
     */
    public static function plan(array $values): array {
        require_capability('moodle/site:config', \context_system::instance());

        $registry = self::registry_for($values);
        $plan = ['changes' => [], 'unchanged' => 0, 'ignored' => [], 'invalid' => [], 'values' => []];
        foreach ($values as $name => $value) {
            $name = (string) $name;
            if (!isset($registry[$name])) {
                $plan['ignored'][] = [
                    'name' => self::display_name($name),
                    'reason' => get_string('reasonunknown', 'theme_sisface'),
                ];
                continue;
            }
            $setting = $registry[$name];
            if (settings_registry::kind($setting) === null) {
                $plan['ignored'][] = ['name' => self::display_name($name), 'reason' => get_string('reasonfile', 'theme_sisface')];
                continue;
            }
            if (settings_registry::is_locked($setting)) {
                $plan['ignored'][] = ['name' => self::display_name($name), 'reason' => get_string('reasonlocked', 'theme_sisface')];
                continue;
            }
            if (!is_string($value) && !is_int($value)) {
                $plan['invalid'][] = ['name' => self::display_name($name), 'reason' => get_string('reasontype', 'theme_sisface')];
                continue;
            }
            $value = (string) $value;
            $error = settings_registry::check($setting, $value);
            if ($error !== null) {
                $plan['invalid'][] = ['name' => self::display_name($name), 'reason' => $error];
                continue;
            }
            $new = settings_registry::predict($setting, $value);
            $current = settings_registry::current_value($setting);
            if ($new === $current) {
                $plan['unchanged']++;
                continue;
            }
            $plan['changes'][$name] = [
                'name' => $name,
                'label' => trim(strip_tags((string) $setting->visiblename)),
                'current' => self::excerpt($current),
                'new' => self::excerpt($new),
                'currentfull' => $current,
                'newfull' => $new,
                'risky' => (bool) preg_match(self::RISKY, $new),
            ];
            $plan['values'][$name] = $value;
        }
        ksort($plan['changes'], SORT_STRING);
        $plan['changes'] = array_values($plan['changes']);
        foreach (['ignored', 'invalid'] as $list) {
            usort($plan[$list], fn($a, $b) => strcmp($a['name'], $b['name']));
        }
        return $plan;
    }

    /**
     * Saves values, checking each one again, then rebuilds the theme caches once, even if something fails half way.
     *
     * Each value goes through write_setting() of its setting, as in the settings form, so the change is logged in the
     * configuration log. A tab that lists its boxes by a saved number, such as the slides, gets the boxes of the new number
     * in a later round, after the number itself is saved.
     *
     * @param array $values Setting name => value, the ones kept by {@see self::plan()}.
     * @return array With the keys changed (count of settings whose stored value is now different) and failed (name and
     *               reason of each value that was not saved).
     */
    public static function apply(array $values): array {
        require_capability('moodle/site:config', \context_system::instance());

        $pending = [];
        foreach ($values as $name => $value) {
            $pending[(string) $name] = $value;
        }
        $result = ['changed' => 0, 'failed' => []];
        // Update callbacks of the settings that changed, each once: the caches go even when something fails half way.
        $callbacks = [];

        try {
            for ($round = 0; $round < 3 && $pending; $round++) {
                $registry = settings_registry::load();
                $progress = false;
                foreach ($pending as $name => $value) {
                    if (!isset($registry[$name])) {
                        continue;
                    }
                    unset($pending[$name]);
                    $progress = true;
                    $setting = $registry[$name];
                    $reason = null;
                    if (settings_registry::kind($setting) === null) {
                        $reason = get_string('reasonfile', 'theme_sisface');
                    } else if (settings_registry::is_locked($setting)) {
                        $reason = get_string('reasonlocked', 'theme_sisface');
                    } else if (!is_string($value) && !is_int($value)) {
                        $reason = get_string('reasontype', 'theme_sisface');
                    } else {
                        $before = settings_registry::current_value($setting);
                        try {
                            $reason = settings_registry::check($setting, (string) $value)
                                ?? settings_registry::save($setting, (string) $value);
                        } finally {
                            if (settings_registry::current_value($setting) !== $before) {
                                $result['changed']++;
                                $callback = $setting->updatedcallback;
                                if (!empty($callback) && is_string($callback)) {
                                    $callbacks[$callback] ??= $setting->get_full_name();
                                }
                            }
                        }
                    }
                    if ($reason !== null) {
                        $result['failed'][] = ['name' => $name, 'reason' => $reason];
                    }
                }
                if (!$progress) {
                    break;
                }
            }
            foreach (array_keys($pending) as $name) {
                $result['failed'][] = ['name' => $name, 'reason' => get_string('reasonunknown', 'theme_sisface')];
            }
        } finally {
            if ($result['changed'] > 0) {
                $callbacks['theme_reset_all_caches'] ??= '';
                foreach ($callbacks as $callback => $fullname) {
                    if (!is_callable($callback)) {
                        continue;
                    }
                    try {
                        $callback($fullname);
                    } catch (\Throwable $exception) {
                        debugging('Update callback ' . $callback . ' failed: ' . $exception->getMessage(), DEBUG_DEVELOPER);
                    }
                }
            }
        }
        return $result;
    }

    /**
     * Keeps a reviewed import until the person confirms it.
     *
     * @param array $values Setting name => value, the ones kept by {@see self::plan()}.
     * @return string The key to send back with the confirmation.
     */
    public static function remember(array $values): string {
        global $SESSION, $USER;
        require_capability('moodle/site:config', \context_system::instance());

        $token = random_string(32);
        $SESSION->{self::SESSION} = (object) [
            'token' => $token,
            'userid' => (int) $USER->id,
            'time' => time(),
            'values' => $values,
        ];
        return $token;
    }

    /**
     * Gives back the reviewed import, when the key is the one handed out, it is the same person and it is not too old.
     *
     * @param string $token The key sent with the confirmation.
     * @return array|null Setting name => value, or null.
     */
    public static function recall(string $token): ?array {
        global $SESSION, $USER;
        require_capability('moodle/site:config', \context_system::instance());

        $kept = $SESSION->{self::SESSION} ?? null;
        if (
            !is_object($kept) || $token === '' || !is_string($kept->token) || !hash_equals($kept->token, $token)
            || $kept->userid !== (int) $USER->id || $kept->time < time() - self::WAIT || !is_array($kept->values)
        ) {
            return null;
        }
        return $kept->values;
    }

    /**
     * Drops the reviewed import.
     */
    public static function forget(): void {
        global $SESSION;
        unset($SESSION->{self::SESSION});
    }

    /**
     * The settings that exist once the numbers in the file are applied.
     *
     * The slides and the questions of the front page are registered up to a saved number. The values of the file that
     * the current settings accept are used as that number while the tabs are read again, so the boxes of a larger number
     * are known and checked too. Repeated until no new box appears.
     *
     * @param array $values Setting name => value, from the file.
     * @return \admin_setting[] Setting name => setting.
     */
    private static function registry_for(array $values): array {
        $registry = settings_registry::load();
        for ($round = 0; $round < 3; $round++) {
            $overrides = [];
            foreach ($values as $name => $value) {
                $name = (string) $name;
                $setting = $registry[$name] ?? null;
                if (
                    $setting && (is_string($value) || is_int($value)) && settings_registry::kind($setting) !== null
                    && !settings_registry::is_locked($setting) && settings_registry::check($setting, (string) $value) === null
                ) {
                    $overrides[$name] = (string) $value;
                }
            }
            $added = array_diff_key(settings_registry::load($overrides), $registry);
            if (!$added) {
                break;
            }
            $registry += $added;
        }
        return $registry;
    }

    /**
     * A name from the file, cut so that a long one cannot take over a list. The caller escapes it.
     *
     * @param string $name The name.
     * @return string
     */
    public static function display_name(string $name): string {
        return \core_text::strlen($name) > self::NAME_LENGTH ? \core_text::substr($name, 0, self::NAME_LENGTH) . '…' : $name;
    }

    /**
     * Cuts a value for the preview.
     *
     * @param string $value The value.
     * @return string
     */
    private static function excerpt(string $value): string {
        return \core_text::strlen($value) > self::EXCERPT ? \core_text::substr($value, 0, self::EXCERPT) . '…' : $value;
    }
}
