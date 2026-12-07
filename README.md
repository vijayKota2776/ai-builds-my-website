# AI Builds My Website

**Turn your business information into a ready-to-publish website using AI.**

AI Builds My Website is an AI-powered website generation platform built with Laravel, MySQL, Blade, Tailwind CSS, Alpine.js, and the Google Gemini API. It helps small business owners turn the materials they already have—business details, website/social/Google Business links, PDFs, price lists, and photographs—into a verified, editable, multi-language website with analytics, lead capture, and one-click publishing.

> **Core Principle:** Never invent business information. Every generated fact must be supported by an extracted source or explicitly confirmed by the business owner.

---

## Table of Contents

- [Project Overview](#project-overview)
- [Key Features](#key-features)
- [Application Workflow](#application-workflow)
- [Technology Stack](#technology-stack)
- [Implemented Architecture](#implemented-architecture)
- [Database Design](#database-design)
- [Fact Verification and Conflict Handling](#fact-verification-and-conflict-handling)
- [Website Generation, Themes, Multi-Language & Export](#website-generation-themes-multi-language--export)
- [Publishing, Analytics & Visitor Inquiries](#publishing-analytics--visitor-inquiries)
- [Installation and Setup](#installation-and-setup)
- [Demo Account & Sample Data](#demo-account--sample-data)
- [Testing & CI](#testing--ci)
- [Security Considerations](#security-considerations)
- [Limitations & Future Improvements](#limitations--future-improvements)
- [Author](#author)
- [Project Objective](#project-objective)

---

## Project Overview

Small business owners often have all the information needed to establish an online presence—menus, brochures, price sheets, social profiles, and photos—but lack the time or technical skills to build a website.

Instead of asking owners to write web copy from scratch or letting an LLM hallucinate missing details, **AI Builds My Website** extracts verifiable facts from each source, tracks provenance, asks the owner to resolve any cross-source conflicts or missing details, and generates structured website sections rendered through responsive templates.

### Example Flow

A restaurant owner provides:
- Business name and city (`Spice Garden Kitchen`, `Pune`)
- Menu brochure PDF and old website URL
- Social media link (honestly flagged if login-gated/restricted)
- Restaurant and dish photographs (with optional Gemini Vision OCR for menu boards/flyers)

The platform detects conflicting phone numbers between the PDF and website, flags missing opening hours for confirmation, and—once verified—generates an editable multi-section website (`Hero`, `About Us`, `Menu & Pricing`, `Gallery`, `Contact Us`, `Location`) that can be previewed, translated, exported as standalone HTML, or published to `/sites/{slug}`.

---

## Key Features

### 1. Multi-Source Ingestion & Extraction
- **External Links:** Public websites, social media profiles, and Google Business URLs (`WebsiteExtractor`, `SocialMediaExtractor`) with strict SSRF protection (`UrlSafetyGuard`).
- **Documents & Price Lists:** PDF text extraction (`smalot/pdfparser`) plus `.txt` and `.csv` price list parsing (`PdfExtractor`).
- **Gemini Vision OCR:** Automatic OCR fallback for scanned PDFs with no selectable text, plus optional **Scan Text (OCR)** on uploaded photos (e.g., menu boards or flyers) using Gemini multimodal input.
- **Honest Restriction Reporting:** When a platform blocks automated scraping (HTTP 401/403/429 or login walls) or a scanned PDF cannot be read without an API key, the app reports the limitation transparently rather than guessing.

### 2. AI Fact Extraction & Conflict Resolution
- **Grounded Extraction (`GeminiService`):** Extracts structured business facts (`phone`, `email`, `address`, `opening_hours`, `services`, `menu_items`, `pricing`, etc.) linked to their source record.
- **Conflict Detection (`FactVerificationService`):** Compares canonical single-value attributes across sources (e.g., PDF phone vs. website phone) and requires owner selection instead of silently overwriting.
- **Missing Essential Prompts:** Highlights missing core details (`phone`, `address`, `opening_hours`, `description`) so owners supply real values directly.

### 3. Structured Website Generator & Section Editor
- **Zero-HTML Generation:** AI generates validated JSON section payloads (`hero`, `about`, `services`, `menu`, `gallery`, `contact`, `location`) rather than raw unrestricted HTML.
- **Dual Generation Modes:** Generate polished copy with **Gemini AI** or use the deterministic **Build from Verified Facts** generator (works even without an API key).
- **Granular Editing:** Edit headings/items/details, toggle visibility, lock approved sections, add or delete sections, reorder with `↑` / `↓`, and regenerate a single section without overwriting others.
- **4 Visual Themes:** Switch instantly between `Modern Indigo`, `Warm Bistro`, `Minimal Studio`, and `Botanical Emerald`.
- **Multi-Language & RTL Support:** Generate or translate websites into `English`, `Hindi`, `Marathi`, `Spanish`, `French`, `German`, or `Arabic` (with automatic `dir="rtl"` layout and localized UI labels) while preserving phone numbers, prices, emails, and addresses.
- **Standalone Static HTML Export:** Download a self-contained `{slug}.html` file with compiled CSS inlined.

### 4. Publishing, Versioning, Analytics & Inquiries
- **Versioned Publishing (`WebsitePublishingService`):** Validates that conflicts are resolved and facts are confirmed, assigns a unique `/sites/{slug}` URL, and stores an immutable `WebsiteVersion` snapshot (so draft edits never leak live until republished). Owners can unpublish or restore any prior version.
- **Visitor Contact Inquiries (`InquiryController`):** Published sites include a rate-limited inquiry form (`POST /sites/{slug}/inquire`) feeding into an owner leads inbox (`New` / `Read` / `Archived`).
- **Visitor Analytics (`WebsiteAnalyticsService`):** Tracks daily views on published `/sites/{slug}` pages (filtering out bots and owner previews) and displays a 7-day bar chart with total views, inquiries, and conversion rate in the business workspace.

---

## Application Workflow

```text
                 BUSINESS OWNER
                       |
                       v
        CREATE BUSINESS & ADD SOURCES
     (Links, PDFs, Price Lists, Photos, Notes)
                       |
                       v
     EXTRACTION & GEMINI VISION OCR + SSRF GUARD
                       |
                       v
      AI FACT EXTRACTION & CONFLICT DETECTION
                       |
              +--------+--------+
              |                 |
              v                 v
        Facts Verified    Conflicts / Missing
              |                 |
              |                 v
              |       Owner Resolves & Confirms
              |                 |
              +--------+--------+
                       |
                       v
      STRUCTURED GENERATION & SECTION EDITOR
   (Themes, Multi-Language, Add/Reorder/Regenerate)
                       |
                       v
        PUBLISH SNAPSHOT -> /sites/{slug}
    (Public Site, Visitor Inquiries, 7-Day Analytics)
```

---

## Technology Stack

| Technology | Purpose |
|---|---|
| PHP 8.3+ (tested on 8.4 & 8.5) | Backend programming language |
| Laravel 13 | Full-stack web framework, routing, validation, policies |
| MySQL 8.0+ / SQLite | Relational database (MySQL in production/CI; SQLite supported locally & in `:memory:` tests) |
| Blade | Server-side templating & public website renderer |
| Tailwind CSS v4 | Styling across workspace UI and 4 public themes |
| Alpine.js | Interactive tabs, mobile navigation drawer, and gallery lightbox |
| Google Gemini API (`gemini-3.5-flash-lite`) | Fact extraction, Vision OCR, website generation, and translation |
| `smalot/pdfparser` | PDF text extraction |
| PHPUnit & GitHub Actions | Automated feature/unit tests, Vite build verification, and MySQL CI |

---

## Implemented Architecture

```text
app/
├── Http/Controllers/
│   ├── AuthController.php
│   ├── BusinessController.php
│   ├── SourceController.php
│   ├── FactController.php
│   ├── WebsiteController.php
│   ├── PublishController.php
│   └── InquiryController.php
├── Models/
│   ├── User.php
│   ├── Business.php
│   ├── Source.php
│   ├── BusinessFact.php
│   ├── Website.php
│   ├── WebsiteSection.php
│   ├── WebsiteVersion.php
│   ├── WebsiteInquiry.php
│   └── WebsiteVisit.php
├── Policies/
│   └── BusinessPolicy.php
└── Services/
    ├── AI/
    │   ├── GeminiException.php
    │   └── GeminiService.php
    ├── Extraction/
    │   ├── PdfExtractor.php
    │   ├── SocialMediaExtractor.php
    │   ├── UrlSafetyGuard.php
    │   └── WebsiteExtractor.php
    ├── BusinessService.php
    ├── FactVerificationService.php
    ├── SourceService.php
    ├── WebsiteAnalyticsService.php
    ├── WebsiteGenerationService.php
    └── WebsitePublishingService.php
```

---

## Database Design

### Tables

| Table | Purpose |
|---|---|
| `users` | User accounts and authentication |
| `businesses` | Business profiles owned by users |
| `sources` | Uploaded files, URLs, extracted text, extraction status, and OCR metadata |
| `business_facts` | Extracted, manual, and missing facts with source provenance and conflict status |
| `websites` | Website configuration (`title`, `slug`, `status`, `theme`, `language`, `published_version_id`) |
| `website_sections` | Structured editable sections (`type`, `heading`, `content` JSON, `sort_order`, `is_approved`, `is_visible`) |
| `website_versions` | Immutable published snapshots for version history and rollback |
| `website_inquiries` | Visitor messages submitted through published `/sites/{slug}` contact forms |
| `website_visits` | Daily page-view counters per published website for 7-day analytics |

### Relationships

```text
Users (1) ──< Businesses (N)
                 ├──< Sources (N) ──< BusinessFacts (N)
                 ├──< BusinessFacts (N)
                 ├──< WebsiteInquiries (N)
                 └──< Websites (N)
                         ├──< WebsiteSections (N)
                         ├──< WebsiteVersions (N)
                         ├──< WebsiteInquiries (N)
                         └──< WebsiteVisits (N)
```

---

## Fact Verification and Conflict Handling

Accuracy is enforced across the pipeline:

1. **Source Provenance:** Every extracted `BusinessFact` references its `source_id`.
2. **Conflict Detection:** Single-value fields (`business_name`, `phone`, `email`, `address`, `opening_hours`, `city`, `country`, `website_url`) are normalized and compared across active sources. If two sources disagree (e.g., `+91 9876543210` in a PDF vs. `+91 9876501234` on a website), both are marked `conflict` and AI website generation/publishing is blocked until the owner selects the correct value.
3. **No Silent Overwrites or Guesses:** Competing values are preserved as `rejected` for auditability once resolved, and missing required facts create explicit `missing` prompts for the owner rather than allowing AI to invent data.

---

## Website Generation, Themes, Multi-Language & Export

- **Structured Section JSON:** Sections validate against supported schemas (`hero`, `about`, `services`, `menu`, `gallery`, `contact`, `location`), strip HTML tags, and render via Blade (`{{ }}` escaped).
- **Gallery Integration & Lightbox:** Uploaded gallery photos automatically populate the split hero showcase and interactive Alpine.js lightbox gallery.
- **Themes & Languages:** Switch themes (`modern`, `warm`, `minimal`, `emerald`) without losing edited text, or translate sections with Gemini into `hi`, `mr`, `es`, `fr`, `de`, `ar`, or `en`.
- **Static HTML Export:** Download a standalone `{slug}.html` bundle via `GET /businesses/{business}/website/{website}/export`.

---

## Publishing, Analytics & Visitor Inquiries

- **Public Route:** Published sites are served at `/sites/{slug}` from their active `WebsiteVersion` snapshot (`PublishController::showPublic`).
- **Lead Capture:** Visitors can submit inquiries via `POST /sites/{slug}/inquire` (rate-limited at 10 requests/minute), which owners triage in `/businesses/{business}/inquiries`.
- **Analytics:** Every non-bot request to a published `/sites/{slug}` increments daily views in `website_visits`, surfaced alongside inquiry conversion rate in the business workspace.

---

## Installation and Setup

### Prerequisites
- PHP 8.3 or higher (with `pdo_mysql`, `pdo_sqlite`, `mbstring`, `xml`, `curl`, `zip`)
- Composer
- MySQL 8.0+ (or SQLite for quick local testing)
- Node.js & npm

### Setup Steps

```bash
git clone https://github.com/vijayKota2776/ai-builds-my-website.git
cd ai-builds-my-website

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Configure `.env` for MySQL (or set `DB_CONNECTION=sqlite` for local SQLite) and add your Gemini API key:

```env
APP_NAME="AI Builds My Website"
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ai_builds_my_website
DB_USERNAME=root
DB_PASSWORD=

GEMINI_API_KEY=your_gemini_api_key_here
GEMINI_MODEL=gemini-3.5-flash-lite
```

Run migrations, optional demo seeding, build frontend assets, and start the server:

```bash
php artisan migrate
php artisan db:seed   # optional: loads demo owner & sample businesses
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000`.

---

## Demo Account & Sample Data

Running `php artisan db:seed` (`DatabaseSeeder`) idempotently seeds:

- **Demo Owner Login:** `demo@example.com` / `password`
- **Spice Garden Kitchen:** A Pune restaurant pre-loaded with conflicting phone numbers (PDF vs. website), a restricted social profile example, and missing opening hours ready for conflict resolution testing.
- **Aroma Roasters Cafe:** A fully verified Bengaluru cafe already published at `/sites/aroma-roasters-cafe`.

---

## Testing & CI

Run the full automated test suite (PHPUnit using SQLite `:memory:` and `Http::fake`):

```bash
php artisan test
```

The test suite includes 37 unit and feature tests covering:
- Database schema and cascading relationships (`DatabaseSchemaTest`)
- Authentication & business authorization policies (`AuthTest`, `BusinessTest`)
- SSRF URL safety blocking, PDF/CSV/web/social extraction (`UrlSafetyGuardTest`, `PdfExtractorTest`, `SourceTest`)
- Gemini Vision OCR for images and scanned PDFs (`VisionOcrTest`)
- AI fact extraction, conflict resolution, and missing fact handling (`FactVerificationTest`)
- Structured generation, XSS sanitization, section editing/reordering/add/delete, and static HTML export (`WebsiteGenerationTest`)
- Multi-language AI translation and Arabic RTL rendering (`MultiLanguageWebsiteTest`)
- Versioned publishing, rollback, slug uniqueness (`WebsitePublishingTest`)
- Visitor inquiries (`WebsiteInquiryTest`), page-view analytics (`WebsiteAnalyticsTest`), and demo seeding (`SeederTest`)

GitHub Actions CI (`.github/workflows/ci.yml`) runs `composer install`, `npm ci && npm run build`, `php artisan test`, and MySQL 8.0 migration + seeder checks on every push to `main`.

---

## Security Considerations

- **SSRF Protection:** `UrlSafetyGuard` restricts external fetches to `http`/`https`, blocks loopback, private, and link-local IP ranges (including DNS resolution and redirect hop validation), and fails closed on unresolvable hosts.
- **Authorization:** `BusinessPolicy` and route-bound ownership checks isolate every business, source, fact, website, version, and inquiry to its owning user.
- **XSS & Upload Safety:** File extensions/MIME types/sizes are validated; documents are stored on the `local` private disk while only images are served publicly; generated content strips raw HTML and is escaped via Blade.
- **Secrets Management:** `.env` is excluded via `.gitignore` and API keys are never logged or exposed to clients.

---

## Limitations & Future Improvements

### Current Limitations
- Social media and JavaScript-heavy sites that enforce login walls or anti-bot protections cannot be scraped automatically and require manual entry or document upload.
- Image/PDF OCR requires a valid `GEMINI_API_KEY`.
- Multi-language translation requires a configured `GEMINI_API_KEY` (static UI chrome translates locally, while section copy translates via Gemini).

### Future Improvements
- Custom domain mapping (CNAME/host routing per published website)
- Drag-and-drop visual block ordering
- AI logo and custom brand asset generation
- Automated scheduled backups

---

## Author

**Vijay Kota**

Software Engineer | Full-Stack Development | Embedded Systems | IoT

- Website: https://vijaykota.dev
- LinkedIn: https://linkedin.com/in/vijaykota2776/
- GitHub: https://github.com/vijayKota2776

---

## Project Objective

This project is developed as part of the Full Stack Development Internship assignment shared by **Websites.co.in through ITM Skills University**.

The objective is to demonstrate how Laravel, MySQL, and AI can be combined to simplify website creation for small businesses while maintaining accuracy, transparency, and user control.

**Build smarter. Publish faster. Never invent facts.**
