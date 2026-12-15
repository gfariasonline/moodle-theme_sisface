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

namespace theme_sisface\output;

/**
 * Core renderer of theme_sisface: Boost's renderer plus the theme's own navbar logo.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_renderer extends \theme_boost\output\core_renderer {
    /**
     * Returns the logo shown in the navbar: the one uploaded in the theme settings, if any.
     *
     * Boost shows the navbar logo only when this method returns something, so a theme logo also
     * makes the navbar display it when the site has no compact logo.
     *
     * @param int $maxwidth The maximum width, or null when the maximum width does not matter.
     * @param int $maxheight The maximum height, or null when the maximum height does not matter.
     * @return \moodle_url|string|false A (protocol relative) URL string for the theme logo, else the parent's value.
     */
    public function get_compact_logo_url($maxwidth = 300, $maxheight = 300) {
        $url = $this->page->theme->setting_file_url('navbarlogo', 'navbarlogo');
        return $url ?: parent::get_compact_logo_url($maxwidth, $maxheight);
    }
}
