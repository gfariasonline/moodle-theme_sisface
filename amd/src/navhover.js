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
 * Opens the menus of the top bar when the mouse is over them.
 *
 * Only a mouse does this: touch and keyboard keep the click of Bootstrap. A click on a menu that the mouse has just
 * opened keeps it open instead of closing it.
 *
 * The menus inside a menu (in "More") open in the flow of their panel, so they only close along with it: closing one
 * as the mouse moves on would pull the items below from under the pointer.
 *
 * @module     theme_sisface/navhover
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {Dropdown} from 'bootstrap';

// Time to cross the gap between the button and its panel, or to come back after leaving by mistake.
const CLOSE_DELAY = 250;

const TOGGLE = ':scope > [data-bs-toggle="dropdown"]';

let started = false;

/**
 * Starts listening to the top bar. Safe to call more than once.
 */
export const init = () => {
    const navbar = document.querySelector('nav.navbar.fixed-top');
    if (started || !navbar) {
        return;
    }
    started = true;

    // Menus opened by the mouse (by their toggle), and the pending close of each one.
    const opened = new Set();
    const timers = new Map();

    // The .dropdown of the bar that holds the node, if any. The "More" menu moves items around, so look every time.
    const dropdownOf = (node) => {
        const dropdown = node instanceof Element ? node.closest('.dropdown') : null;
        return dropdown && navbar.contains(dropdown) && dropdown.querySelector(TOGGLE) ? dropdown : null;
    };

    const cancel = (toggle) => {
        window.clearTimeout(timers.get(toggle));
        timers.delete(toggle);
    };

    const isNested = (toggle) => !!dropdownOf(toggle.closest('.dropdown').parentElement);

    // The menus inside a closing one close too, whether the mouse or a click opened them.
    const closeInside = (dropdown) => {
        dropdown.querySelectorAll('.dropdown [data-bs-toggle="dropdown"][aria-expanded="true"]').forEach((inner) => {
            opened.delete(inner);
            Dropdown.getOrCreateInstance(inner).hide();
        });
    };

    const close = (toggle) => {
        cancel(toggle);
        if (opened.delete(toggle)) {
            closeInside(toggle.closest('.dropdown'));
            Dropdown.getOrCreateInstance(toggle).hide();
        }
    };

    const open = (toggle) => {
        cancel(toggle);
        if (!isNested(toggle)) {
            [...opened].filter((other) => other !== toggle).forEach(close);
        }
        if (toggle.getAttribute('aria-expanded') === 'true') {
            return;
        }
        // Bootstrap moves the focus to the button when it opens a menu: hovering must not take it from anywhere.
        const focused = document.activeElement;
        Dropdown.getOrCreateInstance(toggle).show();
        if (focused && focused !== document.body) {
            focused.focus({preventScroll: true});
        } else {
            toggle.blur();
        }
        opened.add(toggle);
    };

    navbar.addEventListener('pointerover', (event) => {
        let dropdown = event.pointerType === 'mouse' && dropdownOf(event.target);
        if (!dropdown) {
            return;
        }
        open(dropdown.querySelector(TOGGLE));
        // Back inside a menu within a menu: the outer ones are not being left either.
        while ((dropdown = dropdownOf(dropdown.parentElement))) {
            cancel(dropdown.querySelector(TOGGLE));
        }
    });

    navbar.addEventListener('pointerout', (event) => {
        let dropdown = event.pointerType === 'mouse' && dropdownOf(event.target);
        if (!dropdown) {
            return;
        }
        // Only the outermost menu closes, once the mouse has left all of it.
        while (dropdownOf(dropdown.parentElement)) {
            dropdown = dropdownOf(dropdown.parentElement);
        }
        if (dropdown.contains(event.relatedTarget)) {
            return;
        }
        const toggle = dropdown.querySelector(TOGGLE);
        if (opened.has(toggle)) {
            cancel(toggle);
            timers.set(toggle, window.setTimeout(() => {
                // Somebody moving through the menu with the keyboard keeps it.
                if (!dropdown.querySelector('.dropdown-menu :focus-visible')) {
                    close(toggle);
                }
            }, CLOSE_DELAY));
        }
    });

    // Bootstrap listens to clicks on the document while they go down, so this has to run before it, on the window.
    window.addEventListener('click', (event) => {
        const dropdown = dropdownOf(event.target);
        const toggle = dropdown && dropdown.querySelector(TOGGLE);
        // A click with detail 0 comes from the keyboard.
        if (toggle && toggle.contains(event.target) && event.detail > 0 && opened.has(toggle)) {
            event.preventDefault();
            event.stopPropagation();
            opened.delete(toggle);
            cancel(toggle);
        }
    }, true);

    // Closed by Bootstrap (click outside, Escape): forget it.
    navbar.addEventListener('hidden.bs.dropdown', (event) => {
        const dropdown = dropdownOf(event.target);
        if (dropdown) {
            const toggle = dropdown.querySelector(TOGGLE);
            opened.delete(toggle);
            cancel(toggle);
            closeInside(dropdown);
        }
    });
};
