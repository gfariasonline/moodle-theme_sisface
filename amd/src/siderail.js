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
 * The toggle button saves the choice, which holds on every page. A collapsed rail also opens over the page when a group
 * of entries or the search is used: then Esc or a click outside closes it and nothing is saved.
 *
 * The tools of the top bar (user menu, notifications, messages, edit mode) sit at the foot of the rail: the stylesheet
 * places the bar there, and this module tells it the height the foot takes, so the entries scroll above it. It also puts
 * the tools in the DOM in the order they show in the foot, so that the Tab key follows what the eye sees.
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

const FOOT_PROPERTY = '--sf-rail-foot';

// From this width the bar is the foot of the rail; below it the tools keep Boost's own order.
const FOOT_QUERY = '(min-width: 992px)';

const CLASSES = {
    COLLAPSED: 'sf-rail-collapsed',
    OPEN: 'sf-rail-open',
    NOTIP: 'sf-rail-notip',
};

/**
 * Keep the tools of the foot in the order they show in: the user menu first, the edit mode strip last, the rest as
 * Boost prints them. CSS order does not change the Tab sequence, so the nodes themselves move; Boost's scripts find them
 * by id and class, not by position. Below the foot breakpoint they return to Boost's order.
 *
 * @param {HTMLElement} foot The top bar.
 */
const orderTools = (foot) => {
    const tools = foot.querySelector('#usernavigation');
    if (!tools || typeof window.matchMedia !== 'function') {
        return;
    }
    const original = [...tools.children];
    const first = original.filter((node) => node.matches('.usermenu-container'));
    const last = original.filter((node) => node.matches('.editmode-switch-form'));
    const middle = original.filter((node) => !first.includes(node) && !last.includes(node));
    const query = window.matchMedia(FOOT_QUERY);
    const place = () => (query.matches ? [...first, ...middle, ...last] : original).forEach((node) => tools.append(node));
    place();
    query.addEventListener('change', place);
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
    // The top bar, laid out by the stylesheet as the foot of the rail.
    const foot = document.querySelector('nav.navbar.fixed-top');
    if (foot) {
        orderTools(foot);
    }
    const inRail = (target) => rail.contains(target) || (foot && foot.contains(target));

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

    // Collapses or expands the rail for good.
    const save = (expanded) => {
        setExpanded(expanded);
        document.body.classList.toggle(CLASSES.COLLAPSED, !expanded);
        const pending = new Pending('theme_sisface/siderail:save');
        setUserPreference(PREFERENCE, !expanded)
            .catch(Notification.exception)
            .finally(() => pending.resolve());
    };

    button.addEventListener('click', () => {
        if (isOverPage()) {
            setOverPage(!isExpanded());
        } else {
            save(!isExpanded());
        }
    });

    // A group cannot show its entries in the narrow rail, nor is there room for the search field: using them opens
    // the rail over the page.
    rail.addEventListener('click', (e) => {
        if (isExpanded()) {
            return;
        }
        const summary = e.target.closest('summary');
        if (summary) {
            e.preventDefault();
            summary.parentElement.open = true;
            setOverPage(true);
        }
        if (e.target.closest('[data-action="sf-rail-search"]')) {
            e.preventDefault();
            setOverPage(true);
            rail.querySelector('.sf-rail-search-input')?.focus();
        }
    });

    const closeOverPage = () => {
        setOverPage(false);
        button.focus();
    };

    document.addEventListener('click', (e) => {
        if (isOverPage() && !inRail(e.target)) {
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

    if (foot && typeof ResizeObserver !== 'undefined') {
        // Whole pixels, and only when they change: the foot changes with the width of the rail and the tools shown.
        let height = null;
        new ResizeObserver(() => {
            const current = Math.ceil(foot.getBoundingClientRect().height);
            if (current !== height) {
                height = current;
                document.body.style.setProperty(FOOT_PROPERTY, current + 'px');
            }
        }).observe(foot);
    }
};
