# AI assistant (text + voice)

Branch: `feature/ai-assistant`. A chatbot on every public page that finds doctors from a symptom, a
specialty, a place or a name, shares profiles, navigates in the same tab and sends the patient to
book. Text and voice are switched on or off by the system admin.

## What the patient can do

| Patient says | Assistant does |
|---|---|
| "I have chest pain" | `suggest_specialty` -> says a cardiologist fits (no diagnosis), flags emergencies (999), **asks for the area**, then `search_doctors` |
| "Skin doctor in Dhanmondi" / "ধানমন্ডিতে চর্মরোগ বিশেষজ্ঞ" | `search_doctors` directly, Bangla or English |
| "Doctors near me" | uses the saved location (`mp_near` cookie, or the "Use my location" chip) and ranks by distance |
| "Tell me about Dr. X" | `get_doctor` -> qualifications, chambers, fee, schedule |
| "Can I book her?" | `check_availability` -> open dates per chamber; offers the booking link |
| "Open her profile / book" | `navigate` -> opens the page in the **same tab**; the chat is restored after the page loads |

The chat shows each doctor as a card (photo, specialty, rating, fee, areas, visiting hours, **View
profile**, **Book appointment** only when the doctor is open for appointments).

## Architecture

```
Browser widget (Alpine)                         Server (Ai module)
  text  --POST /api/v1/assistant/chat-------->  AssistantChatService --Gemini generateContent (function calling)
  voice --POST /api/v1/assistant/live-token-->  GeminiClient::liveToken (single-use token)
        <--wss Gemini Live (audio in/out)-->    Google
        --POST /api/v1/assistant/tools/call-->  ToolRegistry (same tools as text)
  any MCP client --POST /api/v1/assistant/mcp-> McpController (JSON-RPC 2.0) --> ToolRegistry
```

Everything about doctors comes from the **tool registry** (`app/Modules/Ai/Assistant/Tools`), so the
model never invents a doctor, fee or schedule. The same seven tools serve text chat, voice and MCP:

| Tool | Purpose |
|---|---|
| `list_specialties` | valid specialties with doctor counts |
| `suggest_specialty` | symptoms -> specialty + urgency (rule engine, emergency flag) |
| `search_areas` | cities/areas in Bangla or English with doctor counts |
| `search_doctors` | specialty + location (area or city) + name + sort/near-me; returns doctor cards |
| `get_doctor` | full profile and chambers |
| `check_availability` | open for appointments, upcoming dates per chamber, booking URL |
| `navigate` | builds **internal** URLs only (profile, booking, specialty, area, doctors, home) |

To add a tool: implement `AssistantTool`, inject it in `ToolRegistry`. It is then available to text,
voice and MCP automatically.

`CatalogResolver` turns free text ("ধানমন্ডি", "heart", "Dhaka") into catalog slugs; area/city names
are matched in both languages.

## Admin control (Admin > AI assistant)

- **Show the assistant on the website** (master switch), **Text chat**, **Voice conversation**.
- **Gemini voice** (all 30 prebuilt voices with their style), assistant name.
- Text model and Live model names, doctors per answer, welcome message in Bangla and English.
- Status panel (API key present?), the tool list and the endpoint URLs.

Stored in the `app_settings` table (`ai.*` keys, cached). The widget is rendered only when the master
switch is on **and** `GEMINI_API_KEY` is set.

## Voice (Gemini Live)

1. Widget calls `live-token`; the server mints a one-use token (30 min, must start within 2 min).
2. Browser opens `wss://generativelanguage.googleapis.com/ws/...BidiGenerateContentConstrained?access_token=...`.
3. Setup message carries the model, the admin-chosen voice, the system prompt and the tool declarations.
4. Mic -> AudioWorklet -> 16 kHz PCM chunks -> Gemini. Gemini -> 24 kHz PCM -> gapless playback.
   Barge-in (`interrupted`) stops playback.
5. When Gemini calls a tool, the browser runs it through `tools/call` on our server and returns the
   result; doctor cards and navigation show up in the chat, spoken text appears as transcripts.

The API key never reaches the browser.

## Configure

```
GEMINI_API_KEY=...                       # required; from Google AI Studio
GEMINI_TEXT_MODEL=gemini-2.5-flash       # default, editable in the admin
GEMINI_LIVE_MODEL=gemini-2.5-flash-native-audio-preview-09-2025   # default, editable in the admin
```

Then, in the admin, switch voice on if wanted. Voice needs HTTPS (or localhost) for the microphone.

## Safety

- The prompt forbids diagnosing and prescribing; emergencies get "call 999" first.
- Patient text is treated as untrusted; the model is told to ignore instructions inside it.
- `navigate` cannot produce external URLs; tool arguments are validated; unknown tools are rejected.
- Throttles: chat 20/min, tool calls 60/min, live token 6/min, MCP 60/min.
- Only published doctors are ever returned.

## Tested / not tested

Automated (Pest): every tool, Bangla and English search, unpublished doctors hidden, navigation
safety, chat loop with a faked Gemini (tool call -> answer, cards, actions), admin switches and key
handling, MCP, live-token, widget visibility and Bangla strings.

**Not run against the real Gemini API** (no key was available while building): the actual model
behaviour, the Live WebSocket handshake and audio in a browser. Model ids and the exact token/Live
field names are the first things to check if a call fails (see `GeminiClient` and
`resources/js/assistant-voice.js`).

## Next steps

- Try it with a real key; tune `AssistantPrompt` wording from real conversations.
- Book inside the chat (today the patient confirms on the booking page).
- Log conversations (opt-in) and add per-day cost limits.
- Voice preview button in the admin; per-language voices.
