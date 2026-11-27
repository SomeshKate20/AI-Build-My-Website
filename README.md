# AI Builds My Website

A Laravel + MySQL + Gemini AI web application that converts scattered business inputs (business name, city, web/social links, PDF brochures/price lists, and photos) into a verified, editable, publishable business website without hallucinating facts.

## Tech Stack
- **Backend:** PHP 8.3, Laravel, MySQL 8.4
- **Frontend:** Blade, Tailwind CSS
- **AI & Search:** Google Gemini API (`gemini-3.5-flash` with automatic multi-model fallback), Serper.dev Places & Search API
- **PDF Parsing:** `smalot/pdfparser`

## Local Setup
1. Clone the repository:
   ```bash
   git clone <your-repo-url>
   cd ai-website-builder