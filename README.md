# Betlémské světlo – rozpis rozdávání

WordPress plugin pro skautchlumec.cz: vedoucí oddílů zapisují, které dítě
(přezdívka) rozdává Betlémské světlo v jaké hodině. Nahrazuje dosavadní
Excel — řádky jsou hodinové sloty, sloupce „Vedoucí“ a oddíly.

## Instalace

1. Plugin je v `wp-content/plugins/betlemske-svetlo/` a nasazuje se
   automaticky po mergi do `main` (viz **Deploy**).
2. Aktivuj ho v administraci — při aktivaci se založí tabulka
   `{prefix}bs_zapisy` a výchozí nastavení ročníku 2026.
3. Vlož na stránku (Elementor widget Shortcode) `[betlemske_svetlo]`.
4. Zkontroluj **Nastavení → Betlémské světlo**.

## Přístup

- Rozpis vidí a upravují jen přihlášení s oprávněním `edit_posts`
  (autor a vyšší). Nepřihlášení vidí hlášku s odkazem na `/prihlasit/`,
  přihlášení bez oprávnění hlášku, že k rozpisu nemají přístup.
- Kdokoli oprávněný může přidat, upravit i smazat jakýkoli zápis. U zápisu
  se ukládá, kdo ho vytvořil (tooltip štítku).
- Nastavení smí měnit jen administrátor (`manage_options`).

## Ovládání

- **+** v buňce otevře pole; Enter uloží a pole nechá otevřené pro další
  jméno, Esc zavře. Víc jmen najednou oddělit čárkou (nebo středníkem).
  Text v závorce na konci jména je poznámka: `Péťa (do 10:30)`.
- Klik na štítek přepne **nejisté** (otazník, světlejší), dvojklik nebo ✎
  přejmenuje (✎ je na dotykových zařízeních vidět vždy, protože tam
  dvojklik nefunguje spolehlivě), × smaže po potvrzení přímo ve štítku.
- Součty: dětí a vedoucích v každé hodině, za každý sloupec a celkem.
  Nejistá jména dětí se počítají a v závorce se ukazuje, kolik z nich je
  nejistých. Hodina se zvýrazní, když má méně **jistých** dětí než práh
  z nastavení (výchozí 3, 0 = vypnuto). Tooltip součtu sloupce ukazuje
  i počet různých jmen.
- Pod 700 px šířky se místo tabulky ukazují karty po hodinách.
- **Export CSV** — UTF-8 s BOM, oddělovač středník (český Excel ho otevře
  dvojklikem). Nejistá jména mají `(?)`, poznámky `[…]`.
- **Tisk** — jen rozpis, A4 na šířku, bez ovládacích prvků.
- Po návratu do záložky prohlížeče se rozpis sám načte znovu (změny
  ostatních vedoucích), pokud zrovna nic nepíšeš.

## Ročníky

Nastavení (datum, místo, poznámka, práh, hodiny, sloupce) se ukládá
zvlášť pro každý ročník v option `bs_rocniky`; zápisy mají sloupec
`rocnik`. Rok z data v nastavení určuje **aktuální ročník** — jen do něj
se zapisuje. Změnou data na další rok (např. `2027-12-19`) začne nový
prázdný rozpis s kopií hodin a sloupců; starší ročníky jsou v rozpisu
dostupné přes výběr **Ročník** jen pro čtení (i s exportem a tiskem).

Hodiny a sloupce mají stabilní interní klíče, takže přejmenování sloupce
nebo posun času hodiny zápisy zachová. Hodinu nebo sloupec, které mají
zápisy, nejde smazat.

## Data a odinstalace

Tabulka `{prefix}bs_zapisy`: `id, rocnik, slot, oddil, prezdivka, nejiste,
poznamka, created_by, created_at, updated_at`. Schéma se zakládá
`dbDelta` při aktivaci a také automaticky po deployi, když se změní
`BS_DB_VERZE` (deploy plugin znovu neaktivuje).

Při smazání pluginu se data **nemažou**, pokud admin v nastavení výslovně
nezaškrtne „Při smazání pluginu smazat i všechny zápisy…“.

## Cache

Stránka se shortcodem posílá `nocache_headers()` a nastavuje
`DONOTCACHEPAGE` (WP Super Cache). Hlavičky se posílají už na
`template_redirect` (hledá se shortcode v obsahu i v `_elementor_data`),
protože při vykreslení shortcodu už jsou hlavičky odeslané.

## Deploy

Stejně jako Skautská burza: po pushi do `main` GitHub Actions zavolá
`https://skautchlumec.cz/wp-content/plugins/betlemske-svetlo/deploy-webhook.php`
s hlavičkami `X-Deploy-Token` (secret `DEPLOY_SECRET` tohoto repa)
a `X-Deploy-Sha`. Webhook stáhne podle stromu repa všechny soubory kromě
sebe, `CLAUDE.md`, `.gitignore` a `.github/`.

`deploy-webhook.php` má v repu jen `CHANGE_ME` (= webhook vypnutý). Na
server se nahrává ručně přes FTP do
`/public_html/wp-content/plugins/betlemske-svetlo/` se skutečným tokenem.
