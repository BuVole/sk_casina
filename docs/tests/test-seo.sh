#!/bin/bash
# SEO kontroly (P1-07) na deve. Spúšťať z web/:  bash ../private/tests/test-seo.sh
A=$(ls -d ../private/stage-auth.*/curl-private | head -1)
G(){ curl -s -K "$A" --resolve dev.sk-casina.sk:443:127.0.0.1 "$@"; }
F=0; ok(){ if [ "$1" = 1 ]; then echo "OK     $2"; else echo "CHYBA  $2"; F=$((F+1)); fi; }
B=https://dev.sk-casina.sk
c=$(G -o /dev/null -w "%{http_code}" $B/our-story/); ok $([ "$c" = 410 ] && echo 1) "/our-story/ → $c (demo stránka 410)"
SM=$(G $B/page-sitemap.xml); echo "  page-sitemap: $(echo "$SM" | grep -c '<loc>') URL"
ok $([ $(echo "$SM" | grep -cE 'our-story|our-services|contact-us|global-styles|post-shortcodes|casinos-archive-template') = 0 ] && echo 1) "sitemap stránok bez demo stránok"
ok $(echo "$SM" | grep -q "<loc>$B/</loc>" && echo 1) "sitemap stránok obsahuje úvod"
BS=$(G $B/bonus-sitemap.xml); echo "  bonus-sitemap: $(echo "$BS" | grep -c '<loc>') URL"
FEST=$(wp post list --post_type=bonus --name=kasino-fest-2025-az-140-fs-pocas-celeho-tyzdna --field=ID)
ok $([ -n "$FEST" ] && [ "$(wp eval "echo sk_bonus_is_expired((int) $FEST)?1:0;" 2>/dev/null)" = 1 ] && echo 1) "Kasíno FEST 2025 je prošlý (platnosť $(wp post meta get $FEST bonus_valid_date))"
ok $([ $(echo "$BS" | grep -c kasino-fest-2025) = 0 ] && echo 1) "Kasíno FEST 2025 nie je v sitemape bonusov"
H=$(G $B/bonus/kasino-fest-2025-az-140-fs-pocas-celeho-tyzdna/); ok $(echo "$H" | grep -q "<meta name='robots' content='noindex" && echo 1) "detail Kasíno FEST 2025 má noindex"
echo "  bonusy: $(wp sk-bonus prehlad | head -1)"
for u in /online-kasina/ /promo-akcie/free-spiny/ /casina/tipsport-casino/ /novinky/ /; do n=$(G $B$u | grep -c '<h1'); ok $([ "$n" = 1 ] && echo 1) "$u má jeden H1 ($n)"; done
ok $(G $B/novinky/ | grep -q '<meta name="description" content="Novinky' && echo 1) "/novinky/ má meta description"
T=$(G $B/casina/tipsport-casino/); ok $([ $(echo "$T" | grep -c '"name":"Admin"') = 0 ] && echo 1) "Tipsport: v schéme nie je autor Admin"
ok $(echo "$T" | grep -qE '"datePublished":"20[0-9]{2}-[0-9]{2}-[0-9]{2}T' && echo 1) "Tipsport: dátumy v ISO formáte"
for p in "casinos /online-kasina/" "novinky/blog /novinky/"; do set -- $p; r=$(G -o /dev/null -w "%{http_code} %{redirect_url}" $B/$1/); n=$(G -L -o /dev/null -w "%{num_redirects} %{http_code}" $B/$1/); ok $([ "$r" = "301 $B$2" ] && [ "$n" = "1 200" ] && echo 1) "/$1/ → 301 $2 jedným krokom ($n)"; done
c=$(G -o /dev/null -w "%{http_code}" $B/neexistuje-xyz/); ok $([ "$c" = 404 ] && echo 1) "neexistujúca adresa → $c"
ok $(G -D - -o /dev/null $B/ | grep -qi '^x-robots-tag: noindex' || G $B/ | grep -q "content='noindex" && echo 1) "dev má noindex"
ok $(grep -q "sk_seo_host" ../web/wp-content/mu-plugins/sk-seo.php 2>/dev/null || grep -q sk_seo_host wp-content/mu-plugins/sk-seo.php && echo 1) "noindex devu je oddelený (sk-staging-safeguards), SEO modul sa riadi doménou"
echo "VÝSLEDOK: $([ $F = 0 ] && echo 'všetko OK' || echo "$F chýb")"
