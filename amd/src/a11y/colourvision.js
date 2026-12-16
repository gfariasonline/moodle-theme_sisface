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
 * @module     theme_sisface/a11y/colourvision
 * @copyright  2026 GFARIAS
 * @author     Thiago Serrao
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// The matrices live in one place only: the hidden SVG rendered by classes/local/colour_vision.php. This module
// reads them back, so the CSS filter and the re-tinted page backgrounds can never disagree.
export const colourVisionTools = ['protanopia', 'deuteranopia', 'tritanopia'];
export const colourVisionFilters = Object.fromEntries(colourVisionTools.map(tool => [tool, `url(#sf-a11y-${tool})`]));

/**
 * Read the 3x3 colour part of a filter's feColorMatrix.
 * @param {Document} doc
 * @param {string} tool
 * @return {number[][]|null} Rows of the matrix, or null when the page does not define this filter
 */
export const readMatrix = (doc, tool) => {
    const values = doc.querySelector(`#sf-a11y-filters #sf-a11y-${tool} feColorMatrix`)?.getAttribute('values');
    const numbers = (values || '').trim().split(/[\s,]+/).map(Number);
    if (numbers.length !== 20 || numbers.some(value => !Number.isFinite(value))) {
        return null;
    }
    return [0, 1, 2].map(row => numbers.slice(row * 5, row * 5 + 3));
};

const toLinear = value => {
    const channel = value / 255;
    return channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4;
};
const fromLinear = value => {
    const channel = Math.max(0, Math.min(1, value));
    return 255 * (channel <= 0.0031308 ? channel * 12.92 : 1.055 * channel ** (1 / 2.4) - 0.055);
};

/**
 * Apply a matrix the way the browser does for feColorMatrix: in linear RGB.
 * @param {number[]} rgb Channels from 0 to 255
 * @param {number[][]|null} matrix
 * @return {number[]} Channels from 0 to 255
 */
export const applyMatrix = (rgb, matrix) => {
    if (!matrix) {
        return rgb;
    }
    const linear = rgb.map(toLinear);
    return matrix.map(row => fromLinear(row.reduce((sum, factor, index) => sum + factor * linear[index], 0)));
};
