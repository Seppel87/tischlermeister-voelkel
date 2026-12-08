<?php
/**
 * Ratgeber (Blog) mit Artikeln aus Teralios.
 *
 * Teralios lädt fertige HTML-Seiten per FTP nach wp-content/blog/<slug>/index.html
 * (Bilder nach wp-content/blog/<slug>/images/). Dieses Modul zeigt sie unter
 * /blog/<slug>/ im Rahmen der Website an: Kopf, Menü, Schrift und Fuß kommen vom Theme,
 * Titel, Text, Bild und Datum aus der gelieferten Datei. An den Dateien ändert sich nichts.
 *
 * - /blog/                 WordPress-Seite „Ratgeber“ (Slug blog) mit [tmv_blog]: Übersicht
 * - /blog/<slug>/          dieselbe Seite, [tmv_blog] zeigt dann den Artikel
 * - /blog/sitemap.xml      Sitemap der Artikel, im Sitemap-Index von Yoast eingetragen
 * - [tmv_blog_passend leistung="kueche-vom-tischler"]  passende Artikel auf Leistungsseiten
 *   (gibt nichts aus, solange kein passender Artikel da ist)
 *
 * Sicherheitsnetz: Lässt sich aus einer Datei kein Artikeltext lesen (z. B. weil Teralios
 * seine Vorlage geändert hat), wird sie unverändert ausgeliefert.
 */

defined('ABSPATH') || exit;

const TMV_BLOG_REGELN = '1';

/** Ordner mit den Teralios-Artikeln. */
function tmv_blog_ordner(): string
{
    return (string) apply_filters('tmv_blog_ordner', WP_CONTENT_DIR . '/blog');
}

/** Öffentliche Adresse des Ordners (für Bilder). */
function tmv_blog_ordner_url(): string
{
    return (string) apply_filters('tmv_blog_ordner_url', content_url('blog'));
}

/** Leistungsseiten, auf die Artikel verweisen. 'worte' = Wortteile in Kleinbuchstaben. */
function tmv_blog_leistungen(): array
{
    return [
        'einbauschrank-nach-mass' => ['titel' => 'Einbauschrank nach Maß', 'worte' => ['einbauschrank', 'schrank', 'dachschräge', 'nische', 'stauraum']],
        'kueche-vom-tischler'     => ['titel' => 'Küche vom Tischler', 'worte' => ['küche']],
        'moebel-restaurieren'     => ['titel' => 'Möbel restaurieren', 'worte' => ['restaur', 'antik', 'ölen', 'aufarbeit']],
        'moebel-nach-mass'        => ['titel' => 'Möbel nach Maß', 'worte' => ['möbel', 'holzart', 'eiche', 'buche', 'massivholz', 'tisch', 'regal']],
    ];
}

/* ------------------------------------------------------------------------
 * Adressen
 * --------------------------------------------------------------------- */

add_action('init', static function (): void {
    add_rewrite_rule('^blog/sitemap\.xml$', 'index.php?tmv_blog_sitemap=1', 'top');
    add_rewrite_rule('^blog/([a-z0-9][a-z0-9-]*)/images/([A-Za-z0-9._-]+)$', 'index.php?tmv_blog_bild=$matches[1]&tmv_blog_datei=$matches[2]', 'top');
    add_rewrite_rule('^blog/([a-z0-9][a-z0-9-]*)/index\.html?$', 'index.php?pagename=blog&tmv_blog=$matches[1]&tmv_blog_alt=1', 'top');
    add_rewrite_rule('^blog/([a-z0-9][a-z0-9-]*)/?$', 'index.php?pagename=blog&tmv_blog=$matches[1]', 'top');

    // Regeln einmalig neu schreiben, wenn sie sich geändert haben (ohne .htaccess anzufassen)
    if (get_option('tmv_blog_regeln') !== TMV_BLOG_REGELN) {
        flush_rewrite_rules(false);
        update_option('tmv_blog_regeln', TMV_BLOG_REGELN, false);
    }
});

add_filter('query_vars', static function (array $vars): array {
    return array_merge($vars, ['tmv_blog', 'tmv_blog_alt', 'tmv_blog_sitemap', 'tmv_blog_bild', 'tmv_blog_datei']);
});

