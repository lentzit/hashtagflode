# Ändringslogg

Alla väsentliga ändringar i **Hashtagflöde** (`hashtagflode`) dokumenteras i den här filen.  
Formatet bygger på [Keep a Changelog](https://keepachangelog.com/sv/1.1.0/) och projektet följer [Semantisk versionshantering](https://semver.org/lang/sv/).

## [1.1.0] - 2026-12-29
### Ändrat
- Visningsnamn **Hashtagflöde**, slug/mapp/huvudfil/text domain `hashtagflode` (tidigare **Instagramflöde** / `instagram-hashtag`).
- Primär kortkod är nu `[hashtagflode]`. `[hashtag_instagram]` finns kvar som bakåtkompatibelt alias.
- Inställningssidan heter **Inställningar → Hashtagflöde**.
- Optionsnycklar (`ighf_settings`, `ighf_feed_data`), konstanter (`IGHF_*`), cron-hook och cachemapp (`uploads/instagram-hashtag/`) är oförändrade så sparad token och inställningar överlever mappbytet.
- Plugin-huvudet och `IGHF_VERSION` är satta till **1.1.0**.
- **Tested up to: 7.2** anges i `readme.txt`.
- Plugin Check-åtgärder: escapade dold-attribut i kortkoden, `wp_delete_file()` / WP_Filesystem för cachefiler, prefixade globala variabler i `uninstall.php`.
- `readme.txt` har engelsk kort beskrivning och Description, med ett svenskt avsnitt under **Svenska**.

### Tillagt
- `SECURITY.md` med stödda versioner och privat sårbarhetsrapportering via GitHubs **Report a vulnerability**.
- `readme.txt` i WordPress.org-format.
- Utkast till skärmdumpar under `.wordpress-org/` med exempelbilder och hashtaggen `#exempel`.
- `.gitattributes` så att `.wordpress-org/` kan uteslutas från release-zip via `export-ignore`.
- Uppgraderingssteg från `instagram-hashtag` 1.0.x i README och readme.txt.

### Uppgradering från 1.0.x
1. Installera `hashtagflode` utan att aktivera det medan det gamla tillägget fortfarande är aktivt.
2. Inaktivera **Instagramflöde** (`instagram-hashtag`).
3. Aktivera **Hashtagflöde**. Inställningar och krypterad token ligger kvar.
4. Ta bort den gamla mappen `instagram-hashtag`.
5. Befintliga kortkoder `[hashtag_instagram]` fortsätter att fungera.

## [1.0.2] - 2026-12-29
Ej publicerad. Dokumentationsarbetet från 1.0.2 ingår i 1.1.0 tillsammans med namnbytet.

## [1.0.1] - 2026-12-21
### Ändrat
- Bytt visningsnamn på tillägget i WordPress till **Instagramflöde** (fortfarande **Av Lentzit AB** med länk till `https://lentzit.se`).
- Uppdaterat dokumentation och lagt till `LICENSE` (GPL-2.0-or-later) och `CHANGELOG.md`.

## [1.0.0] - 2026-12-21
### Tillagt
- Första publika utgåvan av **Instagramflöde** (`instagram-hashtag`) av **Lentzit AB**.
- Kortkoden `[hashtag_instagram]` med stöd för valfri hashtag-filtrering (inkl. svenska `å, ä, ö`, kommaseparerade hashtags och helordsmatchning).
- Responsivt antal bilder och kolumner för desktop, surfplatta (`antal_platta`, `kolumner_platta`) och mobil (`antal_mobil`, `kolumner_mobil`) helt i CSS utan `wp_is_mobile()`, fullt kompatibelt med sidcache.
- Globala standardinställningar under **Inställningar → Instagramflöde** inklusive automatisk synkronisering via WP-Cron.
- Stöd för Metas officiella **Instagram API with Unified Login** (`graph.facebook.com/v27.0`) med automatisk fallback till **Instagram API with Instagram Login** (`graph.instagram.com`) och automatisk token-förnyelse.
- 100 % lokal, GDPR-säker bildcache i `wp-content/uploads/instagram-hashtag/`.
- Krypterad lagring av access token i databasen (AES-256-GCM / autentiserad AES-256-CBC) samt stöd för `IGHF_ACCESS_TOKEN` i `wp-config.php`.
- Semantisk och tillgänglig `<dialog>`-lightbox med tangentbordsnavigering, fokusåterställning, `prefers-reduced-motion` och synkad bläddring mot synliga kort på aktuell skärmbredd.
- Härdad CSS (`.ighf-*`) som tål teman med globala bildregler och sidbyggare.
- Fullständig rensning av inställningar, cron-jobb och lokal bildcache vid avinstallation via `uninstall.php`.
