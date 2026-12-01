<?php
/**
 * Title: Startseite – Leistungen
 * Slug: tmv/leistungen
 * Categories: tmv
 * Description: Vier Karten mit Bild, Überschrift und kurzem Text.
 */
$tmv_bild = get_theme_file_uri('assets/img/platzhalter/');
?>
<!-- wp:group {"tagName":"section","align":"full","className":"tmv-abschnitt tmv-leistungen","anchor":"leistungen","layout":{"type":"constrained","contentSize":"1200px"}} -->
<section id="leistungen" class="wp-block-group alignfull tmv-abschnitt tmv-leistungen"><!-- wp:group {"className":"tmv-kopf-block","layout":{"type":"default"}} -->
<div class="wp-block-group tmv-kopf-block"><!-- wp:paragraph {"className":"tmv-dachzeile"} -->
<p class="tmv-dachzeile">Leistungen</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Möbel nach Maß, Innenausbau und Restauration</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Vom einzelnen Möbelstück bis zum kompletten Einbau: Jedes Stück wird für seinen Platz gebaut. Auch eine <a href="<?php echo esc_url(home_url('/kueche-vom-tischler/')); ?>">Küche vom Tischler</a> und <a href="<?php echo esc_url(home_url('/holztreppen/')); ?>">Holztreppen</a> entstehen in meiner Werkstatt.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:columns {"className":"tmv-raster tmv-raster-4"} -->
<div class="wp-block-columns tmv-raster tmv-raster-4"><!-- wp:column {"className":"tmv-karte"} -->
<div class="wp-block-column tmv-karte"><!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"tmv-bildrahmen"} -->
<figure class="wp-block-image size-full tmv-bildrahmen"><img src="<?php echo esc_url($tmv_bild . 'leistung-massmoebel.jpg'); ?>" alt="Ecke eines Esstischs aus massiver Eiche mit sichtbarer Verbindung"/></figure>
<!-- /wp:image -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Möbel nach Maß</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Tische, Schränke und Regale, die genau in Ihren Raum passen. Einzeln geplant, einzeln gebaut.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"tmv-textlink"} -->
<p class="tmv-textlink"><a href="<?php echo esc_url(home_url('/moebel-nach-mass/')); ?>">Mehr zu Möbeln nach Maß</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"className":"tmv-karte"} -->
<div class="wp-block-column tmv-karte"><!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"tmv-bildrahmen"} -->
<figure class="wp-block-image size-full tmv-bildrahmen"><img src="<?php echo esc_url($tmv_bild . 'leistung-innenausbau.jpg'); ?>" alt="Einbauschrank aus hellem Holz unter einer Dachschräge"/></figure>
<!-- /wp:image -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Innenausbau und Einbauschränke</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Einbauschränke nach Maß, Treppen und Verkleidungen. Sauber angepasst, auch unter der Dachschräge und bis in die letzte Ecke.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"tmv-textlink"} -->
<p class="tmv-textlink"><a href="<?php echo esc_url(home_url('/einbauschrank-nach-mass/')); ?>">Mehr zu Einbauschränken</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"className":"tmv-karte"} -->
<div class="wp-block-column tmv-karte"><!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"tmv-bildrahmen"} -->
<figure class="wp-block-image size-full tmv-bildrahmen"><img src="<?php echo esc_url($tmv_bild . 'leistung-massivholz.jpg'); ?>" alt="Schwalbenschwanzverbindung in Nussbaum"/></figure>
<!-- /wp:image -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Massivholzarbeiten</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Echtes Holz, sichtbare Maserung, klassische Verbindungen. Gebaut, damit es Jahrzehnte hält.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"className":"tmv-karte"} -->
<div class="wp-block-column tmv-karte"><!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"tmv-bildrahmen"} -->
<figure class="wp-block-image size-full tmv-bildrahmen"><img src="<?php echo esc_url($tmv_bild . 'leistung-restauration.jpg'); ?>" alt="Alte Kommode auf der Werkbank, zur Hälfte frisch poliert"/></figure>
<!-- /wp:image -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Möbel restaurieren</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Alte Möbel verdienen eine zweite Runde. Ich arbeite sie auf und erhalte ihren Charakter.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"tmv-textlink"} -->
<p class="tmv-textlink"><a href="<?php echo esc_url(home_url('/moebel-restaurieren/')); ?>">Mehr zur Restauration</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->
