
#!/bin/bash

set -euo pipefail

PROJECT="$HOME/Projekte/holzarten-katalog"
SOURCE="$PROJECT/plugin"
MAIN_FILE="$SOURCE/holzkatalog.php"
README_FILE="$SOURCE/readme.txt"

ZIP="$PROJECT/holzarten-katalog-plugin.zip"
WP_ZIP="$PROJECT/holzarten-katalog-wordpress.zip"

TARGET="$HOME/Local Sites/Holzurne/app/public/wp-content/plugins/holzarten-katalog"

VERSION="${1:-}"
RELEASE=false

# --------------------------------------------------
# Parameter prüfen
# --------------------------------------------------

if [[ $# -gt 1 ]]; then
    echo "Aufruf:"
    echo "  ./deploy.sh"
    echo "  ./deploy.sh 0.6.6"
    exit 1
fi

if [[ -n "$VERSION" ]]; then

    if [[ ! "$VERSION" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
        echo "FEHLER: Ungültige Versionsnummer: $VERSION"
        exit 1
    fi

    RELEASE=true
    TAG="v$VERSION"

fi

cd "$PROJECT"

# --------------------------------------------------
# Projekt prüfen
# --------------------------------------------------

if [[ ! -f "$MAIN_FILE" ]]; then
    echo "FEHLER: Plugin-Hauptdatei nicht gefunden:"
    echo "$MAIN_FILE"
    exit 1
fi

if [[ ! -f "$README_FILE" ]]; then
    echo "FEHLER: readme.txt nicht gefunden."
    exit 1
fi

if [[ ! -d "$SOURCE/plugin-update-checker" ]]; then
    echo "FEHLER: Plugin Update Checker fehlt."
    exit 1
fi

# Nur auf main arbeiten
if [[ "$(git branch --show-current)" != "main" ]]; then
    echo "FEHLER: Bitte zuerst auf den Branch main wechseln."
    exit 1
fi

# --------------------------------------------------
# Release-Prüfungen
# --------------------------------------------------

if [[ "$RELEASE" == true ]]; then

    if ! gh auth status >/dev/null 2>&1; then
        echo "FEHLER: GitHub CLI ist nicht angemeldet."
        exit 1
    fi

    echo "Remote-Tags aktualisieren ..."

    git fetch origin --tags

    # Lokalen Tag prüfen
    if git rev-parse "$TAG" >/dev/null 2>&1; then
        echo "FEHLER: Git-Tag $TAG existiert bereits."
        exit 1
    fi

    # Remote-Tag prüfen
    if git ls-remote --exit-code --tags origin "refs/tags/$TAG" \
        >/dev/null 2>&1; then
        echo "FEHLER: Git-Tag $TAG existiert bereits auf GitHub."
        exit 1
    fi

    # GitHub-Release prüfen
    if gh release view "$TAG" >/dev/null 2>&1; then
        echo "FEHLER: GitHub-Release $TAG existiert bereits."
        exit 1
    fi

    echo "1. Versionsnummer auf $VERSION setzen ..."

    # Plugin-Header und Versionskonstante aktualisieren
    VERSION="$VERSION" perl -i -pe '
        s/^ \* Version: .*/ * Version: $ENV{VERSION}/;
        s/define\('\''HOLZKATALOG_VERSION'\'', '\''[^'\'']+'\''\);/define('\''HOLZKATALOG_VERSION'\'', '\''$ENV{VERSION}'\'');/
    ' "$MAIN_FILE"

    # Stable tag in readme.txt aktualisieren
    VERSION="$VERSION" perl -i -pe '
        s/^Stable tag: .*/Stable tag: $ENV{VERSION}/;
    ' "$README_FILE"

    # Änderungen überprüfen
    if ! grep -q "Version: $VERSION" "$MAIN_FILE"; then
        echo "FEHLER: Plugin-Header konnte nicht aktualisiert werden."
        exit 1
    fi

    if ! grep -q "HOLZKATALOG_VERSION', '$VERSION'" "$MAIN_FILE"; then
        echo "FEHLER: HOLZKATALOG_VERSION konnte nicht aktualisiert werden."
        exit 1
    fi

    if ! grep -q "^Stable tag: $VERSION$" "$README_FILE"; then
        echo "FEHLER: Stable tag konnte nicht aktualisiert werden."
        exit 1
    fi

    echo "Versionsangaben aktualisiert:"
    echo "  Plugin:      $VERSION"
    echo "  Stable tag:  $VERSION"

else

    echo "Entwicklungs-Deployment ohne Release."

fi

# --------------------------------------------------
# ES6-Module erzeugen
# --------------------------------------------------

echo "2. ES6-Module bauen ..."

if [[ ! -x "$PROJECT/node_modules/.bin/esbuild" ]]; then
    echo "FEHLER: esbuild ist nicht installiert."
    echo "Bitte npm install im Projektverzeichnis ausführen."
    exit 1
fi

npm run build

if [[ ! -d "$SOURCE/assets/es6" ]]; then
    echo "FEHLER: Build-Verzeichnis assets/es6 wurde nicht erzeugt."
    exit 1
fi

echo "ES6-Module erfolgreich erzeugt:"
ls -lh "$SOURCE/assets/es6/"


# --------------------------------------------------
# .gitignore aktualisieren
# --------------------------------------------------

echo "3. Gitignore prüfen ..."

for ENTRY in \
    ".DS_Store" \
    "**/.DS_Store" \
    "holzarten-katalog-plugin.zip" \
    "holzarten-katalog-wordpress.zip"
do
    if ! grep -qxF "$ENTRY" .gitignore 2>/dev/null; then
        echo "$ENTRY" >> .gitignore
    fi
done

# Bereits von Git erfasste DS_Store-Dateien aus dem Index entfernen
git ls-files -z | while IFS= read -r -d '' FILE; do

    if [[ "$FILE" == ".DS_Store" || "$FILE" == */.DS_Store ]]; then
        echo "Entferne aus Git-Tracking: $FILE"
        git rm --cached -f -- "$FILE"
    fi

done

# --------------------------------------------------
# Commit erstellen
# --------------------------------------------------

echo "4. Git-Änderungen übernehmen ..."

git add -A

if ! git diff --cached --quiet; then

    if [[ "$RELEASE" == true ]]; then
        COMMIT_MESSAGE="Release $TAG Mehr Blindfundortanzeigen"
    else
        COMMIT_MESSAGE="Development deployment"
    fi

    git commit -m "$COMMIT_MESSAGE"

else

    echo "Keine Änderungen zum Committen."

fi

# --------------------------------------------------
# Zu GitHub übertragen
# --------------------------------------------------

echo "5. Zu GitHub übertragen ..."

git push origin main

# --------------------------------------------------
# ZIP-Dateien erstellen
# --------------------------------------------------

echo "6. GitHub- und WordPress-Pakete erstellen ..."

TEMP=$(mktemp -d)
trap 'rm -rf "$TEMP"' EXIT

# --------------------------------------------------
# Lokales LocalWP-Plugin aktualisieren
# --------------------------------------------------

echo "7. Plugin nach LocalWP kopieren ..."

if [[ ! -d "$TARGET" ]]; then
    echo "FEHLER: LocalWP-Zielverzeichnis nicht gefunden:"
    echo "$TARGET"
    exit 1
fi

rsync -a --delete \
    --exclude=".DS_Store" \
    "$SOURCE/" \
    "$TARGET/"

echo "LocalWP aktualisiert:"
echo "  $TARGET"

# ..................................................
# GitHub-Paket: vollständiges Plugin
# ..................................................

mkdir -p "$TEMP/github/holzarten-katalog"

rsync -a \
    --exclude=".DS_Store" \
    --exclude=".git" \
    "$SOURCE/" \
    "$TEMP/github/holzarten-katalog/"

rm -f "$ZIP"

(
    cd "$TEMP/github"
    zip -qr "$ZIP" holzarten-katalog
)

# ..................................................
# WordPress-Paket: ohne GitHub-Updater
# ..................................................

mkdir -p "$TEMP/wordpress/holzarten-katalog"

rsync -a \
    --exclude=".DS_Store" \
    --exclude=".git" \
    --exclude="plugin-update-checker" \
    "$SOURCE/" \
    "$TEMP/wordpress/holzarten-katalog/"

# GitHub-Update-Code aus der Hauptdatei entfernen
perl -0777 -i -pe '
    s/\/\/ BEGIN GITHUB UPDATE.*?\/\/ END GITHUB UPDATE//s;
' "$TEMP/wordpress/holzarten-katalog/holzkatalog.php"

rm -f "$WP_ZIP"

(
    cd "$TEMP/wordpress"
    zip -qr "$WP_ZIP" holzarten-katalog
)

echo "Pakete erstellt:"
echo "  GitHub:    $ZIP"
echo "  WordPress: $WP_ZIP"

# --------------------------------------------------
# GitHub Release erstellen
# --------------------------------------------------

if [[ "$RELEASE" == true ]]; then

    echo "7. Git-Tag $TAG erstellen ..."

    git tag -a "$TAG" -m "Release $TAG"
    git push origin "$TAG"

    echo "8. GitHub-Release veröffentlichen ..."

    gh release create "$TAG" "$ZIP" \
        --title "$TAG" \
        --generate-notes

    echo "GitHub-Release $TAG erfolgreich erstellt."

fi

# --------------------------------------------------
# Abschluss
# --------------------------------------------------

echo
echo "----------------------------------------"

if [[ "$RELEASE" == true ]]; then
    echo "Release $TAG erfolgreich erstellt."
else
    echo "Entwicklungs-Deployment erfolgreich."
fi

echo "GitHub-ZIP:    $ZIP"
echo "WordPress-ZIP: $WP_ZIP"
echo "LocalWP:       $TARGET"
echo "----------------------------------------"
