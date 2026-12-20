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

namespace theme_sisface\output\core;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/admin/renderer.php');

/**
 * Admin renderer of theme_sisface: the card of the theme's author takes the place of core's MoodleCloud card.
 *
 * The cards at the bottom of admin/index.php are core's "From Moodle" cards, with $CFG->disablenotificationctas still
 * honoured, except that the MoodleCloud card is replaced by the card of the theme's author. The notifications, their
 * order and the Moodle copyright notice are the ones of core.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class admin_renderer extends \core_admin_renderer {
    /** @var string Site of the theme's author. */
    private const AUTHOR_URL = 'https://gfarias.com';

    /** @var string Key of the core card that is replaced. */
    private const REPLACED = 'moodlecloud';

    /** @var string[] Services listed on the card, as string identifiers of the theme. */
    private const SERVICES = [
        'services_plugins', 'services_themes', 'services_consulting', 'services_hosting',
        'services_installation', 'services_integration', 'services_support', 'services_training',
    ];

    /**
     * Core's "From Moodle" cards, with the card of the theme's author where the MoodleCloud card was.
     *
     * The author's card goes second, the place of the MoodleCloud card, also when that card is turned off in
     * $CFG->disablenotificationctas.
     *
     * @return string HTML of the card grid.
     */
    protected function notification_ctas(): string {
        $data = (new \core_admin\output\notification_ctas())->export_for_template($this);
        $ctas = array_values(array_filter($data->ctas, fn(\stdClass $cta) => $cta->key !== self::REPLACED));
        array_splice($ctas, min(1, count($ctas)), 0, [$this->author_cta()]);
        $data->ctas = $ctas;
        $data->hasctas = true;
        return $this->render_from_template('theme_sisface/admin_ctas', $data);
    }

    /**
     * Card of the theme's author, in the shape of core's cards.
     *
     * @return \stdClass Card context for theme_sisface/admin_ctas.
     */
    private function author_cta(): \stdClass {
        $attributes = ['target' => '_blank', 'rel' => 'noopener noreferrer'];
        $link = \html_writer::link(self::AUTHOR_URL, 'GFARIAS', $attributes);
        $contact = \html_writer::link(self::AUTHOR_URL, get_string('services_contact', 'theme_sisface'), $attributes);

        return (object) [
            'key' => 'gfarias',
            'logourl' => $this->image_url('gfarias', 'theme_sisface')->out(false),
            'logoheight' => 52,
            'logoalt' => 'GFARIAS',
            'title' => get_string('services_heading', 'theme_sisface'),
            'body' => get_string('services_developedby', 'theme_sisface', $link),
            'ticks' => array_map(fn(string $id) => (object) ['text' => get_string($id, 'theme_sisface')], self::SERVICES),
            'after' => get_string('services_needsupport', 'theme_sisface', $contact),
            'cta' => get_string('services_contact', 'theme_sisface'),
            'caption' => get_string('services_caption', 'theme_sisface'),
            'href' => self::AUTHOR_URL,
            'newwindow' => true,
        ];
    }
}
