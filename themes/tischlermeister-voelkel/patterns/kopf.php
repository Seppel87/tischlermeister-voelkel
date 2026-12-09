<?php
/**
 * Title: Kopfbereich
 * Slug: tmv/kopf
 * Categories: tmv
 * Inserter: no
 */
?>
<!-- wp:group {"className":"tmv-kopf","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group tmv-kopf"><!-- wp:group {"className":"tmv-kopf-zeile","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
<div class="wp-block-group tmv-kopf-zeile"><!-- wp:image {"linkDestination":"custom","className":"tmv-marke"} -->
<figure class="wp-block-image tmv-marke"><a href="<?php echo esc_url(home_url('/')); ?>"><img src="<?php echo esc_url(get_theme_file_uri('assets/img/logo-quer.svg')); ?>" alt="Naturholzhandwerk – Manuel Völkel, zur Startseite"/></a></figure>
<!-- /wp:image -->

<!-- wp:navigation {"overlayMenu":"mobile","className":"tmv-hauptnav","layout":{"type":"flex","justifyContent":"right"}} -->
<!-- wp:navigation-link {"label":"Leistungen","url":"<?php echo esc_url(home_url('/#leistungen')); ?>","kind":"custom","isTopLevelLink":true} /-->

<!-- wp:navigation-link {"label":"Projekte","url":"<?php echo esc_url(home_url('/#projekte')); ?>","kind":"custom","isTopLevelLink":true,"className":"tmv-nav-neben"} /-->

<!-- wp:navigation-link {"label":"Über mich","url":"<?php echo esc_url(home_url('/#ueber-mich')); ?>","kind":"custom","isTopLevelLink":true} /-->

<!-- wp:navigation-link {"label":"Ablauf","url":"<?php echo esc_url(home_url('/#ablauf')); ?>","kind":"custom","isTopLevelLink":true,"className":"tmv-nav-neben"} /-->

<!-- wp:navigation-link {"label":"Ratgeber","url":"<?php echo esc_url(function_exists('tmv_ratgeber_url') ? tmv_ratgeber_url() : home_url('/ratgeber/')); ?>","kind":"custom","isTopLevelLink":true} /-->

<!-- wp:navigation-link {"label":"Anfragen","url":"<?php echo esc_url(home_url('/#kontakt')); ?>","kind":"custom","isTopLevelLink":true,"className":"tmv-nav-knopf"} /-->
<!-- /wp:navigation --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
