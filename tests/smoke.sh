#!/usr/bin/env bash
# Test de fumée HTTP. À lancer depuis site/ : serveur démarré, base installée (--demo).
# Usage : BASE_URL=http://localhost:8080 bash tests/smoke.sh
BASE_URL="${BASE_URL:-http://localhost:8080}"
JAR="$(mktemp)"
TMP="$(mktemp -d)"
OK=0; KO=0
trap 'rm -rf "$JAR" "$TMP"' EXIT

ok()  { OK=$((OK+1)); echo "  OK   $1"; }
ko()  { KO=$((KO+1)); echo "  KO   $1"; }
check() { if [ "$2" = "1" ]; then ok "$1"; else ko "$1"; fi; }

# code HTTP d'un GET (avec cookie jar)
code() { curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" "$BASE_URL$1"; }
# corps d'un GET
body() { curl -s -b "$JAR" -c "$JAR" "$BASE_URL$1"; }
# extrait le premier jeton _csrf d'une page
csrf() { grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//'; }
has() { grep -q -- "$2" <<<"$1" && echo 1 || echo 0; }

echo "== Pages publiques ($BASE_URL)"
H="$(body /)"
check "GET / 200" "$([ "$(code /)" = 200 ] && echo 1 || echo 0)"
check "accueil contient « Phone Store »" "$(has "$H" 'Phone Store')"
check "GET /catalogue 200" "$([ "$(code /catalogue)" = 200 ] && echo 1 || echo 0)"
check "GET /telephones 200" "$([ "$(code /telephones)" = 200 ] && echo 1 || echo 0)"
Q="$(body '/catalogue?q=%27%22%3Cscript%3E')"
check "recherche piégée 200" "$([ "$(code '/catalogue?q=%27%22%3Cscript%3E')" = 200 ] && echo 1 || echo 0)"
check "pas de <script> reflété brut" "$(grep -qi '<script>' <<<"$Q" && echo 0 || echo 1)"

CAT="$(body /catalogue)"
SLUG="$(grep -o '/produit/[a-z0-9-]*' <<<"$CAT" | head -1 | sed 's#/produit/##')"
check "slug produit trouvé dans le catalogue" "$([ -n "$SLUG" ] && echo 1 || echo 0)"
if [ -n "$SLUG" ]; then
  check "GET /produit/$SLUG 200" "$([ "$(code "/produit/$SLUG")" = 200 ] && echo 1 || echo 0)"
fi
check "GET /page-inexistante 404" "$([ "$(code /page-inexistante)" = 404 ] && echo 1 || echo 0)"

HEAD="$(curl -s -D - -o /dev/null "$BASE_URL/")"
check "en-tête Content-Security-Policy" "$(grep -qi '^content-security-policy:' <<<"$HEAD" && echo 1 || echo 0)"
check "en-tête X-Frame-Options" "$(grep -qi '^x-frame-options:' <<<"$HEAD" && echo 1 || echo 0)"

echo "== Parcours commande"
if [ -n "$SLUG" ]; then
  PAGE="$(body "/produit/$SLUG")"
  TOKEN="$(csrf <<<"$PAGE")"
  PID="$(grep -o 'name="product_id" value="[0-9]*"' <<<"$PAGE" | head -1 | grep -o '[0-9]*')"
  check "csrf + product_id extraits de la fiche" "$([ -n "$TOKEN" ] && [ -n "$PID" ] && echo 1 || echo 0)"

  C="$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" --data-urlencode "_csrf=$TOKEN" --data "product_id=$PID&quantity=1" "$BASE_URL/panier/ajouter")"
  check "POST /panier/ajouter redirige (3xx)" "$([[ "$C" =~ ^30 ]] && echo 1 || echo 0)"
  PAN="$(body /panier)"
  check "GET /panier contient le produit" "$(has "$PAN" "/produit/$SLUG")"

  FORM="$(body /commande)"
  TOKEN="$(csrf <<<"$FORM")"
  check "GET /commande 200 avec csrf" "$([ -n "$TOKEN" ] && echo 1 || echo 0)"
  # cases à cocher (consentement) détectées dans la vue
  CHECKS=()
  while read -r n; do [ -n "$n" ] && CHECKS+=(--data-urlencode "$n=1"); done < <(grep -o '<input[^>]*type="checkbox"[^>]*>' <<<"$FORM" | grep -o 'name="[^"]*"' | sed 's/name="//;s/"$//')
  LOC="$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -b "$JAR" -c "$JAR" \
    --data-urlencode "_csrf=$TOKEN" \
    --data-urlencode "customer_name=Client Test" \
    --data-urlencode "customer_phone=074399839" \
    --data-urlencode "delivery_mode=livraison-akanda-owendo" \
    --data-urlencode "delivery_quartier=Akanda" --data-urlencode "delivery_reperes=Pres du marche" \
    --data-urlencode "payment_method=airtel" \
    "${CHECKS[@]}" "$BASE_URL/commande")"
  RURL="$(awk '{print $2}' <<<"$LOC")"
  check "POST /commande redirige vers /commande/recue/<token>" "$([[ "$RURL" == */commande/recue/* ]] && echo 1 || echo 0)"
  if [[ "$RURL" == */commande/recue/* ]]; then
    RPATH="/commande/recue/${RURL##*/commande/recue/}"
    REC="$(body "$RPATH")"
    check "page reçue 200" "$([ "$(code "$RPATH")" = 200 ] && echo 1 || echo 0)"
    check "page reçue contient « PS- »" "$(has "$REC" 'PS-')"
    NUM="$(grep -o 'PS-[0-9]\{4\}-[0-9]\{4\}' <<<"$REC" | head -1)"
    RT="$(csrf <<<"$REC")"
    C="$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" --data-urlencode "_csrf=$RT" --data-urlencode "payment_reference=SMOKE123" "$BASE_URL$RPATH/reference")"
    check "POST référence de paiement (3xx ou 200)" "$([[ "$C" =~ ^(30|200) ]] && echo 1 || echo 0)"
    check "page reçue : phrase de suivi" "$(has "$REC" 'tu pourras suivre ta commande')"
    check "page reçue : frise d'avancement" "$(has "$REC" 'class="frise"')"
    RH="$(curl -s -D - -o /dev/null -b "$JAR" "$BASE_URL$RPATH")"
    check "page reçue : Referrer-Policy no-referrer" "$(grep -qi '^referrer-policy: no-referrer' <<<"$RH" && echo 1 || echo 0)"
  fi
fi

echo "== Suivi de commande"
SUI="$(body /suivi)"
check "GET /suivi 200" "$([ "$(code /suivi)" = 200 ] && echo 1 || echo 0)"
check "/suivi noindex" "$(has "$SUI" 'noindex')"
check "pied de page : lien « Suivre ma commande »" "$(has "$(body /)" '/suivi')"
ST="$(csrf <<<"$SUI")"
R="$(curl -s -b "$JAR" -c "$JAR" --data-urlencode "_csrf=$ST" --data-urlencode "order_number=PS-1999-9999" --data-urlencode "phone=074000000" "$BASE_URL/suivi")"
check "POST /suivi inconnu => message générique" "$(has "$R" 'Aucune commande ne correspond')"
if [ -n "${NUM:-}" ]; then
  R="$(curl -s -b "$JAR" -c "$JAR" --data-urlencode "_csrf=$ST" --data-urlencode "order_number=$NUM" --data-urlencode "phone=074000001" "$BASE_URL/suivi")"
  check "POST /suivi mauvais téléphone => même message" "$(has "$R" 'Aucune commande ne correspond')"
  LOWER="$(tr 'A-Z-' 'a-z ' <<<"$NUM")"
  LOC="$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -b "$JAR" -c "$JAR" --data-urlencode "_csrf=$ST" --data-urlencode "order_number=$LOWER" --data-urlencode "phone=+241 74 39 98 39" "$BASE_URL/suivi")"
  check "POST /suivi n° + téléphone => /commande/recue/<token>" "$([[ "$LOC" == 30*/commande/recue/* ]] && echo 1 || echo 0)"
fi
C="$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" --data 'order_number=PS-1999-9999&phone=074000000' "$BASE_URL/suivi")"
check "POST /suivi sans _csrf => 419" "$([ "$C" = 419 ] && echo 1 || echo 0)"

