<?php

$API_KEY_GEMINI = getenv("GEMINI_API_KEY") ?: "";

$defaultModel = getenv("GEMINI_MODEL") ?: "gemini-2.5-flash";
$GEMINI_MODELS = array_values(array_unique([
    $defaultModel,
    "gemini-2.5-flash",
    "gemini-2.0-flash"
]));

function geminiReady(): bool
{
    global $API_KEY_GEMINI;

    return !empty($API_KEY_GEMINI) && trim($API_KEY_GEMINI) !== "";
}

function geminiGenerate($promptOrPayload, int $timeout = 60): array
{
    global $API_KEY_GEMINI, $GEMINI_MODELS;

    if (!geminiReady()) {
        return [
            "ok" => false,
            "success" => false,
            "status" => 500,
            "message" => "API key Gemini belum diisi."
        ];
    }

    if (is_string($promptOrPayload)) {
        $data = [
            "contents" => [
                [
                    "parts" => [
                        ["text" => $promptOrPayload]
                    ]
                ]
            ]
        ];
    } elseif (is_array($promptOrPayload)) {
        $data = $promptOrPayload;
    } else {
        return [
            "ok" => false,
            "success" => false,
            "status" => 400,
            "message" => "Payload Gemini tidak valid."
        ];
    }

    $lastError = "Error Gemini";
    $lastStatus = 500;

    foreach ($GEMINI_MODELS as $model) {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/"
            . urlencode($model)
            . ":generateContent";

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "x-goog-api-key: " . $API_KEY_GEMINI
            ],
            CURLOPT_POSTFIELDS => json_encode($data, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 10
        ]);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            $lastError = "CURL: " . $error;
            $lastStatus = 502;
            continue;
        }

        $result = json_decode($response, true);

        if ($httpCode >= 200 && $httpCode < 300) {
            $text = "";
            foreach ($result["candidates"][0]["content"]["parts"] ?? [] as $part) {
                $text .= $part["text"] ?? "";
            }

            return [
                "ok" => true,
                "success" => true,
                "status" => $httpCode,
                "message" => "",
                "text" => trim($text)
            ];
        }

        $lastStatus = $httpCode ?: 502;
        $lastError = $result["error"]["message"] ?? "Error Gemini (HTTP {$lastStatus})";

        // Try fallback model only for model-not-found or overload errors
        if (!in_array($httpCode, [404, 503], true)) {
            break;
        }
    }

    return [
        "ok" => false,
        "success" => false,
        "status" => $lastStatus,
        "message" => $lastError
    ];
}