// WordPress würde /blog/<slug>/ sonst auf /blog/ umleiten
add_filter('redirect_canonical', static function ($ziel) {
    return get_query_var('tmv_blog') !== '' ? false : $ziel;
});

/** Slug des aufgerufenen Artikels oder ''. */
function tmv_blog_aktueller_slug(): string
{
    $slug = (string) get_query_var('tmv_blog');
    return preg_match('/^[a-z0-9][a-z0-9-]*$/', $slug) ? $slug : '';
}

add_action('template_redirect', static function (): void {
    // Sitemap
    if (get_query_var('tmv_blog_sitemap')) {
        tmv_blog_sitemap_ausgeben();
        exit;
    }

    // Bilder unter /blog/<slug>/images/ liegen in wp-content/blog/
    $bild_slug = (string) get_query_var('tmv_blog_bild');
    $datei     = (string) get_query_var('tmv_blog_datei');
    if ($bild_slug !== '' && preg_match('/^[a-z0-9][a-z0-9-]*$/', $bild_slug) && preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $datei)
        && is_file(tmv_blog_ordner() . '/' . $bild_slug . '/images/' . $datei)) {
        wp_redirect(tmv_blog_ordner_url() . '/' . $bild_slug . '/images/' . $datei, 301);
        exit;
    }

    if (get_query_var('tmv_blog') === '') {
        return;
    }

    $slug    = tmv_blog_aktueller_slug();
    $artikel = $slug !== '' ? tmv_blog_artikel($slug) : null;
    if (!$artikel) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        nocache_headers();
        return;
    }

    // Einheitliche Adresse mit Schrägstrich am Ende
    $pfad = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    if (get_query_var('tmv_blog_alt') || substr($pfad, -1) !== '/') {
        wp_redirect($artikel['url'], 301);
        exit;
    }

    // Vorlage nicht erkannt: Datei so ausliefern, wie Teralios sie geschickt hat
    if ($artikel['inhalt'] === '') {
        header('Content-Type: text/html; charset=utf-8');
        echo $artikel['roh']; // phpcs:ignore WordPress.Security.EscapeOutput -- eigene Datei von Teralios
        exit;
    }
}, 1);

/* ------------------------------------------------------------------------
 * Artikel lesen
 * --------------------------------------------------------------------- */

function tmv_blog_monat(int $monat): string
{
    $namen = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
    return $namen[$monat] ?? '';
}

function tmv_blog_kuerzen(string $text, int $max): string
{
    $text = trim((string) preg_replace('/\s+/u', ' ', wp_strip_all_tags($text)));
    if (mb_strlen($text) <= $max) {
        return $text;
    }
    $teil = (string) preg_replace('/\s+\S*$/u', '', mb_substr($text, 0, $max));
    return rtrim($teil, " ,;:–-") . ' …';
}

/** Inhalt eines <div ...>, auch wenn darin weitere <div> stehen. */
function tmv_blog_div(string $html, string $oeffner): string
{
    $a = strpos($html, $oeffner);
    if ($a === false) {
        return '';
    }
    $start = $a + strlen($oeffner);
    $pos   = $start;
    $tiefe = 1;
    while (preg_match('~<(/?)div\b~i', $html, $m, PREG_OFFSET_CAPTURE, $pos)) {
        $tiefe += ($m[1][0] === '/') ? -1 : 1;
        if ($tiefe === 0) {
            return substr($html, $start, $m[0][1] - $start);
        }
        $pos = $m[0][1] + strlen($m[0][0]);
    }
    return '';
}

