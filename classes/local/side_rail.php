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

use core\navigation\output\primary;

/**
 * Side rail menu: where it shows and its items, taken from the primary and custom menus.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class side_rail {
    /** @var string[] Page layouts that may show the rail. */
    public const LAYOUTS = ['base', 'standard', 'course', 'coursecategory', 'incourse', 'admin', 'mycourses',
        'mydashboard', 'mypublic', 'report'];

    /** @var string Name of the user preference that keeps the rail collapsed. */
    public const PREFERENCE = 'theme_sisface_railcollapsed';

    /** @var string[] Font Awesome icon of each primary navigation key. */
    private const ICONS = [
        'home' => 'fa-solid fa-house',
        'myhome' => 'fa-solid fa-gauge',
        'mycourses' => 'fa-solid fa-graduation-cap',
        'calendar' => 'fa-solid fa-calendar-days',
        'siteadminnode' => 'fa-solid fa-screwdriver-wrench',
    ];

    /** @var string Icon of any other entry, such as those of the custom menu, which has no field for one. */
    private const ICON_LINK = 'fa-solid fa-link';

    /** @var string Icon of any other entry that holds entries of its own. */
    private const ICON_GROUP = 'fa-solid fa-folder';

    /**
     * Whether the page shows the side rail.
     *
     * @param \moodle_page $page Page being rendered.
     * @param \theme_config $theme Theme of the page.
     * @return bool
     */
    public static function is_enabled(\moodle_page $page, \theme_config $theme): bool {
        return self::uses_side_menu($theme) && in_array($page->pagelayout, self::LAYOUTS, true);
    }

    /**
     * Whether the current user has the side menu: chosen in the settings and logged in, not as a guest.
     *
     * @param \theme_config $theme Theme of the page.
     * @return bool
     */
    public static function uses_side_menu(\theme_config $theme): bool {
        // A position that was never saved is the default, side.
        return ($theme->settings->navposition ?? 'side') === 'side' && isloggedin() && !isguestuser();
    }

    /**
     * Returns the context of the side rail template.
     *
     * @param \moodle_page $page Page being rendered.
     * @param \core_renderer $output Renderer of the page.
     * @return array Keys items, collapsed (the user's preference), the header (brand, sitename,
     *     siteinitial, logourl, logodarkurl, logowide, smallurl,
     *     homeurl) and the courses of {@see rail_courses::export()}.
     */
    public static function export(\moodle_page $page, \core_renderer $output): array {
        global $SITE, $USER;

        $data = (new primary($page))->export_for_template($output);
        // Plain text: the template escapes it once.
        $sitename = trim(format_string($SITE->shortname, true, ['context' => \context_system::instance(), 'escape' => false]));
        // What the top of the panel shows. A setting that was never saved is both.
        $brand = get_config('theme_sisface', 'railbrand');
        $brand = in_array($brand, ['logo', 'text'], true) ? $brand : 'both';
        // The small logo, when there is one, is what stands beside the name and in the narrow panel.
        $small = $output->rail_small_logo_url();
        $smallbeside = $brand === 'both' && $small !== '';
        // Otherwise the logo of the theme settings, else the compact logo of the site. With only the name there is no
        // image: the initial stands for the site in the narrow panel, which has no room for the name.
        $logo = $smallbeside ? $small : ($brand === 'text' ? '' : $output->rail_logo_url($brand === 'logo'));
        // A wide logo takes the room of the name when the panel is open, and gives way to the initial when it is narrow.
        $wide = !$smallbeside && $logo !== '' && $output->rail_logo_is_wide();
        return [
            'items' => self::items($data['mobileprimarynav']),
            'collapsed' => (bool) get_user_preferences(self::PREFERENCE, false),
            'brand' => $brand,
            'sitename' => $sitename,
            'siteinitial' => self::initial($sitename),
            'logourl' => $logo instanceof \core\url ? $logo->out(false) : (string) $logo,
            'logodarkurl' => $smallbeside || $logo === '' ? '' : $output->rail_logo_dark_url(),
            'logowide' => $wide,
            // Beside the name it is already the logo.
            'smallurl' => $smallbeside ? '' : $small,
            'homeurl' => (new \moodle_url('/', ['redirect' => 0]))->out(false),
            'search' => self::search($page),
        ] + rail_courses::export($page, (int) $USER->id);
    }

    /**
     * Where the search field of the side menu sends its words: the site-wide search under the same conditions as the
     * field of the top bar in core, otherwise the search for courses.
     *
     * @param \moodle_page $page Page being rendered.
     * @return array Keys action, inputname, label, hascontext and contextid.
     */
    public static function search(\moodle_page $page): array {
        global $CFG;

        if (!empty($CFG->enableglobalsearch) && has_capability('moodle/search:query', \context_system::instance())) {
            return [
                'action' => (new \moodle_url('/search/index.php'))->out(false),
                'inputname' => 'q',
                'label' => get_string('sitewidesearch', 'search'),
                'hascontext' => true,
                'contextid' => (int) $page->context->id,
            ];
        }
        return [
            'action' => (new \moodle_url('/course/search.php'))->out(false),
            'inputname' => 'search',
            'label' => get_string('searchcourses'),
            'hascontext' => false,
            'contextid' => 0,
        ];
    }

    /**
     * The first letter of a name, in upper case, for the marks that stand for it.
     *
     * @param string $name Plain text.
     * @return string
     */
    public static function initial(string $name): string {
        return \core_text::strtoupper(\core_text::substr($name, 0, 1));
    }

    /**
     * Converts menu nodes into rail items. Dividers are dropped.
     *
     * @param array $nodes Primary and custom menu nodes; custom ones are objects with escaped values.
     * @return array
     */
    private static function items(array $nodes): array {
        $items = [];
        foreach ($nodes as $node) {
            $node = (array) $node;
            if (!empty($node['divider'])) {
                continue;
            }
            $item = self::item($node);
            // One level of children, as in the menu of small screens; deeper entries are listed with them.
            $item['children'] = self::descendants((array) ($node['children'] ?? []));
            $item['haschildren'] = !empty($item['children']);
            if ($item['haschildren'] && $item['icon'] === self::ICON_LINK) {
                $item['icon'] = self::ICON_GROUP;
            }
            // Open the group that holds the current page.
            $item['isopen'] = !empty($node['isopen']) || in_array(true, array_column($item['children'], 'isactive'), true);
            $items[] = $item;
        }
        return $items;
    }

    /**
     * Returns every node below a menu node as a flat list of items.
     *
     * @param array $nodes Child nodes.
     * @return array
     */
    private static function descendants(array $nodes): array {
        $items = [];
        foreach ($nodes as $node) {
            $node = (array) $node;
            if (empty($node['divider'])) {
                $items[] = self::item($node);
                array_push($items, ...self::descendants((array) ($node['children'] ?? [])));
            }
        }
        return $items;
    }

    /**
     * Converts one menu node.
     *
     * Custom menu values arrive escaped for HTML and primary navigation ones do not, so both are decoded here
     * and the template escapes every value once.
     *
     * @param array $node Menu node.
     * @return array Keys key, text, url, icon, isactive and children.
     */
    private static function item(array $node): array {
        $decode = static fn($value): string => html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $key = (string) ($node['key'] ?? '');
        $url = $node['url'] ?? null;
        $text = trim($decode($node['text'] ?? ''));
        return [
            'key' => $key,
            'text' => $text,
            'url' => $url instanceof \core\url ? $url->out(false) : $decode($url),
            'icon' => self::ICONS[$key] ?? self::ICON_LINK,
            'isactive' => !empty($node['isactive']),
            'children' => [],
        ];
    }
}
