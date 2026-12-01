<?php
/**
 * Title: Startseite – Projekte
 * Slug: tmv/projekte
 * Categories: tmv
 * Description: Drei Projekte mit Bild, Titel und Angaben zu Raum, Holz und Oberfläche.
 */
$tmv_bild = get_theme_file_uri('assets/img/platzhalter/');
?>
<!-- wp:group {"tagName":"section","align":"full","className":"tmv-abschnitt tmv-projekte","anchor":"projekte","layout":{"type":"constrained","contentSize":"1200px"}} -->
<section id="projekte" class="wp-block-group alignfull tmv-abschnitt tmv-projekte"><!-- wp:group {"className":"tmv-kopf-block","layout":{"type":"default"}} -->
<div class="wp-block-group tmv-kopf-block"><!-- wp:paragraph {"className":"tmv-dachzeile"} -->
<p class="tmv-dachzeile">Projekte</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Maßmöbel und Einbauschränke aus meiner Werkstatt</h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:columns {"className":"tmv-raster tmv-raster-3"} -->
<div class="wp-block-columns tmv-raster tmv-raster-3"><!-- wp:column {"className":"tmv-projekt"} -->
<div class="wp-block-column tmv-projekt"><!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"tmv-bildrahmen"} -->
<figure class="wp-block-image size-full tmv-bildrahmen"><img src="<?php echo esc_url($tmv_bild . 'projekt-esstisch.jpg'); ?>" alt="Esstisch aus Eiche in einem ruhigen Esszimmer"/></figure>
<!-- /wp:image -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Esstisch aus Eiche</h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"tmv-meta"} -->
<p class="tmv-meta">Esszimmer · Eiche massiv · geölt</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"className":"tmv-projekt"} -->
<div class="wp-block-column tmv-projekt"><!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"tmv-bildrahmen"} -->
<figure class="wp-block-image size-full tmv-bildrahmen"><img src="<?php echo esc_url($tmv_bild . 'projekt-einbauschrank.jpg'); ?>" alt="Raumhoher Einbauschrank aus Esche unter der Dachschräge"/></figure>
<!-- /wp:image -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Einbauschrank unter der Dachschräge</h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"tmv-meta"} -->
<p class="tmv-meta">Schlafzimmer · Esche · gewachst</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"className":"tmv-projekt"} -->
<div class="wp-block-column tmv-projekt"><!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"tmv-bildrahmen"} -->
<figure class="wp-block-image size-full tmv-bildrahmen"><img src="<?php echo esc_url($tmv_bild . 'projekt-kommode.jpg'); ?>" alt="Aufgearbeitete Kommode aus Nussbaum vor heller Wand"/></figure>
<!-- /wp:image -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Kommode, aufgearbeitet</h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"tmv-meta"} -->
<p class="tmv-meta">Restauration · Nussbaum · Schellack</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->
