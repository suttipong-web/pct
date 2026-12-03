import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const script = readFileSync(new URL('../../resources/js/install.js', import.meta.url), 'utf8');

function setup({ ios = false, standalone = false, secure = true } = {}) {
    const listeners = {};
    const elements = Object.fromEntries(['install-app', 'install-app-button', 'install-app-message'].map((id) => [id, {
        hidden: true,
        textContent: '',
        setAttribute(name, value) { this[name] = value; },
        addEventListener(name, handler) { this[name] = handler; },
    }]));
    const window = {
        isSecureContext: secure,
        matchMedia: () => ({ matches: standalone }),
        addEventListener(name, handler) { listeners[name] = handler; },
    };
    const navigator = { userAgent: ios ? 'iPhone' : 'Android', platform: '', maxTouchPoints: 1 };
    runInNewContext(script, {
        window, navigator, document: { getElementById: (id) => elements[id] }, console,
    });
    return { listeners, elements };
}

test('shows Safari instructions for an iPhone', async () => {
    const { elements } = setup({ ios: true });
    assert.equal(elements['install-app'].hidden, false);
    await elements['install-app-button'].click();
    assert.match(elements['install-app-message'].textContent, /Safari.*แชร์.*หน้าจอโฮม/);
    assert.equal(elements['install-app-button']['aria-expanded'], 'true');
});

test('opens the native install prompt and hides the button after installation', async () => {
    const { listeners, elements } = setup();
    let prompted = false;
    let prevented = false;
    listeners.beforeinstallprompt({
        preventDefault() { prevented = true; },
        async prompt() { prompted = true; },
        userChoice: Promise.resolve({ outcome: 'accepted' }),
    });
    await elements['install-app-button'].click();
    assert.equal(prevented, true);
    assert.equal(prompted, true);
    listeners.appinstalled();
    assert.equal(elements['install-app'].hidden, true);
});

test('gives manual instructions when a prompt is unavailable or dismissed', async () => {
    const { listeners, elements } = setup();
    await elements['install-app-button'].click();
    assert.match(elements['install-app-message'].textContent, /เมนูเบราว์เซอร์/);
    listeners.beforeinstallprompt({
        preventDefault() {},
        async prompt() {},
        userChoice: Promise.resolve({ outcome: 'dismissed' }),
    });
    await elements['install-app-button'].click();
    assert.match(elements['install-app-message'].textContent, /ยังไม่ได้ติดตั้ง/);
    assert.equal(elements['install-app'].hidden, false);
});

test('hides the control in an installed app and explains insecure contexts', async () => {
    assert.equal(setup({ standalone: true }).elements['install-app'].hidden, true);
    const { elements } = setup({ secure: false });
    await elements['install-app-button'].click();
    assert.match(elements['install-app-message'].textContent, /HTTPS/);
});

test('manifest points to the app root and has correctly sized install icons', () => {
    const manifest = JSON.parse(readFileSync(new URL('../../public/manifest.webmanifest', import.meta.url)));
    assert.equal(manifest.start_url, './');
    assert.equal(manifest.display, 'standalone');
    for (const size of [192, 512]) {
        const icon = manifest.icons.find((item) => item.sizes === `${size}x${size}`);
        assert.ok(icon);
        const png = readFileSync(new URL(`../../public/${icon.src}`, import.meta.url));
        assert.equal(png.readUInt32BE(16), size);
        assert.equal(png.readUInt32BE(20), size);
    }
});
