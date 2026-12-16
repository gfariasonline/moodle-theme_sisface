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
 * @module     theme_sisface/a11y/init
 * @copyright  2026 GFARIAS
 * @author     Thiago Serrao
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {createPreferences, normalise, colourTools} from 'theme_sisface/a11y/preferences';
import {createEffects} from 'theme_sisface/a11y/effects';
import {createAids} from 'theme_sisface/a11y/aids';
import {createIcon} from 'theme_sisface/a11y/icons';
import {profiles} from 'theme_sisface/a11y/profiles';
import {colourVisionTools, readMatrix} from 'theme_sisface/a11y/colourvision';

const ICONS = {fontsize: 'font-size', bold: 'font-weight', lineheight: 'line-height', letterspacing: 'letter-spacing',
    dyslexia: 'readable-font', links: 'highlight-links', headings: 'highlight-title', monochrome: 'monochrome',
    lowsaturation: 'low-saturation', highsaturation: 'high-saturation', highcontrast: 'high-contrast',
    lightcontrast: 'light-contrast', darkcontrast: 'dark-contrast', cursor: 'big-cursor', guide: 'readable-guide',
    animations: 'stop-animations', hideimages: 'hide-images', imagetooltips: 'image-tooltips',
    protanopia: 'colour-vision', deuteranopia: 'colour-vision', tritanopia: 'colour-vision',
    pausemedia: 'pause-media', silencemedia: 'silence-media'};
const GROUPS = [
    {id: 'content', label: 'contentgroup', tools: ['fontsize', 'bold', 'lineheight', 'letterspacing',
        'dyslexia', 'links', 'headings']},
    {id: 'visual', label: 'visualgroup', tools: ['guide', 'cursor']},
    {id: 'colour', label: 'colourgroup', tools: colourTools},
    {id: 'tools', label: 'toolsgroup', tools: ['animations', 'pausemedia', 'silencemedia', 'hideimages', 'imagetooltips']},
];

const availableLanguages = config => config.languages || {
    [config.language || 'en']: config.labels['language_' + (config.language || 'en')] || config.language || 'English'
};

/**
 * Drop the first-paint approximation set by the early snippet. It must happen before the exact adjustments are measured
 * and applied (the approximation changes computed sizes and backgrounds), and whatever else happens afterwards.
 * @param {Document} doc
 */
const clearFirstPaint = doc => {
    const html = doc.documentElement;
    [...html.classList].filter(name => name.startsWith('sf-a11y-pre')).forEach(name => html.classList.remove(name));
    html.style.removeProperty('--sf-a11y-pre-fontsize');
    if (html.hasAttribute('style') && !html.getAttribute('style')) {
        html.removeAttribute('style');
    }
};

/**
 * The configuration given by the caller, or the one the server wrote on the mount point.
 * @param {HTMLElement} root
 * @param {Object} [config]
 * @return {Object|null} Null when the mount point holds no readable configuration
 */
const readConfig = (root, config) => {
    if (config) {
        return config;
    }
    try {
        return JSON.parse(root.dataset.config || '{}');
    } catch (error) {
        return null;
    }
};

const hexColour = (value, fallback) => /^#[0-9a-f]{6}$/i.test(value) ? value : fallback;

/**
 * Explicit, idempotent entry point scheduled by Moodle's output hook.
 * @param {Object} config
 */
