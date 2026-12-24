/*
 * ContractLens – Demo-Video aufnehmen (Kurzfassung ca. 90 s, Langfassung ca. 3 min).
 *
 *   docker compose -f docker-compose.demo.yml down -v
 *   docker compose -f docker-compose.demo.yml up -d --build --wait
 *   node video/record.mjs short      → video/out/contractlens-demo-90s.webm
 *   node video/record.mjs long       → video/out/contractlens-demo-3min.webm
 *
 * Nimmt die echte App der lokalen Docker-Demo in 1920 × 1080 auf (Chrome-Screencast, 30 fps,
 * VP9 mit dem ffmpeg, das Playwright mitbringt). Titelkarten, Untertitel, Cursor und Hervorhebungen
 * kommen aus video/overlay.js und werden nur während der Aufnahme eingeblendet.
 */
import { spawn } from 'node:child_process';
import {
    existsSync,
    mkdirSync,
    readdirSync,
    readFileSync,
    rmSync,
    writeFileSync,
} from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from '@playwright/test';

const HERE = dirname(fileURLToPath(import.meta.url));

const OUT = join(HERE, 'out');
const CUT = process.argv[2] === 'long' ? 'long' : 'short';
const BASE = process.env.DEMO_URL ?? 'http://localhost:8088';
const FPS = 30;
const W = 1920;
const H = 1080;
// Die App wird um ein Drittel vergrößert dargestellt (1440 × 810 CSS-Pixel, Pixeldichte 4/3):
// Auf 1920 × 1080 wirkt sie sonst klein und auf dem Handy unlesbar.
const VW = 1440;
const VH = 810;

function findFfmpeg() {
    const base = join(process.env.LOCALAPPDATA ?? '', 'ms-playwright');
    const dirs = existsSync(base)
        ? readdirSync(base)
              .filter((d) => d.startsWith('ffmpeg-'))
              .sort()
              .reverse()
        : [];
    for (const d of dirs) {
        for (const exe of ['ffmpeg-win64.exe', 'ffmpeg-linux', 'ffmpeg-mac']) {
            const p = join(base, d, exe);
            if (existsSync(p)) {
                return p;
            }
        }
    }
    return 'ffmpeg';
}

// ------------------------------------------------------------------ Aufnahme
const framesDir = join(OUT, `frames-${CUT}`);
rmSync(framesDir, { recursive: true, force: true });
mkdirSync(framesDir, { recursive: true });
const frames = [];
const sizes = new Set();
let t0 = null;

const browser = await chromium.launch();
const context = await browser.newContext({
    viewport: { width: VW, height: VH },
    deviceScaleFactor: W / VW,
    locale: 'de-DE',
    colorScheme: 'light',
    reducedMotion: 'no-preference',
});
await context.addInitScript({ path: join(HERE, 'overlay.js') });
const page = await context.newPage();
page.setDefaultTimeout(30_000);

const cdp = await context.newCDPSession(page);
cdp.on('Page.screencastFrame', async ({ data, metadata, sessionId }) => {
    const ts = metadata.timestamp ?? Date.now() / 1000;
    if (t0 === null) {
        t0 = ts;
    }
    const file = join(
        framesDir,
        `${String(frames.length).padStart(6, '0')}.jpg`,
    );
    writeFileSync(file, Buffer.from(data, 'base64'));
    frames.push({ ts: ts - t0, file });
    sizes.add(`${metadata.deviceWidth}x${metadata.deviceHeight}`);
    await cdp.send('Page.screencastFrameAck', { sessionId }).catch(() => {});
});

// ------------------------------------------------------------------ Werkzeuge
const hold = (ms) => page.waitForTimeout(ms);
let mouse = { x: VW * 0.62, y: VH * 0.55 };

async function film(fn, arg) {
    await page.evaluate(fn, arg);
}
const caption = (c) => film((x) => window.film.caption(x), c);
const card = (html, cls = '') =>
    film(([h, c]) => window.film.card(h, c), [html, cls]);
const cardClass = (name, on) =>
    film(([n, o]) => window.film.cardClass(n, o), [name, on]);

