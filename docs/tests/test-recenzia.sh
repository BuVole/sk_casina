#!/bin/bash
# Regresný test recenzií (P0-05). Spúšťať na serveri devu z adresára web/:  bash ../private/tests/test-recenzia.sh
# Dočasne nastaví autora/snímky/kritériá na 3 kasínach, overí vykreslené HTML a JSON-LD a všetko vráti späť.
A=$(ls -d ../private/stage-auth.*/curl-private | head -1)
get(){ curl -s -K "$A" --resolve dev.sk-casina.sk:443:127.0.0.1 "https://dev.sk-casina.sk$1"; }
F=0; ok(){ if [ "$1" = 1 ]; then echo "OK     $2"; else echo "CHYBA  $2"; F=$((F+1)); fi; }
T=$(wp post list --post_type=casino --name=tipsport-casino --field=ID); B=508; C=3909
SH=$(wp post meta get $B _thumbnail_id); SH2=$(wp post meta get $C _thumbnail_id)
U=$(wp user list --role=author --field=ID | head -1); UN=$(wp user get $U --field=display_name)
OLDC=$(wp post meta get $C casino_rating_customer); OLDS=$(wp post meta get $T casino_overall_rating)
wp post meta update $B sk_review_author $U >/dev/null; wp post meta update $B sk_review_shots "$SH,$SH2" >/dev/null
wp post meta delete $C casino_rating_customer >/dev/null
wp post meta update $T casino_overall_rating 4.2 >/dev/null
H=$(get /casina/tipsport-casino/)
ok $([ $(echo "$H" | grep -c "Ján Novák") = 0 ] && echo 1) "bez testovacieho autora Ján Novák"
ok $([ $(echo "$H" | grep -c 'class="skr-test"') = 0 ] && echo 1) "bez štítku test"
ok $([ $(echo "$H" | grep -c 'skr-shots') = 0 ] && echo 1) "bez snímok sa sekcia nezobrazí (žiadne makety)"
ok $(echo "$H" | grep -q "Recenziu pripravila <a href=\"#skr-autor\"><strong>Redakcia" && echo 1) "bez autora: pravdivé redakčné autorstvo"
ok $([ $(echo "$H" | grep -o '"@type":"Review"' | wc -l) = 0 ] && [ $(echo "$H" | grep -o '"@type": *"Review"' | wc -l) = 0 ] && echo 1) "JSON-LD: žiadny Review (ani pôvodný z Mercury)"
ok $([ $(echo "$H" | grep -o '"@type":"Rating"\|AggregateRating' | wc -l) = 0 ] && echo 1) "JSON-LD: žiadne hodnotenie pre hviezdičky"
ok $(echo "$H" | grep -q '"@type":"Article".*"author":{"@id":"https://dev.sk-casina.sk/#organization"}' && echo 1) "JSON-LD: Article, autor = organizácia (Yoast @id)"
ok $([ $(echo "$H" | grep -o '"@type":"Person"' | wc -l) = 0 ] && echo 1) "Yoast: bez osoby Admin v schéme"
ok $(echo "$H" | grep -q 'class="skr-score"><b>4,8</b>' && echo 1) "rozpor uložená 4.2 vs priemer 4.75: zobrazí sa priemer podľa metodiky 4,8"
ok $(echo "$H" | tr '\n' ' ' | grep -qE 'float-bar-rating.{0,1200}<span>4,8 / 5' && echo 1) "plávajúca lišta má rovnaké číslo 4,8"
ok $(wp sk-recenzia skore --format=csv | grep -q "^$T,.*ROZPOR" && echo 1) "CLI hlási ROZPOR pred opravou dát"
H=$(get /casina/fortuna-casino/)
ok $(echo "$H" | grep -q "Recenziu pripravil <a href=\"#skr-autor\"><strong>$UN" && echo 1) "vybraný autor: $UN v hlavičke"
ok $(echo "$H" | grep -q "\"author\":{\"@type\":\"Person\",\"name\":\"$UN\"" && echo 1) "JSON-LD: Article s autorom $UN"
ok $([ $(echo "$H" | grep -o 'skr-shot-img' | wc -l) = 2 ] && echo 1) "2 skutočné snímky s dátumom"
H=$(get /casina/rebuy-stars/)
ok $(echo "$H" | grep -q 'Niektoré kritériá zatiaľ nie sú ohodnotené' && echo 1) "neúplné kritériá: uložená známka, bez dopočítania"
ok $(echo "$H" | grep -q 'class="skr-score"><b>4,0</b>' && echo 1) "neúplné kritériá: zobrazené 4,0 (uložené)"
wp post meta delete $B sk_review_author >/dev/null; wp post meta delete $B sk_review_shots >/dev/null
wp post meta update $C casino_rating_customer "$OLDC" >/dev/null; wp post meta update $T casino_overall_rating "$OLDS" >/dev/null
ok $(wp sk-recenzia skore --format=csv | grep -vc "OK" | grep -q "^1$" && echo 1) "po vrátení: všetky kasína OK"
echo "VÝSLEDOK: $([ $F = 0 ] && echo 'všetko OK' || echo "$F chýb")"
