#!/usr/bin/env bash
# Downloads the official e-invoice validators, pinned by version, into $1 (default ./.validators).
# Used by CI and by the local test. Licences: see VALIDATORS.md next to this script.
set -euo pipefail
DIR=${1:-.validators}
mkdir -p "$DIR"
cd "$DIR"

KOSIT_VALIDATOR=1.6.3
XRECHNUNG_CONF=2026-08-31        # XRechnung 3.0.2 configuration
PEPPOL_BIS_TAGS="3.0.22 3.1.0"   # OpenPeppol Billing 3.0 rules (3.0.22 in force, 3.1.0 newest)
MUSTANG=2.27.0                   # Mustang CLI: veraPDF PDF/A + Factur-X/ZUGFeRD XML checks
SAXON=12.7
XMLRESOLVER=5.3.3

get() { # url file
  [ -s "$2" ] || curl -fsSL --retry 3 -o "$2" "$1"
}

get "https://github.com/itplr-kosit/validator/releases/download/v${KOSIT_VALIDATOR}/validator-${KOSIT_VALIDATOR}-standalone.jar" kosit-validator.jar
get "https://github.com/itplr-kosit/validator-configuration-xrechnung/releases/download/v${XRECHNUNG_CONF}/xrechnung-3.0.2-validator-configuration-${XRECHNUNG_CONF}.zip" xrechnung-conf.zip
[ -d xrechnung ] || { mkdir xrechnung && unzip -q xrechnung-conf.zip -d xrechnung; }

get "https://github.com/ZUGFeRD/mustangproject/releases/download/core-${MUSTANG}/Mustang-CLI-${MUSTANG}.jar" mustang-cli.jar

get "https://repo1.maven.org/maven2/net/sf/saxon/Saxon-HE/${SAXON}/Saxon-HE-${SAXON}.jar" saxon.jar
get "https://repo1.maven.org/maven2/org/xmlresolver/xmlresolver/${XMLRESOLVER}/xmlresolver-${XMLRESOLVER}.jar" xmlresolver.jar
get "https://repo1.maven.org/maven2/org/xmlresolver/xmlresolver/${XMLRESOLVER}/xmlresolver-${XMLRESOLVER}-data.jar" xmlresolver-data.jar

mkdir -p iso-schematron
for f in iso_dsdl_include.xsl iso_abstract_expand.xsl iso_svrl_for_xslt2.xsl iso_schematron_skeleton_for_saxon.xsl; do
  get "https://raw.githubusercontent.com/Schematron/schematron/2020-10-01/trunk/schematron/code/$f" "iso-schematron/$f"
done

SAXON_CP="saxon.jar:xmlresolver.jar:xmlresolver-data.jar"
for tag in $PEPPOL_BIS_TAGS; do
  mkdir -p "peppol-$tag"
  for sch in PEPPOL-EN16931-UBL CEN-EN16931-UBL; do
    get "https://raw.githubusercontent.com/OpenPeppol/peppol-bis-invoice-3/${tag}/rules/sch/${sch}.sch" "peppol-$tag/$sch.sch"
    if [ ! -s "peppol-$tag/$sch.xsl" ]; then
      java -cp "$SAXON_CP" net.sf.saxon.Transform -s:"peppol-$tag/$sch.sch" -xsl:iso-schematron/iso_dsdl_include.xsl -o:"peppol-$tag/$sch.1.sch"
      java -cp "$SAXON_CP" net.sf.saxon.Transform -s:"peppol-$tag/$sch.1.sch" -xsl:iso-schematron/iso_abstract_expand.xsl -o:"peppol-$tag/$sch.2.sch"
      java -cp "$SAXON_CP" net.sf.saxon.Transform -s:"peppol-$tag/$sch.2.sch" -xsl:iso-schematron/iso_svrl_for_xslt2.xsl -o:"peppol-$tag/$sch.xsl"
    fi
  done
done
echo "validators ready in $(pwd)"
