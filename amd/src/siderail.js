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
 * On most pages the toggle button saves the choice. On course and activity pages the rail stays narrow and opens over
 * the page, and so does a collapsed rail when a group of entries is used: then Esc or a click outside closes it and
 * nothing is saved.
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

    // The name and the icon of the button follow this attribute, through the stylesheet.
    const isExpanded = () => button.dataset.expanded === 'true';
    const isOverPage = () => document.body.classList.contains(CLASSES.OPEN);

    const setExpanded = (expanded) => {
        button.dataset.expanded = expanded ? 'true' : 'false';
    };

    // Opens or closes the rail over the content; the saved choice stays as it is.
    const setOverPage = (open) => {
        document.body.classList.toggle(CLASSES.OPEN, open);
        setExpanded(open);
    };

    // Collapses or expands the rail for good, on the pages where it pushes the content.
    const save = (expanded) => {
        setExpanded(expanded);
        document.body.classList.toggle(CLASSES.COLLAPSED, !expanded);
        const pending = new Pending('theme_sisface/siderail:save');
        setUserPreference(PREFERENCE, !expanded)
            .catch(Notification.exception)
            .finally(() => pending.resolve());
    };

    button.addEventListener('click', () => {
        if (compact || isOverPage()) {
            setOverPage(!isExpanded());
        } else {
            save(!isExpanded());
        }
    });

    // A group cannot show its entries in the narrow rail: using it opens the rail over the page.
    rail.addEventListener('click', (e) => {
        const summary = e.target.closest('summary');
        if (summary && !isExpanded()) {
            e.preventDefault();
            summary.parentElement.open = true;
            setOverPage(true);
        }
    });

    const closeOverPage = () => {
        setOverPage(false);
        button.focus();
    };

    document.addEventListener('click', (e) => {
        if (isOverPage() && !rail.contains(e.target)) {
            closeOverPage();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') {
            return;
        }
        if (isOverPage()) {
            closeOverPage();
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