async function spot(locator, pad = 10) {
    if (!locator) {
        await film(() => window.film.spot(null));
        return;
    }
    await locator.evaluate((el) => {
        document
            .querySelectorAll('[data-film-spot]')
            .forEach((e) => e.removeAttribute('data-film-spot'));
        el.setAttribute('data-film-spot', '1');
    });
    await film((p) => window.film.spot('[data-film-spot]', p), pad);
}

async function moveTo(locator, { dx = 0, dy = 0 } = {}) {
    await locator.scrollIntoViewIfNeeded();
    const box = await locator.boundingBox();
    const x = box.x + box.width / 2 + dx;
    const y = box.y + box.height / 2 + dy;
    const dist = Math.hypot(x - mouse.x, y - mouse.y);
    await page.mouse.move(x, y, { steps: Math.max(12, Math.round(dist / 18)) });
    mouse = { x, y };
}

async function click(locator, opts) {
    await moveTo(locator, opts);
    await hold(280);
    await page.mouse.down();
    await hold(90);
    await page.mouse.up();
}

async function smoothScroll(locator, block = 'center') {
    await locator.evaluate(
        (el, b) => el.scrollIntoView({ behavior: 'smooth', block: b }),
        block,
    );
    await hold(900);
}

async function scrollTop() {
    await page.evaluate(() => window.scrollTo({ top: 0, behavior: 'smooth' }));
    await hold(700);
}

// ------------------------------------------------------------------ Karten
const brand = (logo) =>
    `<div class="brand rise">${logo}<span>ContractLens</span></div>`;
