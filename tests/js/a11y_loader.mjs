// Node loader for the tests of amd/src: Moodle module names, ES modules without a package.json and a bootstrap stub.
const SRC = new URL('../../amd/src/', import.meta.url);
const BOOTSTRAP = 'data:text/javascript,export const Carousel = globalThis.sfCarouselStub;';

// Moodle core modules the side menu script imports; nothing in the tests reaches them.
const CORE = {
    'core/notification': 'data:text/javascript,export default {exception: () => {}};',
    'core/pending': 'data:text/javascript,export default class {resolve() {}};',
    'core_user/repository': 'data:text/javascript,export const setUserPreference = () => Promise.resolve();',
};

export const resolve = (specifier, context, next) => {
    if (CORE[specifier]) {
        return {url: CORE[specifier], shortCircuit: true};
    }
    if (specifier === 'bootstrap') {
        return {url: BOOTSTRAP, shortCircuit: true};
    }
    const match = /^theme_sisface\/(.+)$/.exec(specifier);
    if (match) {
        return {url: new URL(match[1] + '.js', SRC).href, shortCircuit: true};
    }
    return next(specifier, context);
};

export const load = (url, context, next) => next(url, url.startsWith(SRC.href) ? {...context, format: 'module'} : context);