/** Bildadressen /blog/<slug>/images/… auf den Ordner in wp-content umschreiben. */
function tmv_blog_bilder_umschreiben(string $text, string $slug): string
{
    $host = preg_quote((string) wp_parse_url(home_url(), PHP_URL_HOST), '~');
    $host = preg_replace('~^www\\\\\.~', '', $host);
    $ziel = tmv_blog_ordner_url() . '/';
    $text = (string) preg_replace('~(?:https?:)?//(?:www\.)?' . $host . '(?::\d+)?/blog/([a-z0-9-]+)/images/~i', $ziel . '$1/images/', $text);
    $text = (string) preg_replace('~(["\'(\s,])/blog/([a-z0-9-]+)/images/~i', '$1' . $ziel . '$2/images/', $text);
    $text = (string) preg_replace('~((?:src|href|srcset)=["\'])(?:\./)?images/~i', '$1' . $ziel . $slug . '/images/', $text);
    // Teralios überschreibt Bilder unter gleichem Namen: Änderungsdatum anhängen, damit Browser das neue Bild laden
    $ordner = tmv_blog_ordner();
    $text   = (string) preg_replace_callback('~' . preg_quote($ziel, '~') . '([a-z0-9-]+)/images/([A-Za-z0-9._-]+)(?![A-Za-z0-9._?-])~', static function (array $m) use ($ordner): string {
        $datei = $ordner . '/' . $m[1] . '/images/' . $m[2];
        return is_file($datei) ? $m[0] . '?v=' . filemtime($datei) : $m[0];
    }, $text);
    return $text;
}

/**
 * Ein Artikel als Array oder null.
 * Schlüssel: slug, url, titel, seitentitel, beschreibung, inhalt, roh, bild, datum, datum_anzeige,
 *            autor, lesezeit, stichworte, ld
 */
