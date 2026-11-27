
# Key Architectural & Product Decisions

## Key Choices
1. **Strict Grounding ("Golden Rule" Enforcement):** Configured Gemini with `temperature: 0.1` and a strict JSON schema requiring explicit `conflicts` and `missing_info` arrays. Unverified fields return `null` and trigger owner clarification prompts rather than invented copy.
2. **Search API + Graceful Social Block Handling:** Used Serper.dev Places & Search APIs for business discovery and duplicate disambiguation, paired with explicit detection for social platforms (Instagram, Facebook, LinkedIn, X) and HTTP `403`/`999` responses that alert the user and provide a manual bio paste fallback.
3. **Section-Level JSON Storage:** Stored website sections (`hero`, `about`, `services`, `gallery`, `contact`) as modular rows in `website_sections` with JSON `content` payloads, enabling single-section AI regeneration without overwriting manual edits in other sections.
4. **Blade + Tailwind CSS:** Kept the frontend server-rendered inside a single Laravel repository to eliminate CORS complexity, separate build pipelines, and setup friction.

## What Was Cut (Scope Trade-offs)
- **Headless Browser & OCR for Scanned PDFs:** Excluded Playwright/Puppeteer and Tesseract OCR to keep local setup lightweight and avoid anti-bot IP blocks; added explicit status notes if a PDF lacks selectable text.
- **Multi-Tenant Auth & Custom Domains:** Focused on a streamlined owner studio, 7 visual themes, and instant `/s/{slug}` public URLs rather than user registration flows or DNS management.
- **Drag-and-Drop Canvas Editor:** Prioritized structured content editing, section visibility toggles, and targeted AI regeneration over freeform positioning.

## What's Next
- Multimodal Gemini Vision analysis for uploaded business photos (auto-generating alt text and extracting text from photographed menus or signboards).
- Custom domain mapping and automated SEO/OpenGraph metadata per published slug.
- One-click WhatsApp click-to-chat integration for local businesses.