const cards = {
    hook: (l) =>
        `${brand(l)}<h1 class="rise" style="animation-delay:.25s">Ein Feld ändert sich –<br>wer bricht?</h1>` +
        `<p class="lead rise" style="animation-delay:.6s">Breaking Changes in OpenAPI-Spezifikationen erkennen – und sehen, welche Consumer sie wirklich treffen.</p>`,
    problem: () => {
        const rows = [
            ['R11', 'GET /orders › response.200[].status', ''],
            ['R03', 'GET /orders/{id} › param.header.x-tenant', 'Mobile-App'],
            ['R05', 'GET /orders › param.query.limit', ''],
            ['R12', 'DELETE /orders/{id} › response.204', ''],
            [
                'R08',
                'GET /orders/{id} › response.200.items[].price',
                'Mobile-App',
            ],
            ['R07', 'GET /orders/{id} › response.200.note', ''],
            ['R17', 'GET /reports › deprecated', ''],
            ['R14', 'POST /orders › request.body.sku (maxLength)', ''],
        ];
        return (
            `<div class="kicker rise">Das Problem</div>` +
            `<h2 class="rise" style="animation-delay:.15s">Diff-Listen sind lang. Die meisten Änderungen treffen niemanden.</h2>` +
            `<div class="diff mono">${rows
                .map(
                    ([c, l, who], i) =>
                        `<div class="rise ${who ? 'hit' : 'dim'}" style="animation-delay:${0.45 + i * 0.09}s"><span class="code">${c}</span><span>${l}</span><span class="who">${who}</span></div>`,
                )
                .join('')}</div>`
        );
    },
    tech: (l, stats) =>
        `${brand(l)}<h2 class="rise" style="margin-top:34px;animation-delay:.15s">Unter der Haube</h2>` +
        `<div class="chips rise" style="animation-delay:.35s">${[
            'Laravel 13',
            'PHP 8.5',
            'React 19',
            'TypeScript',
            'Inertia',
            'Tailwind CSS',
            'MariaDB',
            'Docker',
            'GitHub Actions',
        ]
            .map((c) => `<span class="chip">${c}</span>`)
            .join('')}</div>` +
        `<div class="stats rise" style="animation-delay:.6s">${stats
            .map(
                ([b, s]) =>
                    `<div class="stat"><b>${b}</b><span>${s}</span></div>`,
            )
            .join('')}</div>`,
    end: (l) =>
        `${brand(l)}<h1 class="rise" style="animation-delay:.2s">Angelo Rogerson<br>Talom Zebaze</h1>` +
        `<p class="lead rise" style="animation-delay:.45s">Full-Stack-Entwicklung · Laravel · React · TypeScript</p>` +
        `<div class="end rise" style="animation-delay:.7s"><span class="mono">github.com/Angelorogerson/contractlens</span>` +
        `<span style="font-size:24px;color:#a5b4fc">Selbst ausprobieren: docker compose -f docker-compose.demo.yml up</span></div>`,
    architecture: () =>
        `<div class="kicker rise">Architektur</div>` +
        `<h2 class="rise" style="animation-delay:.15s">Ein fachlicher Kern ohne Framework – drumherum Laravel und React.</h2>` +
        `<div class="flow rise" style="animation-delay:.4s">` +
        [
            'Parser<small>JSON / YAML, Limits</small>',
            'Validator<small>V01–V11</small>',
            'Normalizer<small>$ref, allOf, Fingerprints</small>',
            'Diff-Engine<small>R01–R18, Kaskadenfilter</small>',
            'Impact<small>je Consumer</small>',
            'Urteil<small>freigeben · prüfen · blockieren</small>',
        ]
            .map((b) => `<div class="box">${b}</div>`)
            .join('<span class="arrow">→</span>') +
        `</div><ul class="list rise" style="animation-delay:.7s">` +
        `<li>Analyse und Vergleich laufen als Jobs im Queue-Worker, die Oberfläche fragt den Status ab.</li>` +
        `<li>Besitzer-Isolation über Policies, Rate Limits, Spezifikationen privat gespeichert.</li>` +
        `<li>Eigene Diff-Engine statt Bibliothek – begründet in einer Architekturentscheidung (ADR).</li></ul>`,
    quality: (stats) =>
        `<div class="kicker rise">Qualität</div>` +
        `<div class="cols"><div><h2 class="rise" style="animation-delay:.15s">Jede Regel mit drei Testfällen – zuerst rot, dann grün.</h2>` +
        `<div class="stats rise" style="grid-template-columns:1fr 1fr;animation-delay:.45s">${stats
            .map(
                ([b, s]) =>
                    `<div class="stat"><b>${b}</b><span>${s}</span></div>`,
            )
            .join('')}</div></div>` +
        `<div class="panel rise" style="animation-delay:.3s"><pre class="mono" style="white-space:pre;font-size:20px">` +
        `<span class="k">php artisan test --filter=DiffEngineFixtureTest</span>\n\n` +
        [
            'Every rule has three fixtures',
            'r03_required_parameter_added/a_query',
            'r06_required_request_field_added/a_new_required',
            'r07_response_field_removed/a_nested_price',
            'r13_security_tightened/a_open_to_auth',
            'r16_json_media_type_removed/a_response_to_xml',
            'r11_response_enum_value_added/a_refunded',
        ]
            .map((l) => `<span class="ok">✓</span> ${l}`)
            .join('\n') +
        `\n  …\n\n<span class="ok">OK (58 tests, 77 assertions)</span></pre></div></div>`,
    ci: (json) =>
        `<div class="kicker rise">Release-Gate</div>` +
        `<div class="cols"><div><h2 class="rise" style="animation-delay:.15s">Das gleiche Urteil in der CI-Pipeline.</h2>` +
        `<p class="lead rise" style="animation-delay:.35s">Die Pipeline lädt die neue Spezifikation hoch und bekommt JSON zurück. Bei „block“ stoppt der Build – bevor ein Consumer bricht.</p></div>` +
        `<div class="panel rise" style="animation-delay:.5s"><pre class="mono">${json}</pre></div></div>`,
    mobile: (img) =>
        `<div class="cols" style="grid-template-columns:1.3fr 1fr"><div><div class="kicker rise">Responsiv</div>` +
        `<h2 class="rise" style="animation-delay:.15s">Auch auf dem Handy lesbar.</h2>` +
        `<p class="lead rise" style="animation-delay:.35s">Ab 375 px wird die Matrix zur Liste je Consumer. Geprüft mit axe auf WCAG 2.1 AA, hell und dunkel.</p></div>` +
        `<div class="rise" style="justify-self:center;animation-delay:.3s"><div class="phone"><img src="${img}"></div></div></div>`,
    honest: () =>
        `<div class="kicker rise">Ehrlich bleiben</div>` +
        `<h2 class="rise" style="animation-delay:.15s">Grenzen und Entstehung</h2>` +
        `<ul class="list rise" style="animation-delay:.4s">` +
        `<li>OpenAPI 3.0 und 3.1, nur interne $ref; Hinzufügungen werden bewusst nicht gemeldet.</li>` +
        `<li>Idee, Regeln, erwartete Testergebnisse und Entscheidungen: von mir.</li>` +
        `<li>Umgesetzt mit einem KI-Codierassistenten nach meinem Build-Playbook, geprüft an festen Haltepunkten.</li>` +
        `<li>Alles nachvollziehbar im Repository: Doku, Entscheidungsprotokoll, Tests.</li></ul>`,
};

