<?php

header("Content-Type: application/json; charset=UTF-8");

session_start();

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Sesi login sudah berakhir."]);
    exit;
}

require_once "../config/storage.php";

$cacheKey = "cache/detik_news.json";
$cacheTtlSeconds = 600;
$cachedRaw = storageGetObject($cacheKey);
$cachedData = $cachedRaw ? json_decode($cachedRaw, true) : null;

if (
    is_array($cachedData) &&
    !empty($cachedData["news"]) &&
    isset($cachedData["cached_at_ts"]) &&
    (time() - (int) $cachedData["cached_at_ts"]) < $cacheTtlSeconds
) {
    unset($cachedData["cached_at_ts"]);
    echo json_encode($cachedData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

$feeds = [
    [
        "name" => "Detik Health",
        "category" => "Kesehatan",
        "url" => "https://health.detik.com/rss"
    ],
    [
        "name" => "Detik Food",
        "category" => "Pangan",
        "url" => "https://food.detik.com/rss"
    ],
    [
        "name" => "Detik Sport",
        "category" => "Olahraga",
        "url" => "https://sport.detik.com/rss"
    ]
];

function fetchFeed($url)
{
    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,

        CURLOPT_FOLLOWLOCATION => true,

        CURLOPT_TIMEOUT => 15,

        CURLOPT_CONNECTTIMEOUT => 10,

        CURLOPT_USERAGENT =>
            "Panganara News Reader/1.0",

        CURLOPT_SSL_VERIFYPEER => true,

        CURLOPT_SSL_VERIFYHOST => 2
    ]);

    $data = curl_exec($ch);

    $httpCode =
        curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    if (
        $data === false ||
        $httpCode < 200 ||
        $httpCode >= 400
    ) {
        return false;
    }

    return $data;
}

function getNodeValue(
    DOMXPath $xpath,
    DOMNode $item,
    $queries
) {
    foreach ($queries as $query) {
        $nodes =
            $xpath->query(
                $query,
                $item
            );

        if (
            $nodes &&
            $nodes->length > 0
        ) {
            $value =
                trim(
                    $nodes->item(0)->textContent
                );

            if ($value !== "") {
                return $value;
            }
        }
    }

    return "";
}

function getImage(
    DOMXPath $xpath,
    DOMNode $item
) {
    $nodes =
        $xpath->query(
            ".//*[local-name()='content']",
            $item
        );

    if (
        $nodes &&
        $nodes->length > 0
    ) {
        foreach ($nodes as $node) {
            $url =
                $node->attributes
                    ->getNamedItem("url");

            if (
                $url &&
                trim($url->nodeValue) !== ""
            ) {
                return trim(
                    $url->nodeValue
                );
            }
        }
    }

    $nodes =
        $xpath->query(
            ".//*[local-name()='thumbnail']",
            $item
        );

    if (
        $nodes &&
        $nodes->length > 0
    ) {
        $url =
            $nodes->item(0)
                ->attributes
                ->getNamedItem("url");

        if ($url) {
            return trim(
                $url->nodeValue
            );
        }
    }

    $nodes =
        $xpath->query(
            ".//*[local-name()='enclosure']",
            $item
        );

    if (
        $nodes &&
        $nodes->length > 0
    ) {
        $url =
            $nodes->item(0)
                ->attributes
                ->getNamedItem("url");

        if ($url) {
            $value =
                trim($url->nodeValue);

            if ($value !== "") {
                return $value;
            }
        }
    }

    $content =
        getNodeValue(
            $xpath,
            $item,
            [
                ".//*[local-name()='encoded']",
                ".//*[local-name()='description']",
                ".//*[local-name()='content']"
            ]
        );

    if ($content !== "") {
        if (
            preg_match(
                '/<img[^>]+src=["\']([^"\']+)["\']/i',
                $content,
                $matches
            )
        ) {
            return html_entity_decode(
                $matches[1]
            );
        }
    }

    return "";
}

function cleanText($text)
{
    $text =
        html_entity_decode(
            $text,
            ENT_QUOTES | ENT_HTML5,
            "UTF-8"
        );

    $text =
        strip_tags($text);

    $text =
        preg_replace(
            '/\s+/',
            ' ',
            $text
        );

    return trim($text);
}

$allNews = [];

$sourceStatus = [];

