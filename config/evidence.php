<?php

require_once __DIR__ . "/gemini.php";

function evidenceSearchQuery(string $question, array $recentQuestions = []): array
{
    $context = $recentQuestions
        ? "Konteks pertanyaan sebelumnya:\n- " . implode("\n- ", $recentQuestions) . "\n\n"
        : "";

    $prompt = <<<PROMPT
Tugasmu hanya membuat query pencarian jurnal ilmiah berbahasa Inggris untuk Europe PMC berdasarkan pertanyaan pengguna tentang pangan, nutrisi, makanan, minuman, atau keamanan pangan.
Jika pertanyaan TIDAK berkaitan dengan pangan, makanan, minuman, nutrisi, diet, atau keamanan pangan, balas persis dengan: OFFTOPIC
Jika berkaitan, balas HANYA dengan 2 sampai 6 kata kunci bahasa Inggris yang paling relevan untuk pencarian jurnal (tanpa tanda kutip, tanpa penjelasan).

{$context}Pertanyaan pengguna:
{$question}
PROMPT;

    $res = geminiGenerate([
        "contents" => [["parts" => [["text" => $prompt]]]],
        "generationConfig" => ["temperature" => 0.0, "maxOutputTokens" => 40]
    ], 15);

    if (!$res["ok"]) {
        return [
            "ok" => false,
            "query" => "",
            "message" => $res["message"] ?? "Gagal memproses pertanyaan.",
            "status" => $res["status"] ?? 502
        ];
    }

    $query = trim(preg_replace('/\s+/', ' ', $res["text"] ?? ""));
    $query = trim($query, "\"'`.,");

    if ($query === "") {
        $query = mb_substr($question, 0, 80);
    }

    return [
        "ok" => true,
        "query" => $query,
        "message" => "",
        "status" => 200
    ];
}

function europePmcSearch(string $query, int $limit = 5): array
{
    $query = trim($query);
    if ($query === "" || strtoupper($query) === "OFFTOPIC") {
        return [];
    }

    $url = "https://www.ebi.ac.uk/europepmc/webservices/rest/search?" . http_build_query([
        "query" => $query . " AND HAS_ABSTRACT:y",
        "format" => "json",
        "resultType" => "core",
        "pageSize" => $limit
    ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_USERAGENT => "Panganara FactCheck/1.0"
    ]);

    $raw = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false || $httpCode < 200 || $httpCode >= 300) {
        return [];
    }

    $data = json_decode($raw, true);
    $results = $data["resultList"]["result"] ?? [];
    $evidence = [];

    foreach ($results as $item) {
        $title = trim(strip_tags((string) ($item["title"] ?? "")));
        $abstract = trim(strip_tags((string) ($item["abstractText"] ?? "")));
        if ($title === "" || $abstract === "") {
            continue;
        }

        $journal = trim((string) ($item["journalTitle"] ?? ($item["bookOrReportDetails"]["publisher"] ?? "Europe PMC")));
        $year = trim((string) ($item["pubYear"] ?? ""));

        $pmid = trim((string) ($item["pmid"] ?? ""));
        $pmcid = trim((string) ($item["pmcid"] ?? ""));
        $doi = trim((string) ($item["doi"] ?? ""));

        if ($pmcid !== "") {
            $articleUrl = "https://europepmc.org/article/PMC/" . urlencode($pmcid);
        } elseif ($pmid !== "") {
            $articleUrl = "https://europepmc.org/article/MED/" . urlencode($pmid);
        } elseif ($doi !== "") {
            $articleUrl = "https://doi.org/" . $doi;
        } else {
            $articleUrl = "https://europepmc.org/";
        }

        $evidence[] = [
            "title" => $title,
            "journal" => $journal,
            "year" => $year,
            "url" => $articleUrl,
            "abstract" => mb_substr($abstract, 0, 1200)
        ];
    }

    return $evidence;
}

function evidenceForPrompt(array $evidence): string
{
    if (!$evidence) {
        return "(Tidak ada jurnal yang ditemukan di Europe PMC untuk kueri ini.)";
    }

    $lines = [];
    foreach ($evidence as $index => $item) {
        $num = $index + 1;
        $year = $item["year"] !== "" ? " ({$item['year']})" : "";
        $lines[] = "[{$num}] {$item['title']} — {$item['journal']}{$year}\nAbstrak: {$item['abstract']}";
    }

    return implode("\n\n", $lines);
}
