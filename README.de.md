# Pollenflug CH/DE/AT/FR/ES/...

Pollenbelastung je Allergen und Allergierisiko für heute und die nächsten drei Tage aus der offiziellen Datenschnittstelle
des **Österreichischen Polleninformationsdienstes** ([www.polleninformation.at](https://www.polleninformation.at)).
Länder: AT, CH, DE, ES, FR, GB, IT, LV, LT, PL, SE, TR und UA.

### Inhalt

1. [Funktionen](#1-funktionen)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Installation](#3-installation)
4. [Konfiguration](#4-konfiguration)
5. [Variablen](#5-variablen)
6. [Kacheln](#6-kacheln)
7. [PHP-Befehle](#7-php-befehle)
8. [Datenquelle und Nutzungsbedingungen](#8-datenquelle-und-nutzungsbedingungen)

### 1. Funktionen

- Pollenbelastung (0 keine … 4 sehr hoch) aller für den Standort gemeldeten Allergene, heute und die nächsten drei Tage
- Allergierisiko 0–10 je Tag und im Tagesverlauf (stündlich)
- Tageshinweis als Text, z. B. `Allergierisiko mäßig (5/10). Gräser hoch, Birke gering.`
- Die Instanz selbst ist eine Kachel (Kopfbild, Allergierisiko, Allergen-Übersicht für vier Tage, Tagesverlauf)
- Optional kompakte Statuskachel (HTML-Box-Variable) und eine Variable je Allergen
- Aktualisierung alle 4 Stunden (einstellbar) und kurz nach Mitternacht

### 2. Voraussetzungen

- Symcon 7.1 oder neuer
- Persönlicher API-Key von polleninformation.at – für nicht kommerzielle Nutzung kostenlos, anfordern unter
  [Datenschnittstelle → API-Key anfordern](https://www.polleninformation.at/datenschnittstelle)

### 3. Installation

Module Store: nach „Pollenflug“ suchen. Danach eine Instanz „Pollen Forecast“ hinzufügen.

### 4. Konfiguration

| Eigenschaft | Beschreibung |
| --- | --- |
| API-Key | Persönlicher Schlüssel von polleninformation.at |
| Land | Land der Vorhersage (Standard AT) |
| Sprache der Allergen-Namen | Sprache der Allergen-Bezeichnungen der Schnittstelle |
| Standort | Ort der Vorhersage; leer = Standort aus dem Location Control |
| Aktualisierungsintervall | Stunden zwischen zwei Abrufen (1–24, Standard 4 – die Vorhersage ändert sich nicht öfter) |
| Kopfbild | Optionales Bild-Medienobjekt als Kopf der Instanzkachel |
| Design der Kacheln | Automatisch, dunkel oder hell |
| Layout der Instanzkachel | Klassisch, Ruhig, Banner oder Jahresrad (siehe [Kacheln](#6-kacheln)) |
| Meine Allergene | Häkchen bei den eigenen Allergenen: diese stehen oben und kräftig, „Als Nächstes“ nennt nur sie |
| Nur Allergene mit Belastung | Blendet Allergene ohne Belastung an allen vier Tagen in der Instanzkachel aus |
| Kompakte Statuskachel | Legt die HTML-Box-Variable „Statuskachel“ an |
| Eine Variable je Allergen | Legt je Allergen eine Integer-Variable an (Belastung heute 0–4) |

### 5. Variablen

| Ident | Typ | Beschreibung |
| --- | --- | --- |
| Hint | String | Tageshinweis |
| RiskToday / RiskTomorrow | Integer | Allergierisiko 0–10 |
| LastUpdate | Integer | Zeitpunkt des letzten erfolgreichen Abrufs |
| StatusTile | String (~HTMLBox) | Kompakte Statuskachel (optional) |
| Allergen`<id>` | Integer | Belastung heute 0–4 des Allergens (optional) |

### 6. Kacheln

- **Instanzkachel**: die Instanz selbst in die Kachel-Visualisierung aufnehmen.
- **Statuskachel**: die Variable „Statuskachel“ verlinken – Skala als Bogen mit Blatt in Statusfarbe am Standort, blasse Karte im Hintergrund, darunter Belastungsstufe, die nächsten Tage und die drei stärksten Allergene (neu gestaltet ab 1.31).

<img src="docs/statuskachel.jpg" alt="Statuskachel" width="500">

Layouts der Instanzkachel (Eigenschaft „Layout der Instanzkachel“), hier in der Winteransicht ohne Pollenflug mit Pollenkalender:

**Klassisch** – Kopfbild als Hintergrund, Kartenkreis, Tageskacheln, Pollenkalender mit Heute-Linie und Hauptblüte

![Klassisch](docs/kachel-klassisch.jpg)

**Ruhig** – einfarbig, Statuszeile mit kleinem Kartenkreis

![Ruhig](docs/kachel-ruhig.jpg)

**Banner** – Kopfbild als gedämpfter Streifen, Kalender nach Gruppen (Bäume, Gräser, Kräuter, Pilzsporen)

![Banner](docs/kachel-banner.jpg)

**Jahresrad** – Blütezeiten als Ringe, Zeiger auf heute, Standortkarte in der Mitte. Bei Pollenflug (ab 1.28): großes Rad links, rechts über die ganze Höhe die Tage mit Allergierisiko und den Allergenen – die eigenen immer, andere bei Belastung, der Rest auf Tippen

![Jahresrad](docs/kachel-jahresrad.jpg)

### 7. PHP-Befehle

`bool POLAT_Update(int $InstanceID);` – lädt die Vorhersage sofort.

`string POLAT_GetAnnouncement(int $InstanceID, string $Context);` – Durchsage-Schnittstelle v1 für Durchsage-Module
(z. B. „Infodurchsagen“). `$Context`: `morning`, `noon`, `now` = heute, `evening` = morgen. Liefert JSON:

```json
{"version":1,"source":"Pollenflug","items":[{"topic":"pollen","text":"Pollen heute: Gräser hoch, Birke gering.","severity":2,"reason":"Pollen"}]}
```

Nur die eigenen Allergene (ohne Häkchen: alle) mit Belastung; ohne Belastung ist `items` leer.
`severity`: 0 Info, 1 Hinweis (mäßig), 2 auffällig (hoch/sehr hoch).

Ab 1.24 speichert die Liste „Meine Allergene“ auch die Namen (bis 1.23 gingen sie verloren – Häkchen einmal neu setzen).

### 8. Datenquelle und Nutzungsbedingungen

Daten: Österreichischer Polleninformationsdienst, www.polleninformation.at. Die Daten dürfen nur nicht kommerziell
genutzt werden; bei öffentlicher Anzeige ist die Quelle zu nennen (die Kacheln tun das). Das Abrufintervall bitte bei
einigen Stunden belassen (Fair Use).

## Spenden

Falls dir das Modul gefällt und du dich bedanken möchtest, freue ich mich über eine kleine Spende – völlig freiwillig, ohne Anspruch auf Gegenleistung oder Support.

[☕ Spenden via PayPal](https://www.paypal.com/donate/?hosted_button_id=ZKZCWLUTWKTCQ)

## Lizenz

Kostenlos für die private, nicht kommerzielle Nutzung: [CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) (Namensnennung, nicht kommerziell, Weitergabe unter gleichen Bedingungen). Gewerbliche Nutzung nur nach Absprache. Bereits veröffentlichte ältere Versionen bleiben unter der MIT-Lizenz.
