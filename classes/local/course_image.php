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
 * Lighter copy of the cover of a course for its card.
 *
 * Moodle serves the cover as it was uploaded, so a photo of 2688px and 1.5MB would be downloaded to fill a card of
 * about 300px. The theme keeps, in the file area of the course, a copy of the cover scaled to {@see self::WIDTH}
 * pixels of width and saved as JPEG; the card uses it and the course page keeps the original. The copy carries the
 * content hash of the cover in its name, so a new cover makes a new copy and the old one is deleted.
 *
 * Covers that are small already, that have transparency, that are not JPEG, PNG or WebP, or that cannot be read are not
 * touched: the card uses the original.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_image {
    /** @var string File area of the copies, in the context of the course. */
    public const FILEAREA = 'coursecardimage';

    /** @var int Width in pixels of the copy: enough for the widest card on a screen with double density. */
    public const WIDTH = 800;

    /** @var int Size in bytes under which a cover of that width needs no copy. */
    private const KEEP_BELOW = 200000;

    /** @var int Quality of the JPEG copy. */
    private const QUALITY = 82;

    /** @var int Largest cover, in pixels, that is decoded; a larger one could exhaust the memory. */
    private const MAX_PIXELS = 40000000;

    /** @var string[] Types of cover that are scaled. */
    private const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * Returns the URL of the light copy of the cover of the course, making the copy when it does not exist yet.
     *
     * @param \core_course_list_element $course Course.
     * @return string|null URL of the copy; null when the card should use the original cover.
     */
    public static function card_url(\core_course_list_element $course): ?string {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
            return null;
        }
        $original = null;
        foreach ($course->get_course_overviewfiles() as $file) {
            if ($file->is_valid_image()) {
                $original = $file;
                break;
            }
        }
        if ($original === null || !in_array($original->get_mimetype(), self::TYPES, true)) {
            return null;
        }

        $context = \context_course::instance($course->id);
        $name = substr($original->get_contenthash(), 0, 20) . '-' . self::WIDTH . '.jpg';
        $fs = get_file_storage();
        $copy = $fs->get_file($context->id, 'theme_sisface', self::FILEAREA, 0, '/', $name);
        if (!$copy) {
            $copy = self::make_copy($original, $context, $name);
            if (!$copy) {
                return null;
            }
        }
        return \moodle_url::make_pluginfile_url($context->id, 'theme_sisface', self::FILEAREA, 0, '/', $name)->out(false);
    }

    /**
     * Scales the cover and stores the copy; the copies of earlier covers of the course are deleted.
     *
     * @param \stored_file $original Cover.
     * @param \context_course $context Context of the course.
     * @param string $name Name of the copy.
     * @return \stored_file|null The copy; null when the cover needs none or cannot be read.
     */
    private static function make_copy(\stored_file $original, \context_course $context, string $name): ?\stored_file {
        $info = $original->get_imageinfo();
        if (!$info || $info['width'] * $info['height'] > self::MAX_PIXELS) {
            return null;
        }
        if ($info['width'] <= self::WIDTH && $original->get_filesize() <= self::KEEP_BELOW) {
            return null;
        }
        $content = $original->get_content();
        if ($original->get_mimetype() === 'image/png' && self::png_has_transparency($content)) {
            return null;
        }

        $image = @imagecreatefromstring($content);
        unset($content);
        if (!$image) {
            return null;
        }
        $width = imagesx($image);
        $height = imagesy($image);
        if ($width > self::WIDTH) {
            $newheight = max(1, (int) round($height * self::WIDTH / $width));
            $scaled = imagecreatetruecolor(self::WIDTH, $newheight);
            if (!$scaled || !imagecopyresampled($scaled, $image, 0, 0, 0, 0, self::WIDTH, $newheight, $width, $height)) {
                return null;
            }
            $image = $scaled;
        }
        ob_start();
        $done = imagejpeg($image, null, self::QUALITY);
        $data = ob_get_clean();
        if (!$done || $data === '' || $data === false) {
            return null;
        }

        $fs = get_file_storage();
        $record = [
            'contextid' => $context->id, 'component' => 'theme_sisface', 'filearea' => self::FILEAREA,
            'itemid' => 0, 'filepath' => '/', 'filename' => $name,
        ];
        foreach ($fs->get_area_files($context->id, 'theme_sisface', self::FILEAREA, 0, 'id', false) as $stale) {
            $stale->delete();
        }
        try {
            return $fs->create_file_from_string($record, $data);
        } catch (\Exception $e) {
            // Another request made the same copy at the same time.
            return $fs->get_file($context->id, 'theme_sisface', self::FILEAREA, 0, '/', $name) ?: null;
        }
    }

    /**
     * Tells whether the data of a PNG has an alpha channel or a transparent colour, which the JPEG copy would lose.
     *
     * @param string $data Content of the file.
     * @return bool
     */
    private static function png_has_transparency(string $data): bool {
        // The colour type is the byte 25 of the file: 4 (grey) and 6 (colour) with alpha; 'tRNS' marks the others.
        return in_array(ord($data[25] ?? "\0"), [4, 6], true) || str_contains(substr($data, 0, 4096), 'tRNS');
    }
}
