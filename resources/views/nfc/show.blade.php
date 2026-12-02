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
    <style>
        :root { --ink: #111; --orange: #FF4500; --bg: #f4f4f4; --muted: #555; }
        * { box-sizing: border-box; }
        html, body { margin: 0; background: var(--bg); color: var(--ink); }
        body {
            font-family: "Helvetica Neue", Helvetica, Arial, sans-serif;
            min-height: 100vh; min-height: 100dvh;
            display: flex; align-items: center; justify-content: center;
            padding: 24px 16px calc(24px + env(safe-area-inset-bottom));
        }
        .wrap { width: 100%; max-width: 420px; }
        .brand { font-weight: 900; text-transform: uppercase; letter-spacing: .08em; font-size: 13px; margin-bottom: 18px; }
        .brand b { color: var(--orange); }
        .card { background: #fff; border: 3px solid var(--ink); box-shadow: 6px 6px 0 var(--ink); padding: 22px 18px; }
        h1 { font-size: 30px; line-height: 1.05; margin: 0 0 10px; font-weight: 900; text-transform: uppercase; letter-spacing: -.01em; }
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
        .hint a { color: var(--ink); font-weight: 700; }
        .apps { display: flex; gap: 8px; margin-top: 8px; }
        .apps a { flex: 1; text-align: center; border: 2px solid var(--ink); padding: 10px 6px; font-weight: 700; font-size: 14px; color: var(--ink); text-decoration: none; background: #fff; }
        .foot { margin-top: 18px; font-size: 13px; color: var(--muted); text-align: center; }
        .foot a { color: var(--ink); font-weight: 700; }

        /* лоадер */
        .loader { text-align: center; padding: 18px 0 6px; }
        .bars { display: flex; justify-content: center; gap: 8px; height: 56px; align-items: flex-end; margin-bottom: 22px; }
        .bars span { width: 14px; background: var(--ink); animation: bar 0.9s ease-in-out infinite; }
        .bars span:nth-child(2) { animation-delay: .12s; background: var(--orange); }
        .bars span:nth-child(3) { animation-delay: .24s; }
        .bars span:nth-child(4) { animation-delay: .36s; background: var(--orange); }
        @keyframes bar { 0%, 100% { height: 14px; } 50% { height: 56px; } }
        .loader p { margin: 0; font-weight: 900; text-transform: uppercase; letter-spacing: .04em; }
        .loader small { display: block; margin-top: 8px; color: var(--muted); font-size: 13px; }
        [hidden] { display: none !important; }
        @media (prefers-reduced-motion: reduce) { .bars span { animation: none; height: 36px; } }
    </style>
</head>
<body>
<main class="wrap">
    <div class="brand">Надежда <b>VPN</b></div>

    <section class="card" id="st-loading" @if (! $card->is_active) hidden @endif>
        <div class="loader">
            <div class="bars" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
            <p id="loading-text">Создаём ваш доступ…</p>
            <small>Пара секунд</small>
        </div>
    </section>

    <section class="card" id="st-done" hidden>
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

    <section class="card" id="st-error" hidden>
        <h1>Не получилось</h1>
        <p class="lead">Связь прервалась. Попробуйте ещё раз — или приложите карту снова.</p>
        <button type="button" class="btn btn--main" id="e-retry">Попробовать снова</button>
    </section>

    <section class="card" id="st-off" @if ($card->is_active) hidden @endif>
        <h1>Карта не активна</h1>
        <p class="lead">Эта карта сейчас не выдаёт доступ. Попробовать VPN можно на сайте.</p>
        <a class="btn btn--main" href="{{ url('/') }}">На сайт</a>
    </section>
</main>

<script>
(function () {
    var active = @json((bool) $card->is_active);
    if (!active) return;
    var url = @json(route('nfc.claim', ['token' => $card->token]));
    var csrf = document.querySelector('meta[name="csrf-token"]').content;
    var $ = function (id) { return document.getElementById(id); };
    var show = function (id) {
        ['st-loading', 'st-done', 'st-error', 'st-off'].forEach(function (s) { $(s).hidden = s !== id; });
    };
    var plural = function (n, one, few, many) {
        var m10 = n % 10, m100 = n % 100;
        if (m10 === 1 && m100 !== 11) return one;
        if (m10 >= 2 && m10 <= 4 && (m100 < 12 || m100 > 14)) return few;
        return many;
    };

    // обновление страницы не создаёт второй аккаунт: результат живёт в этой вкладке
    var cacheKey = 'nfc-claim-' + @json($card->token);
    function render(d) {
        $('d-days').textContent = d.days + ' ' + plural(d.days, 'день', 'дня', 'дней');
        $('d-devices').textContent = d.devices + ' ' + plural(d.devices, 'устройство', 'устройства', 'устройств');
        $('d-happ').href = d.happ_url;
        $('d-link').value = d.subscription_url;
        $('d-cabinet').href = d.cabinet_url;
        $('d-until').textContent = d.expires_at_ms
            ? 'до ' + new Date(d.expires_at_ms).toLocaleString('ru-RU', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' })
            : d.days + ' ' + plural(d.days, 'день', 'дня', 'дней');
        show('st-done');
    }

    function run() {
        try {
            var cached = JSON.parse(sessionStorage.getItem(cacheKey) || 'null');
            if (cached && cached.ok) { render(cached); return; }
        } catch (e) {}
        show('st-loading');
        var started = Date.now();
        fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        }).then(function (r) {
            return r.json().then(function (j) { return { status: r.status, j: j }; });
        }).then(function (res) {
            // лоадер держим хотя бы 1,5 с — чтобы не мигал
            var wait = Math.max(0, 1500 - (Date.now() - started));
            setTimeout(function () {
                if (res.status === 410) { show('st-off'); return; }
                if (!res.j || !res.j.ok) { show('st-error'); return; }
                try { sessionStorage.setItem(cacheKey, JSON.stringify(res.j)); } catch (e) {}
                render(res.j);
            }, wait);
        }).catch(function () { show('st-error'); });
    }

    $('d-copy').addEventListener('click', function () {
        var text = $('d-link').value, btn = this;
        var done = function () {
            btn.classList.add('is-copied'); btn.textContent = 'Скопировано ✓';
            setTimeout(function () { btn.classList.remove('is-copied'); btn.textContent = 'Скопировать ссылку'; }, 2500);
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done, function () { fallback(); });
        } else { fallback(); }
        function fallback() {
            var t = $('d-link'); t.focus(); t.select(); t.setSelectionRange(0, 99999);
            try { document.execCommand('copy'); done(); } catch (e) {}
        }
    });
    $('e-retry').addEventListener('click', run);
    run();
})();
</script>
</body>
</html>
