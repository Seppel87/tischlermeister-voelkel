<?php
/**
 * Tischlermeister Völkel – Theme-Funktionen.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Versionsnummer für Stylesheets: Änderungszeit der Datei, damit nach einem Deploy
 * kein alter Stand aus dem Browser-Cache kommt.
 */
function tmv_dateiversion(string $pfad): string
{
    $datei = get_theme_file_path($pfad);

    return file_exists($datei) ? (string) filemtime($datei) : wp_get_theme()->get('Version');
}

// Zusatzmodule laden. Die Prüfung verhindert einen Seitenausfall, falls während eines
// Deploys diese Datei schon oben ist, das Modul aber noch nicht.
foreach (['inc/anfrage.php', 'inc/blog.php'] as $tmv_modul) {
    $tmv_pfad = get_theme_file_path($tmv_modul);
    if (is_readable($tmv_pfad)) {
        require_once $tmv_pfad;
    }
}
unset($tmv_modul, $tmv_pfad);

add_action('after_setup_theme', static function (): void {
    add_theme_support('wp-block-styles');
    add_theme_support('editor-styles');
    // Der Editor zeigt die Seite so, wie sie vorn aussieht.
    add_editor_style('assets/css/theme.css');
});

add_action('wp_enqueue_scripts', static function (): void {
    wp_enqueue_style(
        'tmv-theme',
        get_theme_file_uri('assets/css/theme.css'),
        [],
        tmv_dateiversion('assets/css/theme.css')
    );
});

// Eigene Kategorie, unter der Manuel die Abschnitts-Vorlagen im Editor findet.
add_action('init', static function (): void {
    register_block_pattern_category('tmv', [
        'label' => 'Naturholzhandwerk',
    ]);
});

// Die beiden Schriftschnitte, die sofort sichtbar sind, früh laden.
add_action('wp_head', static function (): void {
    foreach (['300', '400'] as $schnitt) {
        printf(
            '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
            esc_url(get_theme_file_uri("assets/fonts/open-sans-latin-{$schnitt}-normal.woff2"))
        );
    }
}, 1);

// Schlank halten: Emoji-Skript und fremde Block-Vorlagen braucht diese Seite nicht.
add_action('init', static function (): void {
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('admin_print_scripts', 'print_emoji_detection_script');
    remove_action('admin_print_styles', 'print_emoji_styles');
});
add_action('after_setup_theme', static function (): void {
    remove_theme_support('core-block-patterns');
});
add_filter('should_load_remote_block_patterns', '__return_false');

/**
 * Häufige Fragen als strukturierte Daten (FAQPage) ausgeben.
 * Liest die aufklappbaren Fragen (Details-Blöcke) der aktuellen Seite aus, damit
 * Suchmaschinen und KI-Assistenten Frage und Antwort eindeutig zuordnen können.
 */
add_action('wp_head', static function (): void {
    if (!is_singular()) {
        return;
    }
    $beitrag = get_queried_object();
    if (!$beitrag instanceof WP_Post || !has_block('core/details', $beitrag)) {
        return;
    }

    $fragen = [];
    $sammeln = static function (array $bloecke) use (&$sammeln, &$fragen): void {
        foreach ($bloecke as $block) {
            if ($block['blockName'] === 'core/details'
                && preg_match('~<summary[^>]*>(.*?)</summary>~s', $block['innerHTML'], $treffer)) {
                $frage = trim(wp_strip_all_tags($treffer[1]));
                $antwort = '';
                foreach ($block['innerBlocks'] as $innen) {
                    $antwort .= ' ' . wp_strip_all_tags(render_block($innen));
                }
                $antwort = trim(preg_replace('/\s+/', ' ', $antwort));
                if ($frage !== '' && $antwort !== '') {
                    $fragen[] = [
                        '@type' => 'Question',
                        'name' => $frage,
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $antwort],
                    ];
                }
                continue;
            }
            if (!empty($block['innerBlocks'])) {
                $sammeln($block['innerBlocks']);
            }
        }
    };
    $sammeln(parse_blocks($beitrag->post_content));

    if ($fragen === []) {
        return;
    }

    echo '<script type="application/ld+json">'
        . wp_json_encode(
            ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $fragen],
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
        )
        . '</script>' . "\n";
}, 20);

/**
 * Favicon aus dem Monogramm „N“ (Corporate Design, Walnuss).
 * Ist unter Design → Website-Icon ein eigenes Icon gesetzt, hat das Vorrang.
 */
function tmv_favicon(): void
{
    if (has_site_icon()) {
        return;
    }
    $basis = get_theme_file_uri('assets/img/favicon/');
    echo '<link rel="icon" href="' . esc_url($basis . 'favicon.ico') . '" sizes="32x32">' . "\n";
    echo '<link rel="icon" type="image/png" href="' . esc_url($basis . 'icon-192.png') . '" sizes="192x192">' . "\n";
    echo '<link rel="apple-touch-icon" href="' . esc_url($basis . 'apple-touch-icon.png') . '">' . "\n";
}
add_action('wp_head', 'tmv_favicon', 2);
add_action('admin_head', 'tmv_favicon');
add_action('login_head', 'tmv_favicon');

// Die Seite „Holztreppen“ gibt es nicht mehr: alte Adresse führt zur Küche.
add_action('template_redirect', static function (): void {
    $pfad = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if ($pfad === 'holztreppen') {
        wp_safe_redirect(home_url('/kueche-vom-tischler/'), 301);
        exit;
    }
}, 1);

// Frühere Domain: jede Adresse führt auf dieselbe Seite unter der heutigen Adresse.
add_action('template_redirect', static function (): void {
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $host = (string) preg_replace('~^www\.|:\d+$~', '', $host);
    $ziel = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
    if ($host === 'tischlermeister-voelkel.de' && $ziel !== '' && $ziel !== $host) {
        wp_redirect(home_url((string) ($_SERVER['REQUEST_URI'] ?? '/')), 301);
        exit;
    }
}, 0);

/**
 * Pflege durch den Inhaber: Wer die Seite als Redakteur bearbeitet, kann Texte ändern
 * und Bilder tauschen, aber keine Abschnitte verschieben, löschen oder umbauen.
 * Administratoren behalten den vollen Editor.
 */
add_filter('block_editor_settings_all', static function (array $einstellungen, $kontext): array {
    if (current_user_can('edit_theme_options')) {
        return $einstellungen;
    }
    if (!empty($kontext->post) && $kontext->post->post_type === 'page') {
        $einstellungen['templateLock']  = 'contentOnly';
        $einstellungen['canLockBlocks'] = false;
        $einstellungen['codeEditingEnabled'] = false;
    }
    return $einstellungen;
}, 10, 2);
