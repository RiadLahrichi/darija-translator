# Darija Translator

A Jakarta EE REST API that translates English into Moroccan Darija (Arabic script) using OpenAI's `gpt-4o-mini` model, paired with multiple clients hitting the same endpoint.

The backend runs on WildFly 39 and serves a single `POST /darija-translator/api/translate` endpoint. Five clients use it: a Chrome side-panel extension, a React Native app, a PHP web page, a Python CLI script, and cURL.

![Chrome extension side panel](darija.png)

## How it works

Each request passes through two filters before reaching `TranslateResource`:

1. `CorsServletFilter` (`@WebFilter("/*")`) adds CORS headers and responds `200` to `OPTIONS` preflight requests at the servlet layer, before JAX-RS runs.
2. `AuthFilter` (`ContainerRequestFilter`) validates the `Authorization: Bearer <API_TOKEN>` header and returns `401` if the token is missing or invalid.

After authentication, `TranslateResource` checks the request body and `OPENAI_API_KEY`, calls the OpenAI Chat Completions API (`gpt-4o-mini`) with Java's `HttpClient`, parses the response with Jakarta JSON-P, and returns `{"translation": "..."}`.

## Architecture

![Deployment architecture](deploymentDiagram.png)

Requests from all clients go to WildFly over HTTP (`POST /darija-translator/api/translate`) with a JSON body and Bearer token. Inside the WAR, requests flow through `CorsServletFilter`, `AuthFilter`, and `TranslateResource`, which forwards the prompt to OpenAI over HTTPS.

## Stack

- **Backend:** Java 17, Jakarta EE (JAX-RS, JSON-P, Servlet API), Maven, WildFly 39
- **Model:** OpenAI `gpt-4o-mini`
- **Clients:** Chrome Extension (Manifest V3), React Native (Expo), Python (`requests`), PHP, cURL

## Running locally

### Prerequisites

- Java 17
- Maven
- WildFly 39
- An OpenAI API key

### 1. Start the backend

Set `OPENAI_API_KEY` and choose an `API_TOKEN` in the same shell where you launch WildFly:

```bash
export OPENAI_API_KEY="your-openai-api-key"
export API_TOKEN="your-shared-api-token"

cd darija-translator
mvn clean package
cp target/darija-translator.war "$WILDFLY_HOME/standalone/deployments/"
"$WILDFLY_HOME/bin/standalone.sh"
```

### 2. Test with cURL

```bash
curl -X POST http://localhost:8080/darija-translator/api/translate \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer your-shared-api-token" \
  -d '{"text": "How are you?"}'
```

Expected response:

```json
{"translation":"كيداير؟"}
```

### 3. Run the clients

All clients send `Authorization: Bearer <API_TOKEN>` using the same `API_TOKEN` configured on WildFly.

- **Chrome Extension (`darija-chrome-extension/`):** Open `chrome://extensions/`, turn on Developer mode, click **Load unpacked**, and select `darija-chrome-extension/`. Open the side panel, enter your `API_TOKEN` once (saved locally in Chrome storage), then type text directly or highlight text on any page and right-click -> **Translate to Darija**.
- **Python CLI (`python-client/`):**
  ```bash
  pip install requests
  export API_TOKEN="your-shared-api-token"
  python python-client/translator_client.py
  ```
- **PHP Web UI (`php-client/`):**
  ```bash
  export API_TOKEN="your-shared-api-token"
  cd php-client
  php -S localhost:8000
  ```
  Open `http://localhost:8000` in your browser.
- **React Native (`react-native-app/app.js`):** Drop `app.js` into an Expo / React Native project and set `EXPO_PUBLIC_API_TOKEN` (and `EXPO_PUBLIC_API_URL` if testing on a physical device instead of an Android emulator, which uses `10.0.2.2`).

## Project structure

```text
darija-translator/
├── pom.xml
└── src/main/java/ma/aui/cs/
    ├── RestApplication.java      # Registers /api base path
    ├── TranslateResource.java    # POST /api/translate endpoint
    ├── AuthFilter.java           # Bearer token authentication
    └── CorsServletFilter.java    # CORS headers and OPTIONS preflight handling

darija-chrome-extension/          # Manifest V3 side panel + context menu
react-native-app/                 # React Native client screen (app.js)
python-client/                    # Interactive Python CLI client
php-client/                       # Single-file PHP web client
```

Built for CSC3374 (Advanced Distributed Programming Paradigms) at Al Akhawayn University in Ifrane.