// ------------------------------------------------------------------ Ablauf
await cdp.send('Page.startScreencast', {
    format: 'jpeg',
    quality: 92,
    maxWidth: W,
    maxHeight: H,
    everyNthFrame: 1,
});
await page.goto(`${BASE}/`);
await page.waitForLoadState('networkidle');
const L = await page.evaluate(() => window.film.logo);

// 1 Hook
await card(cards.hook(L));
await hold(5800);

// 2 Problem
await card(cards.problem());
await hold(3600);
await cardClass('focus', true);
await hold(4600);

// 3 Lösung: Landingpage
await card(null);
await hold(500);
await caption({
    title: 'ContractLens verbindet den Diff mit dem Wissen, wer welches Feld nutzt.',
    text: 'Am Ende steht ein klares Urteil: freigeben, prüfen oder blockieren.',
});
await moveTo(page.getByRole('heading', { level: 1 }).first(), { dx: 80 });
await hold(4200);
const demoButton = page.getByRole('button', { name: 'Demo ansehen' }).first();
await caption({
    title: 'Ein Klick – ein eigenes Demo-Konto.',
    text: 'Ohne Registrierung, mit Beispiel-API „Order Service“ und zwei Consumern.',
});
await hold(1600);
await click(demoButton);
await page.waitForURL(/\/dashboard$/);
await hold(2600);

// 4 Hochladen
await caption({
    step: '1',
    title: 'Hochladen',
    text: 'Eine neue Version der OpenAPI-Spezifikation – JSON oder YAML, Datei oder Text.',
});
await click(page.getByRole('link', { name: /Order Service/ }).last());
await page.waitForURL(/\/apis\/[^/]+$/);
await hold(1200);
await click(page.getByRole('link', { name: 'Version hochladen' }).first());
await page.waitForURL(/versions\/create/);
await hold(800);
const label = page.getByLabel('Label');
await click(label);
// Das Formular schlägt das nächste Label schon vor; neu tippen, damit es sichtbar entsteht.
await label.fill('');
await label.pressSequentially('v3', { delay: 140 });
await hold(400);
await click(page.getByText('Text einfügen', { exact: true }));
await hold(500);
const textarea = page.getByLabel('Spezifikation (JSON oder YAML)');
await textarea.fill(readFileSync(join(HERE, 'v3.yaml'), 'utf8'));
await hold(900);
await spot(textarea, 8);
await caption({
    step: '1',
    title: 'Hochladen',
    text: 'v3 macht „limit“ und „quantity“ zur Pflicht – zwei kleine Änderungen.',
    pos: 'top',
});
await hold(3600);
await spot(null);
await click(page.getByRole('button', { name: 'Hochladen' }));
await page.waitForURL(/\/apis\/[^/]+$/);

// 5 Vergleichen
await caption({
    step: '2',
    title: 'Vergleichen',
    text: '18 feste Regeln, deterministisch – im Hintergrund vom Queue-Worker berechnet.',
});
const v3Row = page.locator('li', { hasText: 'v3' }).first();
await v3Row.waitFor();
await smoothScroll(v3Row);
await spot(v3Row, 12);
// Der Worker braucht unter einer Sekunde; die Zeile zeigt danach „verglichen“.
await hold(5200);
await spot(null);

// 6 Zuordnen
await caption({
    step: '3',
    title: 'Zuordnen',
    text: 'Jeder Consumer markiert im Baum, welche Operationen und Felder er wirklich nutzt.',
});
await scrollTop();
await click(page.getByRole('tab', { name: 'Consumer' }));
await hold(900);
await click(page.getByRole('link', { name: /bearbeiten Web-Shop/ }));
await page.waitForURL(/consumers\/\d+\/edit/);
const tree = page.getByRole('tree').first();
await tree.waitFor();
await smoothScroll(tree);
await spot(tree, 14);
await moveTo(page.getByRole('treeitem', { name: /POST \/orders/ }).first());
await hold(4200);
await spot(null);

