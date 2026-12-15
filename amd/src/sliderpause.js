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
 * Starts the carousel of the front page banner, with its pause and play button, and the rule that it does not start by
 * itself for people who ask for less motion.
 *
 * Bootstrap only creates a carousel when it has to ride or when one of its controls is clicked, and the keyboard and swipe
 * handlers exist only once it is created. So the carousel is created here for every banner with more than one slide.
 *
 * The Bootstrap carousel restarts its timer after a click on an arrow or an indicator, and when the pointer leaves it, as
 * long as it was created to ride. So "paused" is kept by recreating the carousel with ride switched off, and "playing" by
 * recreating it with ride on. The carousel is always created here, so it does not depend on whether theme_boost/loader runs
 * before or after the load event of the window.
 *
 * Screen readers are not told about slide changes while the slides change by themselves (aria-live off), and are told when
 * the user is the one who changes them (aria-live polite).
 *
 * @module     theme_sisface/sliderpause
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {Carousel} from 'bootstrap';

const DEFAULT_INTERVAL = 8000;

/**
 * Creates the carousel of a banner and, when it has a pause button, drives it.
 *
 * @param {String} carouselId Id of the carousel element.
 */
export const init = (carouselId) => {
    const carousel = document.getElementById(carouselId);
    if (!carousel) {
        return;
    }
    const button = carousel.querySelector('.sf-hero-pause');
    if (!button) {
        // The slides do not change by themselves: nothing to pause, but the keyboard and swipe need the instance.
        Carousel.getOrCreateInstance(carousel, {ride: false});
        return;
    }
    const slides = carousel.querySelector('.carousel-inner');
    const icon = button.querySelector('.fa-solid');
    const interval = parseInt(carousel.dataset.bsInterval, 10) || DEFAULT_INTERVAL;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let playing = false;

    /**
     * Recreates the carousel playing or paused and updates the button and the live region.
     *
     * @param {Boolean} play Whether the slides change by themselves.
     */
    const setPlaying = (play) => {
        const current = Carousel.getInstance(carousel);
        if (current) {
            // Stops the timer, which dispose() does not.
            current.pause();
            current.dispose();
        }
        // The config object wins over the data-bs-ride attribute.
        Carousel.getOrCreateInstance(carousel, {interval, ride: play ? 'carousel' : false});
        playing = play;

        button.setAttribute('aria-label', play ? button.dataset.pauseLabel : button.dataset.playLabel);
        if (icon) {
            icon.classList.toggle('fa-pause', play);
            icon.classList.toggle('fa-play', !play);
        }
        if (slides) {
            slides.setAttribute('aria-live', play ? 'off' : 'polite');
        }
    };

    button.addEventListener('click', () => setPlaying(!playing));
    reducedMotion.addEventListener('change', (event) => {
        if (event.matches) {
            setPlaying(false);
        }
    });
    setPlaying(!reducedMotion.matches);
};
