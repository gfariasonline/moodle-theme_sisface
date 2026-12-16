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
 * @module     theme_sisface/a11y/preferences
 * @copyright  2026 GFARIAS
 * @author     Thiago Serrao
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
// Same order as configuration::COLOURS in PHP: the first saved colour tool wins if a stored state names several.
const COLOURS = ['monochrome', 'lowsaturation', 'highsaturation', 'highcontrast', 'lightcontrast', 'darkcontrast',
    'protanopia', 'deuteranopia', 'tritanopia'];
const TOOLS = ['fontsize', 'bold', 'lineheight', 'letterspacing', 'dyslexia', 'links', 'headings', ...COLOURS,
    'cursor', 'guide', 'animations', 'hideimages', 'imagetooltips', 'pausemedia', 'silencemedia'];
const PREFIX = 'theme_sisface:a11y:v1:';
const RETENTION = 90 * 24 * 60 * 60 * 1000;

/**
 * Validate only known, enabled tools and make colour modes mutually exclusive.
 * @param {Object} input
 * @param {string[]} enabled
 */
export const normalise = (input, enabled) => {
    const state = {};
    if (!input || typeof input !== 'object' || Array.isArray(input)) {
        return state;
    }
    let colour = false;
    TOOLS.filter(tool => enabled.includes(tool)).forEach(tool => {
        if (tool === 'fontsize') {
            if (typeof input[tool] === 'number' && Number.isFinite(input[tool])) {
                state[tool] = Math.round(Math.max(1, Math.min(2, input[tool])) * 10) / 10;
            }
        } else if (input[tool] === true && (!COLOURS.includes(tool) || !colour)) {
            state[tool] = true;
            colour = colour || COLOURS.includes(tool);
        }
    });
    return state;
};
export const colourTools = COLOURS;

/**
 * Storage failures never prevent using the panel. No cookies or server writes.
 * @param {string} key
 * @param {string[]} tools
 * @param {boolean} persist
 * @param {Storage} storage
 */
export const createPreferences = (key, tools, persist, storage) => {
    let memory = {};
    const remove = name => {
        try {
            storage?.removeItem(name);
        } catch (error) { /* Storage may be denied. */ }
    };
    const load = () => {
        if (!persist) {
            return memory;
        }
        try {
            const raw = storage?.getItem(key);
            if (!raw) {
                return memory;
            }
            if (raw.length > 4096) {
                remove(key);
                return {};
            }
            const saved = JSON.parse(raw);
            if (saved.version !== 1 || !Number.isFinite(saved.expires) || saved.expires <= Date.now() ||
                    saved.expires > Date.now() + RETENTION) {
                remove(key);
                return {};
            }
            memory = normalise(saved.state, tools);
        } catch (error) { /* Retain in-memory changes if browser storage is denied. */ }
        return memory;
    };
    const save = input => {
        memory = normalise(input, tools);
        if (persist) {
            try {
                storage?.setItem(key, JSON.stringify({version: 1, expires: Date.now() + RETENTION, state: memory}));
            } catch (error) { /* Use memory. */ }
        }
        return memory;
    };
    const expired = name => {
        try {
            const raw = storage.getItem(name);
            return raw.length > 4096 || !(JSON.parse(raw).expires > Date.now());
        } catch (error) {
            return true;
        }
    };
    // Remove only expired plugin-owned keys; bounded to avoid an unbounded origin-wide scan.
    if (persist) {
        try {
            const stale = [];
            for (let i = 0; i < Math.min(storage?.length || 0, 200); i++) {
                const name = storage.key(i);
                if (name?.startsWith(PREFIX) && expired(name)) {
                    stale.push(name);
                }
            }
            stale.forEach(remove);
        } catch (error) { /* Storage enumeration is optional. */ }
    }
    return {load, save, reset: () => {
        memory = {};
        remove(key);
    }};
};
