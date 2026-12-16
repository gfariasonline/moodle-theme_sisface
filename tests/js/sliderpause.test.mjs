import {test} from 'node:test';
import assert from 'node:assert/strict';
import {JSDOM} from 'jsdom';

test('the pause animations tool of the accessibility bar stops the banner, and leaving it starts it again', async() => {
    let moves = 0;
    globalThis.sfCarouselStub = {getOrCreateInstance: () => ({next: () => moves++})};
    const dom = new JSDOM('<body><section id="hero" data-sf-interval="5"><div class="carousel-inner"></div>' +
        '<button class="sf-hero-pause" data-pause-label="Pause" data-play-label="Play"><i class="fa-solid"></i></button>' +
        '</section></body>', {url: 'https://example.test', pretendToBeVisual: true});
    globalThis.document = dom.window.document;
    globalThis.window = dom.window;
    globalThis.MutationObserver = dom.window.MutationObserver;
    dom.window.matchMedia = () => ({matches: false, addEventListener: () => {}});
    const wait = () => new Promise(done => setTimeout(done, 40));
    const {init} = await import('../../amd/src/sliderpause.js');
    init('hero');
    const button = document.querySelector('.sf-hero-pause');
    await wait();
    assert.ok(moves > 0);

    document.documentElement.classList.add('sf-a11y-animations');
    await wait();
    const paused = moves;
    await wait();
    assert.equal(moves, paused, 'no slide change while animations are paused');
    assert.equal(button.hidden, true);
    assert.equal(document.querySelector('.carousel-inner').getAttribute('aria-live'), 'polite');

    document.documentElement.classList.remove('sf-a11y-animations');
    await wait();
    assert.ok(moves > paused);
    assert.equal(button.hidden, false);
    document.documentElement.classList.add('sf-a11y-animations');
});
