<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#f4f4f4">
    <title>Надежда VPN — доступ</title>
    @include('partials.favicon')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&display=swap" rel="stylesheet">
    <style>
        :root { --ink: #111; --orange: #FF4500; --amber: #FF8A00; --bg: #f4f4f4; --muted: #555; }
        * { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; background: var(--bg); color: var(--ink); }
        body { font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; -webkit-tap-highlight-color: transparent; }
        [hidden] { display: none !important; }

        /* ---------- лоадер: дышащий шар + печатная машинка, крутится до нажатия ---------- */
        .loader {
            position: fixed; inset: 0; z-index: 2; cursor: pointer; background: var(--bg);
            display: flex; flex-direction: column; align-items: center;
            padding: max(24px, env(safe-area-inset-top)) 16px max(24px, env(safe-area-inset-bottom));
            user-select: none; -webkit-user-select: none;
            transition: opacity .9s ease, filter .9s ease, transform .9s ease;
        }
        .loader.is-gone { opacity: 0; filter: blur(18px); transform: scale(1.08); pointer-events: none; }
        .stage { position: relative; width: min(100%, 62dvh, 520px); aspect-ratio: 1 / 1; margin-top: 4dvh; }
        .stage canvas { position: absolute; inset: 0; width: 100%; height: 100%; display: block; }
        .writer {
            font-family: "Syne", ui-sans-serif, system-ui, sans-serif; font-weight: 800;
            font-size: clamp(22px, 6.4vw, 34px); line-height: 1.15; letter-spacing: -0.02em;
            text-align: center; max-width: 440px; margin-top: 3dvh; min-height: 2.4em;
        }
        .writer .txt {
            background: linear-gradient(100deg, var(--ink) 0%, var(--ink) 30%, var(--orange) 45%, var(--amber) 55%, var(--ink) 70%, var(--ink) 100%);
            background-size: 250% 100%;
            -webkit-background-clip: text; background-clip: text; color: transparent;
            animation: shine 3.2s linear infinite;
        }
        .writer.is-done .txt {
            background: linear-gradient(100deg, var(--orange), var(--amber), var(--orange));
            background-size: 200% 100%; -webkit-background-clip: text; background-clip: text;
            animation: shine 1.4s linear infinite;
        }
        @keyframes shine { from { background-position: 100% 0; } to { background-position: -150% 0; } }
        .caret {
            display: inline-block; width: 0.5em; height: 0.95em; margin-left: 4px; vertical-align: -0.1em;
            background: var(--orange); animation: blink 0.9s steps(1) infinite;
        }
        .writer.is-done .caret { display: none; }
        @keyframes blink { 50% { opacity: 0; } }

        /* ---------- финальные экраны ---------- */
        .final {
            min-height: 100vh; min-height: 100dvh; display: flex; align-items: center; justify-content: center;
            padding: 24px 16px calc(24px + env(safe-area-inset-bottom));
            opacity: 0; filter: blur(12px); transform: translateY(14px);
            transition: opacity .8s ease .25s, filter .8s ease .25s, transform .8s ease .25s;
        }
        .final.is-shown { opacity: 1; filter: none; transform: none; }
        .wrap { width: 100%; max-width: 420px; }
        .brand { font-family: "Syne", sans-serif; font-weight: 800; text-transform: uppercase; letter-spacing: -0.5px; font-size: 18px; margin-bottom: 18px; }
        .brand b { color: var(--orange); }
        .card { background: #fff; border: 3px solid var(--ink); box-shadow: 6px 6px 0 var(--ink); padding: 22px 18px; }
        h1 { font-family: "Syne", sans-serif; font-size: 32px; line-height: 1.05; margin: 0 0 10px; font-weight: 800; text-transform: uppercase; letter-spacing: -0.02em; }
        .lead { font-size: 16px; line-height: 1.4; margin: 0 0 18px; }
        .chips { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 18px; }
        .chip { border: 3px solid var(--ink); padding: 6px 10px; font-weight: 900; font-size: 14px; text-transform: uppercase; }
        .chip--hot { background: var(--orange); color: #fff; border-color: var(--orange); }
        .btn {
            display: flex; align-items: center; justify-content: center; width: 100%;
            min-height: 56px; padding: 14px 16px; border: 3px solid var(--ink);
            font: inherit; font-weight: 900; font-size: 16px; text-transform: uppercase; letter-spacing: .04em;
            text-decoration: none; cursor: pointer; transition: transform .08s, box-shadow .08s, background .2s;
        }
        .btn--main { background: var(--ink); color: #fff; box-shadow: 5px 5px 0 var(--orange); }
        .btn--main:active { transform: translate(3px, 3px); box-shadow: 2px 2px 0 var(--orange); }
        .btn--copy { background: #fff; color: var(--ink); margin-top: 10px; }
        .btn--copy.is-copied { background: var(--orange); border-color: var(--orange); color: #fff; }
        .label { font-size: 12px; font-weight: 900; text-transform: uppercase; letter-spacing: .06em; margin: 22px 0 8px; }
        .link {
            width: 100%; border: 2px dashed var(--ink); background: var(--bg); padding: 12px;
            font: 13px/1.4 ui-monospace, Menlo, Consolas, monospace; color: var(--ink);
            word-break: break-all; user-select: all; -webkit-user-select: all; resize: none;
        }
        .hint { font-size: 13px; color: var(--muted); line-height: 1.45; margin: 10px 0 0; }
        .apps { display: flex; gap: 8px; }
        .apps a { flex: 1; text-align: center; border: 2px solid var(--ink); padding: 10px 6px; font-weight: 700; font-size: 14px; color: var(--ink); text-decoration: none; background: #fff; }
        .foot { margin-top: 18px; font-size: 13px; color: var(--muted); text-align: center; }
        .foot a { color: var(--ink); font-weight: 700; }
        @media (prefers-reduced-motion: reduce) { .loader, .final { transition: none; } }
    </style>
</head>
<body>
    <div class="loader" id="loader" @if (! $card->is_active) hidden @endif>
        <div class="stage"><canvas id="c"></canvas></div>
        <div class="writer" id="writer"><span class="txt" id="w">Магия вершится...</span><span class="caret"></span></div>
    </div>

    <main class="final" id="st-done" hidden>
        <div class="wrap">
            <div class="brand">Надежда <b>VPN</b></div>
            <section class="card">
                <h1>Доступ открыт</h1>
                <p class="lead">Бесплатный VPN — уже ваш. Добавьте его в приложение Happ одним нажатием.</p>
                <div class="chips">
                    <span class="chip chip--hot" id="d-days"></span>
                    <span class="chip" id="d-devices"></span>
                </div>

                <a class="btn btn--main" id="d-happ" href="#">Добавить в Happ</a>

                <div class="label">Нет Happ? Сначала установите</div>
                <div class="apps">
                    <a href="{{ route('applestore') }}" target="_blank" rel="noopener">iPhone</a>
                    <a href="{{ config('marketing.apps.android_url', 'https://www.happ.su/main/ru') }}" target="_blank" rel="noopener">Android</a>
                    <a href="{{ config('marketing.apps.desktop_url', 'https://www.happ.su/main/ru') }}" target="_blank" rel="noopener">Компьютер</a>
                </div>

                <div class="label">Ваша ссылка</div>
                <textarea class="link" id="d-link" rows="3" readonly></textarea>
                <button type="button" class="btn btn--copy" id="d-copy">Скопировать ссылку</button>
                <p class="hint">Если кнопка не сработала — скопируйте ссылку, откройте Happ и нажмите «+» → «Вставить из буфера». Сохраните ссылку: доступ действует <b id="d-until"></b>.</p>

                <p class="foot"><a id="d-cabinet" href="#">Личный кабинет</a> — продлить доступ и привязать Telegram</p>
            </section>
        </div>
    </main>

    <main class="final" id="st-error" hidden>
        <div class="wrap">
            <div class="brand">Надежда <b>VPN</b></div>
            <section class="card">
                <h1>Не получилось</h1>
                <p class="lead">Связь прервалась. Попробуйте ещё раз — или приложите карту снова.</p>
                <button type="button" class="btn btn--main" id="e-retry">Попробовать снова</button>
            </section>
        </div>
    </main>

    <main class="final @if (! $card->is_active) is-shown @endif" id="st-off" @if ($card->is_active) hidden @endif>
        <div class="wrap">
            <div class="brand">Надежда <b>VPN</b></div>
            <section class="card">
                <h1>Карта не активна</h1>
                <p class="lead">Эта карта сейчас не выдаёт доступ. Попробовать VPN можно на сайте.</p>
                <a class="btn btn--main" href="{{ url('/') }}">На сайт</a>
            </section>
        </div>
    </main>

<script>
(function () {
    if (!@json((bool) $card->is_active)) return;

    var $ = function (id) { return document.getElementById(id); };
    var url = @json(route('nfc.claim', ['token' => $card->token]));
    var csrf = document.querySelector('meta[name="csrf-token"]').content;
    var cacheKey = 'nfc-claim-' + @json($card->token);
    var plural = function (n, one, few, many) {
        var m10 = n % 10, m100 = n % 100;
        if (m10 === 1 && m100 !== 11) return one;
        if (m10 >= 2 && m10 <= 4 && (m100 < 12 || m100 > 14)) return few;
        return many;
    };

    // ---------- финальные экраны ----------
    function fill(d) {
        $('d-days').textContent = d.days + ' ' + plural(d.days, 'день', 'дня', 'дней');
        $('d-devices').textContent = d.devices + ' ' + plural(d.devices, 'устройство', 'устройства', 'устройств');
        $('d-happ').href = d.happ_url;
        $('d-link').value = d.subscription_url;
        $('d-cabinet').href = d.cabinet_url;
        $('d-until').textContent = d.expires_at_ms
            ? 'до ' + new Date(d.expires_at_ms).toLocaleString('ru-RU', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' })
            : d.days + ' ' + plural(d.days, 'день', 'дня', 'дней');
    }
    function reveal(id) {
        ['st-done', 'st-error', 'st-off'].forEach(function (s) { $(s).hidden = s !== id; $(s).classList.remove('is-shown'); });
        void $(id).offsetWidth;                       // чтобы переход из дымки сработал
        $(id).classList.add('is-shown');
    }

    // обновили вкладку после выдачи — сразу финальная страница, второй аккаунт не создаём
    try {
        var cached = JSON.parse(sessionStorage.getItem(cacheKey) || 'null');
        if (cached && cached.ok) { $('loader').hidden = true; fill(cached); reveal('st-done'); return; }
    } catch (e) {}

    // ---------- аккаунт создаём сразу, пока крутится шар ----------
    var result = null, waiters = [];
    function claim() {
        result = null;
        fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        }).then(function (r) {
            return r.json().then(function (j) { return { status: r.status, j: j }; }, function () { return { status: r.status, j: null }; });
        }).then(function (res) {
            result = res;
            if (res.j && res.j.ok) { try { sessionStorage.setItem(cacheKey, JSON.stringify(res.j)); } catch (e) {} }
            waiters.splice(0).forEach(function (f) { f(); });
        }).catch(function () {
            result = { status: 0, j: null };
            waiters.splice(0).forEach(function (f) { f(); });
        });
    }
    function whenReady(f) { if (result) f(); else waiters.push(f); }
    claim();

    // ---------- шар из точек ----------
    var cv = $('c'), ctx = cv.getContext('2d');
    var N = 2600, GOLD = Math.PI * (3 - Math.sqrt(5)), pts = [];
    for (var i = 0; i < N; i++) {
        var y = 1 - (i / (N - 1)) * 2, r = Math.sqrt(1 - y * y), th = GOLD * i;
        pts.push({ x: Math.cos(th) * r, y: y, z: Math.sin(th) * r, hot: Math.random() < 0.06, ph: Math.random() * 6.2832 });
    }
    var W = 0, H = 0;
    function resize() {
        var dpr = Math.min(window.devicePixelRatio || 1, 2), rc = cv.getBoundingClientRect();
        W = rc.width; H = rc.height;
        cv.width = Math.round(W * dpr); cv.height = Math.round(H * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }
    window.addEventListener('resize', resize);
    resize();

    var t0 = performance.now(), doneAt = 0, running = true, proj = new Array(N);
    function frame(now) {
        if (!running) return;
        var t = (now - t0) / 1000;
        var finish = doneAt ? Math.min(1, (now - doneAt) / 700) : 0;
        var burst = doneAt ? Math.sin(Math.min(1, (now - doneAt) / 600) * Math.PI) : 0;
        var breath = 1 + 0.09 * Math.sin(t * (1.6 + finish * 1.2));
        var rotY = t * (0.35 + finish * 0.9), rotX = 0.35 + Math.sin(t * 0.4) * 0.15;
        var cy = Math.cos(rotY), sy = Math.sin(rotY), cx = Math.cos(rotX), sx = Math.sin(rotX);
        var R = Math.min(W, H) * 0.36, ox = W / 2, oy = H / 2, persp = 2.6;

        ctx.clearRect(0, 0, W, H);
        var glow = ctx.createRadialGradient(ox, oy, 0, ox, oy, R * 1.6);
        glow.addColorStop(0, 'rgba(255,69,0,' + (0.10 + 0.06 * Math.sin(t * 1.6) + finish * 0.12 + burst * 0.3) + ')');
        glow.addColorStop(1, 'rgba(255,69,0,0)');
        ctx.fillStyle = glow;
        ctx.fillRect(0, 0, W, H);

        for (var i = 0; i < N; i++) {
            var p = pts[i];
            var wave = 0.06 * Math.sin(p.y * 6 - t * 2.4) + 0.04 * Math.sin((p.x + p.z) * 5 + t * 1.7);
            var k = breath + wave + burst * 0.18;
            var x = p.x * k, y = p.y * k, z = p.z * k;
            var x1 = x * cy - z * sy, z1 = x * sy + z * cy;
            var y1 = y * cx - z1 * sx, z2 = y * sx + z1 * cx;
            var s = persp / (persp - z2);
            proj[i] = { x: ox + x1 * R * s, y: oy + y1 * R * s, z: z2, s: s, hot: p.hot, ph: p.ph };
        }
        proj.sort(function (a, b) { return a.z - b.z; });

        for (var j = 0; j < N; j++) {
            var q = proj[j], depth = (q.z + 1.2) / 2.4;
            var size = (0.55 + depth * 1.55) * q.s, a = 0.12 + depth * 0.88;
            if (q.hot) {
                ctx.fillStyle = 'rgba(255,' + Math.round(69 + finish * 69) + ',0,' + Math.min(1, a * (0.55 + 0.45 * Math.sin(t * 3 + q.ph)) + finish * 0.3) + ')';
                size *= 1.5;
            } else {
                var rr = Math.round(17 + 238 * finish), gg = Math.round(17 + 52 * finish), bb = Math.round(17 * (1 - finish));
                ctx.fillStyle = 'rgba(' + rr + ',' + gg + ',' + bb + ',' + a + ')';
            }
            ctx.beginPath();
            ctx.arc(q.x, q.y, size, 0, 6.2832);
            ctx.fill();
        }
        requestAnimationFrame(frame);
    }
    requestAnimationFrame(frame);

    // ---------- печатная машинка ----------
    var phrases = ['Магия вершится...', 'Открываю доступ в глобальный интернет...', 'Вжух...', 'Почти готово...'];
    var el = $('w'), writer = $('writer'), timer = null, gen = 0;
    el.textContent = '';
    function typeText(text, my, done) {
        var i = 0;
        (function step() {
            if (my !== gen) return;
            el.textContent = text.slice(0, ++i);
            if (i < text.length) timer = setTimeout(step, 45 + Math.random() * 45);
            else if (done) done();
        })();
    }
    function eraseText(my, done) {
        (function step() {
            if (my !== gen) return;
            var s = el.textContent;
            if (!s.length) return done();
            el.textContent = s.slice(0, -1);
            timer = setTimeout(step, 22);
        })();
    }
    function loop(n, my) {
        typeText(phrases[n % phrases.length], my, function () {
            timer = setTimeout(function () {
                eraseText(my, function () { timer = setTimeout(function () { loop(n + 1, my); }, 250); });
            }, 1300);
        });
    }
    loop(0, gen);

    // ---------- нажатие: 2 с оранжевый шар «Доступ открыт!» → дымка → финальная страница ----------
    function dissolveTo(id) {
        $('loader').classList.add('is-gone');
        reveal(id);
        setTimeout(function () { running = false; $('loader').hidden = true; }, 1000);
    }
    var clicked = false;
    $('loader').addEventListener('click', function () {
        if (clicked) return;
        clicked = true;
        whenReady(function () {
            var ok = result.j && result.j.ok;
            if (!ok) { dissolveTo(result.status === 410 ? 'st-off' : 'st-error'); return; }
            fill(result.j);
            clearTimeout(timer);
            var my = ++gen;
            doneAt = performance.now();
            writer.classList.add('is-done');
            el.textContent = '';
            typeText('Доступ открыт!', my);
            setTimeout(function () { dissolveTo('st-done'); }, 2000);
        });
    });

    $('e-retry').addEventListener('click', function () { location.reload(); });
    $('d-copy').addEventListener('click', function () {
        var text = $('d-link').value, btn = this;
        var done = function () {
            btn.classList.add('is-copied'); btn.textContent = 'Скопировано ✓';
            setTimeout(function () { btn.classList.remove('is-copied'); btn.textContent = 'Скопировать ссылку'; }, 2500);
        };
        function fallback() {
            var t = $('d-link'); t.focus(); t.select(); t.setSelectionRange(0, 99999);
            try { document.execCommand('copy'); done(); } catch (e) {}
        }
        if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(text).then(done, fallback);
        else fallback();
    });
})();
</script>
</body>
</html>
