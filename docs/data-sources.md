# Data sources and attribution

Every outside source OOF reads, what it is used for, its licence or terms,
and the credit a post or page must carry. Checked on 29 November 2026.
Credit lines for posts live in config (`attribution` in `config/jolpica.php`,
`config/openf1.php` and `config/metno.php`).

## At a glance

| Source | Used for | Licence / terms | Credit on posts | Commercial use |
|---|---|---|---|---|
| Jolpica-F1 | Results, qualifying, grids, standings, laps since 1950 | Data CC BY-NC-SA 4.0 (TERMS.md); code Apache-2.0 | `Data: Jolpica-F1` | **No, without a licence from Jolpica** |
| OpenF1 | Session data from 2023: laps, stints, weather, race control, starting grid | CC BY-NC-SA 4.0, "non-commercial fan engagement" | `Data: OpenF1` (not required, appreciated) | **No, without a licence from OpenF1** |
| MET Norway Locationforecast | Forecast for the race start | NLOD 2.0 and CC BY 4.0 | `Weather forecast: MET Norway` | Yes, free |
| ARIS dataset | Pirelli tyre nominations 2023 to 2026 R14 | MIT | Copyright notice kept with the data | Yes |
| Pirelli press releases | Tyre nominations from 2026 R15: entered by hand; suggestions from the news feed only when the command is run | Copyright, no reuse of content without written consent; robots.txt allows reading | Name Pirelli as the source of a nomination | Facts only; no copying of text or images |
| FIA documents | **Not used for data** | FIA website terms, all rights reserved | Reference the FIA document when quoting | **Not without written consent** |
| bacinger/f1-circuits | Circuit outlines for the dioramas | MIT | Copyright notice kept with the outlines | Yes |

## Jolpica-F1

- **What:** the Ergast-compatible F1 history API, https://api.jolpi.ca/ergast/f1
  (`app/Jolpica`, `config/jolpica.php`).
