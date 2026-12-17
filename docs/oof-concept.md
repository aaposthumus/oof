# OOF! Concept

Oct 20, 2026 · @Andreas

## Name and handles

The brand is OOF!, a stats-based F1 parody account, with the exclamation mark shaped like a "1".

| Channel | Name | Status |
| --- | --- | --- |
| Logo / wordmark | OOF! | Concept |
| Instagram | @oof.one | Claimed (private, empty) |
| Website | theoofone.com | Available, to register |
| Facebook | /theoofone | Create Page later (oofone is taken) |

- Logo: the O's as tyres (soft red, medium yellow, hard white), one worn or flat; the "!" has the angled flag of a "1", its dot a wheel nut or small tyre. Cardboard and tape as texture, not as extra elements.
- Trademark: no "F1" or "Formula 1" in handles or domain, no official logos, footage, driver photos or team radio audio.
- Bio disclaimer: "Parody account · not affiliated with Formula 1".
- oof.one domain is for sale at $5,999: not worth it.
- Branding: always write OOF in capitals (OOF!, OOF Classics, OOF shelf, OOFscore).
- Project shorthand: "oof" for everything technical: the GitHub repo, the local folder, the database and the local domain oof.test.

## Format

Drivers unlock tongue-in-cheek achievements every session, presented like a video game ("Achievement unlocked"), and collect them all season.

- Race day is the main event; qualifying and practice get lighter treatment (a short carousel, Stories or a "Friday Report").
- One race carousel after the race, not one post per driver. The API allows 10 slides:
  1. Slide 1: cover teasing the biggest OOF of the day
  2. Slides 2 to 9: the eight juiciest drivers, biggest OOF first
  3. Slide 10: "The quiet ones" (drivers with Nothing to See Here)
- Rare moments (Grand Chelem, title clinched) get their own post.
- A driver gets a full slide only with at least one OOF stamp of Silver or higher, or a glory stamp. Bronze means one or more awards per race weekend, so every Bronze stamp on the OOF shelf is common and is shown only as a small icon (an "also earned" row), never large; any number of Bronze OOF stamps earns no slide. Glory stamps always show full size, whatever their tier (Solid Bronze is a podium). The Safety Car shelf is not affected. There is no separate "common" flag: the tier decides, so a retiered stamp follows automatically (`AchievementAward::displaysAsIcon()` and `earnFullSlide()`).
- Every driver's full collection lives in a trophy cabinet page on the website; a Story can point there.
- Positive achievements go on a separate glory shelf, so the account stays about the OOFs.

**Season introduction**

- Three carousels during testing week, filling exactly one row of the profile grid before the first race.
- One driver per slide, teammates together; teams split 4/4/3, a cover plus 7 or 8 drivers per post (within the 10-slide limit).
- Order builds to the top: from the back of last season's constructors' standings to the front, the reigning champion as the very last slide.
- Poses: shared media-day classics (arms crossed, hands on hips, looking over the shoulder, leaning on the rear wing). No drivers' personal signature poses.
- Backdrop: a grey cardboard photo wall with a studio light visible at the edge.
- Each slide shows the full identity once: license plate with nickname, prop, motto as tagline, team colour.

## Season to season

The weekly loop repeats like the sport itself; each season stays fresh through things that build up, change and tell a story.

