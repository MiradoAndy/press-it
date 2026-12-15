#!/bin/bash
# Non-régression de la v1 : rejoue les appels et compare les réponses à la référence.
#   tests/v1.sh --save   enregistre la référence (à faire avant de modifier le modèle)
#   tests/v1.sh          compare avec la référence (échoue si la v1 a changé d'un octet)
MODE="${1:-}"
source "$(dirname "$0")/lib-api.sh"
start_server
OUT="$WORK/out"
mkdir -p "$OUT"
API=/api/v1
NEW='{"customer_id":1,"deposit":1000,"pickup_date":"2030-01-01","lines":[{"product_id":1,"quantity":2}]}'

visitor;  call GET $API/orders;                       record 01-sans-connexion
employee
call GET $API/orders;                                  record 02-liste
call GET $API/orders/1;                                record 03-un-depot
call GET $API/orders/99999;                            record 04-introuvable
call GET $API/inconnu;                                 record 05-route-inconnue
call GET /api/v9/orders;                               record 06-version-inconnue
call POST $API/orders "$NEW";                          record 07-creation
ID=$(created_id)
call POST $API/orders '{"customer_id":1,"deposit":-5}'; record 08-validation
call POST $API/orders '[1,2]';                         record 09-corps-invalide
call PUT $API/orders/$ID "${NEW/1000/2000}";            record 10-modification
call PUT $API/orders/$ID '{"status":"processing"}';     record 11-statut
call PUT $API/orders/$ID '{"status":"collected"}';      record 12-transition-refusee
call PUT $API/orders/$ID '{"status":"cancelled"}';      record 13-annulation-refusee
call PUT $API/orders/99999 "$NEW";                     record 14-modification-introuvable
call PATCH $API/orders/$ID "$NEW";                      record 15-verbe-refuse
call DELETE $API/orders/$ID;                            record 16-suppression-employe
manager
call DELETE $API/orders/$ID;                            record 17-suppression
call GET $API/orders/$ID;                               record 18-apres-suppression
call DELETE $API/orders/$ID;                            record 19-suppression-repetee

finish v1
