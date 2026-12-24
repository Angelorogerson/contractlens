/*
 * ContractLens – Gestaltungsebene für das Demo-Video (nur zur Aufnahme, wird von video/record.mjs
 * per addInitScript in jede Seite geladen; der Produktivcode der App bleibt unverändert).
 *
 * window.film.caption({ step, title, text }) – Untertitel-Leiste unten (null blendet aus)
 * window.film.card(html)                      – Vollbild-Karte (null blendet aus)
 * window.film.spot(selector | null, pad)      – Hervorhebung eines Elements, Rest abgedunkelt
 * Cursor und Klick-Ring folgen den echten Mausereignissen.
 */
(() => {
    if (window.film) {
        return;
    }

    const css = `
#film-root { position: fixed; inset: 0; z-index: 2147483646; pointer-events: none;
  font-family: 'Segoe UI', system-ui, -apple-system, Roboto, sans-serif; -webkit-font-smoothing: antialiased; }
#film-root * { box-sizing: border-box; }
#film-cursor { position: fixed; left: 0; top: 0; width: 30px; height: 30px; z-index: 2147483647;
  transform: translate(-200px, -200px); will-change: transform; pointer-events: none; }
#film-ring { position: fixed; left: 0; top: 0; width: 56px; height: 56px; margin: -28px 0 0 -28px; border-radius: 50%;
  border: 3px solid #6366f1; opacity: 0; transform: scale(.3); pointer-events: none; z-index: 2147483646; }
#film-ring.go { animation: film-ring .55s ease-out; }
@keyframes film-ring { 0% { opacity: .95; transform: scale(.3); } 100% { opacity: 0; transform: scale(1.35); } }

#film-spot { position: fixed; border-radius: 14px; opacity: 0;
  box-shadow: 0 0 0 4px rgba(99,102,241,.95), 0 0 34px 6px rgba(99,102,241,.45), 0 0 0 200vmax rgba(9,9,20,.58);
  transition: left .55s cubic-bezier(.2,.8,.2,1), top .55s cubic-bezier(.2,.8,.2,1), width .55s cubic-bezier(.2,.8,.2,1),
    height .55s cubic-bezier(.2,.8,.2,1), opacity .45s ease; }
#film-spot.on { opacity: 1; }

#film-caption { position: fixed; left: 50%; bottom: 44px; max-width: 1240px; min-width: 560px;
  transform: translate(-50%, 24px); opacity: 0; transition: opacity .45s ease, transform .55s cubic-bezier(.2,.8,.2,1);
  display: flex; align-items: center; gap: 22px; padding: 20px 30px 20px 22px; border-radius: 20px;
  background: rgba(15,15,30,.92); color: #fff; box-shadow: 0 18px 50px rgba(0,0,0,.35), inset 0 0 0 1px rgba(255,255,255,.08); }
#film-caption.on { opacity: 1; transform: translate(-50%, 0); }
#film-caption.top { bottom: auto; top: 40px; }
#film-caption .step { flex: none; width: 58px; height: 58px; border-radius: 16px; display: grid; place-items: center;
  font-size: 28px; font-weight: 700; background: linear-gradient(135deg, #6366f1, #4f46e5); }
#film-caption .step:empty { display: none; }
#film-caption .t { font-size: 29px; font-weight: 700; line-height: 1.2; letter-spacing: -.01em; }
#film-caption .s { margin-top: 4px; font-size: 21px; line-height: 1.35; color: #c7d2fe; }

#film-card { position: fixed; inset: 0; opacity: 0; transition: opacity .5s ease; display: grid; place-items: center;
  background: radial-gradient(1200px 700px at 30% 20%, #312e81 0%, #1e1b4b 38%, #0b0b16 100%); color: #fff; }
#film-card.on { opacity: 1; }
#film-card .wrap { width: 1500px; max-width: 86vw; }
#film-card .brand { display: flex; align-items: center; gap: 16px; font-size: 30px; font-weight: 700; color: #e0e7ff; }
#film-card .brand svg { width: 52px; height: 52px; padding: 9px; border-radius: 14px; background: #4f46e5; color: #fff; }
#film-card h1 { margin: 34px 0 0; font-size: 84px; line-height: 1.04; letter-spacing: -.03em; font-weight: 800; }
#film-card h2 { margin: 0; font-size: 60px; line-height: 1.08; letter-spacing: -.02em; font-weight: 800; }
#film-card p.lead { margin: 26px 0 0; font-size: 34px; line-height: 1.35; color: #c7d2fe; max-width: 1200px; }
#film-card .kicker { font-size: 22px; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: #a5b4fc; margin-bottom: 18px; }
#film-card .rise { opacity: 0; transform: translateY(18px); animation: film-rise .7s cubic-bezier(.2,.8,.2,1) forwards; }
@keyframes film-rise { to { opacity: 1; transform: none; } }
#film-card .mono { font-family: 'Cascadia Mono', Consolas, ui-monospace, monospace; }
#film-card .diff { margin-top: 40px; display: grid; gap: 10px; }
#film-card .diff div { display: flex; gap: 22px; align-items: center; padding: 13px 20px; border-radius: 12px; font-size: 24px;
  background: rgba(255,255,255,.06); transition: opacity .8s ease, background .8s ease, box-shadow .8s ease; }
#film-card .diff .code { flex: none; width: 70px; color: #a5b4fc; font-weight: 700; }
#film-card .diff .who { margin-left: auto; font-family: 'Segoe UI', system-ui, sans-serif; font-size: 20px; font-weight: 700;
  padding: 5px 14px; border-radius: 999px; opacity: 0; transition: opacity .6s ease; }
#film-card.focus .diff div.dim { opacity: .22; }
#film-card.focus .diff div.hit { background: rgba(239,68,68,.16); box-shadow: inset 0 0 0 2px rgba(248,113,113,.7); }
#film-card.focus .diff div.hit .who { opacity: 1; background: #fecaca; color: #7f1d1d; }
#film-card .chips { display: flex; flex-wrap: wrap; gap: 14px; margin-top: 34px; }
#film-card .chip { padding: 12px 22px; border-radius: 999px; font-size: 27px; font-weight: 600;
  background: rgba(255,255,255,.08); box-shadow: inset 0 0 0 1px rgba(255,255,255,.14); }
#film-card .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-top: 46px; }
#film-card .stat { padding: 26px 28px; border-radius: 20px; background: rgba(255,255,255,.06); box-shadow: inset 0 0 0 1px rgba(255,255,255,.1); }
#film-card .stat b { display: block; font-size: 58px; line-height: 1; font-weight: 800; color: #fff; }
#film-card .stat span { display: block; margin-top: 10px; font-size: 22px; color: #c7d2fe; }
#film-card .cols { display: grid; grid-template-columns: 1fr 1fr; gap: 56px; align-items: center; margin-top: 40px; }
#film-card .panel { border-radius: 20px; background: rgba(0,0,0,.35); box-shadow: inset 0 0 0 1px rgba(255,255,255,.1); padding: 28px 32px; }
#film-card pre { margin: 0; font-size: 23px; line-height: 1.5; color: #e0e7ff; white-space: pre-wrap; }
#film-card pre .k { color: #a5b4fc; } #film-card pre .bad { color: #fca5a5; font-weight: 700; } #film-card pre .ok { color: #86efac; }
#film-card ul.list { margin: 30px 0 0; padding: 0; list-style: none; display: grid; gap: 16px; }
#film-card ul.list li { font-size: 30px; line-height: 1.35; color: #e0e7ff; padding-left: 40px; position: relative; }
#film-card ul.list li::before { content: ''; position: absolute; left: 4px; top: 15px; width: 14px; height: 14px; border-radius: 4px; background: #818cf8; }
#film-card .flow { display: flex; align-items: center; gap: 10px; margin-top: 40px; flex-wrap: nowrap; }
#film-card .flow .box { padding: 16px 18px; border-radius: 16px; background: rgba(255,255,255,.08); box-shadow: inset 0 0 0 1px rgba(255,255,255,.14);
  font-size: 22px; font-weight: 600; white-space: nowrap; }
#film-card .flow .box small { display: block; font-size: 18px; font-weight: 500; color: #a5b4fc; margin-top: 4px; }
#film-card .flow .arrow { font-size: 26px; color: #818cf8; }
#film-card .phone { width: 360px; border-radius: 44px; padding: 14px; background: #0b0b16; box-shadow: 0 0 0 2px rgba(255,255,255,.16), 0 30px 80px rgba(0,0,0,.5); }
#film-card .phone img { display: block; width: 100%; border-radius: 32px; }
#film-card img.shot { display: block; width: 100%; border-radius: 16px; box-shadow: 0 30px 80px rgba(0,0,0,.5); }
#film-card .end { display: flex; flex-direction: column; gap: 14px; margin-top: 46px; font-size: 32px; color: #e0e7ff; }
#film-card .end .mono { font-size: 26px; color: #a5b4fc; }
/* Karten und Untertitel sind für 1920 px gestaltet; die Aufnahme rendert 1440 CSS-Pixel mit Dichte 4/3. */
#film-card, #film-caption { zoom: .75; }
`;

    const logo =
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
        '<circle cx="10" cy="10" r="6.5"/><path d="m15 15 5.5 5.5"/><path d="M6.5 8.5h7"/><path d="M6.5 11.5h2.5M11.5 11.5h2"/></svg>';

    const cursorSvg =
        '<svg viewBox="0 0 24 24" width="30" height="30"><path d="M4 2.5 19.5 13l-7 1.2 4 7.3-3.1 1.6-4-7.4L4 20.5Z" ' +
        'fill="#111" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/></svg>';

    let root;
    let spotTarget = null;
    let spotPad = 10;

    function mount() {
        if (root || !document.body) {
            return;
        }

        const style = document.createElement('style');
        style.textContent = css;
        document.head.appendChild(style);

        root = document.createElement('div');
        root.id = 'film-root';
        root.innerHTML =
            '<div id="film-spot"></div><div id="film-card"></div>' +
            '<div id="film-caption"><div class="step"></div><div><div class="t"></div><div class="s"></div></div></div>' +
            '<div id="film-ring"></div>';
        document.body.appendChild(root);

        const cursor = document.createElement('div');
        cursor.id = 'film-cursor';
        cursor.innerHTML = cursorSvg;
        document.body.appendChild(cursor);

        const saved = sessionStorage.getItem('film-pos');
        if (saved) {
            const [x, y] = JSON.parse(saved);
            cursor.style.transform = `translate(${x - 4}px, ${y - 2}px)`;
        }

        document.addEventListener(
            'mousemove',
            (e) => {
                cursor.style.transform = `translate(${e.clientX - 4}px, ${e.clientY - 2}px)`;
                sessionStorage.setItem(
                    'film-pos',
                    JSON.stringify([e.clientX, e.clientY]),
                );
            },
            true,
        );
        document.addEventListener(
            'mousedown',
            (e) => {
                const ring = document.getElementById('film-ring');
                ring.style.left = `${e.clientX}px`;
                ring.style.top = `${e.clientY}px`;
                ring.classList.remove('go');
                void ring.offsetWidth;
                ring.classList.add('go');
            },
            true,
        );

        const follow = () => {
            if (spotTarget) {
                placeSpot();
            }
            requestAnimationFrame(follow);
        };
        requestAnimationFrame(follow);
    }

    function placeSpot() {
        const el =
            typeof spotTarget === 'string'
                ? document.querySelector(spotTarget)
                : spotTarget;
        const spot = document.getElementById('film-spot');
        if (!el || !spot) {
            return;
        }
        const r = el.getBoundingClientRect();
        spot.style.left = `${r.left - spotPad}px`;
        spot.style.top = `${r.top - spotPad}px`;
        spot.style.width = `${r.width + spotPad * 2}px`;
        spot.style.height = `${r.height + spotPad * 2}px`;
    }

    window.film = {
        logo,
        caption(c) {
            mount();
            const box = document.getElementById('film-caption');
            if (!c) {
                box.classList.remove('on');
                return;
            }
            box.querySelector('.step').textContent = c.step ?? '';
            box.querySelector('.t').textContent = c.title ?? '';
            box.querySelector('.s').textContent = c.text ?? '';
            box.querySelector('.s').style.display = c.text ? '' : 'none';
            box.classList.toggle('top', c.pos === 'top');
            box.classList.add('on');
        },
        card(html, className = '') {
            mount();
            const card = document.getElementById('film-card');
            if (html === null) {
                card.classList.remove('on');
                document.getElementById('film-cursor').style.opacity = '1';
                return;
            }
            card.className = className;
            card.innerHTML = `<div class="wrap">${html}</div>`;
            // Auf Karten gibt es nichts zu klicken: kein Mauszeiger, kein Untertitel
            document.getElementById('film-cursor').style.opacity = '0';
            document.getElementById('film-caption').classList.remove('on');
            void card.offsetWidth;
            card.classList.add('on');
        },
        cardClass(name, on) {
            document.getElementById('film-card').classList.toggle(name, on);
        },
        spot(target, pad = 10) {
            mount();
            const spot = document.getElementById('film-spot');
            spotPad = pad;
            if (!target) {
                spotTarget = null;
                spot.classList.remove('on');
                return;
            }
            spotTarget = target;
            placeSpot();
            spot.classList.add('on');
        },
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mount);
    } else {
        mount();
    }
})();
