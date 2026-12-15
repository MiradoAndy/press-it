#!/bin/bash
# Réponses de la v2 : rejoue les appels et compare avec la référence.
#   tests/v2.sh --save   enregistre la référence
#   tests/v2.sh          compare avec la référence
MODE="${1:-}"
source "$(dirname "$0")/lib-api.sh"
start_server
OUT="$WORK/out"
mkdir -p "$OUT"
API=/api/v2
NEW='{"customer_id":1,"deposit":1000,"pickup_date":"2030-01-01","lines":[{"product_id":1,"quantity":2}]}'

visitor;  call GET $API/orders;                          record 01-sans-connexion
employee
call GET $API/orders;                                     record 02-liste-page-1
call GET "$API/orders?page=2&limite=5";                   record 03-pagination
call GET "$API/orders?statut=ready&limite=3";             record 04-filtre-statut
call GET "$API/orders?statut=pending&limite=2";           record 05-filtre-groupe
call GET "$API/orders?statut=inconnu";                    record 06-filtre-invalide
call GET "$API/orders?page=999";                          record 07-page-vide
call GET "$API/orders?limite=1000";                       record 08-limite-bornee
call GET $API/orders/1;                                   record 09-un-depot
call GET $API/orders/99999;                               record 10-introuvable
call GET $API/inconnu;                                    record 11-route-inconnue
call POST $API/orders "$NEW";                             record 12-creation
ID=$(created_id)
call POST $API/orders '{"customer_id":1,"deposit":-5}';   record 13-validation-par-champ
call PUT $API/orders/$ID '{"status":"processing"}';       record 14-statut
call PUT $API/orders/$ID '{"status":"collected"}';        record 15-transition-refusee
call PATCH $API/orders/$ID "$NEW";                        record 16-verbe-refuse
manager
call DELETE $API/orders/$ID;                              record 17-suppression
call GET $API/orders/$ID;                                 record 18-apres-suppression

finish v2
