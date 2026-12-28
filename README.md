# Pollen Forecast CH/DE/AT/FR/ES/...

Pollen load per allergen and the allergy risk for today and the next three days from the official data interface of the
**Austrian Pollen Information Service** ([www.polleninformation.at](https://www.polleninformation.at)).
Countries: AT, CH, DE, ES, FR, GB, IT, LV, LT, PL, SE, TR and UA.

### Contents

1. [Features](#1-features)
2. [Requirements](#2-requirements)
3. [Installation](#3-installation)
4. [Configuration](#4-configuration)
5. [Variables](#5-variables)
6. [Tiles](#6-tiles)
7. [PHP commands](#7-php-commands)
8. [Data source and terms of use](#8-data-source-and-terms-of-use)

### 1. Features

- Pollen load (0 none … 4 very high) of every allergen reported for the location, today and the next three days
- Allergy risk 0–10 per day and in the course of the day (hourly)
- Daily hint as text, e.g. `Allergy risk moderate (5/10). Grasses high, Birch low.`
- The instance itself is a tile (header image, allergy risk, allergen matrix for four days, risk in the course of the day)
- Optional compact status tile (HTML box variable) and one variable per allergen
- Update every 4 hours (adjustable) and shortly after midnight

### 2. Requirements

- Symcon 7.1 or newer
- Personal API key of polleninformation.at – free of charge for non-commercial use, request it at
  [Data interface → request an API key](https://www.polleninformation.at/en/data-interface)

### 3. Installation

Module Store: search for "Pollenflug" or "Pollen Forecast". Then add an instance "Pollen Forecast".

### 4. Configuration

| Property | Description |
| --- | --- |
| API key | Personal key of polleninformation.at |
| Country | Country of the forecast (default AT) |
| Language of the allergen names | Language of the allergen titles returned by the interface |
| Location | Location of the forecast; empty = location of the location control |
| Update interval | Hours between two downloads (1–24, default 4 – the forecast does not change more often) |
| Header image | Optional image media object shown as header of the instance tile |
| Design of the tiles | Automatic, dark or light |
| Layout of the instance tile | Classic, Calm, Banner or Year wheel (see [Tiles](#6-tiles)) |
| My allergens | Tick your own allergens: they are listed first and highlighted, "Next" only names them |
| Show only allergens with load | Hides allergens without load in all four days from the instance tile |
| Compact status tile | Creates the HTML box variable "Status tile" |
| One variable per allergen | Creates an integer variable (load today 0–4) for every allergen |

### 5. Variables

| Ident | Type | Description |
| --- | --- | --- |
| Hint | String | Daily hint |
| RiskToday / RiskTomorrow | Integer | Allergy risk 0–10 |
| LastUpdate | Integer | Time of the last successful download |
| StatusTile | String (~HTMLBox) | Compact status tile (optional) |
| Allergen`<id>` | Integer | Load today 0–4 of the allergen (optional) |

### 6. Tiles

- **Instance tile**: add the instance itself to the tile visualization.
- **Status tile**: link the variable "Status tile" – scale arc with a leaf in the status color at the location, pale map in the background, below the load level, the next days and the three main allergens (new design from 1.31).

<img src="docs/statuskachel.jpg" alt="Status tile" width="500">

Layouts of the instance tile (property "Layout of the instance tile"), shown in the winter view without pollen with the pollen calendar (German UI):

**Classic** – header image as background, map circle, day tiles, pollen calendar with today line and main flowering

![Classic](docs/kachel-klassisch.jpg)

**Calm** – plain card, status line with a small map circle

![Calm](docs/kachel-ruhig.jpg)

**Banner** – header image as a muted strip, calendar grouped by trees, grasses, herbs and fungal spores

![Banner](docs/kachel-banner.jpg)

**Year wheel** – flowering seasons as rings, pointer at today, location map in the centre. With pollen load (from 1.28): large wheel on the left, on the right the days with allergy risk and allergens over the whole height – your own always, others when loaded, the rest on tap

![Year wheel](docs/kachel-jahresrad.jpg)

### 7. PHP commands

`bool POLAT_Update(int $InstanceID);` – loads the forecast now.

`string POLAT_GetAnnouncement(int $InstanceID, string $Context);` – announcement interface v1 for announcement modules
(e.g. "Info Announcements"). `$Context`: `morning`, `noon`, `now` = today, `evening` = tomorrow. Returns JSON:

```json
{"version":1,"source":"Pollen","items":[{"topic":"pollen","text":"Pollen today: Grasses high, Birch low.","severity":2,"reason":"Pollen"}]}
```

Only your own allergens (none ticked: all) with load; without load `items` is empty.
`severity`: 0 info, 1 notice (moderate), 2 alert (high/very high).

From 1.24 the list "My allergens" also saves the names (up to 1.23 they were lost – tick them once again).

### 8. Data source and terms of use

Data: Austrian Pollen Information Service, www.polleninformation.at. The data may only be used non-commercially; when
shown publicly the source has to be named (the tiles do this). Please keep the update interval at a few hours (fair use).

## Donation

If you like the module and want to say thanks, I'd be happy about a small donation – completely voluntary, with no claim to anything in return or to support.

[☕ Donate via PayPal](https://www.paypal.com/donate/?hosted_button_id=ZKZCWLUTWKTCQ)

## License

Free for private, non-commercial use: [CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) (attribution, non-commercial, share alike). Commercial use only by arrangement with the author. Versions released before this change remain available under the MIT License.
