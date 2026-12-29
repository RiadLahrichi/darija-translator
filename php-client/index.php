<?php
/**
 * Darija Translator - PHP Client
 * Calls the Jakarta REST API to translate text to Moroccan Darija.
 */

$API_URL = getenv("API_URL") ?: "http://localhost:8080/darija-translator/api/translate";
$API_TOKEN = getenv("API_TOKEN");

// Handle form submission
$translation = "";
$error = "";
$inputText = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["text"])) {
    $inputText = trim($_POST["text"]);

    if ($inputText === "") {
        $error = "Please enter some text to translate.";
    } elseif ($API_TOKEN === false || trim($API_TOKEN) === "") {
        $error = "API_TOKEN environment variable is not set.";
    } else {
        $data = json_encode(["text" => $inputText]);

        $options = [
            "http" => [
                "method"        => "POST",
                "header"        => "Content-Type: application/json\r\n" .
                                   "Authorization: Bearer " . trim($API_TOKEN) . "\r\n",
                "content"       => $data,
                "timeout"       => 30,
                "ignore_errors" => true
            ]
        ];

        $context = stream_context_create($options);
        $response = @file_get_contents($API_URL, false, $context);

        if ($response === false) {
            $error = "Could not connect to the translation API. Make sure WildFly is running.";
        } else {
            $result = json_decode($response, true);
            if (is_array($result) && isset($result["translation"])) {
                $translation = $result["translation"];
            } elseif (is_array($result) && isset($result["error"])) {
                $error = $result["error"];
            } else {
                $error = "Unexpected response from the translation API.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Darija Translator - PHP Client</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #0f172a;
            color: #e2e8f0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .container {
            background: #1e293b;
            border-radius: 16px;
            padding: 40px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }
        h1 {
            font-size: 24px;
            margin-bottom: 8px;
            color: #38bdf8;
        }
        p.subtitle {
            color: #94a3b8;
            margin-bottom: 24px;
            font-size: 14px;
        }
        textarea {
            width: 100%;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #334155;
            background: #0f172a;
            color: #e2e8f0;
            font-size: 16px;
            resize: vertical;
            min-height: 80px;
        }
        button {
            width: 100%;
            padding: 12px;
            margin-top: 12px;
            border: none;
            border-radius: 8px;
            background: #38bdf8;
            color: #0f172a;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
        }
        button:hover { background: #7dd3fc; }
        .result {
            margin-top: 20px;
            padding: 16px;
            background: #0f172a;
            border-radius: 8px;
            border: 1px solid #334155;
            direction: rtl;
            font-size: 18px;
            line-height: 1.6;
        }
        .error {
            margin-top: 20px;
            padding: 12px;
            background: #7f1d1d;
            border-radius: 8px;
            color: #fca5a5;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🇲🇦 Darija Translator</h1>
        <p class="subtitle">PHP Client - Powered by Jakarta REST + OpenAI</p>

        <form method="POST">
            <textarea name="text" placeholder="Enter English text..."><?= htmlspecialchars($inputText) ?></textarea>
            <button type="submit">Translate to Darija</button>
        </form>

        <?php if ($translation): ?>
            <div class="result"><?= htmlspecialchars($translation) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
    </div>
</body>
</html>
