<?php
/**
 * Anfrageformular.
 *
 * Kurzbefehl [tmv_anfrage] zeigt das Formular, die Eingaben gehen als E-Mail
 * an die Unternehmensadresse. Es wird nichts in der Datenbank gespeichert.
 *
 * Spamschutz ohne fremde Dienste: ein unsichtbares Feld, das nur Programme
 * ausfüllen, eine Mindestzeit zwischen Seitenaufruf und Absenden und eine
 * Obergrenze je Absender und Stunde.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Empfänger der Anfragen. Lässt sich bei Bedarf per Filter ändern. */
function tmv_anfrage_empfaenger(): string
{
    return (string) apply_filters('tmv_anfrage_empfaenger', 'info@naturholzhandwerk-voelkel.de');
}

const TMV_ANFRAGE_MAX_FOTO = 10 * 1024 * 1024;
const TMV_ANFRAGE_MAX_JE_STUNDE = 5;
const TMV_ANFRAGE_MIN_SEKUNDEN = 3;

/** Meldungen, die nach dem Absenden über dem Formular stehen. */
function tmv_anfrage_meldungen(): array
{
    return [
        'ok' => 'Danke, Ihre Anfrage ist angekommen. Ich melde mich bei Ihnen.',
        'pflicht' => 'Bitte füllen Sie Name, E-Mail und Ihr Vorhaben aus und stimmen Sie der Verarbeitung zu.',
        'mail' => 'Die E-Mail-Adresse sieht nicht richtig aus. Bitte prüfen Sie sie noch einmal.',
        'foto' => 'Das Foto konnte nicht angenommen werden. Möglich sind JPG, PNG, WebP oder HEIC bis 10 MB.',
        'oft' => 'Von Ihrem Anschluss kamen gerade sehr viele Anfragen. Bitte versuchen Sie es später noch einmal oder rufen Sie an.',
        'fehler' => 'Die Anfrage konnte gerade nicht gesendet werden. Bitte rufen Sie an oder schreiben Sie direkt eine E-Mail.',
    ];
}

/** Zeitstempel mit Prüfsumme, damit er sich nicht fälschen lässt. */
function tmv_anfrage_zeitmarke(): string
{
    $zeit = (string) time();

    return $zeit . '.' . wp_hash('tmv-anfrage|' . $zeit);
}

function tmv_anfrage_zeitmarke_alter(string $marke): ?int
{
    [$zeit, $pruefsumme] = array_pad(explode('.', $marke, 2), 2, '');
    if (!ctype_digit($zeit) || !hash_equals(wp_hash('tmv-anfrage|' . $zeit), $pruefsumme)) {
        return null;
    }

    return time() - (int) $zeit;
}

add_shortcode('tmv_anfrage', static function (): string {
    $meldungen = tmv_anfrage_meldungen();
    $stand = isset($_GET['anfrage']) ? sanitize_key(wp_unslash($_GET['anfrage'])) : '';
    $zurueck = get_permalink() ?: home_url('/');

    ob_start();
    ?>
    <form class="tmv-anfrage" id="anfrage" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php if (isset($meldungen[$stand])) : ?>
            <p class="tmv-anfrage-hinweis<?php echo $stand === 'ok' ? ' ist-ok' : ' ist-fehler'; ?>" role="status"><?php echo esc_html($meldungen[$stand]); ?></p>
        <?php endif; ?>
        <?php if ($stand !== 'ok') : ?>
            <input type="hidden" name="action" value="tmv_anfrage">
            <input type="hidden" name="zurueck" value="<?php echo esc_url($zurueck); ?>">
            <input type="hidden" name="marke" value="<?php echo esc_attr(tmv_anfrage_zeitmarke()); ?>">
            <p class="tmv-anfrage-falle" aria-hidden="true">
                <label for="tmv-website">Website (bitte leer lassen)</label>
                <input type="text" id="tmv-website" name="website" tabindex="-1" autocomplete="off">
            </p>
            <p class="tmv-feld">
                <label for="tmv-name">Name</label>
                <input type="text" id="tmv-name" name="name" autocomplete="name" maxlength="120" required>
            </p>
            <div class="tmv-zwei">
                <p class="tmv-feld">
                    <label for="tmv-email">E-Mail</label>
                    <input type="email" id="tmv-email" name="email" autocomplete="email" maxlength="190" required>
                </p>
                <p class="tmv-feld">
                    <label for="tmv-telefon">Telefon <span class="tmv-optional">(optional)</span></label>
                    <input type="tel" id="tmv-telefon" name="telefon" autocomplete="tel" maxlength="60">
                </p>
            </div>
            <p class="tmv-feld">
                <label for="tmv-vorhaben">Ihr Vorhaben</label>
                <textarea id="tmv-vorhaben" name="vorhaben" rows="5" maxlength="5000" placeholder="Zum Beispiel: Einbauschrank unter der Dachschräge, ca. 3 m breit" required></textarea>
            </p>
            <p class="tmv-feld">
                <label for="tmv-foto">Foto vom Raum <span class="tmv-optional">(optional, bis 10 MB)</span></label>
                <input type="file" id="tmv-foto" name="foto" accept="image/jpeg,image/png,image/webp,image/heic,.jpg,.jpeg,.png,.webp,.heic">
            </p>
            <p class="tmv-zustimmung">
                <input type="checkbox" id="tmv-datenschutz" name="datenschutz" value="1" required>
                <label for="tmv-datenschutz">Ich bin einverstanden, dass meine Angaben zur Bearbeitung der Anfrage verwendet werden. Mehr dazu in der <a href="<?php echo esc_url(home_url('/datenschutz/')); ?>">Datenschutzerklärung</a>.</label>
            </p>
            <p class="tmv-anfrage-senden">
                <button type="submit" class="wp-block-button__link wp-element-button">Anfrage senden</button>
            </p>
        <?php endif; ?>
    </form>
    <?php

    return (string) ob_get_clean();
});