C="$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" --data 'product_id=1&quantity=1' "$BASE_URL/panier/ajouter")"
check "POST sans _csrf => 419" "$([ "$C" = 419 ] && echo 1 || echo 0)"

echo "== Administration"
C="$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' "$BASE_URL/admin")"
check "GET /admin anonyme => redirection connexion" "$([[ "$C" == 30*connexion* ]] && echo 1 || echo 0)"

CREDS="storage/admin-identifiants-demo.txt"
if [ ! -f "$CREDS" ]; then
  ko "fichier $CREDS absent (lancer depuis site/ après install --demo)"
else
  USER_="$(grep -m1 '^Identifiant' "$CREDS" | sed 's/^[^:]*:[ ]*//' | tr -d '\r')"
  PASS_="$(grep -m1 '^Mot de passe' "$CREDS" | sed 's/^[^:]*:[ ]*//' | tr -d '\r')"
  LF="$(body /admin/connexion)"
  AT="$(csrf <<<"$LF")"
  UF="$(grep -o '<input[^>]*>' <<<"$LF" | grep -v 'type="password"\|type="hidden"\|type="submit"' | grep -o 'name="[^"]*"' | head -1 | sed 's/name="//;s/"$//')"
  PF="$(grep -o '<input[^>]*type="password"[^>]*>' <<<"$LF" | grep -o 'name="[^"]*"' | head -1 | sed 's/name="//;s/"$//')"
  UF="${UF:-username}"; PF="${PF:-password}"
  C="$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" --data-urlencode "_csrf=$AT" --data-urlencode "$UF=$USER_" --data-urlencode "$PF=$PASS_" "$BASE_URL/admin/connexion")"
  check "connexion admin (3xx)" "$([[ "$C" =~ ^30 ]] && echo 1 || echo 0)"
  check "GET /admin 200" "$([ "$(code /admin)" = 200 ] && echo 1 || echo 0)"
  CMD="$(body /admin/commandes)"
  check "GET /admin/commandes 200" "$([ "$(code /admin/commandes)" = 200 ] && echo 1 || echo 0)"
  if [ -n "${NUM:-}" ]; then
    check "commandes contient le numéro $NUM" "$(has "$CMD" "$NUM")"
  fi
  check "GET /admin/produits 200" "$([ "$(code /admin/produits)" = 200 ] && echo 1 || echo 0)"
  check "GET /admin/reglages 200" "$([ "$(code /admin/reglages)" = 200 ] && echo 1 || echo 0)"
fi

echo
echo "Bilan : $OK OK, $KO KO"
[ "$KO" -eq 0 ]
