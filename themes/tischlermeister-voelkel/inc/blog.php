<?php
/**
 * Ratgeber aus WordPress-Beiträgen.
 *
 * Die Artikel sind normale Beiträge: Sie werden in WordPress geschrieben oder von
 * Rankwerk über die WordPress-Schnittstelle angelegt und lassen sich im Editor ändern.
 * Titel, Beschreibung, Sitemap und strukturierte Daten kommen von Yoast.
 *
 * - /ratgeber/                Seite „Ratgeber“ mit [tmv_blog]: Übersicht aller Beiträge
 * - /<beitrag>/               einzelner Beitrag, Vorlage templates/single.html mit [tmv_blog_einzel]
 * - [tmv_blog_passend leistung="kueche-vom-tischler"]  passende Beiträge auf Leistungsseiten
 * - [tmv_blog_neueste]        die neuesten Beiträge (Startseite)
 *
 * Frühere Adressen unter /blog/ leiten auf die neuen Adressen weiter.
 */

defined('ABSPATH') || exit;

const TMV_BLOG_REGELN = '2';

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

/** Adresse der Ratgeber-Übersicht (Seite „ratgeber“, ersatzweise die frühere Seite „blog“). */
function tmv_ratgeber_url(): string
{
    static $url = null;
    if ($url === null) {
        $seite = get_page_by_path('ratgeber') ?: get_page_by_path('blog');
        $url   = $seite ? (string) get_permalink($seite) : home_url('/ratgeber/');
    }
    return $url;
}

/* ------------------------------------------------------------------------
 * Frühere Adressen
 * --------------------------------------------------------------------- */

add_action('init', static function (): void {
    // Die früheren Regeln für /blog/<artikel>/ einmalig entfernen
    if (get_option('tmv_blog_regeln') !== TMV_BLOG_REGELN) {
        flush_rewrite_rules(false);
        update_option('tmv_blog_regeln', TMV_BLOG_REGELN, false);
    }
});

