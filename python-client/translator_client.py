import os
import sys
import requests

API_URL = os.getenv("API_URL", "http://localhost:8080/darija-translator/api/translate")
API_TOKEN = os.getenv("API_TOKEN")


def translate(text, api_token=None):
    """Send text to the Darija translator REST API and return the response JSON."""
    token = api_token if api_token is not None else API_TOKEN
    if not token:
        return {"error": "API_TOKEN environment variable is not set."}

    try:
        response = requests.post(
            API_URL,
            headers={
                "Content-Type": "application/json",
                "Authorization": f"Bearer {token}",
            },
            json={"text": text},
            timeout=30,
        )
    except requests.RequestException as exc:
        return {"error": f"Could not reach translation API: {exc}"}

    try:
        data = response.json()
    except ValueError:
        return {"error": f"Unexpected response (HTTP {response.status_code})"}

    if not response.ok and "error" not in data:
        return {"error": f"Server returned HTTP {response.status_code}"}

    return data


if __name__ == "__main__":
    if not API_TOKEN:
        print("Error: set the API_TOKEN environment variable before running this client.")
        sys.exit(1)

    print("=== Darija Translator (Python Client) ===")
    print("Type 'quit' to exit.\n")

    while True:
        text = input("Enter text to translate: ").strip()
        if text.lower() == "quit":
            break
        if not text:
            continue

        result = translate(text)

        if "translation" in result:
            print(f"Darija: {result['translation']}\n")
        else:
            print(f"Error: {result.get('error', 'Unknown error')}\n")
