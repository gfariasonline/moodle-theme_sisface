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

use theme_sisface\local\course_image;

/**
 * Tests for the light copy of the cover of a course.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \theme_sisface\local\course_image
 */
final class course_image_test extends \advanced_testcase {
    /**
     * Stores an image as the cover of a course.
     *
     * @param int $courseid Course id.
     * @param int $width Width in pixels.
     * @param int $height Height in pixels.
     * @param int $seed Changes the picture, so the content (and its hash) differs.
     * @param string $type 'jpeg' or 'png'.
     * @param bool $alpha Whether the PNG has an alpha channel.
     */
    private function set_cover(
        int $courseid,
        int $width,
        int $height,
        int $seed = 1,
        string $type = 'jpeg',
        bool $alpha = false
    ): void {
        $image = imagecreatetruecolor($width, $height);
        mt_srand($seed);
        for ($i = 0; $i < 400; $i++) {
            $colour = imagecolorallocate($image, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255));
            imagefilledellipse($image, mt_rand(0, $width), mt_rand(0, $height), mt_rand(20, 300), mt_rand(20, 300), $colour);
        }
        if ($alpha) {
            imagesavealpha($image, true);
        }
        ob_start();
        $type === 'png' ? imagepng($image, null, 1) : imagejpeg($image, null, 100);
        $data = ob_get_clean();

        $fs = get_file_storage();
        $context = \context_course::instance($courseid);
        foreach ($fs->get_area_files($context->id, 'course', 'overviewfiles', 0, 'id', false) as $old) {
            $old->delete();
        }
        $fs->create_file_from_string([
            'contextid' => $context->id, 'component' => 'course', 'filearea' => 'overviewfiles', 'itemid' => 0,
            'filepath' => '/', 'filename' => 'cover.' . ($type === 'png' ? 'png' : 'jpg'),
        ], $data);
    }

    /**
     * Returns the copies stored for a course.
     *
     * @param int $courseid Course id.
     * @return \stored_file[]
     */
    private function copies(int $courseid): array {
        $context = \context_course::instance($courseid);
        $files = get_file_storage()->get_area_files($context->id, 'theme_sisface', course_image::FILEAREA, 0, 'id', false);
        return array_values($files);
    }

    /**
     * A large cover gets a lighter copy of 800px, made once.
     */
    public function test_large_cover_gets_a_light_copy(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->set_cover($course->id, 1600, 900);
        $element = new \core_course_list_element(get_course($course->id));
        $original = array_values($element->get_course_overviewfiles())[0];

        $url = course_image::card_url($element);
        $this->assertNotNull($url);
        $this->assertStringContainsString('/theme_sisface/' . course_image::FILEAREA . '/0/', $url);
        $copies = $this->copies($course->id);
        $this->assertCount(1, $copies);
        $this->assertSame(course_image::WIDTH, $copies[0]->get_imageinfo()['width']);
        $this->assertSame(450, $copies[0]->get_imageinfo()['height']);
        $this->assertLessThan($original->get_filesize(), $copies[0]->get_filesize());

        // The second call reuses the copy.
        $this->assertSame($url, course_image::card_url($element));
        $this->assertCount(1, $this->copies($course->id));
    }

    /**
     * A new cover makes a new copy and the old copy is deleted.
     */
    public function test_new_cover_replaces_the_copy(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->set_cover($course->id, 1600, 900, 1);
        $first = course_image::card_url(new \core_course_list_element(get_course($course->id)));
        $this->set_cover($course->id, 1600, 900, 2);
        $second = course_image::card_url(new \core_course_list_element(get_course($course->id)));

        $this->assertNotSame($first, $second);
        $this->assertCount(1, $this->copies($course->id));
    }

    /**
     * Small covers, covers with transparency and courses without a cover use the original: no copy.
     */
    public function test_no_copy_when_it_is_not_needed(): void {
        $this->resetAfterTest();
        $small = $this->getDataGenerator()->create_course();
        $this->set_cover($small->id, 400, 225);
        $this->assertNull(course_image::card_url(new \core_course_list_element(get_course($small->id))));

        $alpha = $this->getDataGenerator()->create_course();
        $this->set_cover($alpha->id, 1600, 900, 1, 'png', true);
        $this->assertNull(course_image::card_url(new \core_course_list_element(get_course($alpha->id))));

        $none = $this->getDataGenerator()->create_course();
        $this->assertNull(course_image::card_url(new \core_course_list_element(get_course($none->id))));
        $this->assertCount(0, $this->copies($none->id));
    }
}