// 7 Entscheiden
await caption({
    step: '4',
    title: 'Entscheiden',
    text: 'Die Impact-Matrix zeigt, welche Änderung welchen Consumer trifft.',
});
await click(page.getByRole('link', { name: 'Zur Impact-Matrix' }));
await page.waitForURL(/impact/);
await hold(600);
await moveTo(page.getByRole('heading', { level: 1 }).first(), { dx: 260 });
await hold(600);
const banner = page
    .locator('[role="alert"], [role="status"]')
    .filter({ hasText: /Blockieren|Prüfen|Freigeben/ })
    .first();
await scrollTop();
await spot(banner, 12);
await caption({
    step: '4',
    title: 'Blockieren – mit Begründung',
    text: 'Breaking Changes treffen den Web-Shop. Nicht ausrollen, bevor er angepasst ist.',
});
await hold(4600);
const table = page.locator('main table').first();
await spot(table, 12);
await caption({
    step: '4',
    title: 'Nur, wer wirklich betroffen ist',
    text: 'Die Mobile-App nutzt diese Felder nicht – kein unnötiger Alarm.',
    pos: 'top',
});
await moveTo(table.getByText('betroffen').first());
await hold(4600);
await spot(null);

if (CUT === 'long') {
    // 8 Diff mit Details und Akzeptieren
    await caption({
        title: 'Jede Meldung ist nachvollziehbar',
        text: 'Regel, Ort, vorher und nachher – mit Filtern nach Schweregrad, Consumer, Regel und Pfad.',
    });
    await click(page.getByRole('link', { name: 'Vergleich öffnen' }));
    await page.waitForURL(/comparisons\/\d+$/);
    await hold(1200);
    const search = page.getByPlaceholder('Pfad oder Feld suchen');
    await click(search);
    await search.pressSequentially('quantity', { delay: 110 });
    await hold(1600);
    const expand = page.locator('main li button[aria-expanded]').first();
    if (await expand.count()) {
        await click(expand);
        await hold(1200);
        await spot(
            page.locator('main li').filter({ hasText: 'quantity' }).first(),
            10,
        );
    }
    await hold(4200);
    await spot(null);

    await caption({
        title: 'Abgestimmt? Dann akzeptieren.',
        text: 'Mit Begründung. Die Änderung bleibt sichtbar, zählt aber nicht mehr ins Urteil.',
    });
    await click(page.getByRole('button', { name: 'Akzeptieren' }).first());
    const reason = page.getByLabel('Begründung');
    await reason.waitFor();
    await click(reason);
    await reason.pressSequentially(
        'Mit Team Web-Shop abgestimmt, Release 2.4 sendet quantity.',
        { delay: 45 },
    );
    await hold(700);
    await click(
        page.getByRole('dialog').getByRole('button', { name: 'Akzeptieren' }),
    );
    await hold(1800);
    await search.fill('');
    await hold(1200);
    await scrollTop();
    const banner2 = page
        .locator('[role="alert"], [role="status"]')
        .filter({ hasText: /Blockieren|Prüfen|Freigeben/ })
        .first();
    await spot(banner2, 12);
    await caption({
        title: 'Das Urteil rechnet sofort neu',
        text: 'Eine offene Breaking Change bleibt – also weiterhin blockieren.',
    });
    await hold(4800);
    await spot(null);

    // 9 CI (ohne Opt-in zählt der CI-Check jede Änderung als offen – deshalb hier keine Zahlen)
    await card(
        cards.ci(
            `<span class="k">curl</span> -X POST …/check \\\n  -H "Authorization: Bearer $TOKEN" \\\n  -F "spec=@openapi.yaml"\n\n{\n  <span class="k">"verdict"</span>: <span class="bad">"block"</span>,\n  <span class="k">"affected_consumers"</span>: [<span class="bad">"Web-Shop"</span>],\n  <span class="k">"changes"</span>: [ … Regel, Ort, vorher, nachher … ]\n}`,
        ),
    );
    await hold(7800);

    // 10 Architektur, Qualität, Handy, Ehrlichkeit
    await card(cards.architecture());
    await hold(9500);
    await card(
        cards.quality([
            ['58', 'Fixture-Fälle für 18 Regeln'],
            ['600+', 'Tests: PHPUnit, Vitest, Playwright'],
            ['axe', 'Barrierefreiheit hell und dunkel'],
            ['CI', 'GitHub Actions, PHP 8.4 und 8.5'],
        ]),
    );
    await hold(9000);

    const phone = await context.newPage();
    await phone.setViewportSize({ width: 390, height: 844 });
    // Die Adresse kann nach der Suche Parameter tragen: nur die Vergleichs-ID übernehmen
    await phone.goto(
        page.url().replace(/comparisons\/(\d+).*$/, 'comparisons/$1/impact'),
    );
    await phone.waitForLoadState('networkidle');
    await phone.evaluate(() => window.film && window.film.caption(null));
    // Zur Liste je Consumer scrollen – das ist die Handy-Darstellung der Matrix
    await phone.evaluate(() => {
        const heading = [...document.querySelectorAll('main h2, main h3')].find(
            (h) => /je Consumer/.test(h.textContent ?? ''),
        );
        if (heading) {
            window.scrollTo(
                0,
                heading.getBoundingClientRect().top + window.scrollY - 24,
            );
        }
    });
    await phone.waitForTimeout(400);
    const phonePng = await phone.screenshot({ type: 'png' });
    await phone.close();
    await page.bringToFront();
    await card(
        cards.mobile(`data:image/png;base64,${phonePng.toString('base64')}`),
    );
    await hold(7000);

    await card(cards.honest());
    await hold(9000);
}

