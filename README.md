# Tischlermeister Völkel – WordPress

Dieses Repo entspricht dem Ordner `wp-content/` auf dem Server.
Enthalten sind nur das eigene Theme (`themes/tischlermeister-voelkel/`) und eigene `mu-plugins/`.

Deploy: Jeder Push auf `main` lädt den Stand per FTPS zu All-Inkl hoch (GitHub Action).
Der FTP-Benutzer ist auf `wp-content/` beschränkt. Auf dem Server wird nie etwas gelöscht.

Benötigte Repo-Secrets: `FTP_SERVER`, `FTP_USER`, `FTP_PASS`.
Bilder und Uploads laufen nicht über Git, sondern über die WordPress-Mediathek.
