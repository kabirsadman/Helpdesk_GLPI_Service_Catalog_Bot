# GLPI-style AI Helpdesk Chatbot — unofficial manager demo

A standalone chat application inspired by your simplified helpdesk category structure. **It does not integrate with GLPI, access company records, send email or notify actual technicians.** Demo tickets and support-team notifications are simulated in a temporary file for each server run.

## Fastest way to run (Windows)

1. Install **PHP 8.0 or newer** and make sure the `php` command is on your PATH.
2. Unzip the folder and double-click `START_DEMO.bat` (or use the commands below).
3. Open **http://127.0.0.1:8000** in your browser.
4. You can immediately try the **Scripted Preview** mode. It is useful for UI/workflow demonstrations, but it **is not AI-generated**.

```powershell
php app.php
```

To see **genuine generative AI responses**, select one of the options below *before starting* the PHP server.

## Option A: Real AI running locally with Ollama (no API key)

1. Install Ollama from its official website and make sure its local server is running.
2. Download a model in a terminal: `ollama pull llama3.2` (requires a download and a computer capable of running it).
3. In a Windows Command Prompt opened in this folder:

```bat
set AI_PROVIDER=ollama
set OLLAMA_MODEL=llama3.2
php app.php
```

On Linux/macOS:

```bash
AI_PROVIDER=ollama OLLAMA_MODEL=llama3.2 php app.php
```

A local model uses your machine's resources. Quality and latency depend on the model and hardware. Do not assume a local model makes the application production-secure.

## Option B: Real AI via OpenAI API

1. You need an approved API key and API billing. An ordinary ChatGPT subscription does **not** automatically include API credits.
2. In Windows Command Prompt (not PowerShell), set variables locally in the current terminal:

```bat
set AI_PROVIDER=openai
set OPENAI_API_KEY=YOUR_API_KEY
set OPENAI_MODEL=gpt-4o-mini
php app.php
```

On Linux/macOS:

```bash
export AI_PROVIDER=openai
export OPENAI_API_KEY='YOUR_API_KEY'
export OPENAI_MODEL=gpt-4o-mini
php app.php
```

The configured OpenAI-compatible endpoint can be overridden using `OPENAI_BASE_URL`. Only point it to an approved provider. **Never paste an API key into the HTML or share it with employees.** Sending real employee/banking data to an external AI provider requires organizational approval.

The PHP backend keeps the existing HTTP API and serves the existing HTML interface. For optional AI providers, PHP needs llow_url_fopen enabled and OpenSSL for HTTPS.

## How to present it to your line manager

- Ask a natural-language question, e.g. “Outlook isn't sending mail, how do I troubleshoot?”
- Let the bot suggest steps and identify the likely category and support group.
- Ask about a branch-wide outage or a suspicious email to demonstrate escalation guidance.
- Click **Create demo ticket**, verify the chosen category and description, then submit.
- Show the simulated ticket inbox and notification message in the left sidebar.
- Explain that all actions are simulations and that GLPI REST API, authentication, employee availability checks and actual notifications are future integration tasks.

## What this prototype does and does not do

| Feature | Status |
|---|---|
| Conversational UI | ✅ |
| Genuine generative answers | ✅ with Ollama or OpenAI API configured |
| UI preview without an AI model | ✅ scripted preview, clearly labeled |
| Category / subcategory suggestion | ✅ heuristic, for demonstration |
| Safe troubleshooting / escalation hints | ✅ best effort, no approved knowledge base |
| Ticket creation & assigned group | ✅ simulated only, cleared on restart |
| Notification to actual technician | ❌ not implemented |
| GLPI API connection | ❌ not implemented |
| SLAs / real human availability | ❌ not implemented |
| Authentication / production security | ❌ not implemented |

**Limitations:** Tickets and chats are cleared when the server restarts. This is a demo, not a replacement for the GLPI helpdesk, an incident response platform, or your company's approved IT procedures. The backend is designed for local use only (`127.0.0.1`). Do not expose it to a public network or handle real customer/banking data.
