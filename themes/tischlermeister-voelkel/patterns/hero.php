<?php
/**
 * Title: Startseite – Einstieg mit Bild
 * Slug: tmv/hero
 * Categories: tmv
 * Description: Großes Bild links, Überschrift, Einleitung und zwei Knöpfe rechts.
 */
$tmv_bild = get_theme_file_uri('assets/img/platzhalter/');
?>
<!-- wp:group {"tagName":"section","align":"full","className":"tmv-hero","anchor":"start","layout":{"type":"constrained","contentSize":"1200px"}} -->
<section id="start" class="wp-block-group alignfull tmv-hero"><!-- wp:columns {"verticalAlignment":"center","className":"tmv-hero-spalten"} -->
<div class="wp-block-columns are-vertically-aligned-center tmv-hero-spalten"><!-- wp:column {"verticalAlignment":"center"} -->
<div class="wp-block-column is-vertically-aligned-center"><!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"tmv-hero-bild"} -->
<figure class="wp-block-image size-full tmv-hero-bild"><img src="<?php echo esc_url($tmv_bild . 'hero-hobel.jpg'); ?>" alt="Hände führen einen Hobel über ein Eichenbrett auf der Hobelbank"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","className":"tmv-hero-text"} -->
<div class="wp-block-column is-vertically-aligned-center tmv-hero-text"><!-- wp:paragraph {"className":"tmv-dachzeile"} -->
<p class="tmv-dachzeile">Tischlermeister Manuel Völkel</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Aus Holz wird Zuhause. Ihre Tischlerei im Raum Bautzen.</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"tmv-lead"} -->
<p class="tmv-lead">Möbel nach Maß und Einbauten aus massivem Holz – in meiner Werkstatt geplant, von Hand gebaut und bei Ihnen passgenau montiert.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#kontakt">Projekt anfragen</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="#projekte">Projekte ansehen</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

<!-- wp:list {"className":"tmv-merkmale"} -->
<ul class="wp-block-list tmv-merkmale"><!-- wp:list-item -->
<li>Meisterbetrieb</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Massives Holz</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Alles aus einer Hand</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->