foreach ($feeds as $feed) {
    $xml =
        fetchFeed(
            $feed["url"]
        );

    if ($xml === false) {
        $sourceStatus[] = [
            "source" =>
                $feed["name"],

            "status" =>
                "error"
        ];

        continue;
    }

    libxml_use_internal_errors(true);

    $dom =
        new DOMDocument();

    $loaded =
        $dom->loadXML(
            $xml
        );

    if (!$loaded) {
        $sourceStatus[] = [
            "source" =>
                $feed["name"],

            "status" =>
                "error"
        ];

        continue;
    }

    $xpath =
        new DOMXPath(
            $dom
        );

    $items =
        $xpath->query(
            "//*[local-name()='item']"
        );

    if (
        !$items ||
        $items->length === 0
    ) {
        $items =
            $xpath->query(
                "//*[local-name()='entry']"
            );
    }

    $count = 0;

    $accepted = 0;

    foreach ($items as $item) {
        if ($count >= 50) {
            break;
        }

        $title =
            getNodeValue(
                $xpath,
                $item,
                [
                    "./*[local-name()='title']"
                ]
            );

        $title =
            cleanText(
                $title
            );

        if ($title === "") {
            continue;
        }

        $link = "";

        $linkNodes =
            $xpath->query(
                "./*[local-name()='link']",
                $item
            );

        if (
            $linkNodes &&
            $linkNodes->length > 0
        ) {
            $linkNode =
                $linkNodes->item(0);

            if (
                $linkNode->textContent !== ""
            ) {
                $link =
                    trim(
                        $linkNode->textContent
                    );
            }

            if ($link === "") {
                $href =
                    $linkNode
                        ->attributes
                        ->getNamedItem("href");

                if ($href) {
                    $link =
                        trim(
                            $href->nodeValue
                        );
                }
            }
        }

        if ($link === "") {
            continue;
        }

        $description =
            getNodeValue(
                $xpath,
                $item,
                [
                    "./*[local-name()='description']",
                    "./*[local-name()='encoded']"
                ]
            );

        $description =
            cleanText(
                $description
            );

        $category =
            getNodeValue(
                $xpath,
                $item,
                [
                    "./*[local-name()='category']"
                ]
            );

        $category =
            cleanText(
                $category
            );

        $linkHost = parse_url($link, PHP_URL_HOST) ?: "";

        if (!preg_match('/(^|\.)detik\.com$/i', $linkHost)) {
            continue;
        }

        $detectedCategory = $feed["category"];

        $date =
            getNodeValue(
                $xpath,
                $item,
                [
                    "./*[local-name()='pubDate']",
                    "./*[local-name()='published']",
                    "./*[local-name()='updated']",
                    "./*[local-name()='date']"
                ]
            );

        $timestamp =
            strtotime(
                $date
            );

        if ($timestamp === false) {
            $timestamp =
                time();
        }

        $image =
            getImage(
                $xpath,
                $item
            );

        $allNews[] = [
            "source" =>
                $feed["name"],

            "category" =>
                $detectedCategory,

            "title" =>
                $title,

            "description" =>
                $description,

            "url" =>
                $link,

            "image" =>
                $image,

            "published" =>
                date(
                    "Y-m-d H:i:s",
                    $timestamp
                ),

            "timestamp" =>
                $timestamp
        ];

        $accepted++;

        $count++;
    }

    $sourceStatus[] = [
        "source" =>
            $feed["name"],

        "status" =>
            "success",

        "count" =>
            $count,

        "accepted" =>
            $accepted
    ];
}

usort(
    $allNews,
    function ($a, $b) {
        return
            $b["timestamp"]
            <=>
            $a["timestamp"];
    }
);

$uniqueNews = [];

$usedUrls = [];

foreach ($allNews as $news) {
    $normalizedUrl =
        strtolower(
            trim(
                $news["url"]
            )
        );

    if (
        isset(
            $usedUrls[
                $normalizedUrl
            ]
        )
    ) {
        continue;
    }

    $usedUrls[
        $normalizedUrl
    ] = true;

    $uniqueNews[] =
        $news;

    if (
        count($uniqueNews)
        >= 25
    ) {
        break;
    }
}

foreach (
    $uniqueNews
    as &$news
) {
    unset(
        $news["timestamp"]
    );
}

unset($news);

$outputPayload = [
    "success" => true,
    "total" => count($uniqueNews),
    "updated_at" => date("Y-m-d H:i:s"),
    "sources" => $sourceStatus,
    "news" => $uniqueNews
];

if (!empty($uniqueNews)) {
    $cachePayload = $outputPayload;
    $cachePayload["cached_at_ts"] = time();
    $encodedCache = json_encode($cachePayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($encodedCache !== false) {
        storagePutObject($cacheKey, $encodedCache, "application/json");
    }
} elseif (is_array($cachedData) && !empty($cachedData["news"])) {
    unset($cachedData["cached_at_ts"]);
    $outputPayload = $cachedData;
}

echo json_encode(
    $outputPayload,
    JSON_UNESCAPED_UNICODE |
    JSON_UNESCAPED_SLASHES |
    JSON_PRETTY_PRINT
);
