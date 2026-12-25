#!/bin/sh
# Genera tutte le varianti dell'icona del sito a partire da un unico SVG sorgente
# (public/icon.svg). Eseguito nello stage `icon-builder` del Dockerfile: per
# aggiornare le icone basta modificare l'SVG e ricostruire l'immagine.
#
# Uso:  generate-icons.sh <svg-sorgente> <cartella-destinazione> [svg-favicon]
#       (svg-favicon: sorgente per 16/32/48 px, dove la cornice non si leggerebbe)
#
# Variabili opzionali:
#   ICON_APP_NAME  nome nel site.webmanifest      (default: Phandalverse)
#   ICON_THEME     theme_color del manifest        (default: #050507)
#   ICON_APPLE_BG  sfondo dell'apple-touch-icon    (default: #050507; iOS non gestisce la
#                  trasparenza e la riempirebbe di nero)
#   ICON_BASE_URL  prefisso URL delle icone         (default: /build/icons)
#   ICON_VERSION   versione aggiunta come ?v=... agli URL del manifest (default: nessuna)
set -eu

SRC="${1:?manca l'SVG sorgente}"
OUT="${2:?manca la cartella di destinazione}"

APP_NAME="${ICON_APP_NAME:-Phandalverse}"
THEME="${ICON_THEME:-#050507}"
APPLE_BG="${ICON_APPLE_BG:-#050507}"
BASE_URL="${ICON_BASE_URL:-/build/icons}"
QUERY="${ICON_VERSION:+?v=$ICON_VERSION}"

SMALL_SRC="${3:-$SRC}"

[ -f "$SMALL_SRC" ] || { echo "SVG favicon non trovato: $SMALL_SRC" >&2; exit 1; }
[ -f "$SRC" ] || { echo "SVG sorgente non trovato: $SRC" >&2; exit 1; }
mkdir -p "$OUT"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

# render <lato> <destinazione> [sfondo] [sorgente]
# Rasterizza l'SVG in un PNG quadrato <lato>x<lato>, centrato (le proporzioni non
# vengono deformate). Con uno sfondo diverso da "none" l'immagine viene appiattita.
render() {
    size="$1"; dest="$2"; bg="${3:-none}"; src="${4:-$SRC}"
    rsvg-convert --keep-aspect-ratio -w "$size" -h "$size" "$src" -o "$TMP/raw.png"
    if [ "$bg" = "none" ]; then
        convert "$TMP/raw.png" -background none -gravity center -extent "${size}x${size}" "PNG32:$dest"
    else
        convert "$TMP/raw.png" -background "$bg" -gravity center -extent "${size}x${size}" \
            -alpha remove -alpha off "$dest"
    fi
}

render 16  "$OUT/favicon-16x16.png" none "$SMALL_SRC"
render 32  "$OUT/favicon-32x32.png" none "$SMALL_SRC"
render 48  "$TMP/favicon-48x48.png" none "$SMALL_SRC"
render 180 "$OUT/apple-touch-icon.png" "$APPLE_BG"
render 192 "$OUT/android-chrome-192x192.png"
render 512 "$OUT/android-chrome-512x512.png"

# favicon.ico multi-risoluzione (16/32/48) per i browser che lo richiedono alla radice
convert "$OUT/favicon-16x16.png" "$OUT/favicon-32x32.png" "$TMP/favicon-48x48.png" "$OUT/favicon.ico"

cat > "$OUT/site.webmanifest" <<EOF
{
  "name": "$APP_NAME",
  "short_name": "Phandalverse",
  "icons": [
    { "src": "$BASE_URL/android-chrome-192x192.png$QUERY", "sizes": "192x192", "type": "image/png" },
    { "src": "$BASE_URL/android-chrome-512x512.png$QUERY", "sizes": "512x512", "type": "image/png" }
  ],
  "theme_color": "$THEME",
  "background_color": "#050507",
  "display": "standalone"
}
EOF

echo "Icone generate in $OUT:"
ls -l "$OUT"
