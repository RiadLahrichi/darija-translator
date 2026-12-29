// === CONFIG ===
// Must match your running WildFly server URL.
const API_URL = "http://localhost:8080/darija-translator/api/translate";

// Grab references to the HTML elements we need to interact with.
const apiTokenInput = document.getElementById("api-token");
const sourceText = document.getElementById("source-text");
const resultText = document.getElementById("result-text");
const translateBtn = document.getElementById("translate-btn");
const statusEl = document.getElementById("status");


// === TOKEN STORAGE ===
async function getApiToken() {
  const inputToken = apiTokenInput.value.trim();
  if (inputToken) {
    return inputToken;
  }

  const stored = await chrome.storage.local.get(["apiToken"]);
  const savedToken = (stored.apiToken || "").trim();
  if (savedToken) {
    apiTokenInput.value = savedToken;
  }
  return savedToken;
}

chrome.storage.local.get(["apiToken"]).then((stored) => {
  if (stored.apiToken) {
    apiTokenInput.value = stored.apiToken;
  }
});

apiTokenInput.addEventListener("input", () => {
  chrome.storage.local.set({ apiToken: apiTokenInput.value.trim() });
});


// === TRANSLATE FUNCTION ===
async function translate() {
  const text = sourceText.value.trim();

  if (!text) {
    statusEl.textContent = "Nothing to translate.";
    statusEl.className = "error";
    return;
  }

  const token = await getApiToken();
  if (!token) {
    statusEl.textContent = "Enter your API token first.";
    statusEl.className = "error";
    return;
  }

  // Disable the button and show loading state
  translateBtn.disabled = true;
  statusEl.textContent = "Translating...";
  statusEl.className = "";
  resultText.value = "";

  try {
    const response = await fetch(API_URL, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "Authorization": `Bearer ${token}`
      },
      body: JSON.stringify({ text: text })
    });

    const data = await response.json().catch(() => null);

    if (!response.ok) {
      throw new Error((data && data.error) || `Server returned ${response.status}`);
    }

    if (!data || data.error) {
      throw new Error((data && data.error) || "Translation failed");
    }

    resultText.value = data.translation;
    statusEl.textContent = "Done.";

  } catch (error) {
    resultText.value = "";
    statusEl.textContent = error.message;
    statusEl.className = "error";
  } finally {
    translateBtn.disabled = false;
  }
}


// === EVENT LISTENERS ===
translateBtn.addEventListener("click", translate);

chrome.runtime.onMessage.addListener((message) => {
  if (message.action === "translate" && message.text) {
    sourceText.value = message.text;
    translate();
  }
});