- **Seasonal achievement pack**: a few new achievements every season, like a game expansion (fresh ideas, rule changes, discoveries in the data). Retired ones become "vintage" in the trophy cabinets.
- **Report Card**: a mid-season post at the summer break.
- **The OOFies**: a gala-like awards show to close the season, like the real thing. Drivers wear tuxedos and the cardboard turns black and white.
- **Rivalries**: an occasional midweek post (Tuesday or Wednesday), e.g. teammate OOFscore battles or a close race at the top of the leaderboard.
- **Track dioramas**: a cardboard backdrop per circuit (e.g. Monaco's harbour, the Las Vegas Strip), improved each year. Each weekend opens with a preview post in which Rufus Oofley, the presenter character, presents the track layout.
- **Permanent marks** for continuity: Platinum achievements leave a lasting patch or strip of tape on the driver's box; the reigning champion races the next season with gold paint and a "1" on the license plate. Candidates in the same spirit: all-time trophy cabinets, a career OOFscore, milestones ("100th Lapped Dog"), a Hall of Fame / Hall of Shame.
- Not now: predictions.
- Still open: collections (completing a family of achievements unlocks a meta badge, e.g. "Permanent Record" for the school family).
- **Evolution post** (between seasons): young drivers get a two-stage nickname designed upfront and "evolve" to the second one, e.g. RafaCut becomes Rafined, with the prop changing along (rough diamond to polished). The moment is an editorial choice in the off-season, backed by something real from their season (first podium, strong first season). Framing in our own visual language, e.g. a school-family graduation with a diploma, not anything resembling Pokémon. Teased first: "RafaCut → ?" with a dark silhouette of the new model (only the outline of the diamond showing) and a caption inviting guesses; the reveal of the new model with the shiny diamond follows a day or two later. Several evolutions in one winter each get their own teaser and reveal, spread over the off-season. Later option: the reveal as a Reel (the diamond being polished).
- **OOF Classics**: an off-season series, one historic race per post, in that era's film look, with the achievements the race would have unlocked.
- **This week in OOF history**: a weekly midweek post with a fixed slot (Tuesday or Wednesday), picked from moments that happened in that calendar week, so there's always something to choose from. Mostly in-season, so sporadic per moment; with a career-long ambition, it needs a huge pile of historic events (see Historic moments archive).

**Weekend preview format (Rufus Oofley)**

- Slide 1, the round: Rufus on the right, the text on the left as an on-screen quote (track name, location, date). Every character faces left, so Rufus faces his own text. A small speech bubble is optional, only for a short opening line ("Welcome to Monaco!").
- Slide 2, the track: the circuit layout as a cardboard or paper diorama, with Rufus's head in a circle in the bottom-right corner (a broadcast picture-in-picture inset) and an info card: laps, length, corners, and one OOF stat from our own data (e.g. "Last year: 6 drivers lapped").
- Optional slide 3, "Last time here": the top three OOFs from last year's race at this circuit.
- Track shapes must be accurate: AI generators invent plausible but wrong layouts. Use real circuit outlines (e.g. bacinger/f1-circuits on GitHub, MIT licence) as the source, rendered as cardboard by the pipeline or used as a strict reference. Made once per circuit, reused every year.
- Backgrounds still to be determined; one idea is the circuit's cardboard backdrop for slide 1 and a plain background for slide 2.

**Head avatars (picture-in-picture)**

Every character gets a standard head avatar: a circle crop of the helmet (or Rufus's TV) from their portrait, made once and reused. Uses: Rufus's inset on the track slide, a grid of drivers on one slide (starting grid, standings, "The quiet ones", Oofies nominees), rivalry posts. Helmets must be recognisable on their own in a small circle, since car props (GoldRush's podium, Smoothie's smoothie) disappear in a head crop: distinct personal colours, and helmet props help.

**Starting grid post (race day)**

- A separate post, one to two hours before the race, once the grid is official and penalties are applied.
- A seamless carousel: one long image cut into slides that line up, so swiping moves along the grid from P22 to P1. The pole sitter is the reveal on the last slide; a cover slide at the start, pit-lane starters at the back.
- Seen from above, running horizontally, two staggered columns with big position numbers, about three rows per slide.
- Each slot is a driver's head avatar in a circle, flipped to face right (the direction of travel). A flipped version becomes a standard part of every avatar.
- Stats per driver (e.g. OOFscore so far, best result from this grid position, most-collected achievement) go in the caption, not on the grid.
- To check when built: whether OpenF1's starting grid includes penalties and how early on race day it's available; late pit-lane starts come from race control. A quick CMS review before posting.
- Look (from the tests): the track surface is black hook-and-loop fabric (the same velcro as the visors), with white masking-tape grid boxes that open towards the back, white felt position numbers behind each box, and a white tape edge line along the top and bottom. Fine sandpaper was the alternative surface.
- Four drivers per slide, with big avatar circles: 22 drivers make six grid slides plus a cover, seven in total. Boxes clearly staggered; some straddle the edge between two slides, which makes the swipe feel continuous.
- Built by the pipeline: the generator only provides the surface texture; boxes, numbers, avatars and text are placed by the pipeline so they line up exactly across the slides.
- Last slide: the start/finish line in front of the front row, as a strip of black-and-white chequered paper or tape across the full width of the track, slightly raised.
- Seamless technique: one long canvas (7 slides of 1080 × 1350 = 7,560 × 1,350 px) with everything placed on it, then cut into exact slices. The surface texture needs flat, even lighting and must be seamless and large (or repeated with random offsets), so no seams or patterns show. Sources: CC0 textures from ambientCG or Poly Haven (check the licence per file), or a flatbed scan of real velcro or sandpaper.
- Under each slot: the driver's nickname on a masking-tape label, in Shantell Sans (tested at phone size: readable, including long names like BearlyBraking). No stat line on the grid itself; stats go in the caption.
- The racing number as a small white roundel with a black number, overlapping the top right edge of the avatar circle, like an old race-car number sticker, so it can't be confused with the big grid position number. Check that it never covers a helmet prop (Plasteri's plasters, BearlyBraking's ears).
- Each label stays fully within one slide, also where the stagger brings a slot close to the edge between slides.

**Weekly posting rhythm**

| When | Post | Status |
| --- | --- | --- |
| Thursday | Weekend preview with Rufus Oofley (round and track) | Planned |
| Friday | A short "so far" Story after FP2: who's on course for Overtime and Practice Makes Imperfect (no awards yet; both are decided per weekend) | Planned |
| Saturday evening | Saturday Scrapbook (designed like a scrapbook page, with the achievements taped in): the qualifying achievements (Holding the Door, By a Whisker, Mirror Match, Deleted Scene) plus the two practice awards (Overtime, Practice Makes Imperfect). On sprint weekends, still to decide whether the sprint race achievements go here or get their own post | New |
| Saturday evening (stories) | Prediction polls, e.g. "Who unlocks Turned Off the Lights tomorrow?" | New |
| Sunday, 1 to 2 hours before the race | Starting grid | New |
| Sunday evening or Monday | Race carousel | Planned |
| Monday or Tuesday | OOFscore standings: top five, biggest climbers and fallers, as head avatars | New |
| Midweek | This week in OOF history | Planned |
| Midweek and weeks without a race | Achievement explainers (one achievement, its origami art, how to unlock it, who has it most) and trophy cabinets (one driver's collection so far) | New |

Start with the core (preview, Friday Report, starting grid, race carousel, standings) and add the rest once the rhythm runs smoothly: five to seven posts per race week, each one passing review.

**When Rufus appears**

Rufus appears when a post is about the show (the weekend, the grid, the standings, the history); the drivers appear when a post is about what they did. He comes in two sizes: full Rufus only where he really presents, and Rufus in his picture-in-picture circle as a small recurring signature elsewhere. He is never on every first slide.

| Post | Rufus |
| --- | --- |
| Weekend preview | Full Rufus on slide 1, picture-in-picture on the track slide |
| Starting grid | Not on the cover; picture-in-picture on the last slide, beside the start/finish line, like the commentator's inset just before lights out |
| OOFscore standings | Picture-in-picture, presenting the table |
| This week in OOF history | Picture-in-picture, in the era's film look (e.g. black and white for the 1950s) |
| Friday "so far" Story, Saturday Scrapbook, race carousel, trophy cabinets, achievement explainers | No Rufus: the drivers and the origami art are the stars |

**Circuit backdrops (2027 calendar, draft)**

Backdrops belong to the circuit, not to the Grand Prix name: the 2026 Bahrain Grand Prix held at Sepang gets a Sepang backdrop (e.g. the main grandstand's leaf-shaped roof and a tropical storm sky), and the data model already keeps circuits separate from rounds. One cardboard backdrop per circuit, used for every post of that weekend: sharp on the preview's opening slide, blurred (with slightly lowered contrast, the same amount of blur everywhere) on the other slides. Each backdrop is one iconic landmark plus a colour mood, in the same construction style for all: layered cardboard cut-outs, like a theatre set. Made once, ideally in the off-season, from one prompt template. Never use landmarks that are brand logos (e.g. Austria's bull statue), and avoid religious buildings.

| Grand Prix | Landmark | Palette | Time of day |
| --- | --- | --- | --- |
| Bahrain | Desert dunes under floodlights, the circuit's tower | Sand, deep blue, white light | Night |
| Saudi Arabia (Jeddah) | The Corniche waterfront with the giant fountain jet | Teal sea, warm city lights | Night |
| Australia (Melbourne) | Albert Park lake with black swans and the city skyline | Lake blue, green, autumn gold | Day |
| Japan (Suzuka) | The Ferris wheel, with cherry blossom | Pink, white, soft blue sky | Day |
| China (Shanghai) | The Shanghai skyline with its tall TV tower | Steel blue, warm haze | Dusk |
| Miami | Palm trees and the painted "fake marina" with its boats on dry land | Pastel pink, turquoise | Day |
| Canada (Montreal) | The Biosphere dome by the river | Green, river blue | Day |
| Monaco | The harbour full of yachts, cliffs and pastel buildings | Mediterranean blue, cream, terracotta | Day |
| Portugal (Portimão) | Rollercoaster hills above the Algarve cliffs and ocean | Golden ochre, ocean blue | Golden hour |
| Austria | Green alpine hills and mountain peaks | Bright green, blue sky | Day |
| Britain (Silverstone) | Open airfield with a big grey drizzly sky | Grey, green, a hint of blue | Overcast day |
| Belgium (Spa) | Eau Rouge climbing into the Ardennes forest, with mist | Deep green, mist grey | Misty day |
| Hungary | Rolling hills with sunflower fields in the summer heat | Sunflower yellow, green, heat haze | Hot day |
| Italy (Monza) | The old banked track among the park's trees, a sea of red flags in the stands | Red, park green | Day |
| Spain (Madrid) | The Madrid skyline with its four business towers | Warm terracotta, blue sky | Day |
| Azerbaijan (Baku) | The old city walls with the three flame-shaped towers behind | Sandstone, flame orange | Dusk |
| Turkey (Istanbul) | The Bosphorus Bridge over the water | Autumn tones, water blue | Dusk |
| Singapore | The Marina Bay skyline with the hotel that has a ship on its roof | Neon, deep night blue | Night |
| United States (Austin) | The tall red observation tower against a big Texas sky | Red, sunset orange | Sunset |
| Mexico | A packed stadium section, with colourful papel picado bunting | Bright pink, green, yellow | Day |
| Brazil (São Paulo) | The city skyline over green hills, with heavy rain clouds | Tropical green, storm grey | Day |
| Las Vegas | The giant glowing Sphere and the neon of the Strip | Neon purple, gold, night black | Night |
| Qatar | The floodlit circuit in the desert, with the city's crescent towers | Sand, gold, night blue | Night |
| Abu Dhabi | The hotel's lit-up lattice canopy over the track | Violet to blue colour shift | Dusk into night |

**Backdrop prototype (Monaco, Midjourney)**

The favourite: Monte Carlo's buildings climbing the slope with the mountain behind, the old town on the Rock on the left, the harbour with a few yachts in the middle, and a strip of track with a barrier and a red and white kerb across the foreground (where a character stands). Clear layering: every row of buildings is its own cut-out layer with a shadow behind it.

Learnings: asking for "simpler" makes Midjourney zoom out and flatten the layers; this version is still too detailed, so the next step is to edit this exact image to reduce the detail while keeping the composition and layering (ChatGPT image editing, or Midjourney's Editor with Retexture). Midjourney's --sref didn't work; attaching an image as a reference does.

Template prompt (only the landmark, the framing and the palette change per circuit):

```
layered cardboard and paper diorama backdrop of Monaco, three clear depth layers: in the foreground a strip of race track with a low barrier and a red and white kerb, in the middle the blue harbour with five or six simple white yachts, in the background the cliffs and the old town with simplified pastel buildings, windows as small cut-outs, a pale blue sky, moderate detail, simple clean shapes, a limited palette of five or six colours, calm and uncluttered, handmade paper theatre set, soft even studio light, no people, no text --ar 4:5 --style raw --s 150 --no text, logos, people, cars
```

**Workflow that works (two steps):**

1. Midjourney for the composition and mood, with the template prompt above.
2. ChatGPT image editing to simplify that exact image into the OOF style: keep the composition, layout, colours and layers, but merge buildings into fewer larger blocks with few windows, keep at most four boats, simplify mountains, trees and palms into a few bold flat paper shapes, and keep the sky plain.

Result for Monaco: calm, bold layered paper that matches the characters' clean collectible style. Still to tweak: turn two or three building blocks back into taller, slim towers, since Monaco's identity is its density and height.

Result for Las Vegas (same template and workflow): a straight-on front view (an angled, dynamic view didn't fit), hotel towers as bold blocks with a few glowing windows, palm silhouettes, 1950s neon starburst signs on poles, the Sphere as a building with a grid of glowing dots, desert mountains on the horizon, and the track strip across the front. A calm dark base of deep navy and muted purple with only hot pink and warm gold as neon accents. Learnings: the Sphere reads as a moon when it floats or sits behind the mountains, so it must stand on the ground with its base hidden behind the towers; Midjourney turned "neon starbursts" into fireworks, which the ChatGPT step fixed. A final edit moved every hill layer behind the Sphere, so only the towers overlap it: the prototype is done.

Monaco and Las Vegas side by side confirm the template works across very different circuits: day and night, pastel and neon, but clearly the same set designer.

**Foreground standard (every backdrop):** the whole foreground, from the top of the barrier to the bottom edge, fills the bottom 15% of the image height. From top to bottom within it: a low barrier, the dark asphalt track surface, the red and white kerb near the bottom, and a thin strip of asphalt below the kerb to the bottom edge. Anything else (grass, walls) goes above the barrier. Always a straight-on front view, with the track parallel to the image edge. Characters stand on this strip, so a fixed ground line lets the pipeline place every character at the same position on every backdrop. Monaco's proportion is the reference.

**Decision: the track strip is one shared asset.** Getting generators to produce the exact foreground takes too many correction rounds (Suzuka: a kerb in the middle of the track, then the whole scene pushed down under a huge sky). Instead, one standard strip (barrier, asphalt, kerb near the bottom) is made once, or drawn by the pipeline, and laid over the bottom 15% of every backdrop. The ground line is then identical on every circuit, and the generators only need to make the scene above it; whatever they put at the very bottom is covered.

Suzuka (third prototype): the Ferris wheel standing on the ground behind cherry blossom trees and a simple grandstand, with green hills and a pale spring sky. Needed fixes in ChatGPT: a black glitch on a gondola, the kerb drawn in the middle of the track, and a foreground of about 30% instead of 15% (which led to the foreground standard). Las Vegas matches the 15% ground line, but its kerb sits right under the barrier; for full consistency it can move down to near the bottom.

**Rivalry triggers**: around 8 to 12 rivalry posts per season, story-driven. The pipeline proposes them when teammates are within a few points in the OOFscore, the leaderboard leader changes, a driver suddenly racks up OOFs over a few races, or the top of the leaderboard is close in the final races; you decide.

### Historic moments: what to dig for

**Sensitive weekends first:** weekends with fatal accidents or serious injuries are not banned but flagged. Candidates from those weekends still come up, marked sensitive with a short factual note, are never published automatically, and never go into comedic formats; they can be used respectfully (to celebrate or honour). A weekend can also be set to blocked, after which nothing from it surfaces. See Build status for the details.

| # | Event type | Data available |
| --- | --- | --- |
| 1 | Fewest starters (e.g. 2005 United States GP) | All eras |
| 2 | Fewest classified finishers (e.g. 1996 Monaco GP) | All eras |
| 3 | Biggest climb from grid to win | All eras |
| 4 | Surprise winners: a team far down the standings, or a driver's only win | All eras |
| 5 | First-time winners and one-hit wonders | All eras |
| 6 | Longest droughts ended: most starts before a first win or podium | All eras |
| 7 | Most retirements in one race; statuses that make a story | All eras |
| 8 | Disqualifications | All eras |
| 9 | Shortest races: laps completed vs scheduled, half points | All eras |
| 10 | Dominant wins: the winner lapping (almost) the whole field | All eras |
| 11 | Closest finishes: smallest winning margins | All eras |
| 12 | Title deciders: settled in the final race or by a few points | All eras |
| 13 | Milestones: youngest and oldest winners, 100th and 200th starts | All eras |
| 14 | Lap 1 chaos: pole sitters out on lap 1, mass first-lap retirements | Lap times from 1996 |
| 15 | Slowest pit stops ever | Pit data from 2011 |
| 16 | Flag and penalty records | Race control from 2023 |

Mining is cheap to repeat: the data is stored locally (raw first), so thresholds and event types can be re-dug any time if one type yields too much or too little.

## Achievements

There are 55 achievements in the engine (43 on the OOF shelf, 8 on the glory shelf, 4 for the Safety Car), plus 9 new ones for the 2027 season. Tiers are final, from the test run on 2023 to 2026 data.

Every achievement also needs a visual: one origami object as its artwork (see Achievement art under Visual style). The object must be foldable, read at thumbnail size, and not clash with another achievement's object. Backgrounds (direction, to test with the first origami objects): one paper-craft background per theme rather than per achievement: school achievements on a blackboard (Outside the Lines, Teacher's Stare, Sent to Your Room, Expelled, Whole Class Detention, Class Dismissed, Failed the Driving Test), dining on a checked tablecloth (Table for One, Fine Dining, Early Lunch, Home Before Dinner, Meatball Sub), dogs on a dog bed or lawn (Lapped Dog, Good Boy, Zoomies), road and traffic on a strip of road with markings (Extra Wide, Forgot to Indicate, Selective Vision, Queue Jumper, Line Dancing), and the glory shelf on a velvet trophy-cabinet shelf. Six to eight backgrounds in total; the backgrounds sit inside the medallion, behind the coloured paper object (see Badge design).

**Badge design (direction, 9 November 2026)**

- The core badge is a medallion: inside it the theme background and the origami object, around it a rim in the tier's colour (bronze, silver, gold, holographic for Platinum). The rim tells the tier at a glance, like video-game trophies.
- The shape tells the shelf: a round medallion for the OOF shelf, a shield for the glory shelf (an honour never looks like an OOF), and a shape of its own for the Safety Car's achievements (e.g. a rounded square, like a road sign).
- Because the rim carries the tier, the origami objects are folded from normal coloured paper (a pink pig, a green tortoise, a red traffic light), not from tier foil. This makes them more recognisable and varied, and replaces earlier notes in this doc about objects in bronze, silver, gold or holographic foil.
- Two versions: the medallion alone as the standard (small uses: "+N" chips, the starting grid, captions), and the medallion on a wooden plaque for showcase moments (the unlock slide, the trophy cabinets).

**Achievement stamps (chosen design, 10 November 2026; replaces the badge, shield and medallion direction above)**

Every achievement is a postage stamp, made of matte paper and card, cute and cartoony.

- **Structure**: a coloured outer stamp as the main body, with a zigzag edge; a thin cream inner stamp with its own small perforated edge, framing the window closely; a recessed, slightly portrait window (about 4:5, like a classic postage stamp; decided 11 November 2026, so every object aims to be roughly square to slightly tall) with a sky-blue back wall and a green floor (or the achievement's theme background) holding the origami object; a round postmark in dark ink overlapping the window's top right corner.
- **Rarity**: the colour of the outer stamp (matte copper for Bronze, light grey for Silver, mustard yellow for Gold, a calm patchwork of a few large pastel sections for Platinum) plus a neat, centred row of one to four small, slightly raised cream felt shapes above the window (punched holes were tried and dropped as too flat). Colour notes: Gold should be a deeper, warmer old gold or ochre rather than mustard, and Silver a cooler, slightly bluish grey; pearlescent card for Gold and Platinum is an option if the colours alone don't read as precious.
- **One size and shape for every stamp**, so they fit the stamp book. Categories differ subtly within the same format: the shape of the felt pieces (stars for OOF, crowns for glory) and the window's theme background (e.g. deep red for glory, asphalt for the Safety Car). The Safety Car stamp has no tiers: its body colour follows the Safety Car character (still to finalise), with three round amber felt lights like a light bar.
- **The postmark carries the Grand Prix and the date** where the achievement was earned, added by the pipeline (the stamp design stays the same, only the postmark changes). Generators never draw the text.
- **The stamp book**: every driver gets an album (per season and lifetime), cover in team colours with his nickname, one fixed space per achievement so empty spaces show what's still missing. Repeated achievements stack in their space with a count; tapping the stack shows every copy with its postmark (circuit and date), grouped by year. Glory stamps can be calculated back to 1950, so retired legends can have albums too; cheeky stamps exist from 2023 on.
- **The matchbox**: kept for special occasions, e.g. the Oofies, where each award is handed over in a little matchbox that slides open to reveal its stamp.
- **Production notes**: the window needs its shadow-box depth back (the reference had it, the latest test lost it), and each object keeps its origami folds (the latest test turned the dog into flat cut paper). Objects may get small dark eyes and a nose; decide for the whole set. Origami style (tested 11 November 2026 on the Lapped Dog and Teacher's Stare objects): real folded origami from thin, crisp paper, with sharp creases, faint lines of earlier folds, a subtle paper sheen and slight translucency at thin edges; never cut felt pieces, never googly eyes or plastic. Each object is made separately on a transparent background, and the pipeline stacks background, object, window shadow, stamp and postmark. When an object alone doesn't tell the joke, add a character in origami rather than a non-paper detail (the owl for Teacher's Stare). Backgrounds: ask ChatGPT for a plain, solid white background and remove it afterwards in the pipeline (white objects on white, like the Line Dancing shoes, need a check that their edges survive); asking for transparency sometimes gives a drawn checkerboard. Spelling rule (11 November 2026): all public text (captions, slides, website) uses American spelling; achievement names and nicknames avoid words that are spelled differently in British and American English. Framing rule for every object: centred, with an even empty margin of about 15 percent on all sides, and a compact shape with no long parts sticking out to one side, so every object fills its stamp window the same way (learned from the toll barrier, whose long arm ran to the edge). Metal rule (11 November 2026): solid metal objects don't convince as paper (the school bell looked like painted metal or thick card), so keep any metal part small (like the wallet's coins) or choose a paper-friendly version of the object; this matters for the slingshot, key, gear stick, compass and bronze bar. Paper texture: ask for visible construction (crease lines, double-folded edges, seams) and a smooth surface with fine grain, never a mottled or felt-like texture. Reserve objects, tested and worth reusing: a crafted origami glider folded from a corrected homework sheet with red check marks (11 November 2026, looks great but too mischievous for Class Dismissed), and a bindle on a yellow pencil (11 November 2026, striking but unclear without someone carrying it), and the cream dog with its head out of a light-blue car window, ears flapping, eyes squinting and tongue out (11 November 2026, fantastic; fits a joyride or lap-of-honor achievement). Background candidate (not a decision, 11 November 2026): a deep red window background, from ChatGPT's first fully assembled stamp (the guilty dog). Cream, brown and white objects stand out strongly on it and it gives the window a warm "room" feel, but red objects (the trophy rosette, the lifebuoy, the tulip) partly blend into it, and it competes with the theme backgrounds; it could suit one category, for example the glory shelf as red velvet. That test also confirmed the stamp structure and the framing rule work. Paper look (12 November 2026): smooth, chunky rounded volumes read as metal or plastic whatever their color; ask for flatter origami construction with layered flaps, crisp folded edges and the pale reverse side of two-toned paper showing at the folds. Color rule (12 November 2026): prefer soft, slightly muted colors over bold, saturated ones. Workflow: Midjourney for direction, ChatGPT for the definitive versions.

### Race (OOF shelf)

| Achievement | What it stands for | Tier | Origami object |
| --- | --- | --- | --- |
| Lapped Dog | Lapped by the leader | Bronze | The mascot dog (cream, brown ears, red collar with a heart tag) as a pampered lapdog, sitting primly on a plump dusty-rose paper cushion with tassels, with a content closed-eye smile (tested 16 November 2026, works; final). One dog everywhere: the same heart-collar dog is used for Lapped Dog, Good Boy, It Was Like That When I Got There, Took the Lead, Forgot the Keys and Did the Thing |
| Good Boy | Lapped twice or more | Silver | The mascot dog (cream, brown ears, red collar with a heart tag) sitting up on its hind legs and begging, front paws together, nose up and a happy closed-eye smile towards a small tan bone-shaped dog biscuit just above it (redone 16 November 2026 with the mascot dog, works; final) |
| Blue Carpet | Shown 8 or more blue flags in one race | Bronze | A dapper origami penguin (charcoal and cream, small orange beak and feet, a happy smile) rolling out the blue carpet for everyone passing: he stands on the part he has already unrolled and pushes the fat roll away from himself, so the direction can't be misread. Soft dusty sky-blue carpet with alternating slightly darker panels and a soft honey-gold border and fringe (redone 16 November 2026 with the penguin, works; final). Bold royal blue and yellow stay dropped: too loud, and the same combination we avoided on the shield. The same penguin returns in All Dressed Up, Nowhere to Go: the set's gentleman (decided 17 November 2026) |
| Table for One | Pit stop longer than 5 seconds stationary | Bronze | A cute chibi origami bunny (dove grey, long pink-lined ears, napkin tucked in) waiting far too long for service: sitting on its haunches on a muted brick-red bistro chair, elbow on the table, chin propped on its paw, pouting and looking to the side for the waiter. A small round café table with a draped cream tablecloth, a dark pedestal base, an empty plate, a fork and folded napkin, and a paper candle (redone 16 November 2026 with the bunny, works; final). The long ears make it read at low resolution. Avoid lanky proportions (too close to well-known cartoon rabbits) and a foot-thump (short legs can't reach the floor). Check against the dining background: a red-and-white checked tablecloth would swallow the chair |
| Fine Dining | Most time lost in a pit stop of the weekend | Bronze | A white napkin folded into a swan on a soft slate-blue folded-paper plate, with a light dove-grey fork and knife folded flat from paper strips, lying together across the lower-right rim (refined 16 November 2026, works; final). The blue plate keeps the white swan from dissolving into a white plate, and the cutlery on the rim makes the composition fit the 4:5 window. Replaces the serving cloche, a metal object. Fold Early Bird's crane from coloured paper so the two birds don't clash |
| Meatball Sub | Black flag with orange circle ("meatball flag"); stacks per instance | Platinum | A short, chunky meatball sub with a tall meatball-flag sandwich pick (black with an orange circle, the strongest colour in the image): a two-toned folded bun (soft golden-brown crust with visible creases, pleats and a tucked end flap, pale cream inside), three water-bomb-balloon meatballs in warm reddish brown, pleated warm tomato-red sauce and soft basil-green leaves (refined 16 November 2026, works; final). Made shorter and taller to fit the 4:5 window, and muted to match the palette, but not so far that the sauce turns pink |
| Outside the Lines | 2 or more lap times deleted for track limits in one race or sprint | Bronze | A cute chibi origami panda cub, tongue out in concentration, hugging a big orange crayon and colouring a simple racetrack colouring page: the loop-shaped circuit is neatly coloured orange, except for one exuberant scribble that shoots over the outer line onto the blank paper. Track limits, drawn by someone who enjoyed it (redone 16 November 2026 with the panda, works; final). Not a lion cub: that would point straight at Max, who has his own Off Course edition. The same panda returns in Sent to Your Room and Expelled: the school family's troublemaker (decided 17 November 2026) |
| Teacher's Stare | Black-and-white warning flag, for any reason (track limits, driving slowly, etc.) | Bronze | A stern origami owl in grey-brown paper, staring over red half-moon reading glasses: the bridge rests on top of the beak, the upper rim just below the eyes, with pale lenses with a white glint and red temple arms running back along the head (refined 16 November 2026, works; final). The lenses and arms keep the glasses from reading as red lips or a smile at small size |
| It Was Like That When I Got There | Involved in an incident noted by race control (never implies blame). Short reserve name, if long names don't fit the layout: Found It Like That | Bronze | A guilty origami dog next to a broken vase, the classic "who did this?" dog photo: the mascot dog (cream, brown folded ears, red collar with a red heart tag), head bowed, eyes closed, worried eyebrows, sitting beside a pale cream vase with soft dusty-blue bands lying broken on its side, with crisp shards and a red paper tulip with a soft green stem on the floor. It looks guilty, but you never see it do anything, which fits "never implies blame" (square, centred variant; refined 16 November 2026: the vase moved from pure white to pale cream so it survives background removal, and the stripes and stem were softened; final) |
| Bumper Cars | Penalty for causing a collision | Silver | A cute chibi origami piglet (pale pink, floppy ears, a gleeful open-mouthed grin) gripping the wheel of a chubby, soft mint-teal fairground bumper car with a charcoal bumper ring, a charcoal steering wheel, two round cream headlights and a tall charcoal pole with a cream tip, seen from a three-quarter front view so the composition is vertical (redone 16 November 2026 with the piglet, works; final). The car moved from coral to mint-teal so the pink piglet stands out. Narrow angled headlights read as angry eyes, so keep them round |
| Early Bird | False start, with a penalty | Gold | A traditional origami crane in soft, slightly muted cornflower blue with a muted pink paper worm dangling from its beak (refined 16 November 2026: colours softened to match the palette; final). Red made the pink worm disappear; blue also keeps it clear of Fine Dining's white swan |
| Selective Hearing | Ignoring the race director's instructions, with a penalty | Platinum | A cute chibi origami koala (warm grey, big fluffy round ears with cream fluff, a dark oval nose, a cream chest) holding a lavender ear trumpet with a darker purple rim the wrong way round: the big bell pressed against its ear, the narrow end pointing up and away, eyes closed with a smug, contented smile (redone 16 November 2026 with the koala, works; final). The same koala appears in Selective Vision, so the pair is a running gag |
| Shortcut Tax | Leaving the track and gaining an advantage, with a penalty | Gold | A cute chibi origami raccoon (soft grey with a charcoal bandit mask, cream muzzle and a bushy striped tail), sitting on the ground and holding its opened warm-brown bifold wallet with the opening pointing straight down, with a sheepish, toothy grin, while a line of matte honey-gold paper coins falls out onto a generous pile at its feet: the shortcut-taker pays the price (redone 16 November 2026 with the raccoon, passes the 150 px test; final). The falling coins and the big pile carry the joke when the face blurs at small size. Keep the coins muted: bright, shiny gold turned the pile into a "jackpot". The old floating wallet read as an envelope and hung in mid-air. Chosen over the toll barrier, whose long arm fought the compact frame |
| Line Dancing | Crossing the pit entry or exit line, with a penalty | Platinum | A cute but elegant chibi origami flamingo (a big round head with a blissful closed-eye smile, a soft round body, a graceful curved neck and long slender legs) in soft dusty coral-pink with paler wing tips, dancing in ivory-and-black two-tone dance shoes: wings raised like a dancer's arms, one foot planted, the other lifted so its toe lands over a strip of muted mustard paper tape with torn ends (redone 16 November 2026 with the flamingo, then refined with a faceted body and creased, angular-jointed legs so it reads as folded paper like the cheetah, works; final). Tried: furry legs in the shoes (read as a yeti costume, and cropped). Earlier: footprints were too flat to fold, a raised bar read as a ruler, a grey base blended with the dark shoes, and cowboy boots were too close to Outlawson's cowboy hat |
| Smile for the Camera | Speeding in the pit lane, with a penalty | Silver | A cute chibi origami cheetah cub caught speeding past a roadside speed camera, and smiling for the photo anyway: frozen mid-dash, tail streaming, winking with a cheeky grin and waving one paw. A faceted, three-dimensional paper model in golden yellow (recoloured 18 November 2026 to match Silver Lining; then toned down from dense faceting to the style standard's large, clean planes, keeping the folded octagon spots) with a cream belly, a cut-out paper face and large cut-out dark brown spots, a striped tail. Behind it, a soft grey paper camera box with a little roof on a short post, a charcoal lens, a soft yellow band, and the glowing flash on top with folded rays (redone 16 November 2026 with the cheetah, works; final). The flash moved to the top so the lens and flash no longer read as two eyes. The cheetah drifted twice: first into a smooth vinyl-toy look (glossy eyes, painted spots, paw pads), then too flat like layered cut paper; faceted volume with cut-out features is the sweet spot |
| Extra Wide | Forcing another driver off the track, with a penalty | Gold | A cute chibi origami beaver (warm brown, cream muzzle, big front teeth, a proud closed-eye grin) driving a small muted-mustard origami flatbed truck with two amber rooftop beacons, leaning out of the side window with one paw on the wheel, carrying a strapped-down kraft plank load that sticks out on both sides, with muted brick-red flags and striped boards at the ends. Seen from higher up at a steep three-quarter angle, so the image is compact and tall (redone 16 November 2026 with the beaver, works; final). Never a big or heavy animal here: with the name Extra Wide that would become a body-size joke. Replaces the oversized-load banner, which only worked with text; the head-on view read as a truck with wings |
| Forgot to Indicate | Moving under braking, with a penalty | Platinum | An unused indicator arrow: a short, chunky folded 3D indicator arrow in dusty sage green, pointing left like a dashboard indicator symbol (a big arrowhead with a short tail, nearly square), unlit, with a bright white paper cobweb across the arrowhead and a cute chibi spider dozing happily in it, as if this is the quietest spot around (redone 16 November 2026 with the chibi spider, works; final). The classic joke: his indicator has cobwebs on it. The realistic spider was too creepy for the set; a tilted arrow read as a mouse cursor, so it stays horizontal |
| Selective Vision | Ignoring a flag (yellow, blue, red), with a penalty | Gold | The same chibi koala as Selective Hearing, dozing contentedly with a lavender sleep mask with a darker purple band and two closed-eye lash lines, paws on its tummy and a blissful smile: it is not going to see anything today (redone 16 November 2026 with the koala, works; final). The pair is a running gag: the koala that hears nothing and sees nothing |
| Queue Jumper | Overtaking or going too fast under a safety car or VSC, with a penalty | Gold | A cheeky chibi origami frog in soft leaf green, grinning, leaping high in an arc over a queue of three cute chibi snails waiting patiently in single file (cream bodies, eye stalks, spiral shells in soft lavender, muted terracotta and dusty blue), the front snail startled. The snails stand in for a field crawling behind the Safety Car (redone 16 November 2026 with the snail queue, works; final). The leap doubles as leapfrogging. The lone frog had no story and floated in empty space |
| Sunday Driver | Maximum delta time noted by race control (too slow) | Silver | A cute chibi origami tortoise on its Sunday drive: olive-green faceted shell, sandy-tan head and limbs, a soft brown flat cap, eyes closed in bliss and a content smile, one arm resting on the door and a hand on the wheel of a tiny, stubby vintage pedal car in muted burgundy with cream headlights, a plain cream front panel and folded paper wheels, with a kraft picnic basket strapped to the back. Seen from slightly above at a three-quarter angle (redone 16 November 2026 with the pedal car, works; final). Keep the car generic: bonnet stripes and a grille made it look like a Mini Cooper. Watch for a carved-wood or clay look; it must stay faceted folded paper |
| Failed the Driving Test | Erratic or dangerous driving, with a penalty; never for incidents with a serious crash or injury | Gold | A cute chibi origami duckling learner driver (butter yellow, soft orange beak and feet) standing on the ground and holding up its test result with both wings: a folded kraft-paper clipboard with a small grey clip and a white test sheet with pale blue checkboxes and a big muted brick-red cross, one corner curling up. An awkward, embarrassed "eek" grimace: worried eyebrows, a small wobbly nervous smile and eyes glancing sideways, about to do the waddle of shame. A wide grin read as happy, a downturned pout as too sad (redone 16 November 2026 with the duckling, works; final). We laugh with the learner, never at it. The lone clipboard hovered and had no story |
| Called the Tow Truck | Caused a safety car (short reserve name, if long names don't fit the layout: Towed Away) | Silver | A cute chibi origami badger tow-truck driver (a bold black-and-white striped face, small rounded ears, a soft-blue mechanic's cap, a simple grey body) leaning out of the cab window with a friendly smile and a wave, in a compact soft-teal tow truck with cream windows and round headlights, charcoal wheels, and a grey crane arm with a cream cable and an empty hook: on the way to help, nothing being towed (redone 16 November 2026 with the badger, works; final). Keep the character big and simple: overalls, fingers and an open mouth were too much detail at stamp size. No dog (the mascot) and no mouse (too close to Busytown's mouse mechanic). Teal and no beacons keep it apart from Extra Wide's yellow truck |
| Released Into the Wild | Unsafe release, with a penalty | Gold | An open birdcage with a bird escaping: a dome-topped cage of pale stone-grey folded paper strips (crisp creases, paler reverse side at the folds) with a hanging ring, a medium number of evenly spaced bars and a sage-green folded base; both doors swung wide open, each with three bars; a joyful chibi coral origami bird has just flown out, hovering beside the cage with wings spread, eyes squeezed shut in delight and beak open (redone 16 November 2026, chibi bird added; final). Dropped along the way: the cream and beige cages (too close to the coral), the sage cage (colours clashed), dense bars (too busy) and sparse bars with empty door frames (read as a gazebo). |
| Forgot the Keys | Did not start (DNS) | Gold | A car key with a rounded key fob, left behind on the floor: a dark grey folded fob with two cream buttons, a light grey blade with zigzag teeth and a cream paper-strip key ring with a coral tag, lying slightly angled towards the viewer; beside it sits the chibi heart-collar puppy (warm beige paper, brown floppy ears, coral collar with a heart tag), looking down at the keys with worried brows: "uh-oh, they forgot these". The keys are deliberately oversized next to the puppy (redone 17 November 2026, puppy added; final). Dropped along the way: the keys hanging from a floating wall board (two viewpoints mixed) and from a hook under a small table (nobody keeps keys there). Earlier still, the first version looked like metal and plastic, and its hook plate with two screws read as a face |
| Early Lunch | Retired on lap 1 | Silver | A brown kraft-paper lunch bag, its top rolled over and closed with a folded paper clothes peg (two flat creased strips held by a paper band, no spring) in muted tomato red, with a matching red paper apple; in front of the bag sits a chibi origami hamster (soft grey with a cream belly, puffed cheeks, small ears at the sides), eyes closed in contentment, happily eating a bitten triangle sandwich held in both paws: lunch starts now (redone 17 November 2026, hamster added; final). Dropped along the way: the bright pure red, a plastic-looking peg with a metal spring, and a smaller hamster that blended into the bag and read as a bear cub. Replaces the lunchbox, usually a metal tin |
| Home Before Dinner | Retired later in the race (DNF) | Bronze | A house with a warmly lit window at dusk: a small blue-grey folded paper house with a slate-blue roof, a window with shutters glowing softly like a paper lantern, a curl of cream paper smoke from the chimney, and a red door standing half open with a cream knob, warm light spilling from the gap onto the ground; a chibi origami fox (muted orange with cream muzzle, chest and tail tip) tiptoes towards the doorway in front of the blue wall, front paws raised, glancing back at the viewer with a guilty, sheepish grin: home far too early, hoping nobody notices (redone 17 November 2026, fox added; final). Dropped along the way: smooth painted-card walls and a realistic lamp glow, the fox against the red door (orange on red blended), a hand-on-head version whose knob merged with the paw, and a dark knob |
| Sent to Your Room | Disqualified after the race (DSQ) | Gold | A muted sky-blue folded paper bedroom door in a sage-green folded frame, open just a crack with warm light inside; a yellow time-out sign hangs on the yellow knob, with a chunky folded paper hourglass on it (navy end caps, faceted pale cream bulbs, orange paper sand); a chibi origami panda cub peeks out through the gap, one paw on the door edge, sulking: half-closed eyes glancing sideways, short brows high in the cream forehead, a pushed-out lower lip: "it's not fair!" (redone 17 November 2026, panda added; final). Dropped along the way: bright cyan, a white and then cream frame (the panda's face merged with the doorpost), an angry and then a sad expression (brows merged with the eye patches), a flat pictogram hourglass (read as a loading icon), a glass hourglass with thin posts (not paper, too detailed) and an all-cream hourglass (no contrast on yellow). A "keep out" sign was rejected earlier, as it means choosing to stay in. The same panda as Outside the Lines, on purpose (decided 17 November 2026): the panda is the school family's troublemaker, a running gag like the koala, with a story across the stamps: colours outside the lines, gets sent to its room, gets expelled |
| Expelled | Black flag: thrown out during the race | Platinum | A chibi origami panda cub (the school troublemaker from Outside the Lines and Sent to Your Room) trudging away with a bindle over its shoulder: a big yellow folded paper pencil with a pink eraser and a sharpened tip, with a soft tomato-red and cream gingham bundle tied to the eraser end; it glances back with the same sulky look (half-closed eyes, brows high in the cream forehead, a pushed-out lower lip). Clean faceted paper with only a few crisp folds (redone 17 November 2026, panda added; final). The panda's story ends here: colours outside the lines, gets sent to its room, packs its things. Dropped along the way: the navy boot kicking the satchel, because any boot near the panda read as kicking the panda; a navy check (the pattern stayed, the colour went warmer) and a maroon polka-dot bandana (unpleasant red); a smooth low-poly render and then crumpled, over-creased paper. The pencil bindle was a reserve object from 11 November, unclear until someone carried it. Earlier: an open satchel read as a mouth or a possessed bag |
| Reverse Gear | Most places lost compared with the grid | Bronze | A chibi origami otter (warm medium brown, pale cream face and chest, small round ears, a thick tapering tail) hauling a sturdy gear stick back towards itself with both paws on the knob, leaning back with one foot braced, eyes closed and beaming, blissfully pleased to be choosing reverse. The stick leans towards the otter from a low charcoal rubber gear boot on a charcoal plate; on the big charcoal knob, facing the viewer, a single H shift pattern in cream grooves whose crossbar runs on to the right and down into a small coral dot marking reverse (redone 17 November 2026, otter added; final). Dropped along the way: the brown tiered base (read as a pile of poo), a stick leaning away so the otter seemed to push it, and dark chocolate and greyish cocoa fur (heavy and dull). The otter's pale face keeps it apart from Extra Wide's beaver. Earlier: a double H read as the letters "HH", and never use the letter R |
| All Dressed Up, Nowhere to Go | Fastest lap, but finished outside the points (short reserve name, if long names don't fit the layout: All Dressed Up) | Gold | A bow tie on the dapper penguin from Blue Carpet (charcoal and cream, orange beak and feet): it sits alone on the floor, flippers in its lap, head tilted up and gazing dreamily into the distance with relaxed lids and a softly closed beak, wearing a classic origami bow tie in soft, muted medium teal with cream polka dots, pleated wings and a folded knot, the cream reverse side showing at the folds. Perfectly dressed up, the party only in its head (redone 17 November 2026, penguin added; final). The penguin is the set's gentleman, always dressed for the occasion. Dropped along the way: the midnight-blue bow tie (merged with the charcoal body), a dark teal (too close in value), a big candy-turquoise bow tie with wide round eyes (too much), and half-lowered eyes that read as unimpressed or as an eye-roll |
| Turned Off the Lights | Last classified finisher | Bronze | A bare light bulb just switched off by the last one out: a faceted bulb folded from translucent warm pale cream paper with only a faint fading glow at the filament, hanging from a charcoal folded socket; a thin pale tan paper pull-cord curves out from the side of the socket down to a charcoal pull held up by a chibi origami calico kitten (cream with big soft apricot and charcoal patches), standing on tiptoe below with one paw raised, mid-yawn with eyes squeezed shut and a tiny pink tongue: the end of a long day (redone 17 November 2026, kitten added; final). Dropped along the way: an all-apricot kitten (too close to Home Before Dinner's fox), a tall thin composition, a cord running along the bulb's edge (merged with it), the bulb nearly touching the kitten's ear (cream on cream), and a charcoal cord (read as a heavy cable). Earlier: a beaded chain looked like metal |
| Nothing to See Here | Unlocked nothing all weekend ("The quiet ones"); 0 points | Bronze | A chibi origami cricket in soft leaf green with a paler belly (big round head, long antennae curving back over its head, narrow folded wings along its sides, big jumping legs with the knees drawn up) lounging in a deck chair, hands behind its head, eyes closed and a blissful smile, the picture of doing nothing ("...crickets"; redone 17 November 2026 as a chibi; final). Dropped along the way: the lanky, faceless realistic insect, and a version with short antennae and segmented belly plates that read as a generic bug or a turtle. Without the tumbleweed; light wood frame with coral and cream stripes, the stronger coral variant chosen on purpose for contrast (tested 12 November 2026: works). Seen every weekend, so it has to stay fun. A tumbleweed alone read as messy paper without a desert, and a brown cricket edged towards cockroach. Reels: chirping crickets as the sound for a quiet weekend |

The CMS can suppress an award when the reason isn't funny, e.g. a DNS because of illness or injury. Offence achievements absorb their penalty under the cascading rule. Sent to Your Room shows the disqualification reason as a subtitle (Skipped Breakfast, Scraped the Bottom, Running on Fumes, Bendy Bits), filled in via the CMS.

### Any session (OOF shelf)

| Achievement | What it stands for | Tier | Origami object |
| --- | --- | --- | --- |
| Whole Class Detention | Caused a red flag | Silver | A whole class in detention because of one pupil: three old-fashioned school desks with attached seats in a compact triangle (warm walnut paper, slanted light-wood desktop lids, nothing on the desks), with a round cream classroom clock with a muted brick-red rim just above them, showing half past four. Front: the panda (the school troublemaker) sitting extra upright, paws folded on the desk, eyes darting up towards the penguin, lips pursed in a small folded "o" whistle: "it wasn't me". Back left: the penguin, flippers crossed, glaring down at the panda. Back right: the koala, fast asleep with its head on its desk. All three properly seated, with feet visible under the desks (redone 18 November 2026, characters added; final). The cast's running gags in one picture. Dropped along the way: a bright red clock rim, a penguin looking past the panda, a whistle drawn as a "3" (a number, and it read as a kiss), and characters without legs that read as busts. No blackboard in the object: the school theme background provides it |

Red flags and safety cars only count when race control clearly links them to one driver. In races and sprints, unclear cases go to the CMS; in practice and qualifying they give nothing.

### Penalties (OOF shelf, stack per instance)

| Achievement | What it stands for | Tier | Origami object |
| --- | --- | --- | --- |
| High Five | 5-second time penalty | Silver | A chibi origami monkey (soft browner caramel, pale cream face, ears, palm and belly, curled tail) offering the viewer a high five: wide-angle, forced perspective, the big flat palm with five clearly spread fingers coming straight at the camera, the face fully visible beside it with a cheeky open grin: "up top!" The viewer is the other half of the high five (made 18 November 2026; final). Variant \`high-five--duo.png\`: the monkey and the frog from Queue Jumper jumping into a high five, palms meeting under small cream impact rays (kept as an alternative; the solo monkey reads the "five" better at stamp size). Dropped: a side-raised paw that read as a wave, and an orange tint too close to the fox. A flat palm can also mean "stop"; the grin carries it |
| Perfect Ten | 10-second time penalty | Gold | A judge's scorecard held up by a slow judge: a chibi origami sloth (warm grey-brown, cream face and belly, dark eye-stripe patches, long cream claws) sitting and slowly raising a folded paper scorecard on a wooden handle, with a sleepy, approving smile. The card has a folded border with mitred corners and shows a "10" folded from muted brick-red paper, with an even cream margin around it. The judge is the slowest imaginable, fitting a time penalty (made 18 November 2026, the sloth was Andreas's idea; final). An exception to the no-numbers rule: ChatGPT folded the simple "10" cleanly, so the pipeline doesn't need to add it. Dropped: the monkey with both hands out (read as a hug), charcoal digits (no colour accent), digits nearly touching the edges, and a flat foam-board card |
| Drive-Thru | Drive-through penalty | Platinum | Takeaway on the move: a chibi origami hedgehog (cool grey-brown with cream-tipped folded spines, a pale cream face and belly, a pointed snout, a cheeky grin) speeding past on soft teal roller skates with cream wheels, holding a soft coral folded noodle takeaway box with a cream paper handle in one paw and a matching coral cup with a lid and straw in the other, with cream paper speed strips behind it: food grabbed without stopping, like a drive-through penalty (made 18 November 2026; final). A noodle box, not a bag, to stay clear of Early Lunch's kraft bag; roller skates, not a car, to avoid a fourth vehicle. No logos or red-and-yellow brand colours. Dropped: a cream box that blended into the belly, rusty red-brown spines (too warm next to the coral), and a flat, round face that read as a lion or bear cub |
| Red Light, Green Light | Stop-go penalty | Platinum | The playground game the name comes from: a chibi origami squirrel (warm chestnut, pale cream face, belly and tail tip, a big bushy tail) caught mid-dash the instant the light turns red, frozen on one foot with wide eyes and puffed cheeks, holding its breath, beside a folded paper traffic light on a short post (soft charcoal housing, the top light glowing a soft warm red like a paper lantern, the other two unlit), with a clear gap between them (made 18 November 2026; final). Pure playground: no doll or watching figure, to stay clear of the TV series that made the game famous. Dropped: the squirrel's face nearly touching the housing (shapes merged at small size), and a bright signal-red light |

### Qualifying (OOF shelf)

| Achievement | What it stands for | Tier | Origami object |
| --- | --- | --- | --- |
| Mirror Match | First car out, and the last car through is your teammate | Gold | A chibi origami cat boxing its own reflection, and losing: a slate-grey cat with a cream face, chest and paws and muted red paper gloves, dazed with concentric-circle eyes, a glove to its cheek and yellow dizzy stars circling its head, in front of a freestanding oval mirror on a sage-green stand (pale silvery-blue glass with light streaks), in which its reflection stands poised, gloves up, grinning smugly. Your teammate is your mirror image, and this time the copy came out ahead (redone 18 November 2026 as a chibi; final). Dropped along the way: the angular, faceless cat, a mirror that read as a framed photo, and dizzy eyes drawn as a circle with a "c" (read as the © symbol). A plain hand mirror worked earlier but said too little |
| By a Whisker | Knocked out by less than 0.015 seconds | Silver | A chibi origami mouse (soft taupe, cream belly, dusty-pink ears, nose, paws and tail, no clothes) on tiptoe against a sage-green folded box, straining with all its might, eyes squeezed shut and tongue out, reaching for a folded paper wedge of soft butter-yellow cheese with holes on top; its chunky cream paper whiskers stop with a small but clearly visible gap before the cheese (redone 18 November 2026 as a chibi; final). A generic mouse in our own colours, no clothes, to stay clear of well-known cartoon mice and Busytown. Lesson: round shapes in paper are faceted (octagon-like), never smooth discs. Dropped along the way: the faceless, realistic mouse, an ear with a spiky folded tip, smooth disc ears and a smooth plastic-looking cheese, and whiskers touching the cheese. With the cheese on the floor, he'd obviously get it |
| Deleted Scene | Best Q3 lap deleted | Gold | A strip of film with one frame cut out: a charcoal paper film strip with punched sprocket holes and large, nearly square amber frames, curving in an S, showing a chibi origami goat (cream with soft grey patches, curved horns, a tiny beard) doing tricks: faded hints of the goat in the end frames, a clear run-up and a clear mid-flip, and an empty gap exactly the size of a frame. The cut-out frame lies on the floor in front, slightly bigger because it's closer, with folded corners: it holds the best moment, the goat landing perfectly, arms up, beaming. The best shot got deleted (redone 18 November 2026, goat added, partly steered by Andreas; final). Dropped along the way: plain frames, a gap that didn't match the frame size, and a version where every frame shrank to the gap's size. The stamp background shows through the gap |
| Holding the Door | Slowest in Q1 | Bronze | A hotel doorman holding the door for everyone: a chibi origami walrus (warm taupe-brown, a big droopy cream moustache, short cream tusks) in a burgundy doorman's cap and uniform with gold trim, standing inside a cream folded paper doorframe, stepped to the left, holding a wide-open forest-green folded paper door with one flipper and gesturing "after you" towards the free half of the doorway, beaming. The slowest in Q1, politely letting the whole field through (redone 18 November 2026, walrus added; final). Dropped along the way: the cap hanging on a burgundy door (an open red door like Home Before Dinner), a walrus blocking the doorway, an empty doorway that left a hole in the image, a cheetah dashing through (too busy), a three-quarter view, smooth painted-wood panels, and the doorstop (redundant once someone holds the door). Not the penguin: it's in three stamps already, and Blue Carpet tells a similar letting-others-pass joke |

### Practice (OOF shelf, light "Friday Report")

| Achievement | What it stands for | Tier | Origami object |
| --- | --- | --- | --- |
| Overtime | Most laps driven across all practice sessions of the weekend combined, once per weekend, awarded after the last practice session; a tie on the top total is shared (decided 18 November 2026: "no award on a tie" left 22 of 90 weekends empty) | Bronze | A busy bee working overtime: a chibi origami bee (soft mustard and charcoal stripes, small rounded cream wings with motion lines, curled antennae, no stinger) hovering beside a tall folded paper takeaway coffee cup with a pale cream steam curl and hugging it, wide awake with big over-caffeinated eyes and a determined grin, with two empty cups at its feet (one on its side, one crumpled). Cream cups, dark brown lids, ribbed dusty-blue sleeves, the complementary colour to the bee (redone 18 November 2026, bee added; final). Dropped: kraft sleeves (the bee melted into the cup) and a white steam curl (cut-out risk). Replaces the alarm clock: a metal object and a second clock next to Whole Class Detention |
| Practice Makes Imperfect | Most deleted laps across all practice sessions of the weekend combined, at least 3, once per weekend, awarded after the last practice session; a tie on the top total is shared (decided 18 November 2026) | Bronze | A chibi origami seal pup practising its throws, and missing: a soft dove-grey seal with a cream belly and muzzle, tongue poking out, cheerfully undeterred, has just flung a crumpled paper ball that arcs high over a pleated sage-green paper wastebasket overflowing with crumpled pale-cream notebook paper (soft blue ruled lines), with two earlier misses on the floor. Lots of practice, still not perfect; seals are the classic ball-tossing act (redone 18 November 2026, seal added; final). Keep the distance between seal and basket: a version with the seal right against the basket lost the story. Dropped: white paper balls (cut-out risk). Edge placement of a flying object doesn't matter: the pipeline centres everything after removing the background. A lone paper ball was just a ball; the basket and the missed throw make it rejected drafts |

### Glory shelf (trophy cabinet, no OOFscore points)

| Achievement | What it stands for | Tier | Origami object |
| --- | --- | --- | --- |
| Did the Thing | Win | Gold | A big paper trophy held high by the mascot dog (cream, brown ears, red collar with a heart tag), with short, chubby front legs, its head tilted in joy, eyes squeezed shut and a big open grin. The cup is golden-yellow outside and cream inside, with a pleated bowl and folded strip handles, a honey-oak stepped base, and a pale cream paper disc on the front carrying a bold folded "1" in muted brick red (redone 18 November 2026, mascot added; final). Podium trio: three different characters (P1 the dog, P2 the cheetah, P3 the bunny), each with a trophy and its number on a cream disc. Dropped along the way: the rosette on the cup (too busy once the dog held it), dark brown, bright blue (read as a toddler toy) and charcoal bases, a red "1" straight on gold (unreadable), the base touching the dog's head, and stretched, thin arms |
| Silver Lining | Second place. Third place is Solid Bronze; together with Did the Thing (win), the podium follows its own colours: gold, silver, bronze | Silver | A silver trophy held up by the golden chibi cheetah cub from Smile for the Camera (golden yellow, cream belly, tear-marks, folded octagon spots, striped tail; toned down to the style standard's large, clean planes on 18 November 2026), standing and showing off its cup with a cheerful, eyes-closed grin: the fastest animal on earth, still second, and happy with it. The cup is a soft, pale silver-grey paper with a cream inner rim, folded strip handles and a honey-oak stepped base, with a bold folded "2" in muted brick red on a cream disc (made 18 November 2026; final). Dropped: the grey bunny with this silver cup (grey on silver; the bunny moved to Solid Bronze), many small spots (busy at stamp size), smooth planes with round sticker-like spots (redone to match the style anchor) and a more muted ochre (the golden yellow was preferred, and the anchor gets recoloured to match it). Replaces the second-prize rosette with a cloud (tested 11 November 2026; a plain cloud read as a weather icon). The podium is still one set, now as three trophies of the same shape with their numbers |
| Solid Bronze | Third place | Bronze | A bronze trophy hugged by the dove-grey chibi bunny from Table for One (long pink-lined ears, no napkin), standing, eyes squeezed shut and grinning with delight: thrilled just to be on the podium. The cup is a soft copper-bronze paper with a cream inner rim, folded strip handles and a honey-oak stepped base, with a bold folded "3" in muted brick red on a cream disc (made 18 November 2026; final). Podium trio: three different characters, since three different drivers share a podium (P1 the dog, P2 the cheetah, P3 the bunny), each holding a trophy with its number on a cream disc. Colour rule: the character contrasts with its trophy (a warm character with a cool trophy and the other way round). Dropped: the same dog on all three trophies (one driver can't take the whole podium), the beaver (defined by his trucking job), the otter (brown on bronze) and the bunny with silver (grey on silver). Replaces the third-prize rosette with a bronze ingot (tested 11 November 2026) |
| Plot Twist | Surprise pole | Platinum | A reader caught off guard by a plot twist: a chibi origami red panda (muted russet, cream face markings and eyebrow patches, dark brown limbs, a ringed tail) sitting with an open book on its lap (teal hardcover, cream pages with grey line strokes, a red ribbon bookmark), leaning back in shock with huge eyes, a round open mouth and raised paws, as one full-width page rises from the book and twists around its length like a corkscrew beside its face (redone 18 November 2026, red panda added, the first image made in the style standard from the start; final). Dropped along the way: a long paper streamer instead of a page, a page that only curled over at the top, a narrow ribbon-like page close to the cheek, and a bright orange. Not to be confused with the school panda: russet and ringed versus black and white |
| Giant Slayer | Surprise win | Platinum | A golden chess pawn held high like a trophy by the mouse from By a Whisker (taupe, cream belly, dusty-pink ears, nose, paws and tail, chunky cream paper whiskers), beaming with eyes squeezed shut as it stands on the long side of a much bigger toppled chess king in deep, muted plum (a flat round base, a tapering body, a collar, a crown and a small cross): the smallest beats the biggest, and the mouse that missed the cheese by a whisker topples the king (redone 18 November 2026, mouse added; final). Dropped along the way: a bright violet king (purple and gold read as sports colours again), a lumpy dumbbell-shaped king with the mouse on its base, and the mouse without its whiskers. Replaces the slingshot: after six rounds, no angle read as a slingshot at a glance (front views read as a figure with raised arms, side views as an L-shape). Colors chosen with care: no black or brown king, so no light-versus-dark reading; a bright violet king looked like LA Lakers purple and gold; the winner stays golden because the eye goes to the brightest color |
| Took the Scenic Route | Win from P10 or lower on the grid | Platinum | A tortoise and hare ending: the chibi tortoise from Sunday Driver (olive-green shell, sandy-tan skin, soft brown flat cap) stands large in the foreground at the end of a winding route, both arms up, cheering with eyes closed and waving a black-and-white chequered flag; behind it lies a smaller, tilted folded paper map (accordion panels, pale sage land, cream paper, dusty-blue rivers) whose muted brick-red dotted route snakes from the far corner all the way to its feet. The Sunday driver who dawdles takes the long way round and still wins (redone 18 November 2026, tortoise added; final). Dropped: loud green and red map colours, and a tiny tortoise perched on the map's edge (the map became the subject again) (short reserve name: Scenic Route) |
| Clean Sweep | Grand Chelem: pole, win, fastest lap and led every lap | Platinum | A perfect weekend, swept clean: the seal pup from Practice Makes Imperfect (dove grey, cream belly and muzzle, no whiskers) sits upright and sweeps with gusto, eyes closed and beaming, holding a folded paper broom (muted brick-red handle, soft golden paper-fringe bristles, two sage-green bands) that sweeps away a small pile of its old missed throws: crumpled pale-cream notebook paper balls with blue ruled lines. In practice it couldn't hit the basket; here it does everything (redone 18 November 2026, seal added; final). Caption idea (Andreas): "Sealed the Grand Chelem"; also "signed, sealed, delivered" for a dominant drive. Dropped: loud red, yellow and green broom colours, and whiskers (to match Practice Makes Imperfect) |
| Class Dismissed | Championship clinched | Platinum | A graduation: the penguin (charcoal and cream, orange beak and feet, wearing its teal polka-dot bow tie from All Dressed Up) has just tossed its graduation cap (mortarboard) high into the air, flippers up, beaming with eyes squeezed shut, holding a rolled cream paper diploma tied with a muted brick-red ribbon. The cap is a softer mid cobalt blue with a golden-yellow paper fringe tassel (navy disappears on the blackboard; still to check on the blackboard background). School's out: the champion graduates top of the class (redone 18 November 2026, penguin added; final). Two arcs close here: the panda (the troublemaker) was expelled, the model student graduates; and the dressed-up penguin finally has somewhere to go. Dropped: a too bright, saturated cobalt. Replaces the school bell: a metal bell doesn't convince as paper |
| To the Rescue | Called up to race as a replacement driver | Gold | The reserve rushes in: the butter-yellow chibi duckling from Failed the Driving Test (the learner; reserve drivers carry an L-plate) runs in eagerly, holding a lifebuoy up with both wings, ready to throw it, with level brows, bright eyes and a big confident grin. The lifebuoy is a ring of muted tomato-red and cream folded paper segments with a muted navy cord held by four small bands (redone 18 November 2026, duckling added; final). The learner who failed the test gets the call-up anyway. It holds the ring, it doesn't wear it: the rescuer, not the rescued. Dropped: bright signal red and near-white segments (cut-out risk), and an angry expression. Without the cord it read as a glazed donut; a twisted cream rope looked messy and too much like real rope |

### Safety Car (own stats corner, no OOFscore points)

| Achievement | What it stands for | Origami object |
| --- | --- | --- |
| Took the Lead | The safety car ran 8 or more laps in one race | The brown-eared origami dog with the red heart collar (the same dog as It Was Like That When I Got There), trotting proudly with its own teal paper lead in its mouth, the lead clipped to the collar (tested 15 November 2026, works, passes the 150 px test) |
| Second Helping | 2 or more safety car deployments in one race | The Safety Car came back for seconds: a faceted yellow paper bowl piled high with quilled paper spaghetti in two tiers, each with tomato-red sauce, a green basil leaf on top, and a kraft paper fork lifting a twirl. No meatballs (Meatball Sub owns those). Renamed from Back Again on 15 November 2026 (tested, works). Tried and dropped: a boomerang (read as a tick, a slingshot and a car-brand double chevron) and rice (read as ice cream) |
| Frequent Flyer | Season count of deployments (end-of-season award) | A sage-green paper suitcase with kraft corners, straps and handle, covered in text-free stickers: a blue circle, a paper plane, a yellow sun, a lavender star, a pale blue cloud and a striped oval (tested 15 November 2026, works). The star is lavender, never solid red, which can read as a political symbol. A bag tag on the handle was tried and dropped: too small at stamp size |
| Virtually There | A VSC deployment | An origami cow bust (cream with dark brown patches, pink snout, a smile, cream horns) wearing a dusty-blue paper VR headset with a cream strap (Andreas's idea; tested 15 November 2026, works). A nod to the real story of farmers giving cows VR headsets showing summer fields. Possible occasional variants: a fox or a bunny in the same headset (not decided). Dropped: the empty headset (a product shot) and a kraft-cardboard viewer (looks like a branded product) |

### New for 2027 (from discovery round 2, to build)

Tiers are proposals based on frequency; the test run sets the final ones.

| Achievement | What it stands for | Shelf | Tier (proposed) | Origami object |
| --- | --- | --- | --- | --- |
| Nearly Famous | Finished P11, just outside the points | OOF | Bronze | A matte honey-gold 3D origami star: four crisp points, the upper-right point folded down at one clean crease and hanging limply along the side, never hooked like a beak (tested 15 November 2026, works). Tried and dropped: a spotlight just missing a star (the "nearly" detail vanishes at stamp size) and an unfinished rosette (read as a pie chart) |
| Economy Class | A driver from a top-four team knocked out in Q1 | OOF | Silver | A posh elephant in an economy airline seat: a warm-grey origami elephant with cream inner ears, a coral neck pillow and a small charcoal top hat with a burgundy band, sitting properly in an upright blue airline seat with a white headrest cover and cream legs (tested 12 November 2026: works). The joke is status (the big shot in the cheap seats), never size: a squeezed-in elephant read as a joke about larger passengers. A boarding-pass paper plane, a window and a seatbelt were tried and dropped |
| Peaked Too Soon | Pole position, but no podium | OOF | Gold | A blue origami mountain with a cream snowcap and an empty summit; a red flag drooping from an upright wooden pole planted in a slot halfway up the slope, centred, just below the snowcap: the flag went in before the top (tested 14 November 2026, works). Earlier tries: a flag on the summit reads as the classic "goal achieved" icon, a hole at the top turned it into a volcano or Mount Fuji, a flag lying on the slope merged with the outline, and a floating flag had no clear direction |
| Led Astray | Led the most laps, but didn't win | OOF | Gold | A compass with its needle spun the wrong way: a folded teal pocket-compass case with its loop at the top center, aligned with the top marker, a cream face with four small triangle markers (no letters), a coral and grey needle pointing off at a crooked angle, and a short curved spin trail behind its tip (tested 12 November 2026: works) |
| Double Detention | Penalty for serving a penalty incorrectly | OOF | Gold | Two pale pink detention slips, offset and stacked, held by a grey paper clip, each with printed lines, a signature scribble and a round red stamp; one corner curls up (tested 11 November 2026: works). Pink slips are mostly American, but two signed and stamped forms read as "two official penalty notices" anywhere, which matches the trigger |
| Fool's Gold | Fastest in at least one practice session, then qualified P11 or lower. Decided after qualifying, for every driver it applies to; a driver who topped more than one session gets it once | OOF | Gold | A chocolate coin with its gold wrapper torn open at the top: two thirds still wrapped in golden paper with a crimped rim and a raised ring, the top third revealing folded chocolate-brown paper with the same rim and ring (tested 12 November 2026: works). Looked like gold on Friday, turned out to be chocolate by Saturday. Replaces the pyrite nugget (metal and foil); a diagonal split read as a yin-yang |
| Sibling Rivalry | Incident with your own teammate in a race or sprint; both get it, no blame | OOF | Gold | Two little origami birds sitting back to back in a sulk: mustard bodies, ochre wings folded across their chests like crossed arms, cream bellies, coral beaks and feet, beaks up and turned away; the left one slightly bigger, like an older sibling (tested 12 November 2026: works). The wishbone was dropped: a snapping bone read as bodily harm, which OOF never shows; tangled kites stayed in reserve |
| First Time for Everything | Career first points, podium, win or pole (the more specific glory achievement wins) | Glory | Gold | A cupcake with one single birthday candle (a first birthday): a pleated sky-blue paper liner, a swirl of pink folded frosting with paper sprinkles, and one red-and-white striped candle with a yellow paper flame (tested 11 November 2026: works). A lone candle would clash with Table for One's candle and doesn't say "first" |
| Charging Rhino | Gained 10 or more places from grid to finish | Glory | Silver | A charging rhino, head down, horn forward: a bold, angular slate-grey origami rhino with a lighter underside and cream horns, coming diagonally towards the viewer from a three-quarter front angle (tested 11 November 2026: works) |

Also to build: offence achievements in practice sessions (e.g. a grid penalty for a practice incident), and an achievement for a grid penalty itself, which the penalty set doesn't cover yet.

**Built Different** (glory shelf, no points, manual only). For a driver who walked away from a heavy crash. Origami object: a knight's shield (protection, and a subtle nod to the safety of the cars): upright heater shield with a double-folded golden rim and chevron, burgundy and cream fields, and a big crumpled dent in the cream upper corner and the rim, but intact (tested 11 November 2026: works). Blue and yellow were dropped: on a shield that survived a heavy hit they read as a nod to the Ukrainian flag, and OOF stays neutral.

- Never automatic: awarded by hand in the CMS, and only once it's confirmed the driver is OK (e.g. the next day), because an injury can turn out worse later.
- Never when anyone else was hurt, and never on a sensitive weekend.
- Tone is relief and respect, never "cool crash": the compliment is about the driver's toughness, the crash itself is never the joke.
- Related: after a heavy crash, the OOF awards for that driver (e.g. Home Before Dinner) should go to review instead of being posted automatically. Signals in the data: a red flag, the medical car, a car stopped for a long time. To build in the engine.

**Zoomies** (glory shelf, no points, Bronze). The highest speed-trap reading in the race: a parody of F1's own top-speed award. Origami object: a close-up side view of a husky's head running into the wind, grey and white with a white face mask, eyes narrowed with joy, mouth open with a pink tongue, and cheek and neck fur made of layered paper fringe streaming backwards (tested 11 November 2026: works; keeps the dog theme of Lapped Dog and Good Boy, but clearly different from the cream dog). Data: the speed-trap speed per lap in session\_laps (OpenF1). Season-pack idea for later: an OOF twist for the fastest through the speed trap who finishes outside the points or sets the slowest lap.

**Kept for a future season pack:** Lost by a Nose (less than 0.15 s behind the car ahead at the flag), Wrong Place, Wrong Time (qualifying lap deleted for double yellows), So Near, So Far (retired while in the top 3), Would Have Made It (out in Q1 or Q2, but a deleted lap beat the cut-off), Lap One Freefall (lost 8 or more places on lap 1), Benefit of the Doubt (lap time reinstated), Garage Day, Lap One Hero, Back of the Bus, Spare Parts, View from the Front, Friday Hero.

## Scoring and rarity

Only OOF achievements earn points; the sum is the season's OOFscore leaderboard.

| Tier | Points | Example |
| --- | --- | --- |
| Bronze | 20 | Holding the Door (every weekend) |
| Silver | 50 | Good Boy, Perfect Ten |
| Gold | 100 | Released Into the Wild, Drive-Thru |
| Platinum | 200 | Expelled, Red Light, Green Light |

The base points are even so that the team-form multipliers (×2, ×1, ×0.5) always give a whole OOFscore. They were doubled from 10, 25, 50 and 100 on 17 December 2026; every ranking stayed the same.

The tiers in the achievement tables are final, set by the test run on 2023 to 2026 data (by awards per race weekend: 1 or more Bronze, 0.25 or more Silver, 0.05 or more Gold, below that Platinum, with a few deliberate exceptions). Glory achievements show their tier but earn no points.

Deliberate exceptions to the frequency rule (decided 1 December 2026, after the tier audit):

- Penalty stamps follow severity, not frequency: High Five Silver, Perfect Ten Gold, Drive-Thru and Red Light, Green Light Platinum. The rule "an achievement never supersedes a heavier penalty stamp" depends on this ladder.
- Table for One stays Bronze: missing stop-time data holds its count down. Fine Dining stays Bronze because it is one per weekend by design (its data is complete).
- Practice awards are capped at Bronze (Practice Makes Imperfect, Overtime): practice is low-stakes.

Called the Tow Truck and Whole Class Detention match the rule once their review candidates are counted (every detection waits for review). The audit of 1 December 2026 also moved Teacher's Stare to Bronze (1.2 per weekend; its scope widened and the tier never followed) and Bubble Burst to Platinum (0.011 per weekend), and set Clipped Wings at Platinum (0.043).

- Tiers come from a test run on 2023 to 2026 data, not from guesses.
- Slides can show rarity: "Lapped Dog · Bronze · unlocked 31 times this season".
- Penalties stack: points per instance, shown once on the slide with a counter (High Five ×2), season total in the trophy cabinet.
- Threshold achievements (blue flags, deleted laps) unlock once per race.
- Driver-specific variants: an optional variant name per achievement and driver, used only for widely known catchphrases. It counts as the same achievement. Example: MaxSettings's Outside the Lines becomes Off Course, with "Outside the Lines · MaxSettings edition" as subtitle.

**Cascading achievements**

- One event, one achievement: when several achievements come from the same event, only the most specific one counts and appears on the slide.
- Bumper Cars absorbs the incident note (It Was Like That When I Got There) and the time penalty; the slide shows the penalty size as detail, e.g. "Bumper Cars · 10 s".
- Other overlaps: Good Boy replaces Lapped Dog; Fine Dining replaces Table for One; Teacher's Stare replaces Outside the Lines; a High Five for track limits replaces both track-limit achievements; Expelled replaces Sent to Your Room; Released Into the Wild absorbs its time penalty ("Released Into the Wild · 5 s").
- Separate events still stack: a crash on lap 30 and being lapped both count.
- In the pipeline: a "supersedes" relation between achievements; after calculating, any achievement covered by a more specific one from the same event is removed.
- Later option: frequent, funny combinations can become their own rare combo achievement.

## Nicknames and mottos

Every driver gets one positive, one-word nickname and a motto; no parody team names, teams go by colour ("the orange garage").

**Rules**

1. Positive or neutral at its core: teasing a fan would say with a smile.
2. About racing or the name, never the person: no looks, nationality, family, private life or money.
3. Survives a good weekend: "MaxSettings wins!" works.
4. Conjures its own image, not the real name with a letter changed (RainLance passes, it's a rain dance).
5. Nothing tied to serious crashes or injuries.
6. Double-entendre check before launch.

Multi-word nicknames are written in CamelCase: ChecoMate, BottomsUp.

| Team | Driver | Nickname | Prop | Motto |
| --- | --- | --- | --- | --- |
| Red Bull | **Verstappen** | **MaxSettings** (the gamer phrase "max settings": everything turned all the way up, speed, aggression and radio honesty included; a nod to his sim racing; decided 12 November 2026, replacing Overstepper, which sounded like a judgement of the person). Achievement variant: Off Course, his "of course" catchphrase, for Outside the Lines | Helmet prop: the Dutch lion, in our materials. First choice: a lion's mane of fringed orange crepe or construction paper around the helmet (like a children's craft lion mask; orange as his personal colour). Fallback if the mane doesn't translate: a papier-mâché lion as a hood ornament on the nose. Car prop (decided 13 November 2026): a paper mixing panel with every slider pushed to the top, its scale a paper gradient running from green through yellow and orange to red | Everything on max |
| Red Bull | **Hadjar** | **HadYouThere** ("had-ya" sounds like Hadjar; the cheeky "had you there!" of a surprise move) | An oversized ace of hearts tucked into the side of the car: an ace up his sleeve (decided 13 November 2026). Hearts rather than spades, which carries the "death card" and Motörhead baggage; the red heart also stands out against Red Bull navy. A plain "A" in the corners so it reads as an ace, not a love card; if image generation garbles it, a large central heart with blank corners is the fallback. Jack-in-the-box dropped (its head is a face), whoopee cushion dropped (bottom humour belongs to Bottas) | Gotcha, every time. |
| Mercedes | **Russell** | **GoldRush **(always chasing the podium). Caption variant, used sparingly: RussTussle, for a hard wheel-to-wheel fight. Added 13 November 2026 | Oversized gold paper podium, brought "just in case": a proper 2-1-3 shape (highest step in the middle), no numbers (the heights tell the story), placed so the rear wheel doesn't hide it. Decided 13 November 2026; the medal fallback is dropped (it would clash with the Silver Lining and Solid Bronze rosettes). Helmet: mostly gold with a silver stripe (Mercedes suit is silver) | Always dressed for the podium (a nod to his sharp dressing and his podium prop) |
| Mercedes | **Antonelli** | **Kimissimo** (the Italian superlative, as in bellissimo, on the name everyone calls him; 2026 champion, the youngest ever) | Gelato cone taped to his car, one scoop per world title (one scoop for 2026); may be upgraded to an espresso cup when he's older | One scoop and counting (dynamic: it follows the scoops on his gelato cone, so "Two scoops and counting" after a second title, and so on) |
| Ferrari | **Leclerc** | **LeClutch **(comes in clutch in qualifying). Easter egg: LeChuck (Monkey Island; Chuck = Charles) as a one-off caption, e.g. on a Halloween weekend, never as artwork. Caption variant, used sparingly: LeCheck, a nod to Ferrari's "we are checking" radio line. Added 13 November 2026 | Oversized paper stopwatch strapped to the side of the car: a Ferrari-red folded case, a cream face and a big button on top (paper, not chrome, per the metal rule; decided 13 November 2026). Helmet design: a black-and-white piano-key stripe over the top (a nod to his music) | Hits the right notes |
| Ferrari | **Hamilton** | **HammerOn** ("Ham" + still pushing, a battle cry: "Hammer on!"; three syllables like Ham-il-ton; also a guitar technique, a harmless musical double meaning; decided 12 November 2026 over HammeringOn, which has four syllables). Caption variant, used sparingly: HamItUp, for a theatrical radio moment | Oversized cardboard hammer strapped to the side of the box | Let's keep hammering (his own "Let's keep pushing"). Also: "Nailed the apex" as a caption line or variant for a podium or win (a nod to Apex, the working title of the F1 film he produced) |
| McLaren | **Norris** | **SoftLanding **(Lando + landing: brought the 2025 title home by two points; also his gentle side). Confirmed 13 November 2026 over LandSlide. LandSlide stays as a one-off caption for a truly dominant win ("That's a LandSlide"). Captions keep "soft" about the landing, never about his racing. | Parachute on the back of the box | Always sticks the landing |
| McLaren | **Piastri** | **Plasteri** (the quiet one who lets his driving do the talking). Caption variant, used sparingly: PastryChef ("Piastri" sounds like "pastry"), e.g. "PastryChef serves another one" or "Let him cook". Decided 13 November 2026. | Two crossed plasters over the chin bar of the helmet (real plasters with dots and rounded ends, skin-tone beige, clearly different from damage tape) | Lets his driving do the talking |
| Racing Bulls | **Lawson** | **Outlawson **(outlaw + Lawson: the feisty rebel fans root for; keep captions playful, never "dirty driver"). Evolution: LawFirm (he stands firm and never gives an inch). Outlawson is his outlaw period, a stint here and a stint there; once he is truly established on the grid, he evolves into LawFirm. Caption ideas: "Outlawson has gone corporate", "LawFirm doesn't settle". Decided 13 November 2026. | Cowboy hat on the helmet | Stands his ground (carries over to his LawFirm evolution: he stands firm) |
| Racing Bulls | **Lindblad** | **LindBud**, evolving to **LindBloom** (bud as in buddy, the friendly teenage rookie, and as in a flower bud that opens after his breakthrough; decided 12 November 2026) | A folded paper rose bud taped to his car, opening into a full rose after the evolution (the origami rose is a classic fold). Evolution teaser: the bud in silhouette, then the reveal of the bloom. Caption Easter egg at the reveal: Lindblad means "linden leaf" in Swedish, but linden blossoms are too small to read at stamp size | Born to bloom |
| Alpine | **Gasly** | **Gasmania** (Gas + Beatlemania: the excitement around a driver). Easter egg: **MonzaMaster** as a one-off caption or variant at the Italian Grand Prix (his 2020 Monza win) | A red jerry can (fuel can) strapped to the car | Thrives under Pierre pressure. "Pierre Pressure" can also be a driver-specific variant, e.g. as the reason on Sent to Your Room for a tyre-pressure disqualification, or for a long defensive stint. More caption puns in the same family: "Under Pierre review" (a stewards' investigation, neutral, never implying dirty driving) and "Top of his Pierre group" (after beating the midfield). Added 13 November 2026 |
| Alpine | **Colapinto** | **FranTastic** (Fran + fantastic, with a hidden "fan" for the loudest fan following on the grid; fits his self-confidence. Chosen 13 November 2026 over FranCoaster, whose roller coaster quietly says "up and down". The edge comes from the prop and motto) | An oversized stadium foam finger, pointing forward, strapped to the car (no text); links to the Big Fan achievement | Louder than the grandstand |
| Haas | **Câmara** | **RafaCut**, evolving to **Rafined** ("rough cut": the uncut gem becomes refined; also a nod to Brazil's diamond history) | Oversized cardboard diamond strapped to the box: faceted and gleaming on one side, still rough on the other; fully polished after the evolution | Always Camara-ready (Câmara sounds like "camera"; "camera-ready" means polished, where RafaCut → Rafined is heading). Easter egg: a "Câmara edition" of Smile for the Camera if he earns that stamp. Added 13 November 2026 |
| Haas | **Bearman** | **BearlyBraking **(barely braking: the late-braking, brave racer) | Two round bear ears on the helmet | Bear with me (the polite warning before the lunge up the inside; after a bad day it simply asks for patience). BearDown was rejected: after a crash it reads as "man down". Added 13 November 2026 |
| Audi | **Hülkenberg** | **Peako** (Peak + Nico: the long climb to his first podium; short, a nice change from the longer names). Made definitive on 13 November 2026 over Peakenberg | Climbing gear: a coil of climbing rope with a carabiner strapped to the car, optionally with an ice axe (never the axe alone: it would look like HammerOn's hammer at small size) | The view was worth the climb |
| Audi | **Bortoleto** | **Gabbles**, evolving to **Gabblefly** (Gabi + Bubbles, both names he goes by; Bubbles is part of his own branding). Evolution teaser: a cocoon hanging from his bubble wand | Bubble wand plus a small bottle of bubble solution strapped to the side of the car; a bubble with an iridescent sheen forming on the loop, and one or two bubbles fixed on a thin wire. After the evolution: small cardboard butterfly wings on the back. Visualisation to be checked in the thumbnail test (the bottle alone may be the strongest silhouette) | Bubbling up (rising through the ranks, and Gabbles rising towards Gabblefly). Caption: "DoubleBubble" for a double points finish or two strong weekends in a row (caption only: in British slang it also means double pay). BubbleUp was a strong contender as a nickname, but the Gabbles → Gabblefly evolution stays. Added 13 November 2026 |
| Williams | **Albon** | **Alexactly** (Alex + exactly: precision, skill not luck; replaced Albonanza on 13 November 2026, which suggested a windfall and leaned towards money) | A paper dartboard with one dart dead centre, strapped to the car | Right on the dot |
| Williams | **Sainz** | **Smoothie** (smooth driving; affectionate and never negative. Changed from Smoothiez on 13 November 2026, which read awkwardly. A conscious exception: no piece of his name, and only a quiet nod to his "Smooth Operator" radio moment without naming the song) | Smoothie cup with straw taped to the box | Operating one move ahead (a full-circle nod to his famous radio moment, without "smooth") |
| Aston Martin | **Alonso** | **PlanNando** (Plan + Nando: a wink at the famous "El Plan" meme, the master plan that may or may not exist; works as praise after a great race and as a gentle tease after a bad one; decided 12 November 2026) | A rolled-up paper blueprint tucked into the car: the secret plan | Won't retire before #33 |
| Aston Martin | **Stroll** | **RainLance** (rain dance + Lance: his clearest strength is the wet, and a rain dance is what you do to make it rain. Replaced Stroller on 13 November 2026: a stroller is pushed by a parent, too close to the family reading. Runner-up: FreeLance, dropped for a possible job-security reading. Visuals never use costumes or ritual imagery) | A paper jousting lance strapped to the car, with a small rain cloud at the tip and two or three drops falling from it. Never a single drop on its own: that could read as a tear | Bring on the rain |
| Cadillac | **Pérez** | **ChecoMate** (Checo + checkmate: his famous defending leaves the rival behind with no moves left. Replaced CheckEngine on 13 November 2026, whose core was a car fault. Captions never twist it into "Checomated") | An oversized paper chess rook strapped upright to the car (the piece that holds a line; kept apart from Giant Slayer's pawn and king) | Checo your mirrors (a cheeky warning to whoever is ahead during a comeback drive) |
| Cadillac | **Bottas** | **BottomsUp **(a toast, with a wink to his calendar) | An empty paper glass taped upside down to the side of the car, its bottom pointing up: "bottoms up" as one still object, no bubbles or tilt (decided 13 November 2026) | Cheers to that (also fits as a farewell toast if he ever retires) |
| Out (left Haas after 2026) | Ocon |  |  |  |

Driver names: **bold** = nickname locked in, *italic* = under consideration. All 22 nicknames locked in on 13 November 2026. Planned: once this table is final, a second table for the most likely reserve and stand-in drivers (for example Tsolov at Racing Bulls/Red Bull).

**Replacement and reserve drivers**

- Achievements belong to the person, not the seat: a stand-in keeps what they unlock and appears in the OOFscore leaderboard, just like in the official standings.
- The pipeline never assumes a fixed grid: drivers are read per session and matched on driver number.
- At the start of each season, every team's reserve drivers (around 11 to 15) get a light identity: nickname, motto, team colour and a prop.
- Reserve and replacement drivers carry an L-plate (learner sign) on their license plate.
- Unknown drivers get a generic stand-in character (team colour, L-plate, no prop) and are flagged in the CMS for a proper identity later.
- Rookie FP1 outings: practice achievements only count for race drivers.

**Legends (for throwback posts)**

Drivers from earlier eras get nicknames too, with the same rules as the current grid, shown with the era's film look and period-accurate cars and helmets.

| Driver | Era | Nickname | Prop | Motto |
| --- | --- | --- | --- | --- |
| *Mansell* | 1980s–1990s | **Manstache** (Mansell + his iconic moustache) | A big felt moustache stuck onto the chin bar, just below the visor |  |
| *Häkkinen* | 1990s–2000s | **Sighkkinen** (sigh + Häkkinen, keeping his double k: his famous long sighs before answering) | A puffy cardboard breath cloud with three dots in it, taped to the car: the long exhale and the answer that's still coming |  |
| *Schumacher* | 1990s–2010s | **SchuTime** (showtime: the dominant era when every race was his show). Purely celebratory: never anything about crashes, injuries or health, no damage on his character, CMS override for any achievement that could touch on it | An oversized gold cardboard racing boot taped to the car (gold for seven titles, and it stands out against the red car) |  |
| *Lauda* | 1970s–1980s | **LaudAndClear** (Lauda sounds like "louder"; famously blunt and direct). Backup: **Lauded**. Nothing about his 1976 crash or injuries, and no red cap (tied to his burns) | A rolled-up cardboard megaphone taped to the car |  |

Candidates still to name: Senna, Prost, Räikkönen ("Bwoah", "Leave me alone, I know what I'm doing", the ice cream during a rain delay), Webber ("Not bad for a number two driver"), Button, Vettel, Rosberg, Barrichello, Hunt, Gilles Villeneuve.

**Throwback moments (OOF Classics candidates)**

| Race | Why |
| --- | --- |
| 2005 United States GP | Only six cars started after the Michelin-shod teams pulled out after the formation lap |
| 1996 Monaco GP | Only three cars running at the finish; Panis won for Ligier from 14th on the grid |
| 2021 Belgian GP | A few laps behind the safety car in pouring rain, half points awarded: the ultimate Nothing to See Here |
| 2003 Brazilian GP | Red-flagged chaos; the win went to Fisichella days later |
| 2012 Spanish GP | Maldonado's surprise win for Williams |
| 2011 Canadian GP | The longest race in F1 history; Button won after being last at one point |

Excluded: moments that collide with the purely-celebratory legends (e.g. Schumacher's 1997 Jerez disqualification).

**The safety car (cameo character)**

A recurring side character that makes the occasional cameo and has its own achievements.

- Design: the same base model, wearing a smaller, lower, modern sports coupé as the costume. The key element is the light bar on the roof (amber and green), which makes it recognisable even at thumbnail size.
- Prop: an oversized safety pin (safety car, safety pin), taped to the car or pinned through the costume as if holding it together.
- Fully generic: neutral colours (e.g. silver with high-visibility yellow stripes), no logos, and never based on the real safety cars or their real driver.
- VSC version: the same Safety Car character as a "ghost": dashed outlines, slightly transparent.
- Achievement ideas: Took the Lead (8 or more laps behind the safety car), Second Helping (several deployments in one race), Frequent Flyer (season count, for the Oofies), Virtually There (a VSC deployment; achievement art: a cow wearing a paper VR headset). Data comes from the OpenF1 race control messages.
- Kept out of the OOFscore: its own small stats corner, the occasional cameo, and an award at the end of the season.

**Rufus Oofley (presenter character)**

OOF's own veteran motorsport presenter: an original character, not a parody of any real presenter or commentator. Warm, slightly old-school and good-humoured, never mean. The OOF in his name shows he works for us.

- Duties: presents each race weekend and the circuit (the track diorama previews), walks the grid; can also host This week in OOF history, the season introduction and the Oofies gala.
- Costume direction: a cardboard commentary booth worn around the waist on two straps, like the car costumes: a little broadcast desk with a window and an "ON AIR" light on top. The commentary booth is cream with navy trim, with a big glowing "ON AIR" light on top.
- Props: a cardboard microphone with a blank mic flag, and a headset with a boom mic.
- Name chosen from suggestions by several AI models; avoid any name with "poof" (a slur in British English) or that points to a real person.
- Head (direction from the first prototype): not a helmet but an oversized retro TV made of cardboard, cream casing, two dials on the side and rabbit-ear antennas on top. The screen is the same black hook-and-loop fabric as the drivers' visors, with the googly eyes and felt eyebrows, so he keeps the family face with a silhouette of his own. Outfit: navy blazer, white shirt, red tie, dark grey trousers, brown shoes. A headset worn over the TV.
- The blank mic flag is the place for the OOF! logo once it's designed.

Order: Red Bull first, then the 2026 constructors' standings as of 21 October 2026 ([ESPN](https://africa.espn.com/f1/table/_/sort/uae/group/constructors)). Line-ups are the 2026 grid ([Formula 1](https://www.formula1.com/en/latest/article/2026-line-ups-confirmed-in-full-who-is-on-the-grid-for-next-season.3TyLfOUjOwpBKOp3KX1PiS)).

- To revisit under rule 4: Sorris (Norris), Alonsoon (Alonso), Lesigh (Leclerc).
- Earlier ideas still to judge: Pianissimo (Piastri), Ocone (Ocon), Lawnmower (Lawson), Bearly (Bearman).
- Final list waits for the confirmed 2027 line-ups; mid-season replacements get their name, motto and character on arrival.

## Visual style and poses

Drivers wear their car as a cardboard box with shoulder straps, rendered cartoony 3D with realistic textures and shot like tilt-shift toy photography.

**Character**

- Same for everyone: box shape, race suit, proportions, oversized papier-mâché helmet with closed visor and googly eyes (Lollipopman uses no eyes).
- Per driver: team colour, one helmet motif from the nickname, one signature prop (a must), race number on the box.
- Per post: googly-eye direction, one of the poses, temporary damage (tape, tears, dents) from achievements.
- Easter eggs only: a cardboard wind-up key for special moments; a bobbling helmet in future Reels.
- Stay clear of Mario Kart, Yoshi's Crafted World backgrounds and LittleBigPlanet.
- Real tilt-shift, not just background blur: tilted focus plane, foreground and background soft, slightly high angle. Characters generated sharp on a clean background; the pipeline applies blur and composition.

**Prop rules** (props must read at feed and grid size)

- Oversized, cartoony scale: roughly helmet-sized.
- A distinctive silhouette that doesn't clash with achievement props (e.g. no trophy cups, which belong to the celebration poses).
- One prop per driver as the standard, no extra details. A driver may have both a helmet prop and a car prop only when it makes sense, never forced: the helmet carries who you are (stable over the years, visible in avatars), the car prop carries the nickname (it can change when the nickname evolves). Both must read at 150 px. First case: MaxSettings, with the lion's mane on his helmet and the mixing panel on his car (13 November 2026).
- Always in the same spot on the box.
- Strong contrast against the team colour.
- Test: shrink the character to about 150 px wide; if you can't tell who it is, simplify the prop.
- Props attached to the car are held by two strips of beige masking tape that run from the prop onto the car body, so the tape visibly bridges both surfaces; a slightly lifted or torn end adds to the handmade feel.

**Achievement art**

- Every achievement gets its own artwork, made once and reused forever: an origami object, more refined than the cardboard characters, so the achievement reads as the reward. Later seasons may add unique scenes per driver; not now.
- Tier shown in the paper itself: bronze, silver or gold metallic foil origami paper; holographic or iridescent paper for platinum.
- Each achievement needs one concrete, foldable object as its symbol (e.g. a dog for Lapped Dog, a door for Sent to Your Room; an ear trumpet for Selective Hearing). Abstract achievements get a concrete symbol.
- The same artworks fill the trophy cabinets on the website: a shelf of origami badges per driver.
- Slide layout still open: one achievement per slide is the starting idea (origami badge as hero, the character in the matching pose, the nickname and text), with the rest in the caption.

**Style anchor (decided 18 November 2026)**

- The style standard is the majority style of the set: large, clean faceted planes with a few crisp folds, the paler reverse side of the paper at some edges, markings and patches as folded paper pieces (never smooth sticker-like discs), cut-out paper facial features, warm and slightly muted colours. Example image: the mascot dog in Did the Thing (the version approved on 18 November 2026).
- History: the Smile for the Camera cheetah was briefly chosen as the anchor, but its dense faceting turned out to be the outlier: at stamp size dense facets become noise, and a dog pushed to that density lost its calm. This matches the earlier Expelled lesson (too many creases rejected in favour of large clean planes with a few crisp folds).
- The cheetah's colour follows the golden yellow of Silver Lining (Smile for the Camera was recoloured to match on 18 November 2026); its spots stay folded octagons.
- To do: an outlier pass. Only images that clearly stand out from the standard get adjusted (first: Smile for the Camera and Silver Lining, toned down to the standard), changing only the paper construction and colour saturation, never the pose, expression, composition or objects.
- Whisker rule (18 November 2026): no whiskers, except where they carry the joke. Only the mouse has them (By a Whisker, Giant Slayer). Outlier to fix in the pass: the cats in Mirror Match have drawn whiskers.

**Image files (decided 17 November 2026)**

- Masters: ChatGPT's full-size final PNGs on a plain white background, kept outside the repo in a backed-up folder (for example iCloud Drive). Only finals are kept; the history of what was tried and dropped lives in this doc, not in old image files.
- Repo: an optimised, web-sized copy of each final (for example 1200 px, compressed to a few hundred KB) at `resources/images/origami/achievements/<shelf>/<achievement-name>.png`, so the server gets them with every deploy. To build: a command that makes these copies from the masters automatically.
- Shelf folders: race, qualifying, practice, glory, oof-shelf, safety-car. File names: lowercase with hyphens, no apostrophes (e.g. `all-dressed-up-nowhere-to-go.png`). Variants, if ever needed: `<achievement-name>--<label>.png`.
- `resources/images` follows Laravel's type folders (css, js, views, images). No git LFS and no archive folder.
- The white background is removed by the pipeline (transparency is a pipeline step, not done in the master), which also centres the object in the stamp window.

**Colour system** (tested on GoldRush and Smoothie)

| Part | Colour |
| --- | --- |
| Car body | Team primary colour |
| Car accents: nose stripes, wing endplates, wheel hubs | Team secondary colour |
| Race suit | Team secondary colour, so the driver stands out against the car |
| Suit accents: collar, cuffs, gloves, shoes | Team primary colour; the collar separates helmet and suit |
| Helmet | Personal colours (the driver's own design) |
| Prop | Personal, attached with beige masking tape |

**How team colours are chosen**

1. Primary (the car) is the colour fans associate with the team, not necessarily the largest area of the real livery (e.g. Mercedes teal, not silver or black).
2. Secondary (the suit) is the team's second identity colour, with strong contrast against the primary.
3. Every team gets a unique pair. Where real liveries are close, one team's pair shifts.
4. Simplified, never copied: two flat colours, no sponsor patterns or livery designs.
5. Set once per season, after the launches or pre-season testing, and stored per team per season (season\_teams).
6. The helmet is the driver's own, and must contrast with the suit and not match the team colours too closely.

**Team colours 2026 (draft, based on the 2026 liveries; hex values are starting points to test)**

| Team | Primary (car) | Secondary (suit) | Notes |
| --- | --- | --- | --- |
| Red Bull | Navy #1B2A55 | Red #D7263D | Yellow from the real livery left out |
| Mercedes | Teal #00A19C | Silver #C0C5CA | Tested on GoldRush |
| Ferrari | Red #DC0000 | Yellow #FFD100 | Yellow from the Ferrari shield; a white suit would mirror Haas |
| McLaren | Papaya #FF8000 | Black #1A1A1A | Tested on Plasteri |
| Aston Martin | Green #00594F | Lime #CEDC00 | Darker than Mercedes teal, so the two don't merge |
| Alpine | Blue #0078C1 | Pink #FF87BC | Pink makes Alpine unmistakable |
| Williams | Royal blue #005AFF | Ice white #F2F6FB (a hint of blue) | Brighter than Red Bull's navy so the two blue cars differ; Smoothie was tested with navy and moves to royal blue |
| Racing Bulls | Cool white #EDF1F8 (a hint of blue) | Electric blue #1E5BC6 | Closest pair to Williams (reversed colours); the white car keeps them apart |
| Haas | Warm white #F7F0EC (a hint of red) | Red #D7263D | Tested on BearlyBraking; second white car, told apart from Racing Bulls by the red |
| Audi | Titanium #8A9199 | Black #111111 | Audi red can appear as a small accent |
| Cadillac | Black #0E0E0E | Ivory #F4F1E8 (soft cream) | Nods to the two-sided black and white livery |

No team uses pure white: each white is tinted towards its team's other colour (or cream), which softens it and helps tell the white cars apart. To check when testing: the two white cars (Racing Bulls, Haas) side by side, and the blue cars (Red Bull, Williams, Alpine) side by side. Image generators don't follow hex codes exactly, so the colour names in the prompt matter as much as the codes.

**Racing numbers on the costume cars** (for the definitive driver images, not the pose tests): a white paper roundel with a black number on the nose of the car, visible in the three-quarter view, possibly a second one on the sidepod; a hand-cut paper disc or sticker stuck onto the cardboard, matching the number roundels of the starting grid labels. Check every number after generating (generators can swap or add digits) and fix with an edit if needed; a number can change between seasons (e.g. the champion's).

**Pose library (tested on Plasteri, 10 November 2026)**

Expression comes only from the eyebrows' height and tilt (always straight, rigid felt strips, never curved), the googly eyes' direction and body language; there is no mouth.

| Pose | Used for | How |
| --- | --- | --- |
| Calm portrait | The standard image, head avatars, the starting grid | Hands loosely at his sides, eyes at the viewer, eyebrows level |
| Celebration | Wins, podiums, glory stamps | Tested earlier on GoldRush |
| Ecstatic | Title clinched, surprise win, first win | Jumping, both feet off the ground, fists up, head back, eyes up; eyebrows level and as high as they go (the test tilted them; fix in production) |
| Determined | Weekend previews, qualifying | Tested earlier on BearlyBraking |
| Confident, arms crossed | Season introduction, nickname reveals | Tested earlier on Overstepper |
| Sheepish | Cheeky achievements | One hand rubbing the back of the helmet, head tilted down, eyes sideways, eyebrows tilted with inner ends raised |
| Shocked | Penalties, surprises | Both hands up beside the helmet, leaning back, eyes wide with small pupils, eyebrows high and level |
| Shrug | Small mishaps, "it was like that when I got there" | Shoulders up, palms up, head tilted, eyes at the viewer, one eyebrow higher |
| Waving | Greetings, season intro, guests | One arm high waving, other hand on the car, eyes at the viewer, eyebrows slightly raised and level |

Production check for every image: the helmet stripe stays centred, and all other details (helmet, props, car, suit, shoes) stay identical to the reference.

**Safety Car colours (decided 10 November 2026)**: a slightly redder, fluorescent safety orange (like a traffic cone or hi-vis vest, clearly redder than McLaren's papaya) on the overalls, the car's stripes, the helmet stripe and the visor rim; thin white reflective stripes around the arms and legs; white cardboard coupé; black gloves and shoes; the amber light bar unchanged. Tried and rejected: black and white (too monochrome, the overalls lost their detail), purple in several shades (pleasant, but never reads as safety), and spring green with ambulance-style blocks (reads as the medical car). The Safety Car stamp gets the same orange; if it gets confused with Gold, its border can switch to a black-and-white chequer.

**Safety Car poses (10 November 2026)**

| Pose | Used for | How |
| --- | --- | --- |
| Stop hand | Safety car deployed | One hand raised flat: "slow down" |
| Calm portrait | Head avatar, standard image | Upright, both hands on the edges of the car, eyes at the viewer, eyebrows level: calm with authority |
| Follow me | Leading the field (Took the Lead) | Walking to the left mid-stride, looking back over his shoulder, beckoning with one hand |
| Here we go again | A second deployment (Second Helping) | Hands on hips, head tilted, half-lidded eyes, eyebrows low and flat (eyelids only for this pose) |
| Taking a bow | His season award at the Oofies (Frequent Flyer) | A graceful bow, one hand on his chest, the other arm behind his back, looking up at the viewer, eyebrows raised and level |
| Virtual safety car | VSC deployments (Virtually There) | Wearing a white VR headset with a dark front panel, sensor dots and a soft blue glow along its edges, no eyes or eyebrows visible; both hands reaching out, feeling his way around. Replaces the earlier ghost idea |

Tried and dropped: a sweeping arm in the bow (read as directing cars into the pits), eyes looking down in the bow (looked like searching for lost keys), googly eyes on the VR headset (turned it into a face), a VR controller and floating virtual cubes (one joke too many).

**Rufus Oofley poses (11 November 2026)**

Rules: the headset is headphones only (no boom mic); the handheld microphone with the blank white flag is his one mic, held close to the bottom of his screen when he speaks. The mic goes in the hand nearest to whoever he's addressing (the camera, or a driver in an interview); the other hand gestures. Within one post he doesn't switch hands. Arms and hands either clearly overlap his TV head or have clear space around it, never almost touching.

| Pose | Used for | How |
| --- | --- | --- |
| Presenting | Weekend preview, slide 1 | One arm out to the side, palm open, presenting towards the side he faces; mic at the screen |
| To camera | Standard image, picture-in-picture | Upright, mic at the screen, other hand on the booth, eyes at the viewer, eyebrows level |
| Big announcement | Season introduction, Oofies, big news | Speaking into the mic, other arm thrown out wide and clear of his head, wide stance, eyebrows high and level |
| Ooh! | Exciting, dramatic moments | Hand against the side of his TV, mic at the screen, knees bent, eyes wide and centred, eyebrows high and level |
| Oh no | Worrying moments (a title fight slipping away, a heavy race moment) | The same pose with tilted eyebrows and drifting eyes |
| Pondering | Prediction polls | Finger under his TV like a hand on a chin, mic lowered at his chest, eyes up, eyebrows at different heights (skeptical) |
| Signing off | End of a weekend or season | A friendly wave, mic lowered, the ON AIR light switched off |

**Annual colour check**: team liveries and colours can change every season. Every pre-season, when the new cars are launched (February), review the team colour table, the helmet colours, the tier colours and the Safety Car for clashes, before the season introduction.

**Helmets (draft)**

Every driver gets an own helmet: a base colour plus one accent (a stripe over the top and the visor rim). In head avatars (starting grid, standings, picture-in-picture) the car and its props disappear, so drivers with a car prop get a small sticker of that prop on the side of the helmet as an echo. Drivers with a helmet prop are recognisable already. Own designs, never copies of real helmets (a nod to real colours at most). Each base colour is unique, contrasts with the team's suit colour and doesn't match the team colours. To test: all helmets side by side as small circles.

| Team | Driver | Helmet base | Accent | Identity in the avatar |
| --- | --- | --- | --- | --- |
| Red Bull | MaxSettings | White | Orange | Helmet prop: the paper lion's mane (plus the mixing panel as his car prop) |
| Red Bull | HadYouThere | Lavender | Black | Sticker: an ace of hearts |
| Mercedes | GoldRush | Gold | Silver | Sticker: a small 2-1-3 podium |
| Mercedes | Kimissimo | Pistachio green | Cream | Sticker: a gelato cone |
| Ferrari | LeClutch | Midnight navy | Black-and-white piano-key stripe | Sticker: a stopwatch |
| Ferrari | HammerOn | Black | Purple | Sticker: a hammer |
| McLaren | SoftLanding | Neon yellow | Black | Sticker: a parachute |
| McLaren | Plasteri | Sky blue | White | Helmet prop: crossed plasters on the chin bar |
| Racing Bulls | Outlawson | Sand | Dark brown | Helmet prop: the cowboy hat |
| Racing Bulls | LindBud | Coral | Navy | Sticker: a folded rose bud (a rose after the evolution) |
| Alpine | Gasmania | Burgundy | White | Sticker: a red jerry can |
| Alpine | FranTastic | Olive | Sky-blue stripe | Sticker: a small foam finger (matching his car prop) |
| Haas | RafaCut / Rafined | Royal purple | Yellow | Sticker: the half-rough, half-polished diamond |
| Haas | BearlyBraking | Chocolate brown | Cream | Helmet prop: teddy-bear ears |
| Audi | Peako | Ice blue | A white zigzag of mountain peaks | Sticker: a rope with a carabiner |
| Audi | Gabbles / Gabblefly | Turquoise | White bubble dots | Sticker: a bubble wand |
| Williams | Alexactly | Tangerine | Navy | Sticker: a small dartboard with one dart dead centre (matching his car prop) |
| Williams | Smoothie | Raspberry | White | Sticker: a smoothie cup |
| Aston Martin | PlanNando | Cobalt blue | Yellow | Sticker: a rolled-up blueprint |
| Aston Martin | RainLance | Slate grey | White | Sticker: a small rain cloud with two drops (matching his car prop) |
| Cadillac | ChecoMate | Forest green | Red | Sticker: a small chess rook (matching his car prop) |
| Cadillac | BottomsUp | Bright red | Ivory | Sticker: an upside-down glass |

Changes against earlier tests: Smoothie moves from a white helmet with a pink stripe to raspberry, because Williams' suit is now ice white. Nickname column follows the nickname table (several still under consideration).

**Typography**

- Headlines and big expressive text (post titles like "Saturday Scrapbook", Rufus's quotes, cover slides): **Delicious Handrawn**.
- Labels, data and small text that must be read quickly (grid name labels, info cards, stat lines): **Shantell Sans** (semi-bold), designed as a legible handwriting font.
- Both are free for commercial use (Open Font Licence, Google Fonts) and share the same handmade feel. Chosen over Permanent Marker, which is overused.
- Nicknames are always written in CamelCase (BearlyBraking, not BEARLYBRAKING): easier to read and narrower than capitals.
- Direction for Rufus's slides (to test in the real layout): everything Rufus says in Delicious Handrawn (two lines at most), the facts (Grand Prix, circuit, round) and his sign-off in Shantell Sans.

* Teammates share the car and suit; helmet and prop make them individual.
* Check case by case when a personal helmet colour is close to the team's secondary colour (GoldRush: silver Mercedes suit, so his helmet became mostly gold with a silver stripe).

**The car**

- Folded cardboard, not paper origami: the faceted folds of origami with the material of a cardboard box.
- A recognisable F1 silhouette: pointed nose, front wing, sidepods, engine cover, rear wing, four wheels. Worn with shoulder straps around the driver's waist.
- Damage follows the shape: bent front wing, crumpled nose, rear wing hanging by a strip of tape.

**License plate**

- Hand-lettered cardboard plate on the front wing, showing the nickname, the race number and the code OOF where an EU plate shows the country.
- Rendered by the pipeline, not the image AI: characters are generated with a blank plate.
- Layers: blank plate, text, damage overlay on top (clean, scuffed, torn corner, extra tape, hanging by one piece of tape), slight rotation or bend.
- Placement: the plate's four corner points stored once per pose; the pipeline warps the plate into that shape.
- Long names (HadTheAudacity, SoftLanding) need a wider plate, a smaller font or two lines.
- Fallback for season 1: the plate always stays clean, as a running gag.

**Season elements**

- One shared element on every car per season, made from household materials (e.g. an oversized AA battery for the electrical era, a wing flap on a split pin for active aero, a hand-drawn gauge).
- Only when the rules change visibly; a V8 return would mean a chunky engine block and toilet-roll exhausts.
- Every season: a registration sticker with the year on the plate, so every post is dated. 2027 likely only gets the sticker.

**Throwback posts (later)**

Throwbacks look like an old photo of a cardboard toy found in a shoebox: a film look that matches the era.

| Era | Look |
| --- | --- |
| 1950s | Black and white, coarse grain, soft contrast, faded print |
| 1960s | Black and white with deeper blacks, or early colour with muted, cool tones |
| 1970s | Warm, slightly faded colour, yellowish whites, strong grain |
| 1980s | Saturated colour, punchy reds and blues, finer grain |
| 1990s | Clean, vivid colour, fine grain |
| 2000s | Early digital: slight noise, blown highlights, cool cast |

- Pipeline: one colour LUT (.cube) per era plus a grain overlay, optionally a vignette or light leak; same composite principle as the tilt-shift.
- Period-accurate cars: cigar shapes in the 50s and 60s, tall airboxes and wide tyres in the 70s, turbo-era wedges in the 80s.
- Period-accurate helmets: e.g. open-face helmets with goggles in the early decades, full-face later.
- Data limits: older seasons only support results-based achievements (retirements, disqualifications, laps down, places lost, surprise wins); pit stops exist from 2011, lap times from 1996, race control messages from 2023.

**Image generation strategy**

- Start on the current ChatGPT plan for the master character sheet and the style; consistency, not volume, is the bottleneck.
- Upgrade to ChatGPT Pro ($100, 5x the Plus limits) for one month when producing all drivers and poses in bulk, then cancel.
- Later, once the style is fixed: the image API lets the pipeline generate variations itself (reserve drivers, damage states, season elements) at a price per image.

## Character bible

The reusable base model is not one image but a prompt in three layers: base spec (identical for every driver), driver spec, pose spec. Every image is generated from reference images plus all three layers, word for word, so details like the tape always come from the prompt, never from hand-editing. Small variation is fine as long as it follows the rules (it is handmade cardboard). The pipeline later does the same through the image API.

**How to generate an image**

1. Attach the approved base reference image (currently the latest Plasteri, with the round helmet and the dark charcoal eyebrows) and, once it exists, the driver's own approved image.
2. Paste the base spec, then the driver spec, then the pose spec.
3. Don't iterate endlessly on one image with "change only X": fix the wording in the bible instead and generate again.

**Layer 1: base spec (never changes per driver)**

```
Style: a polished 3D cartoon character, like a premium collectible
figure: clean, smooth surfaces, bold colours, soft even studio light.
Cute exaggerated proportions: a small chubby racing driver
with an oversized head.

Costume car: the driver stands upright on his own two feet and wears
a Formula One car made of new folded corrugated cardboard around his
waist, held up by two straps over his shoulders, like a homemade
costume. The car floats at waist height: its wheels do not touch the
ground, only his feet do. His legs and shoes are visible below it.
The car has a long pointed nose, a wide front wing, sidepods and a
rear wing. Smooth flat panels, crisp clean folds, corrugation visible
only at the cut edges. No tears, no wear.

Tyres: four wide black Formula One tyres made of folded matte black
cardboard in a low-poly style, like an early 3D video game model:
about 12 flat facets around the slick tread, crisp folds between the
facets, still round enough to read as wheels. Almost as wide as they
are tall, the rear tyres wider than the front. A thin plain white ring
on each sidewall. No text, no branding.

Helmet: an oversized, round racing helmet, like a big round dome:
the cute, stylised OOF helmet, not a realistic modern F1 helmet
with a long jaw. A broad, rounded chin bar with a flat underside,
never pointed, never oversized. A narrow, angular visor opening, tall enough for the
eyes. A small forehead vent and a small rounded cardboard visor pod on
the side. The back follows the curve of the helmet and ends in a
smooth rounded edge: nothing sticks out, no fins, no ears, no grooves.
Smooth matte papier-mache with only a faint hint of paper fibre,
no metal look, no crackle pattern.

Visor and face: the visor is covered in black hook-and-loop fabric
with a slightly fuzzy texture. Two big glossy googly eyes and two
eyebrows are stuck onto it. The eyebrows are simple straight
rectangular strips of thick, slightly raised felt in a very dark
charcoal (around #3A3A3A: only a little lighter than the black visor,
never grey). Their cut edges show a faint lighter rim where they catch
the studio light, and they cast a tiny shadow on the visor, so they
are visible against the black while clearly reading as dark eyebrows.
They are never curved: expressions come only from their height and
tilt.

Suit: a smooth satin-like race suit with a collar, cuffs, gloves and
shoes in an accent colour. No crackle or scale pattern.

Props on the car: attached with exactly two strips of beige masking
tape, each running from the prop onto the car body so the tape bridges
both surfaces, flat and pressed down. One end may be slightly lifted.
No tape floats in the air.

View: three-quarter view, the character faces the left of the image,
the car's nose points left.
Plain light grey background, soft shadow under his feet.
No text, no logos, no numbers, unless the driver spec asks for them.
```

**Layer 2: driver spec (one per driver)**

```
Driver colours:
- Car body: [team primary colour], with [team secondary colour]
  stripes on the nose, wing endplates and wheel hubs.
- Race suit: [team secondary colour], with a [team primary colour]
  collar, cuffs, gloves and shoes.
- Helmet: [personal helmet design and colours].
Prop: [prop description, and where it sits].
```

Example, GoldRush: teal car with silver accents; silver suit with teal collar, cuffs, gloves and shoes; mostly matte gold helmet with a matte silver stripe and a thin silver visor rim; a gold podium in the classic 2-1-3 shape (highest step in the middle marked 1, left 2, right 3), on the side of the car in front of the rear wheel (allowed text: the numbers 1, 2, 3).

Example, Smoothie: navy car with white accents; white suit with navy collar, cuffs, gloves and shoes; white helmet with a single strawberry-pink stripe and a pink visor rim; a strawberry-pink takeaway smoothie cup with a dome lid and a striped straw on the side of the car.

**Layer 3: pose spec (one per image)**

```
Pose: [pose from the pose table].
Eyes: [direction the googly eyes look].
Eyebrows: [height and tilt of the straight felt strips, e.g. level
and straight (calm), raised high (surprised, happy), inner ends down
(determined), outer ends down (sad), one higher than the other
(cheeky)].
Damage: [none / which tape, dent or tear from the achievement].
```

Example, identity portrait GoldRush: leaning slightly forward, chin up, arms crossed, one foot lifted as if tapping impatiently; eyes looking up and off to the side; one eyebrow raised higher than the other, the other level; no damage.

**Test drivers (29 October 2026, not final)**

Three test drivers to check that the bible works for new drivers and props. It does, but the base model is not finished; these are not final designs.

| Driver | Car | Suit | Helmet | Prop | Pose tested |
| --- | --- | --- | --- | --- | --- |
| GoldRush | teal, silver accents | silver, teal accents | gold, silver stripe | gold 2-1-3 podium on the car | celebrating |
| Plasteri | papaya, black accents | black, papaya accents | sky blue, white stripe | two crossed plasters on the chin bar | calm portrait |
| BearlyBraking | white, red accents | red, white accents | chocolate brown, cream stripe | round teddy-bear ears on the helmet | determined |

Learnings:

- Props on the car, on the chin bar and on top of the helmet all work; describing bear ears as "rounded half-circles, never pointed" kept them from turning into cat ears.
- The tape comes out right when it is described from scratch (two strips), not by asking to change an existing image.
- The same prompt gives varying details (suit colour, number of tape strips, expression), so generate a few and pick the best.
- Still to tweak in the base model: the helmet came out round in every image instead of elongated; a helmet reference sheet based on a real F1 helmet made the characters heavy and less cute (huge chin bar), so the round helmet is now the official OOF style (decided 9 November 2026); eyebrows disappeared against the black visor (solved: very dark charcoal straight felt strips with a faint lighter rim, expression through height and tilt only; tested on Plasteri and Rufus).

**Poses**

| Pose | Used for |
| --- | --- |
| Arms up in the box | Did the Thing, Plot Twist, Giant Slayer, Took the Scenic Route |
| Holding a cardboard trophy | Silver Lining, Solid Bronze, Class Dismissed, Clean Sweep |
| Sitting in the box, waiting | Table for One, Fine Dining, Drive-Thru |
| Waving others past | Mirror Signal Manoeuvre, Lapped Dog |
| Stuck in the gravel | Early Lunch, retirements |
| Innocent shrug | It Was Like That When I Got There |
| Holding up a note | Outside the Lines, Note Sent Home, High Five, Perfect Ten |
| Damaged but driving on | Bumper Cars, incidents with damage |
| Two boxes bumping | Mirror Match |
| Sitting idle | Nothing to See Here |

Group scenes made once and reused: "The quiet ones" bench, a podium, a pit lane.

## Data and timeline

Launch target is the 2027 season opener in Bahrain (12 to 14 March 2027), with the remaining 2026 races and 2023 to 2026 data for a test run first.

| Source | What it gives | Notes |
| --- | --- | --- |
| [OpenF1](https://pypi.org/project/openf1-mcp-server) | Laps, intervals, positions, pit stop durations, race control messages (flags, track limits, incidents, penalties), team radio | Free, no key, 2023 onwards, 30 requests per 10 seconds |
| [Jolpica-F1](https://docs.fastf1.dev/api_reference/jolpica.html) | Results, grids, standings back to 1950 (Ergast successor) | Free, about 500 requests per hour |

- 2027 calendar: 24 races and 10 sprints, testing in Bahrain 24 to 27 February, finale in Abu Dhabi 10 to 12 December ([Khaleej Times](https://www.khaleejtimes.com/f1/2027-f1-calendar-announced-as-abu-dhabi-keeps-final-race)).
- Publishing through Meta's API, as with Bricklayin': carousels are capped at 10 items.
- "Collision" exists only as the stewards' incident message, not physical contact.

Race control messages are free text (e.g. an unsafe release noted, under investigation, then a penalty), so the pipeline parses them by pattern and car number. Steward decisions without a time penalty, such as team fines, may only appear in the FIA's published documents; the test run shows what is reliably detectable.

## Tech stack

Mostly the same stack as Bricklayin', which is already proven in production.

| Layer | Choice |
| --- | --- |
| Framework | Laravel with Sail locally, own GitHub repo, built with Claude Code |
| CMS | Filament at /\_nimda: drivers, nicknames, props, mottos, achievements, tiers, supersedes relations, variants, manual overrides, post review and approval |
| Database | Same type as Bricklayin', own database and user |
| Hosting | Forge server "aa", separate site theoofone.com, own isolation user, push to deploy, zero-downtime deployments |
| Data | OpenF1 and Jolpica via Laravel's HTTP client, rate limits respected |
| Scheduling | Laravel scheduler driven by the Jolpica race calendar: ingestion after each session |
| Characters | ChatGPT image generation: sharp, clean background, blank plate; stored as assets |
| Compositing | Imagick in PHP: plate warp per pose, damage overlays, tilt-shift blur, era LUTs and grain |
| Slides | HTML templates rendered to images, reusing the Bricklayin' renderer |
| Captions | Claude API, personal key per project |
| Publishing | Meta Graph API to Instagram and Facebook, own app or system user in the business portfolio (10-slide limit) |
| Website | Blade pages on theoofone.com: leaderboard, trophy cabinet per driver, achievement overview; Google Analytics and Search Console |

- Data in three layers: raw API responses as-is, derived events (flags, penalties, pit stops, incidents), achievements calculated from events. Makes recalculation easy and gives the discovery test run its raw material.
- Achievement engine: one rule class per achievement, plus the supersedes logic.
- Shared code with Bricklayin' (Meta publisher, slide renderer, deploy setup): copy now, extract into a shared package later if maintaining both starts to hurt.

### Data model (draft)

Raw first, then translate: API responses are stored as-is and translated into our own tables in a separate step, so parsing can be redone without fetching again. History from 1950 comes from a Jolpica database dump; the APIs keep the current season up to date. OpenF1 car telemetry and location data are skipped.

| Layer | Tables |
| --- | --- |
| Raw | raw\_responses (source, endpoint, parameters, session or round key, fetch time, JSON payload) |
| Core | seasons, circuits, rounds, sessions, drivers, teams, season\_teams, season\_drivers, driver\_entries, results, qualifying\_results, laps, pit\_stops, stints, positions, weather, race\_control\_messages |
| Events | events: one row per recognised incident (type, driver, session, lap, time, details, source message) |

- rounds (not "meetings" or "events"): season, round number, official and short name, the country the name refers to, a separate circuit ID, dates. Never derive a round's name or country from its circuit (e.g. the Bahrain Grand Prix held in Malaysia).
- "events" is reserved for the incidents layer.
- Race numbers live on driver\_entries (driver + team + number per session): champions' number 1, team-assigned numbers before 2014, per-race numbers in the 1950s and 60s, own numbers for FP1 rookies. drivers keeps a permanent number for reference only.
- season\_drivers is the roster: who is on the grid per season, for which team, usual number, race driver or reserve. Drives the season introduction, L-plates and default characters; a mid-season team switch gives two rows.
- teams is the lasting identity (Sauber to Audi, Toro Rosso to Racing Bulls); season\_teams holds the name and team colour per season.
- Identities: OpenF1 uses driver numbers and session and meeting keys, Jolpica uses text IDs and season plus round; drivers and rounds store both.

### Pipeline architecture

| Stage | What it does | Artisan command |
| --- | --- | --- |
| 1. Ingest | Fetchers for Jolpica (dump + API) and OpenF1 store raw responses in raw\_responses | oof:import |
| 2. Normalize | Translators turn raw data into the core models | oof:normalize |
| 3. Excavate | One excavator per event type digs through the core models and produces candidates | oof:dig {type?} {--season=} |
| 4. Curate | Candidates are reviewed in the CMS; accepted ones become historic moments | (Filament) |

**Excavators**: an `Excavator` interface with `key()`, `version()` (bumped when the logic changes) and `dig(DigParameters)`, returning candidates. One class per event type in the catalogue, e.g. FewestStartersExcavator, GridToWinClimbExcavator, DroughtEndedExcavator. Each candidate carries a type, round, optional driver and team, a score and evidence (the numbers behind it, e.g. "only 6 starters"); the chaos score is computed from those scores to compare candidates across types.

| Table | Purpose |
| --- | --- |
| excavation\_runs | Excavator, parameters, version, time and hit count per run: makes re-digging safe and traceable |
| moment\_candidates | What came out of the ground, status new / accepted / rejected / blocked; unique key (type, round, driver) prevents duplicates on re-dig |
| historic\_moments | The curated collection: date, round, title, story, tags, era. Separate from candidates, so a re-dig never overwrites decisions |
| moment\_sensitivities | Sensitive weekends (replaced the blocklist): round, optional driver, level (sensitive or blocked), severity (fatal, injury, minor) and a note; every excavator applies them |

The same pattern returns for the live achievements: excavators dig through history, detectors check every new session for achievements, on the same models. The CMS (Filament) is a few resources: candidates list with filters and approve and reject actions.

## Build status (27 October 2026)

What is actually built and running, as opposed to plans elsewhere in this doc.

**Data**

- Full F1 history 1950–2026 imported from Jolpica-F1: 77 seasons, 1,172 rounds, 818 drivers, about 27,000 results, pit stops from 2011. Lap times not imported yet (optional, about 14.5 hours).
- Raw first: about 3,165 raw responses, normalized into the core tables; the whole database is under 100 MB.
- Known Jolpica limits: retirement reasons are only "Retired" from 2025; a few wrong lap counts in 2025; no scheduled race distance.
- Licence: CC BY-NC-SA 4.0, non-commercial; attribution "Data: Jolpica-F1" is in config.

**Server and tooling**

- Forge site on server "aa", temporary address oof-o6o894df.on-forge.com (theoofone.com still to register), isolated user oof, push to deploy, zero-downtime deployments.
- Scheduler: oof:import hourly, oof:normalize hourly at half past, oof:dig daily at 04:50 (server time, UTC). Logs in storage/logs (import, normalize, dig).
- Local: Sail with database "oof" on default ports; www.oof.test. `ssh oof` reaches the server; `./bin/pull-db.sh` copies the production database to the Mac (it also copies the users table, so local logins follow production).
- `oof:status` shows the state of the data, locally or over SSH.

**CMS**

- Filament at /\_nimda, with /admin as a decoy (plain 404). Access only for emails in ADMIN\_EMAILS.
- Moment candidates: sorted by score, filters, readable evidence, sensitive badge; the sensitivity note shows first on the detail page.
- Every decision is reversible: Accept, Reject, Block and Reset to new. Accepting creates a draft historic moment; resetting deletes an untouched draft and keeps an edited one after confirmation.
- Historic moments (draft or published), moment sensitivities, excavation runs (read-only) and a dashboard.
- **Rule: every manual step comes with a dashboard task.** Anything that needs a person (an award given by hand, a review queue, a decision, a season to close, a pick) gets a task type in `app/Filament/Tasks/Types`: one class with the rule for when it is due and when it is done, worked out from the data. The Tasks widget at the top of the dashboard shows each open task with why it is due and a link to the page where it is done (or the command, when there is no page), grouped as overdue, due this week and later. A task disappears once done; it can be snoozed, or dismissed with a reason where that is a decision (Built Different "not needed"). No hand-kept to-do lists: a new manual step is not finished until its task type and tests exist.

**Excavators (17)**

| Key | Finds |
| --- | --- |
| fewest\_starters | Races with very few starters, relative to the season |
| fewest\_finishers | Races with few cars running at the flag |
| grid\_to\_win\_climb | Winners who started far back |
| surprise\_winner | Wins by teams far down the standings, or a driver's only win |
| first\_time\_winner | First career wins; one-hit wonders score highest |
| win\_drought\_ended | Most starts before a first win |
| podium\_drought\_ended | Most starts before a first podium |
| most\_retirements | Races with the most retirements |
| curious\_retirement | Rare, funny retirement reasons (injury and illness statuses are never used) |
| disqualification | Races with disqualified drivers |
| shortest\_race | Races far shorter than scheduled, including half points |
| dominant\_win | Winners lapping (almost) the whole field |
| closest\_finish | The smallest winning margins |
| title\_decider | Championships decided in the final race or by a few points |
| age\_record | Youngest and oldest winners, pole sitters and podium finishers |
| start\_milestone | 100th to 400th starts |
| slowest\_pit\_stop | The longest pit-lane times (from 2011, red flags and repairs excluded) |

- Scores are percentiles within each type (best = 100); the raw score stays in the evidence.
- Thresholds live in config/excavators.php. Re-digging updates candidates, never changes a decision you made, and removes unreviewed candidates that no longer qualify.
- Current result: about 1,300 candidates. Top moments include the 2005 United States GP, Monaco 1996, Verstappen at São Paulo 2024, Spa 2021, Monza 1971, Abu Dhabi 2021 and Watkins Glen 1974.

**Sensitive weekends**

- About 98 seeded weekends: 42 fatal, 50 injury, 6 minor. Included when in doubt, because sensitive is only a review flag.
- Levels: sensitive (default; candidates still come up, flagged with the note, never auto-published) or blocked (set by hand; nothing surfaces).
- Severities: fatal, injury (hospitalisation or lasting injury), minor (precautionary checks).
- Reach: every entry flags all candidates of its own weekend. Across a season (for title deciders), fatal entries always count, injuries only when the injured driver was champion or runner-up, and minor entries never.

**Not built yet**

- OpenF1 import (race control messages, needed for the live achievements and flag and penalty records).
- Achievements engine, character art pipeline, slides, publishing, website.
- Lap 1 chaos excavator (needs lap times).
- Text and stories for historic moments (Claude drafting for approval).

## Growth and launch strategy

**The principle: Reels bring people in, the series keeps them, the profile converts them.**

**Lesson from Bricklayin':** on the same account, image posts reached about one view each, Reels about 100. The account isn't held back; the format decides the reach. Carousels mainly reach people who already follow, Reels are how Instagram shows an account to people who don't. OOF is therefore Reels-first for growth, with carousels as the deeper content for followers. Bricklayin' stays the test lab: try Reel formats there first, at no risk to OOF.

### Platforms

| Platform | Role |
| --- | --- |
| Instagram | Home base: Reels for reach, carousels and stories for followers |
| Facebook | Mirror of Instagram, same posts |
| TikTok | The same vertical videos, unchanged. A large part of F1 fan culture lives there |
| YouTube Shorts | The same vertical videos, unchanged. Shorts are found through search, so titles matter. Long-form video (e.g. a season review with Rufus) is an option for later |
| X | Optional, later: where F1 conversation happens live |

Every Reel is made once and published to Instagram, TikTok and YouTube Shorts.

### How every Reel is built

Every Reel follows the same structure, with the pay-off at the end:

1. **Hook (0 to 1.5 seconds):** a question or tension on screen before anyone decides to scroll on. "Who got sent to his room?" "Someone sat in the pit lane for 162 seconds."
2. **Build-up (the middle):** clues, a countdown or a slow reveal, so people keep watching to find out.
3. **Pay-off (the end):** the reveal, with the achievement unlocking and the signature chime.
4. **End card:** one line pointing to the series ("Every race weekend"), designed so the video loops back smoothly to the start.

Rules: 7 to 20 seconds; text on screen throughout (many people watch without sound), in the OOF fonts; the signature chime always lands on the pay-off, so it becomes OOF's recognisable sound.

### Reel formats

| Format | Hook | Build-up | Pay-off |
| --- | --- | --- | --- |
| Achievement unlocked | The situation ("Lap 1, turn 1...") | A clue about who | The origami object folds open, the achievement unlocks, the driver is revealed |
| Guess the achievement | A silhouette and "Guess the achievement" | A short pause and a countdown | The reveal; viewers check their guess in the comments |
| Nickname reveal (one per driver) | A helmet head and a clue about the driver | The helmet turns | The nickname appears; made to be shared by that driver's fans |
| The weekend in 15 seconds | "The OOFs of the weekend" | A countdown through the biggest moments | Number one: the biggest OOF of the race |
| Starting grid | "Who starts on pole?" | A camera move along the grid from P22 forward | The front row, with Rufus at the start line |

Keeping the effort low: the backdrops are layered, so the pipeline can move the layers at different speeds for depth and a gentle camera move; short motion clips of origami objects and characters can be generated from the stills with AI video tools.

### Launch timeline

| When | Phase | What |
| --- | --- | --- |
| November to December 2026 | Build | Finalise branding strategy and concept; register theoofone.com, claim the Facebook page; logo and profile picture; website v1 as a holding page |
| 1 January 2027 | Milestone: online presence | Instagram and Facebook live with logo, bio and link; website v1 live |
| January | Teasers from real data | 2026 facts as guessing games ("Who was black-flagged?", "162 seconds in the pit lane: guess the team"); achievement silhouettes as "Guess the achievement". Nothing that shows the characters, the cardboard or the slide format |
| February | Faces and names | Driver silhouettes; helmet heads only (no cardboard costume); nickname reveals team by team, with head avatars, when the fanbases start sharing |
| Pre-season testing, 24 to 27 February | Milestone: the big reveal | The full cardboard characters for the first time; the season introduction (three carousels, teams back to front, the champion last) |
| Early March | How OOF works | Achievement explainers and the OOFscore; Rufus Oofley's first appearance; the 2026 "Season Zero" archive on the website with the first trophy cabinets |
| Bahrain Grand Prix, 12 to 14 March | Milestone: lights out | The full weekly rhythm begins |

The 2026 season is not shown as a showcase before the reveal (that would spend the novelty of the format); its facts are used as teasers, and the full 2026 archive opens after the reveal.

### Turning viewers into followers

- The profile sells the series: a bio that says in one line what OOF is, and three pinned posts (what OOF is, how the achievements work, the OOFscore).
- Seed the first signal: friends, F1 fans, F1 communities, early and funny replies to the big F1 accounts during race weekends. The first interactions matter disproportionately.
- Post fast: race Reels reach the most people while everyone's still talking about the race.
- Only original visuals (the cardboard characters, origami art, backdrops), which keeps OOF eligible for recommendation. Check Instagram's Account Status (Settings, Account Status) before launch and after the first posts.
- Measure per Reel: views, profile visits and follows. Watching without following means the profile isn't convincing yet. Review weekly, and learn from the best-performing Bricklayin' Reels (their first second, length, text on screen, sound).

## Open points

- [ ] Register theoofone.com
- [ ] Define "surprise" for Plot Twist and Giant Slayer: team outside the constructors' top 4, or driver hasn't started top 5 earlier that season
- [ ] Set thresholds (how many blue flags is "several") and rarity tiers via a test run on 2023 to 2026 data
- [ ] Decide on sprints: reuse the race achievements or a light set of their own
- [ ] Hamilton's nickname
- [ ] Remaining nicknames, mottos and signature props once the 2027 line-ups are confirmed
- [ ] Driver-specific achievement variants beyond Off Course
- [ ] Master character sheet, then iterations on the designs
- [ ] Nail the tilt-shift effect
- [ ] Logo design: OOF! with tyre O's and the "1" exclamation mark
- [ ] Discovery test run (first Claude Code job, before design work): collect all race control messages 2023 to 2026, group them by type (flags, investigations, penalties, track limits, other), count per driver and season. Gives final rarity tiers, what is reliably detectable, and new achievement candidates
- [ ] Historic moments archive: data-mine all races since 1950 from Jolpica for candidates (fewest starters or finishers, biggest grid-to-win climbs, surprise and first wins, most retirements, disqualifications, shortest races, long droughts ending), rank them by a "chaos score", store them in a CMS table (date, race, story, tags, era), add hand-picked classics, and let Claude draft the story text for approval
- [ ] Before launch: sponsor OpenF1 (€9.90 a month; the free tier is for personal use only, sponsoring also doubles the rate limits and gives live access). Check Jolpica's non-commercial licence (CC BY-NC-SA) too, and credit both data sources.
- [ ] Later idea (second season at the earliest): a live YouTube stream during races with the key live stats and a live achievement counter, with the Safety Car character appearing when the real one is deployed. Caveats: needs OpenF1 live access (covered by sponsoring); rights are the biggest risk (own visuals only, no F1 footage or graphics, and live-timing streams have been taken down before); live achievements must be labelled provisional, with the race post as the final word; a big build (streaming, real-time rendering, reliability for two hours).