/** Zurück zum Formular, mit dem Ergebnis in der Adresse. */
function tmv_anfrage_zurueck(string $stand): void
{
    $ziel = isset($_POST['zurueck']) ? esc_url_raw(wp_unslash($_POST['zurueck'])) : '';
    $ziel = wp_validate_redirect($ziel, home_url('/'));
    $ziel = remove_query_arg('anfrage', $ziel);
    nocache_headers();
    wp_safe_redirect(add_query_arg('anfrage', $stand, $ziel) . '#anfrage', 303);
    exit;
}

/** Prüft das hochgeladene Foto. Gibt [Dateiname => Pfad], [] ohne Foto oder null bei Fehler zurück. */
function tmv_anfrage_foto(): ?array
{
    if (empty($_FILES['foto']) || !is_array($_FILES['foto'])) {
        return [];
    }
    $foto = $_FILES['foto'];
    if ((int) $foto['error'] === UPLOAD_ERR_NO_FILE) {
        return [];
    }
    if ((int) $foto['error'] !== UPLOAD_ERR_OK
        || !is_uploaded_file($foto['tmp_name'])
        || (int) $foto['size'] <= 0
        || (int) $foto['size'] > TMV_ANFRAGE_MAX_FOTO) {
        return null;
    }

    // Der Inhalt entscheidet, nicht die Dateiendung.
    $erlaubt = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/heic' => 'heic',
        'image/heif' => 'heic',
    ];
    $typ = function_exists('finfo_open') ? (string) finfo_file(finfo_open(FILEINFO_MIME_TYPE), $foto['tmp_name']) : '';
    if (!isset($erlaubt[$typ])) {
        return null;
    }

    return ['foto-vom-raum.' . $erlaubt[$typ] => $foto['tmp_name']];
}

function tmv_anfrage_verarbeiten(): void
{
    // Unsichtbares Feld ausgefüllt oder zu schnell abgeschickt: stillschweigend „ok“, ohne zu senden.
    $alter = tmv_anfrage_zeitmarke_alter(isset($_POST['marke']) ? (string) wp_unslash($_POST['marke']) : '');
    if (!empty($_POST['website']) || $alter === null || $alter < TMV_ANFRAGE_MIN_SEKUNDEN) {
        tmv_anfrage_zurueck('ok');
    }

    $name = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
    $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
    $telefon = isset($_POST['telefon']) ? sanitize_text_field(wp_unslash($_POST['telefon'])) : '';
    $vorhaben = isset($_POST['vorhaben']) ? sanitize_textarea_field(wp_unslash($_POST['vorhaben'])) : '';

    if ($name === '' || $vorhaben === '' || empty($_POST['datenschutz']) || empty($_POST['email'])) {
        tmv_anfrage_zurueck('pflicht');
    }
    if (!is_email($email)) {
        tmv_anfrage_zurueck('mail');
    }

    $foto = tmv_anfrage_foto();
    if ($foto === null) {
        tmv_anfrage_zurueck('foto');
    }

    // Obergrenze je Absender und Stunde. Gespeichert wird nur ein Kürzel der IP-Adresse, für eine Stunde.
    $schluessel = 'tmv_anfrage_' . substr(wp_hash('ip|' . ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 20);
    $bisher = (int) get_transient($schluessel);
    if ($bisher >= TMV_ANFRAGE_MAX_JE_STUNDE) {
        tmv_anfrage_zurueck('oft');
    }
    set_transient($schluessel, $bisher + 1, HOUR_IN_SECONDS);

    $name = mb_substr($name, 0, 120);
    $telefon = mb_substr($telefon, 0, 60);
    $vorhaben = mb_substr($vorhaben, 0, 5000);

    $text = "Neue Anfrage über die Website\n\n"
        . "Name: {$name}\n"
        . "E-Mail: {$email}\n"
        . 'Telefon: ' . ($telefon !== '' ? $telefon : '–') . "\n"
        . 'Foto: ' . ($foto !== [] ? 'im Anhang' : 'keins') . "\n\n"
        . "Vorhaben:\n{$vorhaben}\n\n"
        . "Antworten Sie einfach auf diese E-Mail, die Antwort geht an {$email}.\n";

    $empfaenger = tmv_anfrage_empfaenger();
    $kopfzeilen = [
        'Content-Type: text/plain; charset=UTF-8',
        'From: Naturholzhandwerk Website <' . $empfaenger . '>',
        'Reply-To: ' . str_replace(['"', '<', '>', ','], '', $name) . ' <' . $email . '>',
    ];

    $gesendet = wp_mail($empfaenger, 'Anfrage von ' . $name, $text, $kopfzeilen, $foto);

    tmv_anfrage_zurueck($gesendet ? 'ok' : 'fehler');
}
add_action('admin_post_nopriv_tmv_anfrage', 'tmv_anfrage_verarbeiten');
add_action('admin_post_tmv_anfrage', 'tmv_anfrage_verarbeiten');