export const init = config => {
    const doc = document;
    clearFirstPaint(doc);
    const root = doc.getElementById('sf-a11y-root');
    if (!root) {
        return null;
    }
    if (root.sfAccessibility) {
        return root.sfAccessibility;
    }
    config = readConfig(root, config);
    if (!Array.isArray(config?.tools) || !config.tools.length || !config.labels) {
        return null;
    }
    // A colour-vision filter works only if the page defines it; a switch that does nothing would only mislead.
    const enabled = config.tools.filter(tool => !colourVisionTools.includes(tool) || readMatrix(doc, tool));
    if (!enabled.length) {
        return null;
    }
    // A footer hook may render inside a theme container; keep the widget outside page effects.
    doc.body.append(root);
    const labels = config.labels;
    const label = key => labels[key] || key;
    const make = (tag, text = '', className = '') => {
        const element = doc.createElement(tag);
        element.textContent = text;
        element.className = className;
        return element;
    };
    const button = (text = '', className = '') => {
        const element = make('button', text, className);
        element.type = 'button';
        // VLibras takes every click while its window is open: this class lets the click reach the button.
        element.classList.add('vlibras-links');
        return element;
    };
    const icon = key => createIcon(doc, key);
    const integer = (value, fallback, low, high) => Math.max(low, Math.min(high, Number.isFinite(+value) ? +value : fallback));
    const positions = ['center-left', 'center-right', 'bottom-left', 'bottom-right', 'top-left', 'top-right'];
    const position = value => positions.includes(value) ? value : 'center-right';
    // The navigation bar launcher is rendered by the server; if the theme has no such bar it is absent and the
    // floating button takes over, so the tools are never left without a way to open them.
    const navbarLauncher = config.placement === 'navbar' ? doc.getElementById('sf-a11y-navbar-launcher') : null;
    if (navbarLauncher) {
        root.dataset.placement = 'navbar';
    } else {
        root.dataset.position = position(config.position);
        root.dataset.mobileposition = position(config.mobileposition);
    }
    ['size', 'mobilesize'].forEach(key => root.style.setProperty(`--sf-a11y-${key}`, `${integer(config[key], 56, 48, 96)}px`));
    ['offsetx', 'offsety', 'mobileoffsetx', 'mobileoffsety'].forEach(key =>
        root.style.setProperty(`--sf-a11y-${key}`, `${integer(config[key], 20, 0, 200)}px`));
    root.style.setProperty('--sf-a11y-colour', hexColour(config.colour, '#0848ca'));
    root.style.setProperty('--sf-a11y-textcolour', hexColour(config.textcolour, '#ffffff'));
    const launcher = navbarLauncher || button('', 'sf-a11y-launcher');
    launcher.setAttribute('aria-label', label('open'));
    launcher.setAttribute('aria-haspopup', 'dialog');
    launcher.setAttribute('aria-expanded', 'false');
    launcher.setAttribute('aria-controls', 'sf-a11y-panel');
    const shortcut = config.shortcut !== false;
    if (shortcut) {
        launcher.setAttribute('aria-keyshortcuts', 'Alt+A');
        launcher.title = label('shortcut_hint');
    }
    launcher.append(icon(navbarLauncher ? 'launcher-circle' : 'launcher'));
    launcher.hidden = false;
    const panel = make('dialog', '', 'sf-a11y-panel');
    panel.id = 'sf-a11y-panel';
    panel.setAttribute('aria-labelledby', 'sf-a11y-title');
    const header = make('header', '', 'sf-a11y-header');
    const heading = make('h2', label('title'));
    heading.id = 'sf-a11y-title';
    const headerActions = make('div', '', 'sf-a11y-header-actions');
    const resetTop = button('', 'sf-a11y-reset-top');
    resetTop.dataset.action = 'reset';
    resetTop.setAttribute('aria-label', label('reset'));
    resetTop.title = label('reset');
    resetTop.append(icon('reset'));
    const close = button('', 'sf-a11y-close');
    close.setAttribute('aria-label', label('close'));
    close.append(icon('close'));
    headerActions.append(resetTop, close);
    header.append(heading, headerActions);
    const content = make('div', '', 'sf-a11y-content');
    const tools = make('div', '', 'sf-a11y-tools');
    const status = make('output', '', 'sf-a11y-status');
    status.setAttribute('aria-live', 'polite');
    const localeCard = make('div', '', 'sf-a11y-card sf-a11y-language');
    const locale = make('select');
    locale.setAttribute('aria-label', label('language'));
    const languages = availableLanguages(config);
    Object.entries(languages).forEach(([code, name]) => {
        const option = make('option', name);
        option.value = code;
        locale.append(option);
    });
    locale.value = config.language || 'en';
    locale.addEventListener('change', () => {
        const url = new URL(window.location.href);
        url.searchParams.set('lang', locale.value);
        window.location.assign(url.href);
    });
    localeCard.append(locale);
    const makeCard = (title, id) => {
        const card = make('section', '', 'sf-a11y-card');
        card.dataset.group = id;
        const h = make('h3', title, 'sf-a11y-card-title');
        card.append(h);
        return card;
    };
    const availableProfiles = profiles.filter(profile => Object.keys(profile.state).every(tool => enabled.includes(tool)));
    const profileButtons = new Map();
    if (availableProfiles.length) {
        const card = makeCard(label('profilesgroup'), 'profiles');
        const grid = make('div', '', 'sf-a11y-profiles');
        availableProfiles.forEach(profile => {
            const control = button('', 'sf-a11y-profile');
            control.dataset.profile = profile.id;
            control.setAttribute('aria-pressed', 'false');
            const symbol = make('span', '', 'sf-a11y-profile-icon');
            symbol.append(icon(profile.id));
            const title = make('strong', label(profile.label));
            const description = make('span', label(profile.label + '_desc'), 'sf-a11y-profile-description');
            const toggle = make('span', '', 'sf-a11y-toggle');
            toggle.setAttribute('aria-hidden', 'true');
            control.append(symbol, title, description, toggle);
            grid.append(control);
            profileButtons.set(profile.id, control);
        });
        card.append(grid);
        tools.append(card);
    }
    const controls = new Map();
    GROUPS.forEach(group => {
        const selected = group.tools.filter(tool => enabled.includes(tool));
        if (!selected.length) {
            return;
        }
        const card = makeCard(label(group.label), group.id);
        const grid = make('div', '', 'sf-a11y-items');
        selected.forEach(tool => {
            if (tool === 'fontsize') {
                const row = make('div', '', 'sf-a11y-scale');
                const text = make('span', label('fontsize'));
                const decrease = button('−');
                const increase = button('+');
                const amount = make('output', '100%', 'sf-a11y-amount');
                decrease.setAttribute('aria-label', label('decrease'));
                increase.setAttribute('aria-label', label('increase'));
                decrease.dataset.action = 'decrease';
                increase.dataset.action = 'increase';
                row.append(icon('font-size'), text, decrease, amount, increase);
                card.append(row);
                controls.set(tool, [decrease, increase, amount]);
            } else {
                const control = button('', 'sf-a11y-tool');
                control.dataset.tool = tool;
                control.setAttribute('aria-pressed', 'false');
                control.append(icon(ICONS[tool]), make('span', label(tool)));
                grid.append(control);
                controls.set(tool, control);
            }
        });
        card.append(grid);
        tools.append(card);
    });
    const resetCard = make('div', '', 'sf-a11y-card');
    const reset = button(label('reset'), 'sf-a11y-reset');
    reset.dataset.action = 'reset';
    resetCard.append(reset);
    content.append(tools, status, resetCard, localeCard);
    panel.append(header, content);
    if (navbarLauncher) {
        root.append(panel);
    } else {
        root.append(launcher, panel);
    }
    let storage;
    try {
        storage = window.localStorage;
    } catch (error) { /* Denied storage uses memory. */ }
    const prefs = createPreferences(config.scope, enabled, config.persist, storage);
    const effects = createEffects(doc);
    const aids = createAids(doc, {root});
    let state = prefs.load();
    const canonicalState = input => JSON.stringify(Object.entries(normalise(input, enabled))
        .filter(([, value]) => value && value !== 1).sort(([a], [b]) => a.localeCompare(b)));
    let activeProfile = availableProfiles.find(profile => canonicalState(profile.state) === canonicalState(state))?.id || null;
    let beforeProfile = {};
    const render = () => {
        state = normalise(state, enabled);
        effects.apply(state);
        controls.forEach((control, tool) => {
            if (tool === 'fontsize') {
                control[0].setAttribute('aria-disabled', String((state.fontsize || 1) <= 1));
                control[1].setAttribute('aria-disabled', String((state.fontsize || 1) >= 2));
                control[2].textContent = `${Math.round((state.fontsize || 1) * 100)}%`;
            } else {
                control.setAttribute('aria-pressed', state[tool] ? 'true' : 'false');
            }
        });
        profileButtons.forEach((control, id) => control.setAttribute('aria-pressed', String(id === activeProfile)));
        const sizeStatus = enabled.includes('fontsize')
            ? `${label('status')}: ${Math.round((state.fontsize || 1) * 100)}%` : '';
        if (status.textContent !== sizeStatus) {
            status.textContent = sizeStatus;
        }
        aids.apply(state);
    };
    const activeModal = () => [...doc.querySelectorAll(
        '.modal.show,.modal.in,[role="dialog"][aria-modal="true"],dialog[open]')].find(element => {
        if (element === panel || element.hidden || element.getAttribute('aria-hidden') === 'true') {
            return false;
        }
        if (element.tagName === 'DIALOG') {
            try {
                return element.matches(':modal');
            } catch (error) {
                return element.getAttribute('aria-modal') === 'true';
            }
        }
        return window.getComputedStyle(element).display !== 'none';
    });
    let returnFocus = null;
    const closePanel = (restoreFocus = true) => {
        if (!panel.open) {
            return;
        }
        modalObserver.disconnect();
        panel.close();
        launcher.setAttribute('aria-expanded', 'false');
        if (restoreFocus) {
            (returnFocus?.isConnected ? returnFocus : launcher).focus();
            // The host of another program's shadow tree cannot take the focus back: the icon takes it.
            if (returnFocus?.shadowRoot && doc.activeElement !== returnFocus) {
                launcher.focus();
            }
        }
        returnFocus = null;
    };
    const openPanel = () => {
        if (panel.open || activeModal()) {
            return false;
        }
        const active = doc.activeElement;
        returnFocus = active && active !== doc.body && active !== doc.documentElement ? active : null;
        // A card beside the page, not a modal: the page stays usable and the button can close it again.
        panel.show();
        launcher.setAttribute('aria-expanded', 'true');
        close.focus();
        modalObserver.observe(doc.body, {attributes: true,
            attributeFilter: ['class', 'aria-hidden', 'aria-modal', 'open'], subtree: true});
        return true;
    };
    const togglePanel = () => (panel.open ? closePanel() : openPanel());
    launcher.addEventListener('click', togglePanel);
    // Only a modal dialog reports Escape by itself.
    const onEscape = event => {
        if (event.key === 'Escape' && panel.open && !event.defaultPrevented) {
            event.preventDefault();
            closePanel();
        }
    };
    doc.addEventListener('keydown', onEscape);
    // Alt+A toggles the panel. Ctrl, Meta and Shift are left alone so AltGr layouts and browser or screen reader
    // commands keep working, and so is typing in a field (Option+A types a character on macOS). The letter is matched
    // by event.key when it is an ASCII letter (AZERTY has A elsewhere) and by the physical key otherwise (macOS
    // Option+A reports another character).
    const onShortcut = event => {
        const isA = /^[a-z]$/i.test(event.key) ? event.key.toLowerCase() === 'a' : event.code === 'KeyA';
        if (event.defaultPrevented || event.repeat || !event.altKey || event.ctrlKey || event.metaKey || event.shiftKey ||
                !isA || event.target?.closest?.('input,textarea,select,[contenteditable]:not([contenteditable="false"])')) {
            return;
        }
        if (panel.open) {
            event.preventDefault();
            closePanel();
        } else if (openPanel()) {
            event.preventDefault();
        }
    };
    if (shortcut) {
        doc.addEventListener('keydown', onShortcut);
    }
    panel.addEventListener('close', () => {
        modalObserver.disconnect(); launcher.setAttribute('aria-expanded', 'false');
    });
    close.addEventListener('click', () => closePanel());
    const modalObserver = new window.MutationObserver(() => {
        const other = activeModal();
        if (panel.open && other) {
            closePanel(false);
            if (!other.contains(doc.activeElement)) {
                const target = other.hasAttribute('tabindex') ? other : other.querySelector('button,input,[tabindex]');
                target?.focus();
            }
        }
    });
    tools.addEventListener('click', event => {
        const target = event.target.closest('button');
        if (!target || target.getAttribute('aria-disabled') === 'true') {
            return;
        }
        if (target.dataset.profile) {
            const profile = availableProfiles.find(item => item.id === target.dataset.profile);
            if (activeProfile === profile.id) {
                state = {...beforeProfile};
                activeProfile = null;
            } else {
                if (!activeProfile) {
                    beforeProfile = {...state};
                }
                state = {...profile.state};
                activeProfile = profile.id;
            }
        } else if (target.dataset.tool) {
            const tool = target.dataset.tool;
            const active = !state[tool];
            if (colourTools.includes(tool)) {
                colourTools.forEach(key => delete state[key]);
            }
            state[tool] = active;
            activeProfile = null;
        } else if (target.dataset.action === 'increase' || target.dataset.action === 'decrease') {
            state.fontsize = (state.fontsize || 1) + (target.dataset.action === 'increase' ? 0.1 : -0.1);
            activeProfile = null;
        } else {
            return;
        }
        state = prefs.save(state);
        render();
    });
    const resetAll = () => {
        prefs.reset();
        state = {};
        activeProfile = null;
        beforeProfile = {};
        render();
    };
    reset.addEventListener('click', resetAll);
    resetTop.addEventListener('click', resetAll);
    render();
    const widget = {destroy: () => {
        doc.removeEventListener('keydown', onShortcut);
        doc.removeEventListener('keydown', onEscape);
        closePanel();
        if (navbarLauncher) {
            launcher.removeEventListener('click', togglePanel);
            launcher.replaceChildren();
            launcher.hidden = true;
        }
        effects.destroy();
        aids.destroy();
        modalObserver.disconnect();
        root.replaceChildren();
        delete root.sfAccessibility;
    }};
    root.sfAccessibility = widget;
    return widget;
};
