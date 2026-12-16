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
 * Starts the carousel of the front page banner and owns its automatic change.
 *
 * Bootstrap only creates a carousel when it has to ride or when one of its controls is clicked, and the keyboard and
 * swipe handlers exist only once it is created. So one carousel instance is created here for every banner with more
 * than one slide, with ride switched off, and this module runs the timer itself. That way pausing and resuming never
 * touch the instance, which is safe in the middle of a slide transition.
 *
 * The slides change by themselves only while the user wants it (the pause button), and never while the pointer is over
 * the banner, focus is inside it (except on the pause button), the page is hidden or a transition is running. A user who
 * asks the system for less motion, or turns on "pause animations" in the accessibility bar, never gets automatic change
 * and does not see the pause button. Screen readers are not
 * told about slide changes while the slides change by themselves (aria-live off), and are told otherwise (polite).
 *
 * The controls are hidden by the stylesheet until this module adds the class sf-hero-js, so without JavaScript only the
 * first slide shows.
 *
 * @module     theme_sisface/sliderpause
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {Carousel} from 'bootstrap';

const DEFAULT_INTERVAL = 8000;

/**
 * Creates the carousel of a banner and, when it has a pause button, runs the automatic change.
 *
 * @param {String} carouselId Id of the carousel element.
 */
export const init = (carouselId) => {
    const root = document.getElementById(carouselId);
    if (!root) {
        return;
    }
    const carousel = Carousel.getOrCreateInstance(root, {ride: false});
    root.classList.add('sf-hero-js');

    const button = root.querySelector('.sf-hero-pause');
    if (!button) {
        // The slides do not change by themselves: the keyboard and swipe only needed the instance.
        return;
    }
    const slides = root.querySelector('.carousel-inner');
    const icon = button.querySelector('.fa-solid');
    const interval = parseInt(root.dataset.sfInterval, 10) || DEFAULT_INTERVAL;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let playing = !reducedMotion.matches;
    let hovered = false;
    let focused = false;
    let timer = null;

    /**
     * Whether the user asked for less motion, to the system or in the accessibility bar, which marks the root element.
     *
     * @returns {Boolean}
     */
    const still = () => reducedMotion.matches || document.documentElement.classList.contains('sf-a11y-animations');

    /**
     * Whether the slides are changing by themselves right now.
     *
     * @returns {Boolean}
     */
    const running = () => playing && !still() && !hovered && !focused && !document.hidden;

    /**
     * Brings the timer, the button and the live region in line with the state.
     */
    const update = () => {
        clearTimeout(timer);
        timer = null;
        if (running()) {
            timer = setTimeout(() => carousel.next(), interval);
        }
        button.hidden = still();
        button.setAttribute('aria-label', playing ? button.dataset.pauseLabel : button.dataset.playLabel);
        if (icon) {
            icon.classList.toggle('fa-pause', playing);
            icon.classList.toggle('fa-play', !playing);
        }
        if (slides) {
            slides.setAttribute('aria-live', running() ? 'off' : 'polite');
        }
    };

    button.addEventListener('click', () => {
        playing = !playing;
        update();
    });
    // A full interval after every change, whoever made it.
    root.addEventListener('slid.bs.carousel', update);
    root.addEventListener('mouseenter', () => {
        hovered = true;
        update();
    });
    root.addEventListener('mouseleave', () => {
        hovered = false;
        update();
    });
    root.addEventListener('focusin', (event) => {
        focused = event.target !== button;
        update();
    });
    root.addEventListener('focusout', (event) => {
        if (!event.relatedTarget || !root.contains(event.relatedTarget)) {
            focused = false;
        } else if (event.relatedTarget === button) {
            focused = false;
        }
        update();
    });
    document.addEventListener('visibilitychange', update);
    reducedMotion.addEventListener('change', (event) => {
        // Never on for who asks for less motion; on again, as the administrator chose, when they stop asking.
        playing = !event.matches;
        update();
    });
    // The accessibility bar turns its tools on and off by the classes of the root element.
    new MutationObserver(update).observe(document.documentElement, {attributes: true, attributeFilter: ['class']});
    update();
};