- **Licence:** the data is CC BY-NC-SA 4.0. The API's terms of use
  (https://github.com/jolpica/jolpica-f1/blob/main/TERMS.md, last updated
  5 December 2026, read on 15 December 2026) say: "The data is licensed
  under Creative Commons Attribution-NonCommercial-ShareAlike 4.0
  International (CC BY-NC-SA 4.0)." The API is free for non-commercial use;
  commercial use needs a licence from Jolpica (admin@jolpi.ca), and reselling
  the data without written consent and a commercial licence is prohibited.
  Jolpica may change these terms. The code is Apache-2.0
  (https://github.com/jolpica/jolpica-f1).
- **Credit:** `Data: Jolpica-F1`.
- **Limits:** a custom User-Agent; about 4 requests a second and 500 an hour.
- **Drivers:** a driver is his Jolpica `driverId`, never his racing number
  (numbers change between seasons and are reused). The number raced is kept
  per entry (`driver_entries.car_number`) and per season
  (`season_drivers.usual_number`). An import never creates a driver it does
  not know: it skips his rows, logs a warning and lists him in the CMS under
  "Drivers to match", to link to an existing driver or confirm as new; his
  seasons are then normalized again. Only a first import into an empty
  database creates drivers (`oof:normalize --create-new-drivers`).

## OpenF1

- **What:** https://api.openf1.org/v1, every session endpoint except car data,
  location and intervals, including `starting_grid` (`app/OpenF1`,
  `config/openf1.php`).
- **Licence:** the site says "Licensed under CC BY-NC-SA 4.0" and that the
  data is "intended solely for non-commercial analysis and fan engagement".
  For other uses OpenF1 asks to be contacted about licensing
  (https://openf1.org, FAQ). Historical data is free without a key; live data
  (30 minutes before to 30 minutes after a session) needs a paid
  subscription, also for personal use.
- **Credit:** not required ("always appreciated"); we show `Data: OpenF1`.
- **Drivers:** OpenF1 names a car by its number only. A number is read
  through a table for its round (Jolpica's entries) or season (the season's
  roster), and only when the name agrees; `openf1.driver_overrides` maps a
  "year:number" to a Jolpica `driverId`. OpenF1 never creates a driver: a car
  it cannot match is stored as unmatched or a conflict (`oof:status`).
- **Unofficial:** OpenF1 is not associated with Formula 1. F1, FORMULA ONE,
  GRAND PRIX and related marks are trade marks of Formula One Licensing B.V.

## MET Norway Locationforecast

- **What:** the forecast for the race start hour at the circuit,
  https://api.met.no/weatherapi/locationforecast/2.0/complete
  (`app/Support/PreRace/MetNoClient.php`, `config/metno.php`).
- **Licence:** "all data and products are licensed under the Norwegian
  Licence for Open Government Data (NLOD) 2.0 and Creative Commons 4.0 BY
  International" (https://api.met.no/doc/License). Free, also commercially.
- **Credit:** MET Norway as the source: `Weather forecast: MET Norway`.
- **Terms** (https://api.met.no/doc/TermsOfService), all followed by the client:
  - a User-Agent with the app and a contact: `OOFONE/1.0 theoofone.com`
    plus `METNO_CONTACT_EMAIL` (nothing is requested without it);
  - at most 4 decimals in coordinates;
  - caching: no new request before `Expires`, then `If-Modified-Since`;
  - fewer than 20 requests a second;
  - never use the "Yr" name or logo.
- **Precipitation probability** is only available in the Nordic area, so for
  F1 circuits the field is usually empty.

## ARIS dataset (Pirelli tyre nominations)

- **What:** `data/compounds/nominations.json` from
  https://github.com/AnassNadeem/ARIS, commit
  `ba8f4db0125f64bf6d6d67cc5dce4185c00620a7`, copied to
  `database/seeders/data/tyre-nominations.json` (2023 onwards, 84 races) and
  seeded by `TyreNominationSeeder`.
- **Licence:** MIT, Copyright (c) 2026 Muhammad Anas Nadeem. The full licence
  text is kept in the data file, as the MIT licence requires.
- **Per-race sources:** 64 rows cite press.pirelli.com; 20 of the 22 rows of
  2023 cite one racingnews365.com article instead.
- **Not used:** lewis793/f1-strategy-model `data/compounds.csv` has no licence
  (all rights reserved), so it was only used to cross-check: it agrees with
  ARIS on all 84 races both cover.

## Pirelli

- **What:** Pirelli announces each race's three dry compounds about a week
  to several weeks before, at https://press.pirelli.com. We store the
  C-numbers (facts), the release's address, title and dates; never its text
  or images.
- **Checked by hand:** 2026 rounds 15 to 22 in
  `database/seeders/data/tyre-nominations-pirelli.json`, each with the
  press.pirelli.com release it was read from (source `pirelli`).
- **Entry:** nominations are entered manually in the admin's Tyre
  nominations page.
- **Scheduled run: off by default**, because press.pirelli.com answers 403
  to the production server, so every scheduled run there failed.
  `PIRELLI_SUGGESTIONS_ENABLED=true` schedules it daily at 08:40.
- **Suggestions:** `oof:pirelli-suggestions` can still be run by hand,
  whatever that setting is. It reads
  the news feed (https://press.pirelli.com/tagfeed/en/tags/news, one
  request: the feed holds the full text of the latest 50 releases), takes the
  releases tagged "Formula 1", and stores the nominations it can match to a
  race without doubt as suggestions. They show on the admin's Tyre
  nominations page, and become a nomination only when confirmed (source
  `pirelli`) or corrected (source `manual`). A suggestion never replaces a
  nomination. Releases are read again only when Pirelli changes them.
- **robots.txt** (https://press.pirelli.com/robots.txt, 29 November 2026):
  `User-agent: *`, `Allow: /`, `Crawl-delay: 5`, and only searches
  (`/*?q=*`, `/*&q=*`) disallowed. The job sends `OOFONE/1.0 theoofone.com`
  and waits 5 seconds between requests. The home page has
  `<meta name="robots" content="index,follow">`; no `ai.txt` exists and
  `/.well-known/tdmrep.json` answers 403, so no machine-readable text and
  data mining reservation was found.
- **Terms** (https://corporate.pirelli.com/corporate/en-ww/legal-information,
  linked from the press site): "Part or all of the contents of Pirelli's Web
  Site pages cannot be copied, reproduced, transferred, uploaded, published
  or distributed in any way without Pirelli's prior written permission,
  except that Pirelli consents to you storing on your computer or printing
  copies of extracts from these pages for your personal use only." The terms
  say nothing about automated reading, crawling or data mining. Pirelli's
  trade marks and logos need written consent.
- **Credit:** name Pirelli as the source of a nomination.

## FIA documents

- **Not used for data.** The FIA's website terms forbid using its content
  and championship data without written consent, so no nomination or other
  data rests on FIA documents. The 8 nominations first read from the FIA's
  Pirelli previews (2026 R15 to R22) were checked against Pirelli's own
  announcements, which are now their source.
- **Terms** (https://www.fia.com/file/83930/download):
  - 3.5: reproducing, copying, distributing or "using, in any way
    whatsoever" the website's content without the FIA's express prior
    written consent "is strictly forbidden";
  - 3.6: short extracts of FIA publications may be quoted, "provided always
    that the corresponding FIA Publication is duly referenced";
  - 3.9: about FIA championships, "No information or data may be reproduced
    in any format or used in any way without the prior written consent of
    FIA or its licensees".
- **The reader** `oof:tyre-nominations` (Pirelli preview PDFs) stays in the
  code but is off (`FIA_TYRE_NOMINATIONS_ENABLED=false`); keep it off unless
  the FIA gives written consent. It would need pdftotext or Ghostscript.
- **Credit:** reference the FIA document when quoting it, e.g. the final
  starting grid in a manual check.

## bacinger/f1-circuits

- **What:** circuit outlines (GeoJSON) for the paper track dioramas, in
  `tools/diorama/outlines/` (https://github.com/bacinger/f1-circuits).
- **Licence:** MIT, Copyright (c) 2019-2025 Tomislav Bacinger, kept in
  `tools/diorama/outlines/LICENSE-bacinger-f1-circuits.md`.
- **Credit:** none required on posts; keep the licence file with the outlines.