function tmv_blog_artikel(string $slug): ?array
{
    static $cache = [];
    if (array_key_exists($slug, $cache)) {
        return $cache[$slug];
    }
    $datei = tmv_blog_ordner() . '/' . $slug . '/index.html';
    if (!preg_match('/^[a-z0-9][a-z0-9-]*$/', $slug) || !is_file($datei)) {
        return $cache[$slug] = null;
    }
    $html = (string) file_get_contents($datei);

    $feld = static function (string $muster) use ($html): string {
        return preg_match($muster, $html, $m) ? trim(html_entity_decode(wp_strip_all_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')) : '';
    };

    $ld = [];
    if (preg_match('~<script[^>]*type=["\']application/ld\+json["\'][^>]*>(.*?)</script>~si', $html, $m)) {
        $roh = json_decode(trim($m[1]), true);
        if (is_array($roh)) {
            $ld = $roh;
        }
    }

    $titel = $feld('~<h1[^>]*>(.*?)</h1>~si');
    if ($titel === '') {
        $titel = !empty($ld['headline']) ? (string) $ld['headline'] : $feld('~<title>(.*?)</title>~si');
    }
    if ($titel === '') {
        $titel = $slug;
    }
    $seitentitel = $feld('~<title>(.*?)</title>~si') ?: $titel;

    $beschreibung = $feld('~<meta\s+name=["\']description["\']\s+content=["\'](.*?)["\']~si');
    if ($beschreibung === '' && !empty($ld['description'])) {
        $beschreibung = (string) $ld['description'];
    }

    $bild = $feld('~<meta\s+property=["\']og:image["\']\s+content=["\'](.*?)["\']~si');
    if ($bild === '' && !empty($ld['image'])) {
        $bild = is_array($ld['image']) ? (string) ($ld['image']['url'] ?? reset($ld['image'])) : (string) $ld['image'];
    }
    // Bildadresse der früheren Domain auf die heutige Adresse stellen, dann auf den Ordner umschreiben
    $bild = (string) preg_replace('~^https?://(?:www\\.)?tischlermeister-voelkel\\.de~i', untrailingslashit(home_url()), $bild);
    $bild = tmv_blog_bilder_umschreiben($bild, $slug);

    $zeit = !empty($ld['datePublished']) ? strtotime((string) $ld['datePublished']) : false;
    if (!$zeit) {
        $zeit = (int) filemtime($datei);
    }

    $spans = [];
    if (preg_match('~<div class="tt-blog-label">(.*?)</div>~si', $html, $m) && preg_match_all('~<span>(.*?)</span>~si', $m[1], $mm)) {
        foreach ($mm[1] as $s) {
            $spans[] = trim(html_entity_decode(wp_strip_all_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r·");
        }
    }

    $lesezeit = $spans[2] ?? '';

    // Standardvorlage von Teralios: <div class="meta"><span>📅 3. Dezember 2026</span><span>⏱️ 6 Min. Lesezeit</span>…</div>
    if (!$spans && preg_match('~<div class="meta">(.*?)</div>~si', $html, $m) && preg_match_all('~<span>(.*?)</span>~si', $m[1], $mm)) {
        foreach ($mm[1] as $s) {
            $s = trim((string) preg_replace('/^[^\p{L}\p{N}]+/u', '', html_entity_decode(wp_strip_all_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            if (preg_match('/^(\d{1,2})\.\s*(\p{L}+)\s+(\d{4})$/u', $s, $d)) {
                for ($monat = 1; $monat <= 12; $monat++) {
                    if (tmv_blog_monat($monat) === $d[2] && empty($ld['datePublished'])) {
                        $zeit = gmmktime(12, 0, 0, $monat, (int) $d[1], (int) $d[3]);
                    }
                }
            } elseif (stripos($s, 'Lesezeit') !== false) {
                $lesezeit = $s;
            }
        }
    }
    $kurz = $feld('~<div class="summary">(.*?)</div>~si');

    $inhalt = trim(tmv_blog_div($html, '<div class="tt-blog-content">'));
    if ($inhalt === '' && preg_match('~<article\b[^>]*>(.*)</article>~si', $html, $m)) {
        $inhalt = trim($m[1]);
    }
    // <code> um Adressen und Wörter auflösen, eigene Links nicht in neuem Fenster öffnen
    $inhalt = (string) preg_replace('~<code\b[^>]*>(.*?)</code>~si', '$1', $inhalt);
    // Links auf die frühere Domain zeigen auf die heutige Adresse der Website
    $inhalt = (string) preg_replace('~https?://(?:www\\.)?tischlermeister-voelkel\\.de(?::\\d+)?~i', untrailingslashit(home_url()), $inhalt);
    $eigen  = preg_quote((string) wp_parse_url(home_url(), PHP_URL_HOST), '~');
    $inhalt = (string) preg_replace_callback('~<a\b[^>]*>~i', static function (array $a) use ($eigen): string {
        if (!preg_match('~href="(?:/|https?://(?:www\.)?' . $eigen . ')~i', $a[0])) {
            return $a[0];
        }
        return (string) preg_replace('~\s(?:target|rel)="[^"]*"~i', '', $a[0]);
    }, $inhalt);
    $inhalt = tmv_blog_bilder_umschreiben($inhalt, $slug);
    // Eigene Links von http:// auf die Adresse der Website (https) stellen
    $eigener_host = preg_quote((string) wp_parse_url(home_url(), PHP_URL_HOST), '~');
    $inhalt = (string) preg_replace('~http://(?:www\\.)?' . $eigener_host . '(?::\\d+)?~i', untrailingslashit(home_url()), $inhalt);
    // Von Teralios eingebettete YouTube-Videos entfernen (fremde Inhalte, setzen ohne Einwilligung Cookies)
    $inhalt = (string) preg_replace('~<div\b[^>]*>\s*<iframe\b[^>]*youtube[^>]*>.*?</iframe>\s*</div>~si', '', $inhalt);
    $inhalt = (string) preg_replace('~<iframe\b[^>]*youtube[^>]*>.*?</iframe>~si', '', $inhalt);
    // Eingebettete Stile von Teralios würden die Gestaltung der Website überschreiben
    $inhalt = (string) preg_replace('~<style\b[^>]*>.*?</style>~si', '', $inhalt);

    // Ohne strukturierte Daten in der Datei ein eigenes Article-Schema bauen
    if (!$ld) {
        $ld = [
            '@context'         => 'https://schema.org',
            '@type'            => 'BlogPosting',
            'headline'         => $titel,
            'description'      => $beschreibung,
            'datePublished'    => gmdate('c', $zeit),
            'dateModified'     => gmdate('c', max($zeit, (int) filemtime($datei))),
            'author'           => ['@type' => 'Person', 'name' => 'Manuel Völkel', 'jobTitle' => 'Tischlermeister'],
            'publisher'        => ['@type' => 'Organization', 'name' => get_bloginfo('name'), 'url' => home_url('/')],
            'mainEntityOfPage' => home_url('/blog/' . $slug . '/'),
            'inLanguage'       => 'de-DE',
        ];
        if ($bild !== '') {
            $ld['image'] = $bild;
        }
    }
    if ($ld) {
        $ld = json_decode(tmv_blog_bilder_umschreiben((string) wp_json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $slug), true) ?: [];
    }

    return $cache[$slug] = [
        'slug'          => $slug,
        'url'           => home_url('/blog/' . $slug . '/'),
        'titel'         => $titel,
        'seitentitel'   => $seitentitel,
        'beschreibung'  => $beschreibung,
        'inhalt'        => $inhalt,
        'roh'           => $html,
        'bild'          => $bild,
        'datum'         => gmdate('Y-m-d', $zeit),
        'datum_anzeige' => gmdate('j', $zeit) . '. ' . tmv_blog_monat((int) gmdate('n', $zeit)) . ' ' . gmdate('Y', $zeit),
        'autor'         => !empty($ld['author']['name']) ? (string) $ld['author']['name'] : 'Manuel Völkel',
        'lesezeit'      => $lesezeit,
        'kurz'          => $kurz,
        'stichworte'    => $feld('~<meta\s+name=["\']keywords["\']\s+content=["\'](.*?)["\']~si'),
        'ld'            => $ld,
    ];
}

/** Alle Artikel, neueste zuerst. */
function tmv_blog_alle(): array
{
    static $alle = null;
    if ($alle !== null) {
        return $alle;
    }
    $alle = [];
    $ordner = tmv_blog_ordner();
    if (is_dir($ordner)) {
        foreach ((array) glob($ordner . '/*', GLOB_ONLYDIR) as $pfad) {
            $artikel = tmv_blog_artikel(basename((string) $pfad));
            if ($artikel) {
                $alle[] = $artikel;
            }
        }
    }
    usort($alle, static fn(array $a, array $b): int => strcmp($b['datum'], $a['datum']));
    return $alle;
}

/** Artikel, die zu Wortteilen passen (nur Treffer, kein Auffüllen). */
function tmv_blog_passende(array $worte, int $anzahl = 3, string $ohne = ''): array
{
    $liste = [];
    foreach (tmv_blog_alle() as $i => $artikel) {
        if ($artikel['slug'] === $ohne) {
            continue;
        }
        $titel = mb_strtolower($artikel['titel']);
        $rest  = mb_strtolower($artikel['stichworte'] . ' ' . $artikel['beschreibung']);
        $punkte = 0;
        foreach ($worte as $wort) {
            $wort = mb_strtolower(trim((string) $wort));
            if ($wort !== '') {
                $punkte += 3 * substr_count($titel, $wort) + substr_count($rest, $wort);
            }
        }
        if ($punkte > 0) {
            $liste[] = ['punkte' => $punkte, 'pos' => $i, 'artikel' => $artikel];
        }
    }
    usort($liste, static fn(array $a, array $b): int => [$b['punkte'], $a['pos']] <=> [$a['punkte'], $b['pos']]);
    return array_column(array_slice($liste, 0, $anzahl), 'artikel');
}

/** Passende Leistungsseite zu einem Artikel (Slug der Seite) oder ''. */
function tmv_blog_leistung_zu(array $artikel): string
{
    $text = mb_strtolower($artikel['titel'] . ' ' . $artikel['titel'] . ' ' . $artikel['stichworte']);
    $beste = '';
    $max   = 0;
    foreach (tmv_blog_leistungen() as $seite => $leistung) {
        $n = 0;
        foreach ($leistung['worte'] as $wort) {
            $n += substr_count($text, $wort);
        }
        if ($n > $max) {
            $max   = $n;
            $beste = $seite;
        }
    }
    return $beste;
}

/* ------------------------------------------------------------------------
 * Ausgabe
 * --------------------------------------------------------------------- */

function tmv_blog_karten(array $artikel_liste, string $ueberschrift_tag = 'h3'): string
{
    $html = '<ul class="tmv-blog-karten">';
    foreach ($artikel_liste as $a) {
        $html .= '<li class="tmv-blog-karte">';
        if ($a['bild'] !== '') {
            $html .= '<figure class="tmv-bildrahmen"><img src="' . esc_url($a['bild']) . '" alt="" loading="lazy" decoding="async"></figure>';
        }
        $html .= '<p class="tmv-blog-meta"><time datetime="' . esc_attr($a['datum']) . '">' . esc_html($a['datum_anzeige']) . '</time></p>';
        $html .= '<' . $ueberschrift_tag . ' class="tmv-blog-karte-titel"><a href="' . esc_url($a['url']) . '">' . esc_html($a['titel']) . '</a></' . $ueberschrift_tag . '>';
        if ($a['beschreibung'] !== '') {
            $html .= '<p class="tmv-blog-karte-text">' . esc_html(tmv_blog_kuerzen($a['beschreibung'], 150)) . '</p>';
        }
        $html .= '<span class="tmv-textlink" aria-hidden="true">Weiterlesen</span>';
        $html .= '</li>';
    }
    return $html . '</ul>';
}

function tmv_blog_seitenkopf(array $pfad, string $dachzeile, string $titel, string $lead): string
{
    $teile = [];
    foreach ($pfad as $text => $url) {
        $teile[] = $url !== '' ? '<a href="' . esc_url($url) . '">' . esc_html($text) . '</a>' : esc_html($text);
    }
    $html  = '<section class="alignfull has-global-padding tmv-seitenkopf tmv-blog-kopf"><div class="tmv-blog-innen">';
    $html .= '<p class="tmv-pfad">' . implode(' / ', $teile) . '</p>';
    $html .= '<div class="tmv-blog-kopftext">';
    $html .= '<p class="tmv-dachzeile">' . esc_html($dachzeile) . '</p>';
    $html .= '<h1>' . esc_html($titel) . '</h1>';
    if ($lead !== '') {
        $html .= '<p class="tmv-lead">' . esc_html($lead) . '</p>';
    }
    return $html . '</div></div></section>';
}

function tmv_blog_aufruf(string $leistung_slug): string
{
    // Als Blöcke gerendert, damit Layout und Knöpfe genau wie auf den Leistungsseiten aussehen
    $knopf = '';
    $leistungen = tmv_blog_leistungen();
    if (isset($leistungen[$leistung_slug])) {
        $knopf = '<!-- wp:button {"className":"is-style-outline"} --><div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="'
            . esc_url(home_url('/' . $leistung_slug . '/')) . '">' . esc_html($leistungen[$leistung_slug]['titel']) . '</a></div><!-- /wp:button -->';
    }
    return do_blocks('<!-- wp:group {"tagName":"section","align":"full","className":"tmv-aufruf","layout":{"type":"constrained","contentSize":"1200px"}} -->
<section class="wp-block-group alignfull tmv-aufruf"><!-- wp:group {"className":"tmv-aufruf-zeile","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
<div class="wp-block-group tmv-aufruf-zeile"><!-- wp:group {"className":"tmv-aufruf-text","layout":{"type":"default"}} -->
<div class="wp-block-group tmv-aufruf-text"><!-- wp:heading --><h2 class="wp-block-heading">Sie planen etwas in dieser Richtung?</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Schicken Sie mir ein Foto und ein paar Eckdaten. Ich melde mich bei Ihnen.</p><!-- /wp:paragraph --></div><!-- /wp:group -->
<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url(home_url('/#kontakt')) . '">Anfrage stellen</a></div><!-- /wp:button -->' . $knopf . '</div><!-- /wp:buttons --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->');
}

function tmv_blog_artikel_html(array $a): string
{
    $leistung = tmv_blog_leistung_zu($a);
    $meta     = 'Ratgeber · ' . $a['datum_anzeige'] . ($a['lesezeit'] !== '' ? ' · ' . $a['lesezeit'] : '');

    $html = tmv_blog_seitenkopf(
        ['Startseite' => home_url('/'), 'Ratgeber' => home_url('/blog/'), tmv_blog_kuerzen($a['titel'], 48) => ''],
        $meta,
        $a['titel'],
        $a['kurz']
    );

    $html .= '<article class="tmv-artikel">';
    if ($a['bild'] !== '') {
        $html .= '<figure class="tmv-artikel-bild"><img src="' . esc_url($a['bild']) . '" alt="' . esc_attr($a['titel']) . '" fetchpriority="high"></figure>';
    }
    $html .= '<div class="tmv-artikel-text">' . $a['inhalt'] . '</div>';
    $html .= '<p class="tmv-artikel-autor">Naturholzhandwerk · Tischlermeister Manuel Völkel, Raum Bautzen</p>';
    $html .= '</article>';

    $html .= tmv_blog_aufruf($leistung);

    $weitere = $leistung !== '' ? tmv_blog_passende(tmv_blog_leistungen()[$leistung]['worte'], 3, $a['slug']) : [];
    if (count($weitere) < 3) {
        foreach (tmv_blog_alle() as $w) {
            if (count($weitere) >= 3) {
                break;
            }
            if ($w['slug'] !== $a['slug'] && !in_array($w, $weitere, true)) {
                $weitere[] = $w;
            }
        }
    }
    if ($weitere) {
        $html .= '<section class="alignfull has-global-padding tmv-blog-weitere"><div class="tmv-blog-innen">';
        $html .= '<p class="tmv-dachzeile">Ratgeber</p><h2>Weitere Beiträge</h2>' . tmv_blog_karten($weitere);
        $html .= '</div></section>';
    }
    return $html;
}

function tmv_blog_liste_html(): string
{
    $html = tmv_blog_seitenkopf(
        ['Startseite' => home_url('/'), 'Ratgeber' => ''],
        'Ratgeber',
        'Ratgeber rund um Holz, Möbel und Küchen',
        'Wissen aus der Werkstatt: Was Möbel nach Maß, Einbauschränke und Küchen kosten, worauf es bei der Planung ankommt und wie Holz lange schön bleibt.'
    );
    $alle  = tmv_blog_alle();
    $html .= '<section class="alignfull has-global-padding tmv-blog-liste"><div class="tmv-blog-innen">';
    $html .= $alle ? tmv_blog_karten($alle, 'h2') : '<p class="tmv-blog-leer">Die ersten Beiträge erscheinen in Kürze.</p>';
    return $html . '</div></section>';
}

// [tmv_blog] – Übersicht oder Artikel, je nach Adresse
add_shortcode('tmv_blog', static function (): string {
    $slug = tmv_blog_aktueller_slug();
    if ($slug !== '' && ($artikel = tmv_blog_artikel($slug))) {
        return tmv_blog_artikel_html($artikel);
    }
    return tmv_blog_liste_html();
});

// [tmv_blog_passend leistung="kueche-vom-tischler" anzahl="3"] – nichts, solange kein passender Artikel da ist
add_shortcode('tmv_blog_passend', static function ($atts): string {
    $atts       = shortcode_atts(['leistung' => '', 'worte' => '', 'anzahl' => 3], (array) $atts);
    $leistungen = tmv_blog_leistungen();
    $worte      = $atts['worte'] !== '' ? explode(',', (string) $atts['worte']) : ($leistungen[$atts['leistung']]['worte'] ?? []);
    $treffer    = $worte ? tmv_blog_passende($worte, max(1, (int) $atts['anzahl'])) : [];
    if (!$treffer) {
        return '';
    }
    return '<section class="alignfull has-global-padding tmv-blog-weitere"><div class="tmv-blog-innen">'
        . '<p class="tmv-dachzeile">Ratgeber</p><h2>Passend dazu im Ratgeber</h2>'
        . tmv_blog_karten($treffer)
        . '</div></section>';
});

// [tmv_blog_neueste anzahl="3"] – die neuesten Beiträge (Startseite), nichts, solange es keine gibt
add_shortcode('tmv_blog_neueste', static function ($atts): string {
    $atts = shortcode_atts(['anzahl' => 3], (array) $atts);
    $neue = array_slice(tmv_blog_alle(), 0, max(1, (int) $atts['anzahl']));
    if (!$neue) {
        return '';
    }
    return '<section id="ratgeber" class="alignfull has-global-padding tmv-blog-weitere tmv-blog-start"><div class="tmv-blog-innen">'
        . '<p class="tmv-dachzeile">Ratgeber</p><h2>Wissen aus der Werkstatt</h2>'
        . tmv_blog_karten($neue)
        . '<p class="tmv-blog-alle"><a class="tmv-textlink" href="' . esc_url(home_url('/blog/')) . '">Alle Beiträge im Ratgeber</a></p>'
        . '</div></section>';
});

/* ------------------------------------------------------------------------
 * Titel, Beschreibung, strukturierte Daten (Yoast)
 * --------------------------------------------------------------------- */

function tmv_blog_seitentitel(array $a): string
{
    $titel = $a['seitentitel'];
    if (mb_strlen($titel) > 65) {
        foreach ([': ', ' – ', ' - ', ' | '] as $trenner) {
            $teil = strstr($titel, $trenner, true);
            if ($teil !== false && mb_strlen($teil) >= 20) {
                $titel = $teil;
                break;
            }
        }
    }
    if (mb_strlen($titel) > 65) {
        $titel = tmv_blog_kuerzen($titel, 60);
    }
    if (mb_strlen($titel) <= 44) {
        $titel .= ' | Naturholzhandwerk';
    }
    return $titel;
}

add_action('wp', static function (): void {
    $slug    = tmv_blog_aktueller_slug();
    $artikel = $slug !== '' ? tmv_blog_artikel($slug) : null;
    if (!$artikel) {
        return;
    }
    $titel = tmv_blog_seitentitel($artikel);
    $text  = tmv_blog_kuerzen($artikel['beschreibung'], 158);

    add_filter('pre_get_document_title', static fn() => $titel, 20);
    add_filter('wpseo_title', static fn() => $titel);
    add_filter('wpseo_opengraph_title', static fn() => $artikel['titel']);
    add_filter('wpseo_metadesc', static fn() => $text);
    add_filter('wpseo_opengraph_desc', static fn() => $text);
    add_filter('wpseo_canonical', static fn() => $artikel['url']);
    add_filter('wpseo_opengraph_url', static fn() => $artikel['url']);
    add_filter('wpseo_opengraph_type', static fn() => 'article');
    if ($artikel['bild'] !== '') {
        add_filter('wpseo_opengraph_image', static fn() => $artikel['bild']);
        add_filter('wpseo_twitter_image', static fn() => $artikel['bild']);
    }

    remove_action('wp_head', 'rel_canonical');

    // Die strukturierten Daten des Artikels ersetzen die der Übersichtsseite
    add_filter('wpseo_json_ld_output', '__return_false');
    add_action('wp_head', static function () use ($artikel): void {
        if ($artikel['ld']) {
            echo '<script type="application/ld+json">' . wp_json_encode($artikel['ld'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
        }
        // Ohne Yoast trotzdem eine Beschreibung und kanonische Adresse
        if (!defined('WPSEO_VERSION')) {
            echo '<meta name="description" content="' . esc_attr(tmv_blog_kuerzen($artikel['beschreibung'], 158)) . '">' . "\n";
            echo '<link rel="canonical" href="' . esc_url($artikel['url']) . '">' . "\n";
        }
    }, 5);
});

/* ------------------------------------------------------------------------
 * Sitemap
 * --------------------------------------------------------------------- */

function tmv_blog_sitemap_ausgeben(): void
{
    status_header(200);
    header('Content-Type: application/xml; charset=utf-8');
    header('X-Robots-Tag: noindex, follow', true);
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach (tmv_blog_alle() as $a) {
        echo "\t<url><loc>" . esc_url($a['url']) . '</loc><lastmod>' . esc_html($a['datum']) . "</lastmod></url>\n";
    }
    echo '</urlset>' . "\n";
}

// Im Sitemap-Index von Yoast eintragen, sobald es Artikel gibt
add_filter('wpseo_sitemap_index', static function ($index): string {
    $alle = tmv_blog_alle();
    if (!$alle) {
        return (string) $index;
    }
    return $index . "<sitemap>\n\t<loc>" . esc_url(home_url('/blog/sitemap.xml')) . "</loc>\n\t<lastmod>" . esc_html($alle[0]['datum']) . "T00:00:00+00:00</lastmod>\n</sitemap>\n";
});
