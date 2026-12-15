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
 * Tells the stylesheet how much of the viewport the site footer covers.
 *
 * The drawers are fixed, so they would run over the footer when it scrolls into view. The overlap is written
 * to --sf-footer-overlap on the root element and the stylesheet shortens the drawers by that amount.
 * Nothing happens on pages without drawers or without the footer.
 *
 * @module     theme_sisface/footeroverlap
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const PROPERTY = '--sf-footer-overlap';

let started = false;

/**
 * Starts tracking the footer. Safe to call more than once.
 */
export const init = () => {
    const footer = document.querySelector('[data-region="sf-footer"]');
    if (started || !footer || !document.body.classList.contains('uses-drawers')) {
        return;
    }
    started = true;

    const root = document.documentElement;
    let frame = 0;
    let current = null;

    const update = () => {
        frame = 0;
        const top = footer.getBoundingClientRect().top;
        const overlap = Math.max(0, Math.round(window.innerHeight - top));
        if (overlap !== current) {
            current = overlap;
            root.style.setProperty(PROPERTY, overlap + 'px');
        }
    };

    // Scroll and resize fire often: measure once per frame.
    const schedule = () => {
        if (!frame) {
            frame = window.requestAnimationFrame(update);
        }
    };

    window.addEventListener('scroll', schedule, {passive: true});
    window.addEventListener('resize', schedule, {passive: true});
    if (typeof ResizeObserver !== 'undefined') {
        // The page can grow or shrink without a scroll or resize: blocks load, sections collapse, drawers open.
        // The body has a fixed height in Boost, so watch the page itself, which grows with its content.
        const observer = new ResizeObserver(schedule);
        observer.observe(footer);
        const page = document.getElementById('page');
        if (page) {
            observer.observe(page);
        }
    }
    schedule();
};
