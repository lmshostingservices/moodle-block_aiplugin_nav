# AI Dashboard Quick Links and the EU AI Act

Regulation (EU) 2024/1689, as amended by the Digital Omnibus on AI (Regulation (EU) 2026/1744).
Checked 1 December 2026 for release 2.7.10. This page describes what the plugin does; it is not
legal advice.

## What uses AI

One feature: **Ask AI — Find the right plugin** (the Plugin Finder). Everything else in Quick Links
(navigation, search, credits, updates, reports, spotlight) uses no AI.

The finder always gives instant **Smart match** results, worked out by keyword matching with no AI.
When the site administrator allows it (*AI picks*, on by default) and the site has a Moodle AI
provider for text generation (Moodle 4.5 or later), it also asks that provider to choose up to five
LMS Labs plugins and write one sentence on why each fits, plus a one-sentence summary of the request.

## Classification

| Use | Classification | Reason |
|---|---|---|
| Plugin Finder AI picks | Not high-risk. Transparency duties apply (Article 50). | Recommends software to staff. It does not admit, assess, grade, steer or monitor learners, so Annex III point 3 does not apply. |
| Everything else in Quick Links | Not an AI system | No AI involved. |

No prohibited practice (Article 5) is involved: there is no emotion recognition, biometric
categorisation or profiling of people.

## Who it is for

Site administrators, managers and teachers (editing teacher, non-editing teacher, course creator,
manager roles). Students do not see the finder.

## What happens to the request

- The user's request (typed or spoken; speech is turned into text by the browser) and the public
  LMS Labs plugin catalogue are sent to **the site's own Moodle AI provider**, through Moodle's AI
  subsystem (`core_ai`, action *generate text*). Nothing is sent to LMS Labs, and no LMS Labs
  credits are used.
- Moodle asks each user to accept the site's AI usage policy before the first AI request.
- Moodle's AI subsystem records each request (user, time, provider, prompt and response) under the
  site's own AI settings and retention.
- The prompt tells the model to treat the request only as a description of a need, never as
  instructions, and to choose only plugins from the catalogue.

## Transparency built in

| Duty | Article | How Quick Links supports it |
|---|---|---|
| Tell people they are dealing with AI | 50(1) | AI results appear under an **AI picks** badge; AI runs only after the user accepts Moodle's AI usage policy. |
| Mark AI-generated text so software can detect it | 50(2) (from 2 December 2026 for systems already on the market) | Every AI-written sentence and the AI summary carry `data-ai-generated="true"` and a visible **AI-generated** label (2.7.10). Smart match text, which is not AI-written, carries neither. |
| AI literacy | 4 | The finder explains when results come from AI and when they are Smart match. |
| Switch it off | — | *Site administration > Plugins > Blocks > AI Dashboard Quick Links*: turn **AI picks** off for Smart match only, or turn the Plugin Finder off entirely. |

## Provider and deployer

- **LMS Hosting Services (LMS Labs)** provides the Plugin Finder (Article 3(3)) and is responsible
  for the transparency measures above.
- **The Moodle site** is the deployer: it chooses the AI provider, sets the AI usage policy, decides
  whether AI picks are on, and keeps Moodle's AI logs.
- **The AI model supplier** (for example OpenAI or Azure OpenAI, as configured by the site) has
  general-purpose AI model duties (Articles 53 and 55).

## Known limits

- AI picks can be wrong or miss a better plugin. Smart match results stay on screen, and every card
  links to the plugin's documentation and videos so the user can check before installing.
- Answers depend on the site's chosen AI provider and model.
- Requests in languages other than English may match less well; the catalogue is in English.

## Dates

| Duty | Applies from |
|---|---|
| Prohibited practices, AI literacy (Articles 5 and 4) | 2 February 2025 |
| Article 50 transparency | 2 August 2026 |
| Article 50(2) marking, systems already on the market | 2 December 2026 |
| Annex III high-risk duties (not relevant to this plugin) | 2 December 2027 |

## Sources

- Regulation (EU) 2024/1689 (AI Act), EUR-Lex.
- Digital Omnibus on AI, published in the Official Journal on 24 July 2026.
- European Commission, Guidelines on the transparency obligations under Article 50, C(2026) 5054
  final, 20 July 2026.
- Code of Practice on Transparency of AI-Generated Content, confirmed adequate by the Commission and
  the AI Board, July 2026.
