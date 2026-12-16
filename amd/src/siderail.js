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

/**
 * Side rail menu: collapses and expands it.
 *
 * On most pages the choice is saved. On course and activity pages the rail stays narrow, opens over the page and
 * closes with Esc or a click outside, and nothing is saved.
 *
 * @module     theme_sisface/siderail
 * @copyright  2026 GFARIAS
 * @author     Thiago Serrao
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import Pending from 'core/pending';
import {setUserPreference} from 'core_user/repository';

const PREFERENCE = 'theme_sisface_railcollapsed';

const CLASSES = {
    COLLAPSED: 'sf-rail-collapsed',
    OPEN: 'sf-rail-open',
    NOTIP: 'sf-rail-notip',
};

/**
 * Initialise the rail of the page.
 */
export const init = () => {
    const rail = document.querySelector('[data-region="sf-rail"]');
    if (!rail) {
        return;
    }
    const button = rail.querySelector('[data-action="sf-rail-toggle"]');
    const compact = !!rail.dataset.compact;

    const isExpanded = () => button.getAttribute('aria-expanded') === 'true';

    const setExpanded = (expanded) => {
        button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        if (compact) {
            document.body.classList.toggle(CLASSES.OPEN, expanded);
            return;
        }
        document.body.classList.toggle(CLASSES.COLLAPSED, !expanded);
        const pending = new Pending('theme_sisface/siderail:save');
        setUserPreference(PREFERENCE, !expanded)
            .then(() => pending.resolve())
            .catch(Notification.exception);
    };

    button.addEventListener('click', () => setExpanded(!isExpanded()));

    // A group cannot show its entries in the narrow rail: acting on it opens the rail.
    rail.addEventListener('click', (e) => {
        const summary = e.target.closest('summary');
        if (summary && !isExpanded()) {
            e.preventDefault();
            summary.parentElement.open = true;
            setExpanded(true);
        }
    });

    document.addEventListener('click', (e) => {
        if (compact && isExpanded() && !rail.contains(e.target)) {
            setExpanded(false);
            button.focus();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') {
            return;
        }
        if (compact && isExpanded()) {
            setExpanded(false);
            button.focus();
        }
        // The name shown beside a narrow entry can be dismissed without moving the pointer or the focus.
        rail.classList.add(CLASSES.NOTIP);
    });

    const restoreTips = () => rail.classList.remove(CLASSES.NOTIP);
    rail.addEventListener('mouseover', (e) => {
        const link = e.target.closest('.sf-rail-link');
        if (link && !link.contains(e.relatedTarget)) {
            restoreTips();
        }
    });
    rail.addEventListener('focusin', restoreTips);
};
