<?php
/**
 * lang-flags.php — drapeau d'une langue sous forme d'image (les drapeaux emoji
 * s'affichent « FR / EN » sous Windows).
 *
 * Ajouter une langue : déposer lang/xx.json + img/flags/xx.svg (ou .png) -> c'est tout.
 * (EN utilise le drapeau gb.svg ; alias ci-dessous.)
 */
function kchess_flag_file(string $code): ?string {
    static $alias = ['en' => 'gb', 'ja' => 'jp', 'zh' => 'cn', 'ko' => 'kr', 'sv' => 'se', 'da' => 'dk',
                     'el' => 'gr', 'cs' => 'cz', 'uk' => 'ua', 'ar' => 'sa', 'he' => 'il', 'hi' => 'in', 'pt' => 'pt'];
    $code = strtolower(preg_replace('/[^a-z0-9_-]/i', '', $code));
    foreach ([$code, $alias[$code] ?? null] as $n) {
        if (!$n) continue;
        foreach (['svg', 'png', 'webp'] as $ext) {
            if (is_file(__DIR__ . "/img/flags/$n.$ext")) return "img/flags/$n.$ext";
        }
    }
    return null;
}

function kchess_flag_html(string $code, array $meta = [], string $cls = 'lang-flag-img'): string {
    $file = kchess_flag_file($code);
    if ($file !== null) {
        $v = function_exists('getVersion') ? '?v=' . rawurlencode((string)getVersion()) : '';
        return '<img class="' . htmlspecialchars($cls) . '" src="' . htmlspecialchars($file . $v) . '" alt="" width="26" height="18" loading="lazy" decoding="async">';
    }
    if (!empty($meta['flag'])) return htmlspecialchars((string)$meta['flag']);
    return '<span class="lang-flag-txt">' . htmlspecialchars(strtoupper($code)) . '</span>';
}

/** CSS à inclure une fois dans la page. */
function kchess_flag_css(): string {
    return '.lang-flag-img{width:26px;height:18px;border-radius:3px;object-fit:cover;display:inline-block;vertical-align:middle;box-shadow:0 0 0 1px rgba(255,255,255,.28)}'
         . '.lang-flag-txt{font-weight:700;font-size:.8rem}';
}
