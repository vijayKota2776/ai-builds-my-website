# AI Builds My Website

**Turn your business information into a ready-to-publish website using AI.**

AI Builds My Website is an AI-powered website generation platform built with Laravel and MySQL. It helps small business owners create professional websites using the information they already have, including business details, social media links, Google Business listings, PDFs, price lists, and photographs.

The application collects information from different sources, extracts verified business facts, and uses AI to generate a responsive website that users can edit, regenerate, and publish.

> **Core Principle:** Never invent business information. Every generated fact should be supported by a source or confirmed by the business owner.

---

## Table of Contents

- [Project Overview](#project-overview)
- [Key Features](#key-features)
- [How It Works](#how-it-works)
- [Application Workflow](#application-workflow)
- [Technology Stack](#technology-stack)
- [System Architecture](#system-architecture)
- [Database Design](#database-design)
- [Fact Verification and Conflict Handling](#fact-verification-and-conflict-handling)
- [Website Generation](#website-generation)
- [Website Editing and Publishing](#website-editing-and-publishing)
- [Installation and Setup](#installation-and-setup)
- [Environment Configuration](#environment-configuration)
- [Running the Application](#running-the-application)
- [Security Considerations](#security-considerations)
- [Limitations](#limitations)
- [Future Improvements](#future-improvements)
- [Author](#author)

---

## Project Overview

Small business owners often have all the information needed to establish an online presence but lack the technical knowledge, time, or resources to build a website.

This application simplifies that process.

Instead of manually creating website pages, users can provide their existing business information in different formats. The application processes these inputs, identifies reliable facts, and generates a website using AI.

### Example

A restaurant owner provides:

- Business name and city.
- Instagram and Facebook links.
- Google Business listing.
- Restaurant menu in PDF format.
- Food and restaurant photographs.

The application processes the available information and generates a restaurant website containing relevant sections such as:

- Home
- About Us
- Menu
- Gallery
- Contact
- Location and business information

The owner can review the generated content, make changes, regenerate individual sections, and publish the website.

---

## Key Features

### 1. Multiple Business Information Inputs

Users can provide information through multiple sources:

- Business name and location.
- Social media URLs.
- Google Business listing URL.
- PDF documents.
- Price lists and business catalogues.
- Business photographs and other supported files.

### 2. Document and Link Processing

The application extracts information from supported documents and accessible web pages.

Supported inputs include:

- PDF text extraction.
- Website content extraction.
- Social media links where publicly accessible.
- Uploaded business documents.
- Image uploads for website galleries.

**Note:** Some platforms restrict automated access. When content cannot be retrieved, the application should inform the user instead of pretending that the information was successfully extracted.

### 3. AI-Powered Website Generation

AI processes verified business information and generates website content.

Generated content can include:

- Website headings.
- Business descriptions.
- Service descriptions.
- Product information.
- Contact sections.
- Page layouts.
- Calls to action.

The AI must only use available and verified business information.

### 4. Fact Verification

The application maintains source information for extracted facts.

Each fact can include:

- Fact name.
- Extracted value.
- Source reference.
- Extraction status.
- Verification status.
- Conflict status.

If multiple sources provide conflicting information, the application asks the user to resolve the conflict.

### 5. Website Editor

Users can:

- Edit generated website content.
- Regenerate individual sections.
- Preview website changes.
- Review information before publishing.

Regenerating one section should not unnecessarily overwrite other website sections.

### 6. Website Publishing

Users can publish their generated websites through a public URL.

Example:

`https://yourdomain.com/sites/example-business`

Each published website should have a unique URL identifier.

### 7. MySQL Persistence

The application stores:

- Business information.
- Uploaded file references.
- Source records.
- Extracted business facts.
- Website content.
- Website versions.
- Publishing information.

---

## How It Works

The application follows a structured processing pipeline.

1. **Input Collection:** The user submits business details, links, and files.
2. **Source Processing:** The application reads accessible URLs and extracts supported document content.
3. **Fact Extraction:** AI identifies relevant business information.
4. **Fact Verification:** Extracted facts are associated with their sources.
5. **Conflict Detection:** Contradictory information is flagged for user confirmation.
6. **Website Generation:** AI generates website content using approved facts.
7. **Website Editing:** The user reviews and modifies generated sections.
8. **Publishing:** The approved website becomes accessible through a public URL.

---

## Application Workflow

```text
                 BUSINESS OWNER
                       |
                       v
              INFORMATION INPUT
                       |
          +------------+------------+
          |            |            |
          v            v            v
       Website      Documents    Social Links
          |            |            |
          +------------+------------+
                       |
                       v
                SOURCE PROCESSING
                       |
                       v
                 FACT EXTRACTION
                       |
                       v
                FACT VERIFICATION
                       |
              +--------+--------+
              |                 |
              v                 v
         Facts Verified    Conflicts Found
              |                 |
              |                 v
              |           Ask User to Confirm
              |                 |
              +--------+--------+
                       |
                       v
                AI WEBSITE GENERATION
                       |
                       v
                 WEBSITE EDITOR
                       |
             +---------+---------+
             |                   |
             v                   v
          Edit Content      Regenerate Section
             |                   |
             +---------+---------+
                       |
                       v
                  PUBLISH WEBSITE
                       |
                       v
                 PUBLIC WEBSITE
```

---

## Technology Stack

| Technology | Purpose |
|---|---|
| PHP | Backend programming language |
| Laravel | Backend framework |
| MySQL | Relational database |
| Blade | Server-side frontend templating |
| Tailwind CSS | UI styling |
| Alpine.js | Frontend interactions |
| Gemini API | AI-powered content generation and extraction |
| HTTP Client | External website requests |
| PDF Parser | PDF text extraction |
| Git & GitHub | Version control and project hosting |

---

## System Architecture

The application is designed with a modular architecture to separate source processing, AI operations, website generation, and publishing.

```text
                 FRONTEND
                     |
                     v
              LARAVEL ROUTES
                     |
                     v
               CONTROLLERS
                     |
          +----------+----------+
          |          |          |
          v          v          v
       Business   Source      Website
       Service    Service     Service
          |          |          |
          |          v          |
          |      Extractors     |
          |          |          |
          |          v          |
          |      AI Service     |
          |          |          |
          +----------+----------+
                     |
                     v
                  MODELS
                     |
                     v
                   MYSQL
                     |
                     v
             WEBSITE RENDERER
                     |
                     v
               PUBLIC WEBSITE
```

### Proposed Service Structure

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── BusinessController.php
│   │   ├── SourceController.php
│   │   ├── WebsiteController.php
│   │   └── PublishController.php
│   │
├── Models/
│   ├── Business.php
│   ├── Source.php
│   ├── BusinessFact.php
│   ├── Website.php
│   └── WebsiteVersion.php
│
└── Services/
    ├── AI/
    │   └── GeminiService.php
    ├── Extraction/
    │   ├── PdfExtractor.php
    │   ├── WebsiteExtractor.php
    │   └── SocialMediaExtractor.php
    ├── FactVerificationService.php
    ├── WebsiteGenerationService.php
    └── WebsitePublishingService.php
```

---

## Database Design

The application uses MySQL to maintain business information, extracted facts, sources, and generated websites.

### Main Tables

| Table | Purpose |
|---|---|
| users | User authentication and account details |
| businesses | Business profiles and ownership |
| sources | Uploaded files and external source references |
| business_facts | Extracted and verified business facts |
| websites | Generated website information |
| website_sections | Individual editable website sections |
| website_versions | Website revision history |

### Database Relationships

```text
Users
  |
  | 1:N
  v
Businesses
  |
  +-------- Sources
  |
  +-------- Business Facts
  |
  +-------- Websites
                 |
                 +-------- Website Sections
                 |
                 +-------- Website Versions
```

The database uses foreign keys and appropriate relationships to maintain data consistency.

---

## Fact Verification and Conflict Handling

Accuracy is one of the most important aspects of this application.

The AI must not generate unsupported business information.

### Example: Conflicting Phone Numbers

Suppose the application finds:

| Source | Phone Number |
|---|---|
| Business PDF | +91 9876543210 |
| Website | +91 9876501234 |

The application should:

1. Store both extracted values.
2. Associate each value with its original source.
3. Identify the conflict.
4. Ask the user which number is correct.
5. Use the confirmed number in the generated website.

### Example: Missing Information

If business opening hours are unavailable, the AI should not create imaginary opening hours.

Instead, the application should request confirmation from the user.

### Fact Verification Principles

- Preserve source references.
- Do not silently overwrite conflicting information.
- Distinguish extracted facts from user-confirmed facts.
- Do not treat AI-generated assumptions as verified facts.
- Allow users to correct extracted information.

---

## Website Generation

The website generation engine uses verified business information to create relevant website content.

Instead of generating an entire website as unrestricted HTML, the application uses structured content.

Example:

```json
{
  "business_name": "Example Restaurant",
  "sections": [
    {
      "type": "hero",
      "heading": "Welcome to Example Restaurant",
      "description": "User-approved business description"
    },
    {
      "type": "about",
      "heading": "About Us",
      "description": "Verified business information"
    },
    {
      "type": "contact",
      "heading": "Contact Us",
      "phone": "+91 9876543210"
    }
  ]
}
```

The generated content is validated and rendered using predefined website templates.

This approach makes editing, regenerating, and publishing individual sections easier.

---

## Website Editing and Publishing

### Website Editing

Users can edit individual website sections without regenerating the entire website.

For example:

- Regenerate the hero section.
- Rewrite the About Us section.
- Update service descriptions.
- Change website headings.
- Replace uploaded photographs.

Existing approved sections should remain unchanged unless explicitly edited.

### Website Publishing

Each website receives a unique public URL.

Example:

```text
/sites/example-restaurant
```

The publishing system should:

- Validate the website before publishing.
- Ensure required information is confirmed.
- Generate a unique slug.
- Make published content publicly accessible.
- Preserve previous website versions.

---

## Installation and Setup

### Prerequisites

Make sure the following are installed:

- PHP 8.2 or compatible version required by the Laravel release.
- Composer.
- MySQL 8.0 or compatible version.
- Node.js and npm.
- Git.

### 1. Clone the Repository

```bash
git clone https://github.com/YOUR_USERNAME/ai-builds-my-website.git

cd ai-builds-my-website
```

### 2. Install Dependencies

```bash
composer install

npm install
```

### 3. Environment Configuration

Copy the example environment file:

```bash
cp .env.example .env
```

Generate the Laravel application key:

```bash
php artisan key:generate
```

### 4. Configure MySQL

Create a database:

```sql
CREATE DATABASE ai_builds_my_website;
```

Update your `.env` file with your database credentials.

### 5. Configure AI API

Add your Gemini API key to the environment configuration.

Never commit API keys or other secrets to GitHub.

### 6. Run Database Migrations

```bash
php artisan migrate
```

### 7. Build Frontend Assets

```bash
npm run build
```

### 8. Start the Development Server

```bash
php artisan serve
```

Open:

`http://127.0.0.1:8000`

---

## Environment Configuration

Create a `.env` file using `.env.example` as a reference.

Example configuration:

```env
APP_NAME="AI Builds My Website"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ai_builds_my_website
DB_USERNAME=root
DB_PASSWORD=

GEMINI_API_KEY=
GEMINI_MODEL=

FILESYSTEM_DISK=local
```

**Important:** Never upload your actual `.env` file or API credentials to GitHub.

---

## Security Considerations

The application should implement the following safeguards:

- Validate uploaded file types and sizes.
- Store uploaded files securely.
- Protect user-specific business information.
- Validate external URLs before fetching content.
- Prevent server-side request forgery (SSRF).
- Sanitize generated content before rendering.
- Escape user-provided HTML.
- Restrict publishing and editing to authorized users.
- Keep API keys in environment variables.
- Handle failed AI requests and external source requests gracefully.

---

## Limitations

The application depends on the availability and accessibility of external sources.

Some limitations include:

- Social media platforms may restrict automated access.
- Some websites may block automated requests.
- Scanned PDFs may require OCR.
- AI-generated content requires user review.
- External information may be outdated or inconsistent.
- Public website publishing requires suitable hosting and configuration.

When information cannot be retrieved, the application should clearly communicate the limitation and request user input where necessary.

---

## Future Improvements

Potential improvements include:

- Custom domain support.
- Multiple website themes and templates.
- Drag-and-drop website editing.
- Image understanding and OCR.
- SEO optimization.
- Multi-language website generation.
- Analytics and visitor tracking.
- Custom branding and logo generation.
- Automated website backups.
- More external business data integrations.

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