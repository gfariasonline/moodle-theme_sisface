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

use core\output\named_templatable;
use core\output\renderable;

/**
 * What importing a settings file would do, for the page that asks to confirm.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class import_preview implements named_templatable, renderable {
    /**
     * Creates the preview.
     *
     * @param array $plan The plan of {@see \theme_sisface\local\settings_import::plan()}.
     * @param array $meta The meta data of the file, from {@see \theme_sisface\local\settings_import::parse()}.
     * @param \moodle_url $actionurl Page that receives the confirmation.
     * @param string $token Key of the reviewed import.
     */
    public function __construct(
        /** @var array The plan. */
        private readonly array $plan,
        /** @var array The meta data of the file. */
        private readonly array $meta,
        /** @var \moodle_url Page that receives the confirmation. */
        private readonly \moodle_url $actionurl,
        /** @var string Key of the reviewed import. */
        private readonly string $token
    ) {
    }

    #[\Override]
    public function get_template_name(\renderer_base $renderer): string {
        return 'theme_sisface/settings_import_preview';
    }

    #[\Override]
    public function export_for_template(\renderer_base $output): array {
        $plan = $this->plan;
        $unknown = '?';
        $from = get_string('importfrom', 'theme_sisface', (object) [
            'exported' => $this->meta['exported'] ?: $unknown,
            'release' => $this->meta['release'] ?: $unknown,
            'moodle' => $this->meta['moodle'] ?: $unknown,
        ]);
        $summary = get_string('importsummary', 'theme_sisface', (object) [
            'changes' => count($plan['changes']),
            'unchanged' => $plan['unchanged'],
            'ignored' => count($plan['ignored']),
            'invalid' => count($plan['invalid']),
        ]);

        $changes = [];
        foreach ($plan['changes'] as $change) {
            $currentfull = (string) ($change['currentfull'] ?? $change['current']);
            $newfull = (string) ($change['newfull'] ?? $change['new']);
            $changes[] = [
                'currentfull' => $currentfull,
                'newfull' => $newfull,
                'risky' => !empty($change['risky']),
                // The whole value is offered when the short text hides something: more characters or more lines.
                'currentdetails' => $currentfull !== $change['current'] || str_contains($currentfull, "\n"),
                'newdetails' => $newfull !== $change['new'] || str_contains($newfull, "\n"),
                'currentempty' => $change['current'] === '',
                'newempty' => $change['new'] === '',
            ] + $change;
        }

        return [
            'from' => $from,
            'summary' => $summary,
            'haschanges' => !empty($changes),
            'changes' => $changes,
            'hasignored' => !empty($plan['ignored']),
            'ignored' => $plan['ignored'],
            'hasinvalid' => !empty($plan['invalid']),
            'invalid' => $plan['invalid'],
            'actionurl' => $this->actionurl->out(false),
            'token' => $this->token,
            'sesskey' => sesskey(),
        ];
    }
}
