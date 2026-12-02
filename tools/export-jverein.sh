#!/usr/bin/env bash
# Exports members, membership groups, address types, properties and additional fields from a JVerein H2 database
# (old 1.4.x file format) into CSV files for `php artisan jverein:import`.
#
#   tools/export-jverein.sh /path/to/jverein.mv.db [output-dir]
#
# Needs Java and the H2 1.4.200 jar (path via H2_JAR, default tools/h2-1.4.200.jar):
#   curl -LO --output-dir tools https://repo1.maven.org/maven2/com/h2database/h2/1.4.200/h2-1.4.200.jar
#
# The original database file is never opened: a copy in a temp dir is used.
# The CSV files contain personal data. Keep them out of deploy.zip and delete them after the import.
set -euo pipefail

SRC="${1:?Usage: $0 /path/to/jverein.mv.db [output-dir]}"
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
OUT="$(mkdir -p "${2:-$APP_DIR/jverein-export}" && cd "${2:-$APP_DIR/jverein-export}" && pwd)"
H2_JAR="${H2_JAR:-$APP_DIR/tools/h2-1.4.200.jar}"
H2_USER="${H2_USER:-jverein}"
H2_PASSWORD="${H2_PASSWORD:-jverein}"

[ -f "$SRC" ] || { echo "Database file not found: $SRC" >&2; exit 1; }
[ -f "$H2_JAR" ] || { echo "H2 jar not found: $H2_JAR (see header of this script)" >&2; exit 1; }
command -v java >/dev/null || { echo "Java is required" >&2; exit 1; }

WORK="$(mktemp -d)"
trap 'rm -rf "$WORK"' EXIT
cp "$SRC" "$WORK/jverein.mv.db"

csv() { # csv <file> <select>
    echo "CALL CSVWRITE('$OUT/$1', '$2', 'charset=UTF-8 fieldSeparator=;');"
}

{
    csv adresstyp.csv "SELECT id, bezeichnung, bezeichnungplural AS bezeichnung_plural, jvereinid AS jverein_id FROM adresstyp ORDER BY id"
    csv eigenschaftgruppe.csv "SELECT id, bezeichnung, pflicht, max1, name FROM eigenschaftgruppe ORDER BY id"
    csv eigenschaft.csv "SELECT id, eigenschaftgruppe AS eigenschaftgruppe_id, bezeichnung, name FROM eigenschaft ORDER BY id"
    csv eigenschaften.csv "SELECT mitglied AS mitglied_id, eigenschaft AS eigenschaft_id FROM eigenschaften ORDER BY mitglied, eigenschaft"
    csv felddefinition.csv "SELECT id, name, label, datentyp, laenge FROM felddefinition ORDER BY id"
    csv zusatzfelder.csv "SELECT id, mitglied AS mitglied_id, felddefinition AS zusatzfeld_id, feld, felddatum, feldganzzahl, feldwaehrung, feldjanein FROM zusatzfelder ORDER BY id"
    csv beitragsgruppe.csv "SELECT id, bezeichnung, betrag, beitragsart, notiz FROM beitragsgruppe ORDER BY id"
    csv mitglied.csv "SELECT id, externemitgliedsnummer AS externe_mitgliedsnummer, adresstyp AS adresstyp_id, personenart, anrede, titel, name, vorname, adressierungszusatz, strasse, plz, ort, staat, zahlungsweg, zahlungsrhytmus AS zahlungsrhythmus, zahlungstermin, mandatdatum AS mandat_datum, mandatversion AS mandat_version, mandatsequence AS mandat_sequence, mandatid AS mandat_id, bic, iban, kontoinhaber, ktoipersonenart AS ktoi_personenart, ktoianrede AS ktoi_anrede, ktoititel AS ktoi_titel, ktoiname AS ktoi_name, ktoivorname AS ktoi_vorname, ktoistrasse AS ktoi_strasse, ktoiadressierungszusatz AS ktoi_adressierungszusatz, ktoiplz AS ktoi_plz, ktoiort AS ktoi_ort, ktoistaat AS ktoi_staat, ktoiemail AS ktoi_email, ktoigeschlecht AS ktoi_geschlecht, geburtsdatum, geschlecht, telefonprivat AS telefon_privat, telefondienstlich AS telefon_dienstlich, handy, email, leitwegid AS leitweg_id, eintritt, beitragsgruppe AS beitragsgruppe_id, individuellerbeitrag AS individueller_beitrag, austritt, kuendigung, sterbetag, vermerk1, vermerk2, eingabedatum, letzteaenderung AS letzte_aenderung FROM mitglied ORDER BY id"
} > "$WORK/export.sql"

java -cp "$H2_JAR" org.h2.tools.RunScript \
    -url "jdbc:h2:$WORK/jverein" -user "$H2_USER" -password "$H2_PASSWORD" \
    -script "$WORK/export.sql" >/dev/null

echo "Exported to $OUT:"
wc -l "$OUT"/*.csv
echo "Next: php artisan jverein:import $OUT"
