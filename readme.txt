=== Hashtagflöde ===
Contributors: lentzit
Tags: instagram, hashtag, gallery, gdpr, accessibility
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show your Instagram posts filtered by hashtag, with a local GDPR-safe image cache and an accessible lightbox.

== Description ==

Hashtagflöde is a lightweight WordPress plugin from [Lentzit AB](https://lentzit.se). It fetches posts from your own Instagram account, filters them by hashtag, and displays the feed with the `[hashtagflode]` shortcode. The older `[hashtag_instagram]` shortcode remains available as an alias.

The plugin uses Meta's official **Instagram API with Unified Login** (`graph.facebook.com`), with automatic fallback to **Instagram API with Instagram Login** (`graph.instagram.com`). Images are stored on your own server, so visitors' browsers do not request files from Meta's servers.

= Features =

* No license fee and no third-party services required to display the feed.
* 100% local image cache in `wp-content/uploads/instagram-hashtag/` for GDPR-safe display. The path is unchanged from 1.0.x.
* Hashtag filtering with Swedish characters (`å, ä, ö`), comma-separated tags, and whole-word matching.
* Responsive image counts and columns for desktop, tablet, and mobile, controlled in CSS without `wp_is_mobile()`.
* Encrypted access-token storage (AES-256) and masked display in admin.
* Accessible lightbox built on `<dialog>` with keyboard navigation, focus restore, and `prefers-reduced-motion` support.
* CSS and JavaScript load only on pages that use the shortcode.

= Requirements =

* WordPress 5.8 or later
* PHP 7.4 or later
* A free Instagram Professional account (Business or Creator)

= Svenska =

Hashtagflöde är ett lättviktigt WordPress-tillägg från [Lentzit AB](https://lentzit.se). Det hämtar inlägg från ditt eget Instagram-konto, filtrerar på valfri hashtag och visar flödet med kortkoden `[hashtagflode]`. Den äldre kortkoden `[hashtag_instagram]` fungerar som alias.

Tillägget använder Metas officiella **Instagram API with Unified Login** (`graph.facebook.com`) med automatisk fallback till **Instagram API with Instagram Login** (`graph.instagram.com`). Alla bilder sparas lokalt på din server, så besökarnas webbläsare anropar inte Metas servrar.

**Funktioner**

* Ingen licenskostnad och inga tredjepartstjänster för att visa flödet.
* 100 % lokal bildcache i `wp-content/uploads/instagram-hashtag/` (GDPR-säker visning). Sökvägen är oförändrad från 1.0.x.
* Hashtag-filtrering med stöd för svenska tecken (`å, ä, ö`), kommaseparerade taggar och helordsmatchning.
* Responsivt antal bilder och kolumner för desktop, surfplatta och mobil, styrt i CSS utan `wp_is_mobile()`.
* Krypterad lagring av access token (AES-256) och maskerad visning i admin.
* Tillgänglig lightbox byggd på `<dialog>` med tangentbordsnavigering, fokusåterställning och stöd för `prefers-reduced-motion`.
* CSS och JavaScript laddas bara på sidor där kortkoden används.

**Krav**

* WordPress 5.8 eller senare
* PHP 7.4 eller senare
* Ett kostnadsfritt Instagram Professional-konto (Business eller Creator)

== Installation ==

1. Ladda upp `hashtagflode-x.y.z.zip` under **Tillägg → Lägg till nytt → Ladda upp tillägg**. Zip-filen ska innehålla mappen `hashtagflode/`.
2. Aktivera **Hashtagflöde**.
3. Öppna **Inställningar → Hashtagflöde**, klistra in din Instagram Access Token och spara.
4. Klicka på **Synka nu**.
5. Lägg in kortkoden `[hashtagflode]` på en sida.

Vid uppdatering behålls inställningar och sparad token.

= Uppgradera från Instagramflöde 1.0.x =

1. Installera Hashtagflöde (`hashtagflode`) men låt det vara inaktivt om det gamla tillägget fortfarande är aktivt.
2. Inaktivera **Instagramflöde** (`instagram-hashtag`).
3. Aktivera **Hashtagflöde**. Inställningar, krypterad token och bildcache ligger kvar.
4. Ta bort den gamla mappen `instagram-hashtag`.
5. Befintliga kortkoder `[hashtag_instagram]` fortsätter att fungera.

Aktivera inte båda tilläggen samtidigt.

== Frequently Asked Questions ==

= Behöver jag ett Instagram Professional-konto? =

Ja. Kontot behöver vara Business eller Creator. För nya Meta-appar används Instagram API with Unified Login. Eftersom tillägget bara läser ditt eget konto behövs ingen App Review.

= Skickas besökarnas data till Instagram? =

Nej. Bilderna laddas ner till din egen server och visas därifrån. Besökarnas webbläsare gör inga anrop till Metas bildservrar när flödet visas.

= Hur filtrerar jag på hashtag? =

Ange en eller flera hashtags i kortkoden, till exempel `[hashtagflode hashtag="exempel"]`, eller sätt en standard-hashtag under **Inställningar → Hashtagflöde**. Matchningen är helord: `#nyhet` matchar inte `#nyheter`. Svenska tecken stöds.

= Fungerar den gamla kortkoden fortfarande? =

Ja. `[hashtag_instagram]` är ett alias för `[hashtagflode]`.

= Fungerar tillägget med sidcache? =

Ja. Antal bilder och kolumner styrs i CSS per skärmbredd, så cachade sidor kan visa rätt layout för desktop, surfplatta och mobil.

= Kan jag dölja enskilda inlägg? =

Ja. Ange media-ID under **Dolda inläggs-ID:n** i inställningarna.

= Vad händer när jag tar bort tillägget? =

Vid avinstallation rensas databasinställningar, schemalagda synkjobb och den lokala bildcachemappen.

== Screenshots ==

1. Hashtagflöde på desktop med kortkoden [hashtagflode] och hashtaggen #exempel.
2. Samma flöde på surfplatta med färre kolumner.
3. Mobil layout med två kolumner.
4. Lightbox öppen med synlig tangentbordsfokus.
5. Inställningssidan under Inställningar → Hashtagflöde med exempeldata.

== Changelog ==

= 1.1.0 =
* New display name **Hashtagflöde** and slug `hashtagflode` (previously Instagramflöde / `instagram-hashtag`).
* Primary shortcode `[hashtagflode]`; `[hashtag_instagram]` remains as an alias.
* Option keys, constants, and cache folder unchanged so settings and the encrypted token survive the folder swap.
* Added SECURITY.md, readme.txt, and screenshot drafts.
* Tested up to: 7.2 is declared in readme.txt.
* Plugin Check cleanups: escaped hide attributes, WordPress filesystem helpers, prefixed uninstall variables.

= 1.0.1 =
* Bytt visningsnamn till Instagramflöde.
* Uppdaterad dokumentation, LICENSE och CHANGELOG.md.

= 1.0.0 =
* Första publika utgåvan med kortkoden [hashtag_instagram], lokal bildcache, krypterad token och tillgänglig lightbox.

== Upgrade Notice ==

= 1.1.0 =
Nytt namn och slug: Hashtagflöde (`hashtagflode`). Uppgradering från Instagramflöde 1.0.x: inaktivera det gamla tillägget, aktivera Hashtagflöde, kontrollera att inställningarna finns kvar och ta sedan bort mappen instagram-hashtag. Kortkoden [hashtag_instagram] fungerar fortfarande.
