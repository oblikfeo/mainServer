<?php

/**
 * Панели 3x-ui: создание клиентов и объединённая подписка для Happ.
 *
 * Заголовок и строка #subscription-userinfo в теле — суммарный трафик по подписке (0/100 в Happ).
 * Вторая строка в Happ: после title в фрагменте через «?» (см. happ.su app-management). Режим задаётся vless_server_description_format.
 * В 3x-ui на каждом inbound свой totalGB = полный лимит подписки в байтах (без деления по связкам).
 */
return [
    /** Токен, с которым серверы подписки присылают счётчики трафика (NodeTrafficController, 04.12.2026). */
    'node_traffic_token' => (string) env('NODE_TRAFFIC_TOKEN', ''),

    /**
     * Глобальные креды 3x-ui — fallback, если для ноды не задан свой пользователь/пароль.
     * Для новых/разнородных панелей ставьте XUI_<KEY>_USER / XUI_<KEY>_PASSWORD.
     */
    'panel_username' => env('XUI_PANEL_USER', ''),
    'panel_password' => env('XUI_PANEL_PASSWORD', ''),

    'bundle_order' => [],

    /**
     * CDN xhttp (158.160.200.205 + cdn.nadezhda.space, egress Hostkey FI 82.40.56.223): общая VLESS.
     * В Happ: 🇫🇮 Обход глушилок LTE — вместо per-client FI на Yandex 158.160.158.78.
     */
    'sub_extra_cdn' => [
        'enabled' => filter_var(env('SUB_CDN_ENABLED', false), FILTER_VALIDATE_BOOL),
        'vless_uri' => trim((string) env('SUB_CDN_VLESS_URI', '')),
        'vless_title' => trim((string) env('SUB_CDN_VLESS_TITLE', '🇫🇮 Обход глушилок LTE')),
        'vless_subtitle' => trim((string) env('SUB_CDN_VLESS_SUBTITLE', '')),
    ],

    /**
     * Digital CDN xhttp (nadezhda.digital → Yandex CDN → Hostkey 82.24.19.230): общая VLESS.
     * В Happ: 🇳🇱 Обход глушилок LTE — последний узел в подписке.
     */
    'sub_extra_digital_cdn' => [
        'enabled' => filter_var(env('SUB_DIGITAL_CDN_ENABLED', false), FILTER_VALIDATE_BOOL),
        'vless_uri' => trim((string) env('SUB_DIGITAL_CDN_VLESS_URI', '')),
        'vless_title' => trim((string) env('SUB_DIGITAL_CDN_VLESS_TITLE', '🇳🇱 Обход глушилок LTE')),
        'vless_subtitle' => trim((string) env('SUB_DIGITAL_CDN_VLESS_SUBTITLE', '')),
    ],

    'sub_extra_nl75' => [
        'enabled' => filter_var(env('SUB_NL75_ENABLED', false), FILTER_VALIDATE_BOOL),
        'vless_uri' => trim((string) env('SUB_NL75_VLESS_URI', '')),
        'vless_title' => trim((string) env('SUB_NL75_VLESS_TITLE', '🇳🇱 Быстрый Wi~Fi')),
        'vless_subtitle' => trim((string) env('SUB_NL75_VLESS_SUBTITLE', '')),
    ],

    /**
     * KZ46 (servers/kz/kz46, 46.8.43.49): общая VLESS Reality, одна ссылка на всех.
     * В Happ: 🇰🇿 Быстрый Wi~Fi — после NL75, перед узлами обхода.
     */
    'sub_extra_kz46' => [
        'enabled' => filter_var(env('SUB_KZ46_ENABLED', false), FILTER_VALIDATE_BOOL),
        'vless_uri' => trim((string) env('SUB_KZ46_VLESS_URI', '')),
        // 31.08.2026: на этом адресе режут TLS, Reality не проходит — узел живёт на Shadowsocks.
        'ss_uri' => trim((string) env('SUB_KZ46_SS_URI', '')),
        'vless_title' => trim((string) env('SUB_KZ46_VLESS_TITLE', '🇰🇿 Быстрый Wi~Fi')),
        'vless_subtitle' => trim((string) env('SUB_KZ46_VLESS_SUBTITLE', '')),
    ],

    /**
     * RUVDS (доступыRUVDS, 195.133.198.100): общая VLESS Reality, одна ссылка на всех.
     * В Happ: 🇭🇰 МегаФон, Теле2, Йота — второй узел после 777.
     */
    'sub_extra_ruvds' => [
        'enabled' => filter_var(env('SUB_RUVDS_ENABLED', false), FILTER_VALIDATE_BOOL),
        'vless_uri' => trim((string) env('SUB_RUVDS_VLESS_URI', '')),
        'vless_title' => trim((string) env('SUB_RUVDS_VLESS_TITLE', '🇭🇰 МегаФон, Теле2, Йота')),
        'vless_subtitle' => trim((string) env('SUB_RUVDS_VLESS_SUBTITLE', '')),
    ],

    /**
     * Milan (servers/hostkey/milan, 151.243.198.125, Hostkey IT): общая VMess + WebSocket.
     * В Happ: 🇮🇹 Быстрый WiFi — САМЫЙ ПЕРВЫЙ узел подписки.
     *
     * Здесь vmess://, а не vless:// — на этом IP Reality из РФ не проходит вообще
     * (перебраны все порты/dest/отпечатки, разбор в servers/hostkey/milan/README.md).
     * VMess шифрует и полезную нагрузку, и адрес назначения, WebSocket с early data
     * убирает лишний round-trip.
     */
    'sub_extra_milan' => [
        'enabled' => filter_var(env('SUB_MILAN_ENABLED', false), FILTER_VALIDATE_BOOL),
        'vless_uri' => trim((string) env('SUB_MILAN_VLESS_URI', '')),
        'vmess_uri' => trim((string) env('SUB_MILAN_VMESS_URI', '')),
        'vless_title' => trim((string) env('SUB_MILAN_VLESS_TITLE', '🇮🇹 Быстрый WiFi')),
        'vless_subtitle' => trim((string) env('SUB_MILAN_VLESS_SUBTITLE', '')),
    ],

    /**
     * WiFi3 (94.156.114.0, Франкфурт, PLAY2GO AS215439): общая VLESS Reality,
     * одна ссылка на всех. Донор github.com, порт 443, без flow.
     * Развёрнут 03.09.2026 взамен 185.223.253.246 (TerraTransit), ушедшего в блок.
     * Папка с доступами: nadezhdaVPN/servers/play2go-de/.
     * В Happ: 🇩🇪 Быстрый Wi-Fi — имя унаследовано от заблокированного
     * Нюрнберга (bg31, 31.22.10.250): у клиентов узел на вид тот же, просто на живом IP.
     * bg31 обязан оставаться выключенным, иначе в подписке будет два одинаковых имени.
     */
    'sub_extra_wifi3' => [
        'enabled' => filter_var(env('SUB_WIFI3_ENABLED', false), FILTER_VALIDATE_BOOL),
        'vless_uri' => trim((string) env('SUB_WIFI3_VLESS_URI', '')),
        'vmess_uri' => trim((string) env('SUB_WIFI3_VMESS_URI', '')),
        'vless_title' => trim((string) env('SUB_WIFI3_VLESS_TITLE', '🇩🇪 Быстрый Wi-Fi')),
        'vless_subtitle' => trim((string) env('SUB_WIFI3_VLESS_SUBTITLE', '')),
    ],

    /**
     * FI (2.26.7.189, PLAY2GO, Хельсинки): общая VLESS Reality, одна ссылка на всех.
     * Конфиг по образцу шведского узла: донор github.com, порт 443, без flow.
     * В Happ: 🇫🇮 Быстрый Wi Fi.
     */
    'sub_extra_fi' => [
        'enabled' => filter_var(env('SUB_FI_ENABLED', false), FILTER_VALIDATE_BOOL),
        'vless_uri' => trim((string) env('SUB_FI_VLESS_URI', '')),
        'vless_title' => trim((string) env('SUB_FI_VLESS_TITLE', '🇫🇮 Быстрый Wi Fi')),
        'vless_subtitle' => trim((string) env('SUB_FI_VLESS_SUBTITLE', '')),
    ],

    /**
     * US194 (доступы194, 194.110.87.115, AlphaVPS Wi-Fi #3): общая VLESS Reality, одна ссылка на всех.
     * В Happ: 🇺🇸 Быстрый Wi Fi — самый первый узел подписки.
     */
    'sub_extra_us194' => [
        'enabled' => filter_var(env('SUB_US194_ENABLED', false), FILTER_VALIDATE_BOOL),
        'vless_uri' => trim((string) env('SUB_US194_VLESS_URI', '')),
        'vless_title' => trim((string) env('SUB_US194_VLESS_TITLE', '🇺🇸 Быстрый Wi Fi')),
        'vless_subtitle' => trim((string) env('SUB_US194_VLESS_SUBTITLE', '')),
    ],

    /**
     * BG31 (2.27.207.63, Берлин, PLAY2GO FZCO AS219337): общая VLESS Reality,
     * одна ссылка на всех. Донор github.com, порт 443, без flow.
     * Развёрнут 04.09.2026 взамен 31.22.10.250 (Нюрнберг), ушедшего в блок.
     * Папка с доступами: nadezhdaVPN/servers/play2go-berlin/.
     * В Happ: 🇫🇮 Быстрый Wi~~Fi (две тильды).
     */
    'sub_extra_bg31' => [
        'enabled' => filter_var(env('SUB_BG31_ENABLED', false), FILTER_VALIDATE_BOOL),
        'vless_uri' => trim((string) env('SUB_BG31_VLESS_URI', '')),
        'vmess_uri' => trim((string) env('SUB_BG31_VMESS_URI', '')),
        'vless_title' => trim((string) env('SUB_BG31_VLESS_TITLE', '🇫🇮 Быстрый Wi~~Fi')),
        'vless_subtitle' => trim((string) env('SUB_BG31_VLESS_SUBTITLE', '')),
    ],

    /**
     * 777 (доступы777, 169.40.15.141): общая VLESS Reality, одна ссылка на всех.
     * В Happ: 🇧🇬 Быстрый Wi--Fi — второй узел.
     */
    'sub_extra_777' => [
        'enabled' => filter_var(env('SUB_777_ENABLED', false), FILTER_VALIDATE_BOOL),
        'vless_uri' => trim((string) env('SUB_777_VLESS_URI', '')),
        'vmess_uri' => trim((string) env('SUB_777_VMESS_URI', '')),
        'vless_title' => trim((string) env('SUB_777_VLESS_TITLE', '🇧🇬 Быстрый Wi--Fi')),
        'vless_subtitle' => trim((string) env('SUB_777_VLESS_SUBTITLE', '')),
    ],

    /**
     * NL (доступы11, 158.160.136.187): общая VLESS Reality, одна ссылка на всех.
     * В Happ: 🇷🇺 Тестирование — shared VLESS на 158.160.136.187 (доступы11).
     */
    'sub_extra_nl' => [
        'enabled' => filter_var(env('SUB_NL_SHARED_ENABLED', false), FILTER_VALIDATE_BOOL),
        'vless_uri' => trim((string) env('SUB_NL_SHARED_VLESS_URI', '')),
        'vless_title' => trim((string) env('SUB_NL_SHARED_VLESS_TITLE', '🇷🇺 Тестирование')),
        'vless_subtitle' => trim((string) env('SUB_NL_SHARED_VLESS_SUBTITLE', env('XUI_NL_SERVER_DESC', 'LTE — стабильное соединение'))),
    ],

    'nodes' => [
        'fi' => [
            'panel_base' => rtrim((string) env('XUI_FI_BASE', ''), '/'),
            'panel_username' => env('XUI_FI_USER') ?: env('XUI_PANEL_USER', ''),
            'panel_password' => env('XUI_FI_PASSWORD') ?: env('XUI_PANEL_PASSWORD', ''),
            'sub_origin' => rtrim((string) env('XUI_FI_SUB_ORIGIN', ''), '/'),
            'pub_host' => env('XUI_FI_PUB_HOST', ''),
            'inbound_id' => (int) env('XUI_FI_INBOUND_ID', 1),
            'client_email_prefix' => env('XUI_FI_EMAIL_PREFIX', 'fi'),
            'client_flow' => env('XUI_FI_FLOW', 'xtls-rprx-vision'),
            'vless_display_name' => env('XUI_FI_VLESS_NAME') ?: '🇫🇮 Билайн, МТС',
            'vless_server_description' => env('XUI_FI_SERVER_DESC', 'LTE — стабильное соединение'),

            'reality_sid' => env('XUI_FI_REALITY_SID', ''),
        ],
        'nl' => [
            'panel_base' => rtrim((string) env('XUI_NL_BASE', ''), '/'),
            'panel_username' => env('XUI_NL_USER') ?: env('XUI_PANEL_USER', ''),
            'panel_password' => env('XUI_NL_PASSWORD') ?: env('XUI_PANEL_PASSWORD', ''),
            'sub_origin' => rtrim((string) env('XUI_NL_SUB_ORIGIN', ''), '/'),
            'pub_host' => env('XUI_NL_PUB_HOST', ''),
            'inbound_id' => (int) env('XUI_NL_INBOUND_ID', 2),
            'client_email_prefix' => env('XUI_NL_EMAIL_PREFIX', 'nl'),
            'client_flow' => env('XUI_NL_FLOW', 'xtls-rprx-vision'),
            'vless_display_name' => env('XUI_NL_VLESS_NAME') ?: '🇳🇱 Мобильная сеть [3]',
            'vless_server_description' => env('XUI_NL_SERVER_DESC', 'LTE — стабильное соединение'),

            'reality_sid' => env('XUI_NL_REALITY_SID', ''),
        ],
    ],

    /**
     * Подпись под заголовком узла в Happ (вместо «VLESS»). Пусто — не добавлять вторую часть.
     * @see https://www.happ.su/main/dev-docs/app-management
     */
    'vless_server_description' => trim((string) env('XUI_VLESS_SERVER_DESCRIPTION', 'LTE · стабильное соединение')),


    /** b64 = #Title?serverDescription=<base64>; dual = #Title?подпись. @see happ.su app-management */
    /** dual ломает парсинг vless на iOS Happ (фрагмент #title?подпись); для продакшена — b64. */
    'vless_server_description_format' => strtolower(trim((string) env('XUI_VLESS_SD_FORMAT', 'b64'))),

    /**
     * Happ Provider ID: заголовок providerid и строка #providerid в теле /sub/{token}.
     * HAPP_PROVIDER_ID — для всех подписок; HAPP_PROVIDER_ID_BY_TOKEN — JSON {"token":"id"} перекрывает для указанных токенов.
     *
     * @see https://www.happ.su/main/ru/dev-docs/provider-id
     */
    'happ_provider_id' => trim((string) env('HAPP_PROVIDER_ID', '')),

    /** @var array<string, string> */
    'happ_provider_id_by_token' => (static function (): array {
        $raw = trim((string) env('HAPP_PROVIDER_ID_BY_TOKEN', ''));
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return [];
        }
        $out = [];
        foreach ($decoded as $k => $v) {
            $out[(string) $k] = (string) $v;
        }

        return $out;
    })(),

    /**
     * Истёкшая по дате подписка: вместо узлов с панелей — только две простые VLESS-заглушки (127.0.0.1:1).
     * Happ обновит список при следующем автообновлении подписки.
     *
     * @var array{
     *   enabled: bool,
     *   line1_title: string,
     *   line1_subtitle: string,
     *   line2_title: string,
     *   line2_subtitle: string
     * }
     */
    'sub_expired_stub' => [
        'enabled' => filter_var(env('SUB_EXPIRED_STUB_ENABLED', true), FILTER_VALIDATE_BOOL),
        'line1_title' => trim((string) env('SUB_EXPIRED_STUB_LINE1_TITLE', 'Подписка окончена')),
        'line1_subtitle' => trim((string) env(
            'SUB_EXPIRED_STUB_LINE1_SUBTITLE',
            'Действие вашей подписки окончено'
        )),
        'line2_title' => trim((string) env('SUB_EXPIRED_STUB_LINE2_TITLE', 'Для продления нажмите на ⓘ')),
        'line2_subtitle' => trim((string) env('SUB_EXPIRED_STUB_LINE2_SUBTITLE', '')),
    ],

    /**
     * Лимит устройств Happ исчерпан: HTTP 200 + заглушки (iOS на 403 показывает «ошибку сервера»).
     *
     * @var array{line1_title: string, line1_subtitle: string, line2_title: string, line2_subtitle: string}
     */
    'sub_device_limit_stub' => [
        'line1_title' => trim((string) env('SUB_DEVICE_LIMIT_STUB_LINE1_TITLE', 'Слишком много устройств')),
        'line1_subtitle' => trim((string) env(
            'SUB_DEVICE_LIMIT_STUB_LINE1_SUBTITLE',
            'Лимит привязок исчерпан'
        )),
        'line2_title' => trim((string) env('SUB_DEVICE_LIMIT_STUB_LINE2_TITLE', 'Сброс в личном кабинете')),
        'line2_subtitle' => trim((string) env(
            'SUB_DEVICE_LIMIT_STUB_LINE2_SUBTITLE',
            'Настройки → устройства → отвязать'
        )),
    ],

    /** Публичная ссылка подписки: {app_url}/sub/{token} */
    /** Имя профиля в Happ (до 25 символов): заголовок и #profile-title в теле */
    'sub_profile_title' => env('SUB_PROFILE_TITLE', 'Nadezhda 🧭 VPN'),
    'sub_profile_update_hours' => env('SUB_PROFILE_UPDATE_HOURS', '1'),
    'sub_output_b64' => env('SUB_OUTPUT_B64', '0') === '1',

    /**
     * Формат GET /sub/{token}: uri — vless строки (боевой). xray_json — тело с Xray JSON (см. SUB_JSON_* в .env).
     * По умолчанию в config: uri, если переменную не задали.
     */
    'sub_feed_format' => strtolower(trim((string) env('SUB_FEED_FORMAT', 'uri'))),

    /**
     * SUB_FEED_FORMAT=auto: одна кнопка «Авто» (JSON Xray). Пул Wi-Fi — поровну по живым узлам;
     * если мёртв весь пул — трафик уходит в пул LTE (анти-глушилки). Узлы — готовые share-ссылки.
     */
    'sub_auto' => [
        'remarks' => trim((string) env('SUB_AUTO_REMARKS', '🚀 Авто')),
        'probe_interval' => trim((string) env('SUB_AUTO_PROBE_INTERVAL', '20s')),
        /** roundRobin — поровну по живым узлам; leastPing — все на самый быстрый. */
        'wifi_strategy' => trim((string) env('SUB_AUTO_WIFI_STRATEGY', 'roundRobin')),
        /** Почты клиентов (через запятую), которым вместо «Авто» отдаются отдельные кнопки на каждый узел. */
        'separate_emails' => array_values(array_filter(array_map(
            static fn (string $e): string => strtolower(trim($e)),
            explode(',', (string) env('SUB_AUTO_SEPARATE_EMAILS', '')),
        ))),
        'log_level' => trim((string) env('SUB_AUTO_LOG_LEVEL', 'warning')),
        'wifi' => array_values(array_filter(array_map(
            static fn (int $i): string => trim((string) env('SUB_AUTO_WIFI_'.$i, '')),
            range(1, 12),
        ))),
        'lte' => array_values(array_filter(array_map(
            static fn (int $i): string => trim((string) env('SUB_AUTO_LTE_'.$i, '')),
            range(1, 12),
        ))),
        /** Отдельные кнопки после «Авто» (например, узел только для нейросетей); имя — из #фрагмента ссылки. */
        'extra' => array_values(array_filter(array_map(
            static fn (int $i): string => trim((string) env('SUB_AUTO_EXTRA_'.$i, '')),
            range(1, 4),
        ))),
        /**
         * Адреса узлов из extra (через запятую), где ВЕСЬ трафик идёт в узел, без списка «напрямую»:
         * «🇷🇺 Интернет РФ» (с 03.12.2026) — человеку за границей российские сайты нужны именно с российского IP.
         */
        'full_tunnel_hosts' => array_values(array_filter(array_map(
            static fn (string $h): string => strtolower(trim($h)),
            explode(',', (string) env('SUB_AUTO_FULL_TUNNEL_HOSTS', '')),
        ))),
    ],

    /** Непустое значение фиксирует meta.serverDescription в JSON-подписке (перекрывает авто-сборку по узлам). */
    'sub_json_meta_server_description' => trim((string) env('SUB_JSON_META_SERVER_DESCRIPTION', '')),

    /**
     * Переопределение пресета routing.rules до основного outbound. null — список «русские сервисы direct» как в образце конкурентов.
     *
     * @var null|list<array<string, mixed>>
     */
    'sub_json_direct_domains' => null,

    /**
     * Как упаковать несколько узлов FI/NL в JSON-подписку:
     * per_node — отдельный JSON на каждый VLESS (как несколько конфигов; свои remarks + meta.serverDescription на узел — ближе к URI-подписке).
     * merged — один профиль и balancer между узлами (в Happ часто выглядит как один туннель / нестабильно).
     */
    'sub_json_bundle_mode' => strtolower(trim((string) env('SUB_JSON_BUNDLE_MODE', 'per_node'))),

    /** true — человекочитаемый JSON (merged); для per_node игнорируется (одна строка на профиль). */
    'sub_json_pretty_print' => filter_var(env('SUB_JSON_PRETTY_PRINT', false), FILTER_VALIDATE_BOOL),

    'sub_gray_subtitles' => [
        'fi' => trim((string) env('SUB_GRAY_FI', '')),
        'nl' => trim((string) env('SUB_GRAY_NL', '')),
        'trial' => trim((string) env('SUB_GRAY_TRIAL', '')),
        'home' => trim((string) env('SUB_GRAY_HOME', '')),
    ],

    /**
     * Happ serverDescription / meta.serverDescription: лимит символов (по доке премиума — 30).
     * HAPP_FRAGMENT_SUBTITLE_MAX_CHARS оставлен как запасной синоним для старых .env.
     */
    'happ_server_description_max_chars' => (static function (): int {
        $primary = env('HAPP_SERVER_DESCRIPTION_MAX_CHARS');
        if ($primary !== null && $primary !== '') {
            return max(1, min(160, (int) $primary));
        }
        $legacy = env('HAPP_FRAGMENT_SUBTITLE_MAX_CHARS');
        if ($legacy !== null && $legacy !== '') {
            return max(1, min(160, (int) $legacy));
        }

        return 30;
    })(),

    /** По умолчанию true: перед JSON добавить vless строки как в URI-режиме (мобильный Happ часто не парсит JSON из тела URL-подписки). */
    'sub_json_prepend_share_lines' => filter_var(env('SUB_JSON_PREPEND_SHARE_LINES', true), FILTER_VALIDATE_BOOL),

    /**
     * Добавлять в префикс строки vless:// (по умолчанию да). Если false — только JSON-профили.
     */
    'sub_json_prepend_vless_uris' => filter_var(env('SUB_JSON_PREPEND_VLESS', true), FILTER_VALIDATE_BOOL),

    /**
     * Вкладывать Xray JSON после share-линий. Пустое значение env = auto.
     * Auto: не вкладывать только если prepend содержит vless:// (совпадение с JSON на десктопе Happ).
     * SUB_JSON_EMBED_PROFILES=1|0|true|false|always|never
     */
    'sub_json_embed_profiles_env' => strtolower(trim((string) env('SUB_JSON_EMBED_PROFILES', ''))),

    /** Кэш запросов к панелям на странице «Отчёт» (секунды). */
    'report_traffic_cache_ttl' => (int) env('XUI_REPORT_TRAFFIC_CACHE_TTL', 60),

    /** Кэш блока «уникальные IP по подписке» на отчёте (секунды). */
    'report_connection_cache_ttl' => (int) env('XUI_REPORT_CONNECTION_CACHE_TTL', 60),

    /** Без SSH-inspect IP на /admin/report (если панели недоступны с хоста hub). */
    'report_light' => filter_var(env('XUI_REPORT_LIGHT', false), FILTER_VALIDATE_BOOL),

    /**
     * GET /sub/{token}: требовать заголовок HWID от Happ и хранить до devices уникальных отпечатков.
     * Отключите (false), если тестируете curl без X-Hwid.
     */
    'feed_require_hwid' => filter_var(env('SUBSCRIPTION_FEED_REQUIRE_HWID', true), FILTER_VALIDATE_BOOL),

    /**
     * IP, с которых не сохранять привязку HWID (hub, панели, curl с сервера).
     * Дополнительно подтягиваются pub_host из xui.nodes. CSV в SUB_FEED_HWID_IGNORE_IPS.
     */
    'feed_hwid_ignore_ips' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env(
            'SUB_FEED_HWID_IGNORE_IPS',
            '127.0.0.1,::1,158.160.200.205,82.24.19.230,195.133.198.100,169.40.15.141'
        ))
    ))),

    /**
     * Happ: правила обхода прокси (Direct) через профиль routing в подписке.
     *
     * Geo URL пустые — без .dat (Loyalsoldier > ~50 МБ RAM в Happ).
     * DirectSites: domain:-список RU-сервисов, банков и Госуслуг — напрямую; без geosite:category-ru и geoip:ru (.dat → RAM в Happ).
     *
     * @see https://www.happ.su/main/dev-docs/routing
     */
    'happ_routing' => [
        'enabled' => filter_var(env('HAPP_ROUTING_ENABLED', true), FILTER_VALIDATE_BOOL),
        /** true + SUB_RUVDS_* → happ://routing/off (аварийный обход; по умолчанию false). */
        'routing_off_when_ruvds' => filter_var(env('HAPP_ROUTING_OFF_WHEN_RUVDS', false), FILTER_VALIDATE_BOOL),
        /** При enabled=false — первая строка подписки и заголовок routing: happ://routing/off (отключить маршрутизацию в Happ). */
        'send_off_when_disabled' => filter_var(env('HAPP_ROUTING_SEND_OFF_WHEN_DISABLED', true), FILTER_VALIDATE_BOOL),
        /** true = happ://routing/onadd/... (активировать при получении) */
        'onadd' => filter_var(env('HAPP_ROUTING_ONADD', true), FILTER_VALIDATE_BOOL),
        /** Имя профиля в Happ */
        'profile_name' => env('HAPP_ROUTING_PROFILE_NAME', 'direct'),

        /** geoip.dat — пусто по умолчанию (без .dat в профиле, иначе перевес RAM в Happ). */
        'geoip_url' => trim((string) env('HAPP_GEOIP_URL', '')),
        /** geosite.dat — пусто по умолчанию. */
        'geosite_url' => trim((string) env('HAPP_GEOSITE_URL', '')),

        /**
         * DirectSites: push, маркетплейсы, банки, Госуслуги — напрямую. Список по умолчанию: config/happ_direct_sites.php
         */
        'direct_sites' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'HAPP_DIRECT_SITES',
            implode(',', include __DIR__.'/happ_direct_sites.php')
        ))))),

        /** DirectIp: без geoip:ru (приватные сети + DoH bootstrap добавляет HappRoutingSubscriptionLine). */
        'direct_ip' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'HAPP_DIRECT_IP',
            ''
        ))))),

        /** BlockSites: пусто (geosite: требует .dat → перевес в Happ). */
        'block_sites' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'HAPP_BLOCK_SITES',
            ''
        ))))),

        'block_ip' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'HAPP_BLOCK_IP',
            ''
        ))))),

        /** ProxySites: через VPN (runetfreedom geosite-ru-only: ru-blocked). */
        'proxy_sites' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'HAPP_PROXY_SITES',
            ''
        ))))),

        'proxy_ip' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'HAPP_PROXY_IP',
            ''
        ))))),
    ],
];
