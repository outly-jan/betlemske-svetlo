# Pravidla pro práci na tomto projektu

Samostatný WordPress plugin **Betlémské světlo – rozpis rozdávání** pro web
skautchlumec.cz (slug `betlemske-svetlo`, prefix funkcí `bs_`). Struktura,
styl a nasazení vychází z pluginu `outly-jan/skautska-burza`.

## Web
- Shortcode `[betlemske_svetlo]`, jen pro uživatele s `edit_posts`
- Nastavení: Nastavení → Betlémské světlo (jen administrator)
- Rozdávání 20. 12. 2026

## Workflow
- Po každé smysluplné změně: commit → push → PR → squash merge do `main`
- Commity a PR popisky piš česky
- Při změně schématu tabulky zvyš `BS_DB_VERZE` (dbDelta se pak spustí po deployi sám)

## Před každým mergem — povinná kontrola
Před vytvořením PR vždy spusť:
```
find . -name '*.php' -not -path './.git/*' -print0 | xargs -0 -n1 php -l
```
Pokud PHP hlásí chybu, nesmíš mergovat.

## Deploy
- Po mergi do `main` se automaticky spustí GitHub Actions a zavolá
  `https://skautchlumec.cz/wp-content/plugins/betlemske-svetlo/deploy-webhook.php`
- Token je uložen v GitHub secret `DEPLOY_SECRET` tohoto repozitáře
- Soubor `deploy-webhook.php` na serveru má token nastaven ručně a webhook
  sám sebe nikdy nestahuje — změny jeho kódu je nutné nahrát na server ručně
  (FTP), nikdy v něm přes git neměň `CHANGE_ME`
- Webhook nestahuje `.github/`, `CLAUDE.md` ani sám sebe; vše ostatní v repu
  se nasadí do `wp-content/plugins/betlemske-svetlo/`
- Po mergi ověř v logu Actions, že deploy prošel a velikosti souborů
  odpovídají commitu (`git cat-file -s <sha>:<soubor>`); 522 od Cloudflare
  se opakuje automaticky
- Na FTP je správná cesta `/public_html/wp-content/plugins/betlemske-svetlo/`;
  složka `/wp-content/plugins/` mimo `public_html` je chybná, nepoužívat