// Technik und Abspann
await caption(null);
await card(
    cards.tech(L, [
        ['18', 'feste Regeln'],
        ['3', 'Urteile'],
        ['600+', 'automatisierte Tests'],
        ['1', 'Befehl zum Starten'],
    ]),
);
await hold(7600);
await card(cards.end(L));
await hold(7000);

await cdp.send('Page.stopScreencast');
const tEnd = Date.now() / 1000 - (t0 ?? Date.now() / 1000);
await browser.close();

// ------------------------------------------------------------------ Kodieren
const duration = Math.max(tEnd, frames.at(-1)?.ts ?? 0);
const total = Math.floor(duration * FPS);
const name =
    CUT === 'long' ? 'contractlens-demo-3min' : 'contractlens-demo-90s';
const target = join(OUT, `${name}.webm`);
const ffmpeg = findFfmpeg();
console.log(
    `${frames.length} Frames (Größen: ${[...sizes].join(', ')}), ${duration.toFixed(1)} s → ${total} Bilder bei ${FPS} fps`,
);

const enc = spawn(
    ffmpeg,
    [
        '-y',
        '-loglevel',
        'error',
        '-f',
        'image2pipe',
        '-framerate',
        String(FPS),
        '-c:v',
        'mjpeg',
        '-i',
        'pipe:0',
        // Jedes Bild auf 1920 × 1080: Der Screencast liefert CSS-Pixel, und einzelne Bilder können
        // eine andere Größe haben (z. B. beim Seitenwechsel).
        '-vf',
        `scale=${W}:${H}:force_original_aspect_ratio=decrease:flags=lanczos,pad=${W}:${H}:(ow-iw)/2:(oh-ih)/2:color=0x0b0b16`,
        '-c:v',
        'libvpx-vp9',
        '-b:v',
        '0',
        '-crf',
        '20',
        '-row-mt',
        '1',
        '-deadline',
        'good',
        '-cpu-used',
        '4',
        '-pix_fmt',
        'yuv420p',
        target,
    ],
    { stdio: ['pipe', 'inherit', 'inherit'] },
);
let j = 0;
for (let i = 0; i < total; i++) {
    const t = i / FPS;
    while (j + 1 < frames.length && frames[j + 1].ts <= t) {
        j++;
    }
    if (!enc.stdin.write(readFileSync(frames[j].file))) {
        await new Promise((r) => enc.stdin.once('drain', r));
    }
}
enc.stdin.end();
const code = await new Promise((r) => enc.on('close', r));
if (code !== 0) {
    throw new Error(`ffmpeg beendet mit ${code}`);
}

// Vorschaubild (Abspann ohne Animation)
const poster = frames.findLast((f) => f.ts < duration - 1) ?? frames.at(-1);
writeFileSync(join(OUT, `${name}-poster.jpg`), readFileSync(poster.file));
rmSync(framesDir, { recursive: true, force: true });
console.log(`fertig: ${target}`);
