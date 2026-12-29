# Hashtagflöde

Ett lättviktigt, GDPR-säkert och tillgängligt WordPress-tillägg utvecklat av **Lentzit AB** ([lentzit.se](https://lentzit.se)).

Tillägget hämtar egna Instagram-inlägg via Metas officiella **Instagram API with Unified Login** (`graph.facebook.com/v27.0`, primärt) eller **Instagram API with Instagram Login** (`graph.instagram.com`, automatisk fallback), filtrerar på valfri hashtag (med fullt stöd för svenska `å, ä, ö`), lagrar alla bilder lokalt på din egen server och visar flödet via kortkoden `[hashtagflode]` med responsivt antal bilder och tillgänglig lightbox.

Tidigare hette tillägget **Instagramflöde** (`instagram-hashtag`). Från 1.1.0 är visningsnamnet **Hashtagflöde** och plugin-sluggen `hashtagflode`.

## Funktioner

- **0 kr i licenskostnad** — inga tredjepartstjänster, mellanhandstjänster eller prenumerationer.
- **100 % lokal bildcache (GDPR-säker)** — bilderna laddas ner till `wp-content/uploads/instagram-hashtag/` och serveras direkt från din egen server. Besökarnas webbläsare gör inga anrop till Metas servrar. Sökvägen är oförändrad från 1.0.x så befintlig cache kan återanvändas.
- **Responsivt antal bilder utan sidcache-problem** — styr antal inlägg och kolumner separat för desktop, surfplatta och mobil helt i CSS (utan `wp_is_mobile()`), så sidcache (t.ex. WP Fastest Cache, WP Rocket, LiteSpeed) fungerar felfritt.
- **Unified Login + Instagram Login** — automatisk detektering av API-läge utifrån token, med stöd för automatisk 60-dagars token-förnyelse för Instagram Login.
- **Unicode-säker hashtag-filtrering** — stöder `åäöÅÄÖ`, kommaseparerade hashtags och helordsmatchning (t.ex. `#nyhet` matchar inte `#nyheter`).
- **Krypterad token-lagring** — access token krypteras med AES-256-GCM (eller autentiserad AES-256-CBC) i databasen, visas alltid maskerad i admin och exponeras aldrig i felmeddelanden. Stöder även `define('IGHF_ACCESS_TOKEN', '...');` i `wp-config.php`. Optionsnycklar och krypteringskontext är oförändrade från 1.0.x.
- **Tillgänglig lightbox** — byggd på semantisk `<dialog>` med tangentbordsnavigering (piltangenter + `Esc`), fokusåterställning, WCAG AA-kontrast, stöd för `prefers-reduced-motion` och bläddring som enbart stegar mellan synliga kort på aktuell skärmbredd.
- **Snabb & skonsam mot temat** — CSS och JS laddas endast på sidor där kortkoden `[hashtagflode]` eller aliaset `[hashtag_instagram]` används, med isolerade `.ighf-*`-klasser, `loading="lazy"` och angivna bildmått (noll CLS).

## Krav

- WordPress 5.8 eller senare (testat upp till 7.2)
- PHP 7.4 eller senare
- Ett kostnadsfritt Instagram *Professional*-konto (Business eller Creator)

## Skärmdumpar

Utkast med exempelbilder och hashtaggen `#exempel` (inga riktiga Instagram-konton eller kundbilder):

**1. Desktop-galleri med `[hashtagflode]`**

![Desktop-galleri med [hashtagflode]](.wordpress-org/screenshot-1.png)

**2. Surfplatte-layout**

![Surfplatte-layout](.wordpress-org/screenshot-2.png)

**3. Mobil layout**

![Mobil layout](.wordpress-org/screenshot-3.png)

**4. Lightbox med synlig tangentbordsfokus**

![Lightbox med synlig tangentbordsfokus](.wordpress-org/screenshot-4.png)

**5. Inställningssidan **Inställningar → Hashtagflöde****

![Inställningssidan Inställningar → Hashtagflöde](.wordpress-org/screenshot-5.png)


## Installation

1. Ladda ner senaste `hashtagflode-x.y.z.zip` från [Releases](../../releases). Zip-filen ska innehålla mappen `hashtagflode/`.
2. Gå till **Tillägg → Lägg till nytt → Ladda upp tillägg** i WordPress-admin och välj `.zip`-filen.
3. Klicka på **Installera nu** och sedan **Aktivera tillägg**.
4. Öppna **Inställningar → Hashtagflöde** för att koppla ditt Instagram-konto och konfigurera standardvärden.

Vid vanlig uppdatering inom `hashtagflode` laddar du upp den nya `.zip`-filen på samma sätt och väljer **Ersätt nuvarande med uppladdat** — inställningar och sparad token ligger kvar.

## Uppgradera från Instagramflöde 1.0.x

1.0.x använde mappen `instagram-hashtag`. 1.1.0 är ett nytt plugin-slug (`hashtagflode`), så WordPress ser det som ett annat tillägg. Inställningar, krypterad token och lokal bildcache ligger kvar eftersom optionsnycklar, konstanter och cachemapp är oförändrade.

1. Ladda upp och installera `hashtagflode-1.1.0.zip` (mappen `hashtagflode/`), men aktivera det inte ännu om det gamla tillägget fortfarande är aktivt.
2. **Inaktivera** det gamla tillägget **Instagramflöde** (`instagram-hashtag`).
3. **Aktivera** **Hashtagflöde**.
4. Kontrollera **Inställningar → Hashtagflöde**: token, hashtag och övriga värden ska finnas kvar. Befintliga sidor med `[hashtag_instagram]` fortsätter att fungera.
5. Ta bort den gamla mappen `wp-content/plugins/instagram-hashtag/` (via **Tillägg** → **Ta bort**, eller manuellt). Avinstallera inte via det nya tillägget om du vill behålla inställningarna.

Aktivera inte båda tilläggen samtidigt.

## Snabbstart

Lägg till kortkoden `[hashtagflode]` i ett vanligt **Kortkodsblock** eller **Textblock** i WordPress eller din sidbyggare (undvik `<pre>`/`<code>`-taggar runt kortkoden):

```text
[hashtagflode hashtag="nyheter" antal="8" antal_platta="6" antal_mobil="4" kolumner="4" kolumner_platta="3" kolumner_mobil="2" bildformat="1:1"]
```

Fler exempel:

```text
[hashtagflode hashtag="nyheter, inspiration" antal="6" antal_mobil="4" kolumner="3" bildformat="4:5" visa_text="ja"]
```

```text
[hashtagflode]
```

Den äldre kortkoden `[hashtag_instagram]` fungerar fortfarande som alias.

Utelämnar du attribut används de globala standardvärdena från **Inställningar → Hashtagflöde**.

## Kortkodsparametrar

| Parameter | Standard | Beskrivning |
|---|---|---|
| `hashtag` | Standard-hashtag i inställningar | En eller flera kommaseparerade hashtags (med eller utan `#`). Lämnas båda tomma visas senaste inläggen. |
| `antal` | `8` (eller inställning) | Antal inlägg på desktop (`>= 1025 px`, 1–50). |
| `antal_platta` | Ärver `antal` (eller inställning) | Antal inlägg på surfplatta (`768–1024 px`, 0–50; `0` = ärv från `antal`). |
| `antal_mobil` | Ärver `antal_platta` (eller inställning) | Antal inlägg på mobil (`<= 767 px`, 0–50; `0` = ärv från `antal_platta`/`antal`). |
| `kolumner` | `4` | Antal kolumner på desktop (1–6). |
| `kolumner_platta` | Ärver `kolumner` | Antal kolumner på surfplatta (1–6; `0` = samma som desktop). |
| `kolumner_mobil` | `2` | Antal kolumner på mobil (1–3). |
| `bildformat` | `1:1` | Bildproportioner: `1:1`, `4:5` eller `4:3`. |
| `visa_text` | `nej` | `ja` / `nej` — kort bildtext under bilden (full text syns alltid i lightboxen). |
| `visa_knapp` | `ja` | `ja` / `nej` — visa knapp till Instagram under galleriet. |
| `knapp_text` | `Följ oss på Instagram` | Egen text på knappen. |
| `knapp_url` | Profil-URL i inställningar | Egen webbadress för knappen. |

## Koppla Instagram (Meta Developer Portal)

För nya appar använder Meta **Instagram API with Unified Login**. Eftersom tillägget enbart läser inlägg från ditt eget konto behövs ingen App Review.

1. Skapa eller öppna din app i [Meta Developer Portal](https://developers.facebook.com/apps/) och välj **Instagram → API setup with Unified login** i vänstermenyn.
2. **Skapa konfiguration:** Klicka på **Create new configuration**, ange din webbplats som Redirect URL (t.ex. `https://dindoman.se/`) och spara.
3. **Lägg till konto / Instagram Tester:** Klicka på **Add account** (eller lägg till ditt konto som *Instagram Tester* under *App roles → Roles*).
4. **Acceptera testinbjudan på Instagram:** Logga in på ditt Instagram-konto och gå till **Inställningar → Webbplatsbehörigheter → Appar och webbplatser → Testinbjudningar** och klicka **Acceptera**.
5. **Generera token:** Gå tillbaka till **API setup with Unified login** och klicka på **Generate token** bredvid ditt konto. Kopiera din System User Access Token.
6. Klistra in token under **Inställningar → Hashtagflöde**, lämna **API-läge** på *Automatisk* och **Instagram Account ID** tomt (hämtas automatiskt), spara och klicka på **Synka nu**.

> **Tips:** Vill du hellre hålla token utanför databasen kan du definiera `define( 'IGHF_ACCESS_TOKEN', 'din-token' );` i `wp-config.php`.

## Anpassa utseende med CSS

Tillägget använder isolerade CSS-klasser under `.ighf` och CSS-variabler som du enkelt kan justera under **Utseende → Anpassa → Extra CSS**:

```css
/* Anpassa färger, hörnradie och avstånd */
.ighf {
  --ighf-gap: 16px;
  --ighf-radius: 10px;
  --ighf-accent: #1f1c1a;
  --ighf-accent-hover: #3d352f;
}

/* Justera teckensnitt och stil på knappen "Följ oss på Instagram" */
.ighf .ighf-cta {
  font-family: inherit;
  font-size: 15px;
  font-weight: 500;
  letter-spacing: 0.02em;
  text-transform: none;
}
```

## Tips för sidcache

- Låt synkintervallet stå på **var 6:e eller 12:e timme** (standard är 6 timmar).
- Om du kör **Synka nu** och vill se helt nya inlägg direkt på en cachad sida, töm sidcachen (och vid plugin-uppdatering även minifierad CSS/JS) i ditt cache-tillägg.
- Alla bilder lagras som vanliga lokala filer i `wp-content/uploads/instagram-hashtag/` och fungerar automatiskt ihop med sidcache och bildoptimering.

## Avinstallation

När tillägget tas bort via WordPress rensar `uninstall.php` automatiskt databasinställningar, schemalagda cron-jobb och hela den lokala bildcachemappen.

## Säkerhet

Se [SECURITY.md](SECURITY.md) för stödda versioner och hur du rapporterar sårbarheter privat.

## Ändringslogg

Se [CHANGELOG.md](CHANGELOG.md).

## Licens & författare

Utvecklat av **Lentzit AB** ([https://lentzit.se](https://lentzit.se)).  
Licensierat under **GNU General Public License v2.0 eller senare** — se [LICENSE](LICENSE).
