import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { setImmediate } from 'node:timers/promises';
import { runInNewContext } from 'node:vm';

const source = readFileSync(new URL('../../public/js/pickup-status.js', import.meta.url), 'utf8');
const start = new Date('2026-11-27T09:00:00Z');

function openTrackingPage(t, fetchStatus, amountElements = {}) {
    t.mock.timers.enable({ apis: ['Date', 'setTimeout'], now: start });
    const label = { textContent: 'รอรับออเดอร์' };
    const offline = { hidden: true };
    const page = {
        dataset: { pickupStatus: 'pending', statusUrl: '/takeaway/orders/1' },
        querySelector: (selector) => ({
            '[data-pickup-label]': label, '[data-pickup-offline]': offline, ...amountElements,
        })[selector] ?? null,
    };
    const document = new EventTarget();
    document.hidden = false;
    document.querySelector = () => page;
    const fetch = t.mock.fn(fetchStatus);
    runInNewContext(source, { AbortSignal, Date, document, fetch, window: { setTimeout, clearTimeout } });

    return {
        calls: () => fetch.mock.callCount(),
        async advance(milliseconds) {
            t.mock.timers.tick(milliseconds);
            await setImmediate();
        },
        setHidden(hidden) {
            document.hidden = hidden;
            document.dispatchEvent(new Event('visibilitychange'));
        },
        page,
        label,
        offline,
    };
}

for (const [retryAfter, terminalStatus] of [
    ['30', 'served'],
    [new Date(start.getTime() + 38_000).toUTCString(), 'cancelled'],
]) {
    test(`honors Retry-After ${retryAfter} across visibility changes and stops at ${terminalStatus}`, async (t) => {
        let responses = 0;
        const browser = openTrackingPage(t, () => ++responses === 1
            ? new Response(null, { status: 429, headers: { 'Retry-After': retryAfter } })
            : Response.json({ status: terminalStatus, label: 'เสร็จสิ้น' }));

        await browser.advance(8000);
        assert.equal(browser.calls(), 1);
        assert.equal(browser.offline.hidden, false);
        browser.setHidden(true);
        await browser.advance(15_000);
        browser.setHidden(false);
        await browser.advance(14_999);
        assert.equal(browser.calls(), 1);
        await browser.advance(1);
        assert.equal(browser.calls(), 2);
        assert.equal(browser.page.dataset.pickupStatus, terminalStatus);
        assert.equal(browser.label.textContent, 'เสร็จสิ้น');
        assert.equal(browser.offline.hidden, true);

        browser.setHidden(true);
        browser.setHidden(false);
        await browser.advance(60_000);
        assert.equal(browser.calls(), 2);
    });
}

test('waits for an active poll, then applies the regular delay for a 429 without Retry-After', async (t) => {
    let resolveFirstResponse;
    const firstResponse = new Promise((resolve) => { resolveFirstResponse = resolve; });
    let responses = 0;
    const browser = openTrackingPage(t, () => ++responses === 1
        ? firstResponse
        : Response.json({ status: 'ready', label: 'พร้อมรับที่ร้าน' }));

    await browser.advance(8000);
    browser.setHidden(true);
    browser.setHidden(false);
    await browser.advance(20_000);
    assert.equal(browser.calls(), 1);

    resolveFirstResponse(new Response(null, { status: 429 }));
    await setImmediate();
    await browser.advance(7999);
    assert.equal(browser.calls(), 1);
    await browser.advance(1);
    assert.equal(browser.calls(), 2);
    assert.equal(browser.page.dataset.pickupStatus, 'ready');
});

test('refreshes the amount due and adjusted line before showing the amount paid', async (t) => {
    const label = { textContent: 'ยอดที่ต้องชำระ' };
    const amount = { textContent: '165.00 บาท' };
    const total = {
        hidden: false,
        querySelector: (selector) => ({ '[data-pickup-total-label]': label, '[data-pickup-amount]': amount })[selector],
    };
    const quantity = { textContent: '3' };
    const lineAmount = { textContent: '165.00 บาท' };
    const removed = { hidden: true };
    const row = {
        dataset: { orderedQuantity: '3' },
        querySelector: (selector) => ({
            '[data-pickup-quantity]': quantity, '[data-pickup-line-amount]': lineAmount, '[data-pickup-removed]': removed,
        })[selector],
    };
    const items = [{ id: 5, charged_quantity: 2, cancelled_quantity: 1, charged_total_satang: 11000 }];
    let responses = 0;
    const browser = openTrackingPage(t, () => ++responses === 1
        ? Response.json({ status: 'ready', label: 'พร้อมรับที่ร้าน', total_satang: 10500, items })
        : Response.json({ status: 'served', label: 'รับอาหารแล้ว', total_satang: 10500, items }), {
        '[data-pickup-total]': total, '[data-pickup-item="5"]': row,
    });

    await browser.advance(8000);
    assert.equal(label.textContent, 'ยอดที่ต้องชำระ');
    assert.equal(amount.textContent, '105.00 บาท');
    assert.equal(String(quantity.textContent), '2');
    assert.equal(lineAmount.textContent, '110.00 บาท');
    assert.equal(removed.hidden, false);
    assert.equal(removed.textContent, 'ตัดออก 1 จาก 3');

    await browser.advance(8000);
    assert.equal(label.textContent, 'ยอดที่ชำระ');
    assert.equal(amount.textContent, '105.00 บาท');
    assert.equal(total.hidden, false);
});
