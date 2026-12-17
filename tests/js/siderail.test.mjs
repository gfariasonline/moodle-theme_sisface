import {test} from 'node:test';
import assert from 'node:assert/strict';
import {JSDOM} from 'jsdom';

test('the tools of the foot are in the DOM in the order they show, and back in Boost\'s order below lg', async() => {
    const dom = new JSDOM('<body><nav class="navbar fixed-top"><div id="usernavigation">' +
        '<form id="edit" class="editmode-switch-form"></form><div id="colour"></div><div id="lang"></div>' +
        '<div id="notif"></div><div id="msgs"></div><div id="divider" class="divider"></div>' +
        '<div id="user" class="usermenu-container"></div></div></nav>' +
        '<div data-region="sf-rail"><button data-action="sf-rail-toggle" data-expanded="true"></button></div></body>',
    {url: 'https://example.test', pretendToBeVisual: true});
    const listeners = [];
    const query = {matches: true, addEventListener: (type, fn) => listeners.push(fn)};
    dom.window.matchMedia = () => query;
    globalThis.document = dom.window.document;
    globalThis.window = dom.window;
    const ids = () => [...dom.window.document.querySelector('#usernavigation').children].map((node) => node.id);

    const {init} = await import('../../amd/src/siderail.js');
    init();
    assert.deepEqual(ids(), ['user', 'colour', 'lang', 'notif', 'msgs', 'divider', 'edit']);

    query.matches = false;
    listeners.forEach((fn) => fn());
    assert.deepEqual(ids(), ['edit', 'colour', 'lang', 'notif', 'msgs', 'divider', 'user']);

    query.matches = true;
    listeners.forEach((fn) => fn());
    assert.deepEqual(ids(), ['user', 'colour', 'lang', 'notif', 'msgs', 'divider', 'edit']);
});