add_action('template_redirect', static function (): void {
    $pfad = trim((string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/');
    if ($pfad !== 'blog' && strpos($pfad, 'blog/') !== 0) {
        return;
    }
    // /blog/<artikel>/ → Beitrag mit demselben Namen
    if (preg_match('~^blog/([a-z0-9][a-z0-9-]*)(?:/index\.html?)?$~', $pfad, $m)) {
        $beitrag = get_page_by_path($m[1], OBJECT, 'post');
        if ($beitrag && $beitrag->post_status === 'publish') {
            wp_safe_redirect((string) get_permalink($beitrag), 301);
            exit;
        }
    }
    // /blog/ und alles Übrige darunter → Übersicht, sobald es die Seite „ratgeber“ gibt
    if (get_page_by_path('ratgeber')) {
        wp_safe_redirect(tmv_ratgeber_url(), 301);
        exit;
    }
}, 1);

/* ------------------------------------------------------------------------
 * Beiträge lesen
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

/** Angaben zu einem Beitrag in der Form, die Karten und Artikelansicht brauchen. */
function tmv_blog_aus_beitrag(WP_Post $beitrag): array
{
    $zeit  = (int) get_post_time('U', false, $beitrag);
    $text  = wp_strip_all_tags(strip_shortcodes((string) $beitrag->post_content));
    $worte = count(preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: []);
    $kurz  = trim((string) $beitrag->post_excerpt);
    $meta  = trim((string) get_post_meta($beitrag->ID, '_yoast_wpseo_metadesc', true));

    $stichworte = [(string) get_post_meta($beitrag->ID, '_yoast_wpseo_focuskw', true)];
    foreach ((array) get_the_tags($beitrag->ID) as $tag) {
        if ($tag instanceof WP_Term) {
            $stichworte[] = $tag->name;
        }
    }

    $bild_id = (int) get_post_thumbnail_id($beitrag);

    return [
        'id'            => $beitrag->ID,
        'slug'          => $beitrag->post_name,
        'url'           => (string) get_permalink($beitrag),
        'titel'         => (string) get_the_title($beitrag),
        'beschreibung'  => $meta !== '' ? $meta : ($kurz !== '' ? $kurz : tmv_blog_kuerzen($text, 160)),
        'kurz'          => $kurz,
        'bild'          => $bild_id ? (string) wp_get_attachment_image_url($bild_id, 'large') : '',
        'bild_id'       => $bild_id,
        'datum'         => wp_date('Y-m-d', $zeit),
        'datum_anzeige' => wp_date('j', $zeit) . '. ' . tmv_blog_monat((int) wp_date('n', $zeit)) . ' ' . wp_date('Y', $zeit),
        'lesezeit'      => $worte > 0 ? max(1, (int) round($worte / 200)) . ' Min. Lesezeit' : '',
        'stichworte'    => implode(' ', array_filter($stichworte)),
    ];
}

/** Alle veröffentlichten Beiträge, neueste zuerst. */
function tmv_blog_alle(): array
{
    static $alle = null;
    if ($alle !== null) {
        return $alle;
    }
    $alle = [];
    foreach (get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => 'date', 'order' => 'DESC']) as $beitrag) {
        $alle[] = tmv_blog_aus_beitrag($beitrag);
    }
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

/** Ein Beitrag im Rahmen der Website: Kopf, Titelbild, Text, Aufruf, weitere Beiträge. */
function tmv_blog_artikel_html(WP_Post $beitrag): string
{
    $a        = tmv_blog_aus_beitrag($beitrag);
    $leistung = tmv_blog_leistung_zu($a);
    $meta     = 'Ratgeber · ' . $a['datum_anzeige'] . ($a['lesezeit'] !== '' ? ' · ' . $a['lesezeit'] : '');

    $html = tmv_blog_seitenkopf(
        ['Startseite' => home_url('/'), 'Ratgeber' => tmv_ratgeber_url(), tmv_blog_kuerzen($a['titel'], 48) => ''],
        $meta,
        $a['titel'],
        $a['kurz']
    );

    $html .= '<article class="tmv-artikel">';
    if ($a['bild_id']) {
        $alt   = trim((string) get_post_meta($a['bild_id'], '_wp_attachment_image_alt', true));
        $html .= '<figure class="tmv-artikel-bild">' . wp_get_attachment_image($a['bild_id'], 'large', false, ['alt' => $alt !== '' ? $alt : $a['titel'], 'fetchpriority' => 'high', 'loading' => 'eager']) . '</figure>';
    }
    $html .= '<div class="tmv-artikel-text">' . apply_filters('the_content', $beitrag->post_content) . '</div>';
    $html .= '<p class="tmv-artikel-autor">Naturholzhandwerk · Tischlermeister Manuel Völkel, Raum Bautzen</p>';
    $html .= '</article>';

    $html .= tmv_blog_aufruf($leistung);

    $weitere = $leistung !== '' ? tmv_blog_passende(tmv_blog_leistungen()[$leistung]['worte'], 3, $a['slug']) : [];
    if (count($weitere) < 3) {
        $schon = array_column($weitere, 'slug');
        foreach (tmv_blog_alle() as $w) {
            if (count($weitere) >= 3) {
                break;
            }
            if ($w['slug'] !== $a['slug'] && !in_array($w['slug'], $schon, true)) {
                $weitere[] = $w;
                $schon[]   = $w['slug'];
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

// [tmv_blog] – Übersicht aller Beiträge (Seite „Ratgeber“)
add_shortcode('tmv_blog', static function (): string {
    return tmv_blog_liste_html();
});

// [tmv_blog_einzel] – der aufgerufene Beitrag (templates/single.html)
add_shortcode('tmv_blog_einzel', static function (): string {
    static $laeuft = false;
    $beitrag = get_queried_object();
    if ($laeuft || !$beitrag instanceof WP_Post || $beitrag->post_type !== 'post') {
        return '';
    }
    $laeuft = true;
    $html   = tmv_blog_artikel_html($beitrag);
    $laeuft = false;
    return $html;
});

// [tmv_blog_passend leistung="kueche-vom-tischler" anzahl="3"] – nichts, solange kein passender Beitrag da ist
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
        . '<p class="tmv-blog-alle"><a class="tmv-textlink" href="' . esc_url(tmv_ratgeber_url()) . '">Alle Beiträge im Ratgeber</a></p>'
        . '</div></section>';
});

// Titelbilder für Beiträge
add_action('after_setup_theme', static function (): void {
    add_theme_support('post-thumbnails');
});
