=== Hashtagflöde ===
Contributors: lentzit
Tags: instagram, hashtag, gallery, gdpr, accessibility
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Visar dina Instagram-inlägg filtrerade på hashtag med lokal GDPR-säker bildcache och tillgänglig lightbox.

== Description ==

Hashtagflöde är ett lättviktigt WordPress-tillägg från [Lentzit AB](https://lentzit.se). Det hämtar inlägg från ditt eget Instagram-konto, filtrerar på valfri hashtag och visar flödet med kortkoden `[hashtagflode]`. Den äldre kortkoden `[hashtag_instagram]` fungerar som alias.

Tillägget använder Metas officiella **Instagram API with Unified Login** (`graph.facebook.com`) med automatisk fallback till **Instagram API with Instagram Login** (`graph.instagram.com`). Alla bilder sparas lokalt på din server, så besökarnas webbläsare anropar inte Metas servrar.

= Funktioner =

* Ingen licenskostnad och inga tredjepartstjänster för att visa flödet.
* 100 % lokal bildcache i `wp-content/uploads/instagram-hashtag/` (GDPR-säker visning). Sökvägen är oförändrad från 1.0.x.
* Hashtag-filtrering med stöd för svenska tecken (`å, ä, ö`), kommaseparerade taggar och helordsmatchning.
* Responsivt antal bilder och kolumner för desktop, surfplatta och mobil, styrt i CSS utan `wp_is_mobile()`.
* Krypterad lagring av access token (AES-256) och maskerad visning i admin.
* Tillgänglig lightbox byggd på `<dialog>` med tangentbordsnavigering, fokusåterställning och stöd för `prefers-reduced-motion`.
* CSS och JavaScript laddas bara på sidor där kortkoden används.

= Krav =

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
* Nytt visningsnamn **Hashtagflöde** och slug `hashtagflode` (tidigare Instagramflöde / `instagram-hashtag`).
* Primär kortkod `[hashtagflode]`; `[hashtag_instagram]` finns kvar som alias.
* Optionsnycklar, konstanter och cachemapp oförändrade så inställningar och krypterad token överlever mappbytet.
* Tillagt SECURITY.md, readme.txt och skärmdumputkast.
* Plugin-huvudet anger Tested up to: 7.2.

= 1.0.1 =
* Bytt visningsnamn till Instagramflöde.
* Uppdaterad dokumentation, LICENSE och CHANGELOG.md.

= 1.0.0 =
* Första publika utgåvan med kortkoden [hashtag_instagram], lokal bildcache, krypterad token och tillgänglig lightbox.

== Upgrade Notice ==

= 1.1.0 =
Nytt namn och slug: Hashtagflöde (`hashtagflode`). Uppgradering från Instagramflöde 1.0.x: inaktivera det gamla tillägget, aktivera Hashtagflöde, kontrollera att inställningarna finns kvar och ta sedan bort mappen instagram-hashtag. Kortkoden [hashtag_instagram] fungerar fortfarande.
