#!/bin/bash
# Outils communs à tests/v1.sh et tests/v2.sh (à charger avec « source »).
#
# Sans variable BASE, un serveur PHP jetable démarre sur une base neuve : vos données ne sont
# pas touchées et les identifiants sont les mêmes à chaque exécution.
# Avec BASE=http://localhost:8000, les appels visent votre serveur (les identifiants varient).

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
WORK="$(mktemp -d)"
PASSWORD='Pressing2026!'
SERVER_PID=''
cd "$ROOT" || exit 1

cleanup() {
  if [ -n "$SERVER_PID" ]; then kill "$SERVER_PID" 2>/dev/null; fi
  rm -rf "$WORK"
}
trap cleanup EXIT

start_server() {
  if [ -n "${BASE:-}" ]; then return; fi
  local port=$((20000 + RANDOM % 20000))
  DB_SQLITE_PATH="$(cygpath -m "$WORK" 2>/dev/null || echo "$WORK")/test.sqlite"
  export DB_SQLITE_PATH
  export APP_DEBUG=false   # pas de barre de débogage dans les réponses
  php bin/init-db.php > /dev/null || exit 1
  php -S "127.0.0.1:$port" -t public > /dev/null 2>&1 &
  SERVER_PID=$!
  BASE="http://127.0.0.1:$port"
  sleep 2
}

# as EMAIL : les appels suivants utilisent la session de ce compte (connexion à la première fois).
as() {
  JAR="$WORK/jar-$1"
  if [ -f "$JAR" ]; then return; fi
  local token
  token=$(curl -s -c "$JAR" -b "$JAR" "$BASE/login" | grep -o 'name="_csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//')
  curl -s -o /dev/null -c "$JAR" -b "$JAR" --data-urlencode "_csrf=$token" \
    --data-urlencode "email=$1" --data-urlencode "password=$PASSWORD" "$BASE/login"
}

# Comptes de démonstration (voir README)
employee()  { as employe@press-it.test; }
employee2() { as employe2@press-it.test; }
manager()   { as gestionnaire@press-it.test; }
visitor()   { JAR="$WORK/jar-visitor"; : > "$JAR"; }

# call MÉTHODE CHEMIN [CORPS_JSON] : renvoie le code dans $CODE, les en-têtes dans $WORK/headers, le corps dans $WORK/body
call() {
  local args=(-s -b "$JAR" -X "$1" -D "$WORK/headers" -o "$WORK/body" -w '%{http_code}')
  if [ -n "${3:-}" ]; then args+=(-H 'Content-Type: application/json' -d "$3"); fi
  CODE=$(curl "${args[@]}" "$BASE$2")
}

# created_id : identifiant lu dans l'en-tête Location de la dernière création
created_id() {
  grep -i '^location:' "$WORK/headers" | tr -d '\r' | sed 's#.*/##'
}

# Dates et heures : elles changent chaque jour (données de démonstration) et sont masquées.
normalize() {
  sed -E 's/"[0-9]{4}-[0-9]{2}-[0-9]{2}( [0-9:]{8})?"/"<date>"/g'
}

# record NOM : range code, type de contenu, adresse créée et corps de la dernière réponse dans $OUT/NOM
record() {
  {
    echo "code: $CODE"
    echo "type: $(grep -i '^content-type:' "$WORK/headers" | tr -d '\r' | sed 's/^[^:]*: *//' | head -1)"
    echo "location: $(grep -i '^location:' "$WORK/headers" | tr -d '\r' | sed 's/^[^:]*: *//' | head -1)"
    normalize < "$WORK/body"
    echo
  } > "$OUT/$1"
}

# finish VERSION : --save enregistre la référence ; sinon compare avec elle
finish() {
  local reference="$ROOT/tests/reference/$1"
  if [ "${MODE:-}" = "--save" ]; then
    rm -rf "$reference"
    mkdir -p "$reference"
    cp "$OUT"/* "$reference"/
    echo "Référence $1 enregistrée : $(ls "$OUT" | wc -l) réponses dans tests/reference/$1/"
    return 0
  fi
  if diff -ru "$reference" "$OUT"; then
    echo "OK : les $(ls "$OUT" | wc -l) réponses de la $1 sont identiques à la référence."
  else
    echo "ÉCHEC : la $1 a changé (voir les différences ci-dessus)."
    return 1
  fi
}
