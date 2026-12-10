# Before a health page goes live

Every topic page is a draft until a qualified person has read it (see "Putting a page live" in the README). On top of
that reading, these are the facts nobody could check at the source while the pages were written in December 2026: the
source refused automated reading, or only a summary of it was found. Open the source, then confirm the sentence, correct
it or cut it, in both languages. Take the line out of this list once it's done.

The three guides are live already. The one on progestins and meningioma says nothing of desogestrel, nor of the EMA's
decision of July 2026, and leaves once the meningioma pill list is out: that page is worth checking first.

## Check first

These are the claims that matter most if they are wrong.

| Page | What to check | Where |
|---|---|---|
| resorcinol | ECHA's risk committee recommended endocrine disruptor category 1 in June 2026 (key points, "experts disagree", sources) | ECHA, the committee's opinion |
| oxybenzone, sunscreen-filters | Denmark concluded in August 2025 that it is an endocrine disruptor, and plans to propose a classification | ECHA, substance evaluation conclusion, EC 205-031-5 |
| meningioma, meningioma-pill-list, desogestrel, endometriosis | The EMA's July 2026 advice on desogestrel and etonogestrel after a meningioma: was it adopted, and is it in force? | EMA |
| meningioma-pill-list | Medrogestone is not to be used after a meningioma; the attestation ANSM asks for | ANSM |
| endometriosis (French) | The first treatments offered | HAS and CNGOF recommendations, 2017 or later |

## Will date quickly

| Page | What may have changed |
|---|---|
| parabens | The draft EU rule lowering butylparaben's limits for children under ten (Council document 13462/26). The page says the EU "is preparing" it |
| bha | The same draft limits BHA to 0.07% in cosmetics and bars it from oral care |
| octocrylene | The proposed restriction under REACH |
| resorcinol, oxybenzone | What the European Commission decides |
| 4-mbc | Australia's 2026 proposals |
| octinoxate, homosalate, triclosan, siloxanes, retinol | EU limits, if the Regulation on cosmetics was amended again |

## Read only in a summary

| Page | What to check | Where |
|---|---|---|
| pfas (French) | Tap water: the advice to monitor TFA | Anses |
| phthalates (French) | The proposal to classify some forty phthalates together | Anses |
| bpa | The 2013 assessment (French); the advice on food containers (both) | Anses; American Academy of Pediatrics, 2018 |
| parabens | The 2025 opinion on butylparaben in children | SCCS/1674/25 |
| bha | The daily intake of 2011, the BHT limits, the opinions on salicylic acid | EFSA; Regulation (EU) 2022/2195; SCCS |
| nonylphenol | The 2012 decision on 4-nonylphenol, and the authorisation list | ECHA |
| resorcinol | The proposals of 2020 and 2025 | Anses |
| octocrylene | Skin reactions after a ketoprofen gel: two weeks out of the sun | EMA 2010, ANSM |
| oxybenzone | The filter most often reported in skin allergies | The 2023 review cited |
| 4-mbc | The date it joined the candidate list, January 2022 | ECHA |
| menopause (English) | What is said of black cohosh, red clover and soy | NICE NG23 |
| combined-pill | What lowers the pill's effect (St John's wort) | Faculty of Sexual and Reproductive Healthcare, 2022 |
| meningioma (English) | Meningiomas shrinking after the medroxyprogesterone injection | EMA, PRAC 2024 |

## For the app

What the pages showed of the app's own notes (`~/MobileApps/hooli/src/kb`). Re-run `node scripts/export-kb.mjs` after
any change.

- Homosalate: "Since 2022" should be 2025. Vitamin A: "lower limits" should be "its first limits" (the note, and the
  update titled "Lower limits" in `config/hooli.php`). The site's pages correct both already, in their front matter.
- No note for desogestrel, etonogestrel or medrogestone, so a scan doesn't flag them, even after a meningioma. A comment
  in `personalize.ts` says dienogest isn't concerned by meningioma, where ANSM says the risk is unknown.
- The combined pill's clot note misses pills with estradiol (Zoely, Qlaira).
- In pregnancy, soy isn't flagged, iodine has no note, and the thyroid source is the 2017 guideline, replaced in 2026.
- D5 and cyclomethicone count as no concern, though the EU restricts them from June 2027.
- The BHA, resorcinol, octinoxate and 4-MBC notes are older than the latest opinions.
- Label reading: Phenylethyl Resorcinol is taken for resorcinol; "Nonoxynol", "antioxidant: E320" and "(BHA)" aren't
  recognised.
- The screens on the home page (`~/MobileApps/hooli/marketing`) show the older result screen, with a "Hormones" tab and a
  score on a medicine. With new ones, run `python3 scripts/app-screens.py`.
- The privacy policy says Apple handles payments, and still speaks of the waitlist: the app is on Google Play too.
