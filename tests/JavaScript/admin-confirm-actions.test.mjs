import assert from 'node:assert/strict';
import test from 'node:test';
import { initAdminConfirmations } from '../../resources/js/admin/confirm-actions.js';

class FakeForm {
    constructor(message = 'Bu amalni tasdiqlaysizmi?') {
        this.dataset = { confirmMessage: message };
    }
    hasAttribute(name) { return name === 'data-confirm-message'; }
}

globalThis.HTMLFormElement = FakeForm;
globalThis.window = { confirm: () => false };

const fixture = () => {
    const listeners = [];
    const root = { addEventListener: (...args) => listeners.push(args) };
    initAdminConfirmations(root);
    const event = {
        target: new FakeForm(), defaultPrevented: false,
        preventDefault() { this.defaultPrevented = true; },
    };
    return { root, listeners, event, submit: () => listeners[0][1](event) };
};

test('cancel blocks form submission', () => {
    const { event, submit } = fixture();
    window.confirm = () => false;
    submit();
    assert.equal(event.defaultPrevented, true);
});

test('approval allows submission and receives the message as plain text', () => {
    const { event, submit } = fixture();
    event.target.dataset.confirmMessage = '<img onerror="alert(1)">';
    let message;
    window.confirm = (value) => { message = value; return true; };
    submit();
    assert.equal(event.defaultPrevented, false);
    assert.equal(message, '<img onerror="alert(1)">');
});

test('initializing twice keeps one capturing listener', () => {
    const { root, listeners } = fixture();
    initAdminConfirmations(root);
    assert.equal(listeners.length, 1);
    assert.equal(listeners[0][0], 'submit');
    assert.equal(listeners[0][2], true);
});

test('delegation protects forms added after initialization', () => {
    const { event, submit } = fixture();
    event.target = new FakeForm('Yangi yozuvni o‘chirasizmi?');
    window.confirm = () => false;
    submit();
    assert.equal(event.defaultPrevented, true);
});

test('an unavailable browser confirmation fails closed', () => {
    const { event, submit } = fixture();
    window.confirm = () => { throw new Error('Dialogs are unavailable'); };
    submit();
    assert.equal(event.defaultPrevented, true);
});

test('unmarked and already canceled submissions do not show a confirmation', () => {
    const { event, submit } = fixture();
    let calls = 0;
    window.confirm = () => { calls++; return true; };
    event.defaultPrevented = true;
    submit();
    event.defaultPrevented = false;
    event.target.hasAttribute = () => false;
    submit();
    assert.equal(calls, 0);
    assert.equal(event.defaultPrevented, false);
});
