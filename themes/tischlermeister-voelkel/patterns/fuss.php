<?php
/**
 * Title: Fußbereich
 * Slug: tmv/fuss
 * Categories: tmv
 * Inserter: no
 */
?>
<!-- wp:group {"className":"tmv-fuss-oben","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group tmv-fuss-oben"><!-- wp:columns {"className":"tmv-fuss-spalten"} -->
<div class="wp-block-columns tmv-fuss-spalten"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:image {"className":"tmv-fuss-marke"} -->
<figure class="wp-block-image tmv-fuss-marke"><img src="<?php echo esc_url(get_theme_file_uri('assets/img/wortmarke-weiss.svg')); ?>" alt="Naturholzhandwerk – Manuel Völkel"/></figure>
<!-- /wp:image -->

<!-- wp:paragraph {"className":"tmv-fuss-claim"} -->
<p class="tmv-fuss-claim">Möbel und Einbauten aus massivem Holz. Geplant, gebaut und montiert vom Tischlermeister.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":4} -->
<h4 class="wp-block-heading">Werkstatt</h4>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Manuel Völkel · Tischlermeister<br>Töpferstraße 6<br>02681 Schirgiswalde-Kirschau</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":4} -->
<h4 class="wp-block-heading">Kontakt</h4>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><a href="tel:+4915221436803">0152 21436803</a><br><a href="mailto:info@naturholzhandwerk-voelkel.de">info@naturholzhandwerk-voelkel.de</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":4} -->
<h4 class="wp-block-heading">Rechtliches</h4>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><a href="<?php echo esc_url(function_exists('tmv_ratgeber_url') ? tmv_ratgeber_url() : home_url('/ratgeber/')); ?>">Ratgeber</a><br><a href="<?php echo esc_url(home_url('/impressum/')); ?>">Impressum</a><br><a href="<?php echo esc_url(home_url('/datenschutz/')); ?>">Datenschutz</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"tmv-fuss-unten","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group tmv-fuss-unten"><!-- wp:group {"className":"tmv-fuss-zeile","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
<div class="wp-block-group tmv-fuss-zeile"><!-- wp:paragraph -->
<p>© <?php echo esc_html(wp_date('Y')); ?> Naturholzhandwerk · Manuel Völkel</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Handwerk mit Herz und Holz.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
