#!/usr/bin/env bash
# Runs the official validators over a samples folder written by bin/make-samples.php (or exported from a shop).
#   peppol/*.xml         OpenPeppol BIS Billing 3.0 schematrons (PEPPOL-EN16931-UBL + CEN-EN16931-UBL), every pinned tag
#   xrechnung-ubl/*.xml  KoSIT validator + XRechnung 3.0.2 configuration
#   xrechnung-cii/*.xml  KoSIT validator + XRechnung 3.0.2 configuration
#   facturx/*.pdf        Mustang (veraPDF PDF/A-3 + Factur-X/ZUGFeRD XML schema and EN 16931 schematron)
# Usage: bin/validate.sh <samples-dir> <validators-dir>. Exit code 1 if any file fails.
set -uo pipefail
S=${1:?samples dir}; V=${2:?validators dir}
S=$(cd "$S" && pwd); V=$(cd "$V" && pwd)
CP="$V/saxon.jar:$V/xmlresolver.jar:$V/xmlresolver-data.jar"
REPORTS="$S/reports"; mkdir -p "$REPORTS"
fail=0; total=0

for f in "$S"/peppol/*.xml; do
  [ -e "$f" ] || continue
  for dir in "$V"/peppol-*; do
    tag=${dir##*/peppol-}
    for sch in CEN-EN16931-UBL PEPPOL-EN16931-UBL; do
      total=$((total+1))
      out="$REPORTS/$(basename "$f" .xml).peppol-$tag.$sch.svrl"
      java -cp "$CP" net.sf.saxon.Transform -s:"$f" -xsl:"$dir/$sch.xsl" -o:"$out" 2>"$out.err"
      fatal=$(grep -c 'flag="fatal"' "$out" 2>/dev/null || true)
      if [ ! -s "$out" ] || [ "$fatal" != "0" ]; then
        fail=$((fail+1)); echo "FAIL peppol $tag $sch $(basename "$f") ($fatal fatal)"
        grep -A3 'flag="fatal"' "$out" | grep -o '<svrl:text>[^<]*' | sed 's/<svrl:text>/    /' | head -10
      else
        warn=$(grep -c 'flag="warning"' "$out" || true)
        echo "ok   peppol $tag $sch $(basename "$f") (warnings: $warn)"
      fi
    done
  done
done

for kind in xrechnung-ubl xrechnung-cii; do
  ls "$S/$kind"/*.xml >/dev/null 2>&1 || continue
  out="$REPORTS/$kind"; mkdir -p "$out"
  java -jar "$V/kosit-validator.jar" -s "$V/xrechnung/scenarios.xml" -r "$V/xrechnung" -o "$out" "$S/$kind"/*.xml > "$out/console.txt" 2>&1
  for f in "$S/$kind"/*.xml; do
    total=$((total+1)); n=$(basename "$f" .xml); rep="$out/$n-report.xml"
    if grep -q '<rep:accept' "$rep" 2>/dev/null; then echo "ok   $kind $n.xml (KoSIT: acceptable)";
    else fail=$((fail+1)); echo "FAIL $kind $n.xml (KoSIT: $(grep -o '<rep:reject\|<rep:accept' "$rep" 2>/dev/null || echo 'no report'))"
      grep -o '<rep:message[^>]*code="[^"]*"[^>]*level="error"[^>]*>[^<]*' "$rep" 2>/dev/null | sed 's/<rep:message[^>]*code="\([^"]*\)"[^>]*>/    \1: /' | head -10
      tail -5 "$out/console.txt"
    fi
  done
done

for f in "$S"/facturx/*.pdf; do
  [ -e "$f" ] || continue
  total=$((total+1)); n=$(basename "$f" .pdf); rep="$REPORTS/$n.mustang.xml"
  java -Xmx1g -jar "$V/mustang-cli.jar" --no-notices --action validate --source "$f" > "$rep" 2>"$rep.err"
  if grep -q '<summary status="valid"/>' "$rep"; then echo "ok   facturx $n.pdf (Mustang/veraPDF: valid)";
  else fail=$((fail+1)); echo "FAIL facturx $n.pdf"; grep -o '<error[^>]*>[^<]*' "$rep" | head -10; grep -o 'clause="[^"]*"[^>]*' "$rep" | head -5; fi
done

echo "$((total-fail))/$total checks passed"
[ "$fail" = 0 ]
