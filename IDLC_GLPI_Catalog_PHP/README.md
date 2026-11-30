# IDLC IT Service Catalog & SLA — PHP standalone prototype

This is a standalone PHP prototype based on the uploaded **GLPI_Aligned_Catalog_SLA(1).xlsx**, specifically its **Catalog SLA** worksheet. **It is NOT connected to GLPI.**

## Requirements
- PHP 8.1+ (with sessions enabled). No Composer packages, Node.js, MySQL, or internet access required.
- Any modern web browser.

## Run locally (Windows / VS Code)
1. Extract the ZIP, then open the `IDLC_GLPI_Catalog_PHP` folder in VS Code.
2. Install PHP if `php -v` doesn't work in PowerShell. XAMPP's PHP executable can also be used.
3. In the project folder, run:
   ```powershell
   php -S 127.0.0.1:8080
   ```
   For XAMPP, use the full path to its executable, for example:
   ```powershell
   C:\xampp\php\php.exe -S 127.0.0.1:8080
   ```
4. Visit **http://127.0.0.1:8080** in the browser.
5. Stop with **Ctrl+C**.

**Do not use VS Code Live Server for this project**: Live Server cannot execute PHP.

## Features
- Dashboard with source-backed counts and category cards.
- Search and filter by main category, ticket type, SLA tier, mapping status.
- Full detail drawer: source Service Item, Ticket Type, Service Criticality, Impact, Urgency, Request Class, SLA Tier, TTO, TTR, Support Hours, Approval, Profile, Remarks.
- CSV download of currently filtered entries.
- Simulated helpdesk ticket creation and listing. Ticket data is saved ONLY in the PHP session and is discarded when that session expires.
- Read-only catalog API suitable for later internal integration work.

## Source fidelity and styling
- All 80 data rows are transcribed from the sheet; merged-category labels are propagated for easier filtering, with original sheet row numbers retained.
- Existing blank cells remain blank internally and are shown as 'Pending' or 'Not specified' in the interface. Existing `N/A` values are preserved.
- Six rows lack a `GLPI SLA Profile`; these are labelled for confirmation, not automatically assigned.
- The uploaded source has **7 distinct main categories**, and **does not contain an Affected System column**. Neither has been invented or changed.
- Uses spreadsheet's dark navy header `#17365D`, white cells, red/yellow exception accents, and an `IDLC` font-family declaration. The actual IDLC font file is **not distributed**; the installed IDLC font will be used when available, otherwise Arial is the fallback.

## Local endpoints
| Method | URL | Action |
|---|---|---|
| GET | `/?api=health` | Local status (`glpi_connected=false`) |
| GET | `/?api=catalog` | Catalog sheet rows (read-only JSON) |
| GET | `/?api=tickets` | Current PHP session's demo tickets |
| POST | `/?api=ticket` | Create session-only demo ticket; requires `X-CSRF-Token` |

## Future GLPI integration design — not implemented
Create a server-side **GLPI adapter** (for example `src/GlpiClient.php`) to interface with approved GLPI REST API endpoints. Before implementation:
1. Confirm GLPI version, REST endpoint, account roles, and authentication mechanism with IT administration.
2. Configure server-side secrets via environment variables or a secret manager; **never place an API token in JavaScript, HTML, or `data/catalog.json`**.
3. Validate catalog item-to-GLPI ITIL category IDs, entity IDs, SLA IDs, and assignment group mappings; this worksheet contains **labels**, not the GLPI system's numeric IDs.
4. Obtain approval to handle confidential ticket content; add server-side authentication (SSO/AD if applicable), role checks, database storage, auditing, HTTPS, rate limits, and input validation before deployment.
5. Keep the demo endpoint separate from production ticket creation. Use a dedicated authenticated `POST /api/...` server adapter and explicitly indicate any successful GLPI submission.

**This prototype is for demonstration/testing only, not production ticket handling.**
