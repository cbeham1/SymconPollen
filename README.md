# Pollen Forecast Austria

Pollen load per allergen and the allergy risk for today and the next three days from the official data interface of the
**Austrian Pollen Information Service** ([www.polleninformation.at](https://www.polleninformation.at)).
Besides Austria the interface also covers CH, DE, ES, FR, GB, IT, LV, LT, PL, SE, TR and UA.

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

- Symcon 7.0 or newer
- Personal API key of polleninformation.at – free of charge for non-commercial use, request it at
  [Data interface → request an API key](https://www.polleninformation.at/en/data-interface)

### 3. Installation

Module Store: search for "Pollen Forecast Austria". Then add an instance "Pollen Forecast Austria".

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
- **Status tile**: link the variable "Status tile" – small tile with the allergy risk ring, the three main allergens and tomorrow.

### 7. PHP commands

`bool POLAT_Update(int $InstanceID);` – loads the forecast now.

### 8. Data source and terms of use

Data: Austrian Pollen Information Service, www.polleninformation.at. The data may only be used non-commercially; when
shown publicly the source has to be named (the tiles do this). Please keep the update interval at a few hours (fair use).
