<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

function respond(array $data): void
{
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION["user_id"])) {
    respond(["success" => false, "message" => "Sesi login tidak ditemukan."]);
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respond(["success" => false, "message" => "Metode tidak valid."]);
}

require_once "../config/database.php";
require_once "../config/gemini.php";
require_once "../config/profile.php";
require_once "../config/storage.php";

$profile = loadUserProfile($pdo, (int) $_SESSION["user_id"]);

$productName = trim($_POST["product_name"] ?? "");
$productType = ($_POST["product_type"] ?? "food") === "drink" ? "drink" : "food";
$servingSize = (float) ($_POST["serving_size"] ?? 0);
$servings = (float) ($_POST["servings_per_package"] ?? 0);
$energy = (float) ($_POST["energy"] ?? 0);
$protein = (float) ($_POST["protein"] ?? 0);
$fat = (float) ($_POST["fat"] ?? 0);
$saturatedFat = (float) ($_POST["saturated_fat"] ?? 0);
$sugar = (float) ($_POST["sugar"] ?? 0);
$sodium = (float) ($_POST["sodium"] ?? 0);
$composition = trim($_POST["composition"] ?? "");

if ($productName === "" || $servingSize <= 0 || $servings <= 0 || $composition === "") {
    respond([
        "success" => false,
        "message" => "Nama produk, takaran saji, sajian per kemasan, dan komposisi wajib diisi."
    ]);
}

if (min($energy, $protein, $fat, $saturatedFat, $sugar, $sodium) < 0) {
    respond(["success" => false, "message" => "Nilai nutrisi tidak boleh negatif."]);
}

if ($saturatedFat > $fat) {
    respond(["success" => false, "message" => "Lemak jenuh tidak boleh lebih besar dari lemak total."]);
}

$per100 = 100 / $servingSize;

$energy100 = $energy * $per100;
$protein100 = $protein * $per100;
$fat100 = $fat * $per100;
$saturatedFat100 = $saturatedFat * $per100;
$sugar100 = $sugar * $per100;
$sodium100 = $sodium * $per100;
$salt100 = ($sodium100 / 1000) * 2.5;

if ($energy100 > 900 || $protein100 > 100 || $fat100 > 100 || $sugar100 > 100) {
    respond([
        "success" => false,
        "message" => "Nilai gizi tidak masuk akal untuk takaran saji ini. Pastikan angka diisi per sajian, energi dalam kkal (bukan kJ), dan takaran saji dalam g/ml."
    ]);
}

function formatNumber(float $value): string
{
    return number_format($value, 2, ",", ".");
}

function trafficLight(float $value, float $low, float $high): array
{
    if ($value <= $low) {
        return ["status" => "low", "label" => "Rendah"];
    }

    if ($value <= $high) {
        return ["status" => "medium", "label" => "Sedang"];
    }

    return ["status" => "high", "label" => "Tinggi"];
}

if ($productType === "drink") {
    $fatStatus = trafficLight($fat100, 1.5, 8.75);
    $satStatus = trafficLight($saturatedFat100, 0.75, 2.5);
    $sugarStatus = trafficLight($sugar100, 2.5, 11.25);
    $saltStatus = trafficLight($salt100, 0.3, 0.75);
} else {
    $fatStatus = trafficLight($fat100, 3, 17.5);
    $satStatus = trafficLight($saturatedFat100, 1.5, 5);
    $sugarStatus = trafficLight($sugar100, 5, 22.5);
    $saltStatus = trafficLight($salt100, 0.3, 1.5);
}

$analysis = [
    ["name" => "Energi", "value" => formatNumber($energy100) . " kkal / 100 g", "status" => "low", "label" => "Info"],
    ["name" => "Protein", "value" => formatNumber($protein100) . " g / 100 g", "status" => "low", "label" => "Info"],
    ["name" => "Lemak", "value" => formatNumber($fat100) . " g", "status" => $fatStatus["status"], "label" => $fatStatus["label"]],
    ["name" => "Lemak jenuh", "value" => formatNumber($saturatedFat100) . " g", "status" => $satStatus["status"], "label" => $satStatus["label"]],
    ["name" => "Gula", "value" => formatNumber($sugar100) . " g", "status" => $sugarStatus["status"], "label" => $sugarStatus["label"]],
    ["name" => "Garam", "value" => formatNumber($salt100) . " g", "status" => $saltStatus["status"], "label" => $saltStatus["label"]]
];

function profileMatches(array $profile, array $keywords): bool
{
    $text = mb_strtolower(implode(" ", array_merge($profile["health_conditions"], $profile["nutrition_needs"])));

    foreach ($keywords as $keyword) {
        if (mb_strpos($text, $keyword) !== false) {
            return true;
        }
    }

    return false;
}

$limitSugar = 50;
$limitSodium = 2000;
$limitFat = 67;
$limitEnergy = 2150;
$limitSaturatedFat = null;
$adjusted = [];

if (profileMatches($profile, ["diabetes", "rendah gula"])) {
    $limitSugar = 27;
    $adjusted["Gula"] = true;
}

if (profileMatches($profile, ["hipertensi", "darah tinggi", "rendah garam"])) {
    $limitSodium = 1500;
    $adjusted["Natrium"] = true;
}

if (profileMatches($profile, ["kolesterol", "jantung"])) {
    $limitSaturatedFat = 14;
    $adjusted["Lemak jenuh"] = true;
}

function formatLimit(float $value): string
{
    return number_format($value, 0, ",", ".");
}

function makeDaily(string $name, float $perServing, float $perPackage, float $limit, string $unit, bool $adjusted): array
{
    $percent = ($perServing / $limit) * 100;
    $packagePercent = ($perPackage / $limit) * 100;

    if ($percent <= 5) {
        $status = "low";
    } elseif ($percent < 20) {
        $status = "medium";
    } else {
        $status = "high";
    }

    return [
        "name" => $name . ($adjusted ? " (batas disesuaikan)" : ""),
        "percent" => round($percent, 1),
        "status" => $status,
        "text" => formatNumber($perServing) . " / " . formatLimit($limit) . " " . $unit
            . " · " . round($percent) . "% per sajian · " . round($packagePercent) . "% seluruh kemasan"
    ];
}

$daily = [
    makeDaily("Gula", $sugar, $sugar * $servings, $limitSugar, "g", isset($adjusted["Gula"])),
    makeDaily("Natrium", $sodium, $sodium * $servings, $limitSodium, "mg", isset($adjusted["Natrium"])),
    makeDaily("Lemak", $fat, $fat * $servings, $limitFat, "g", false)
];

if ($limitSaturatedFat !== null) {
    $daily[] = makeDaily("Lemak jenuh", $saturatedFat, $saturatedFat * $servings, $limitSaturatedFat, "g", true);
}

$daily[] = makeDaily("Energi", $energy, $energy * $servings, $limitEnergy, "kkal", false);

$allergenKeywords = [
    "susu" => ["susu", "laktosa", "whey", "kasein", "casein", "krim", "mentega", "keju", "yogurt"],
    "telur" => ["telur", "albumin", "egg"],
    "kacang tanah" => ["kacang tanah", "peanut"],
    "kacang pohon" => ["almond", "kacang mete", "kacang mede", "walnut", "hazelnut", "pistachio", "kacang pohon"],
    "gandum" => ["gandum", "terigu", "gluten", "barley", "malt"],
    "kedelai" => ["kedelai", "soya", "soy"],
    "ikan" => ["ikan", "fish"],
    "udang" => ["udang", "kepiting", "lobster", "kerang", "cumi", "krustasea", "moluska"],
    "wijen" => ["wijen", "sesame"]
];

function findTerms(string $composition, array $items, array $allergenKeywords): array
{
    $found = [];
    $text = mb_strtolower($composition);

    foreach ($items as $item) {
        $needles = [mb_strtolower($item)];

        foreach ($allergenKeywords as $key => $keywords) {
            if (mb_strpos(mb_strtolower($item), $key) !== false || in_array(mb_strtolower($item), $keywords, true)) {
                $needles = array_merge($needles, $keywords);
            }
        }

        foreach (array_unique($needles) as $needle) {
            if ($needle !== "" && mb_strpos($text, $needle) !== false) {
                $found[] = ["item" => $item, "term" => $needle];
                break;
            }
        }
    }

    return $found;
}

$personal = [];

foreach (findTerms($composition, $profile["allergies"], $allergenKeywords) as $hit) {
    $personal[] = [
        "status" => "high",
        "text" => "Komposisi memuat \"" . $hit["term"] . "\", terkait alergi " . $hit["item"] . " yang kamu catat."
    ];
}

foreach (findTerms($composition, $profile["avoid_foods"], $allergenKeywords) as $hit) {
    $personal[] = [
        "status" => "medium",
        "text" => "Komposisi memuat \"" . $hit["term"] . "\", termasuk makanan yang ingin kamu hindari (" . $hit["item"] . ")."
    ];
}

if ($profile["allergies"]) {
    $personal[] = [
        "status" => "low",
        "text" => "Pengecekan alergi hanya berdasarkan teks komposisi yang kamu isi. Baca juga peringatan alergen pada kemasan."
    ];
}

if (isset($adjusted["Gula"]) && ($sugarStatus["status"] === "high" || $daily[0]["status"] === "high")) {
    $personal[] = ["status" => "high", "text" => "Kadar gula produk ini tinggi untuk profilmu."];
}

if (isset($adjusted["Natrium"]) && ($saltStatus["status"] === "high" || $daily[1]["status"] === "high")) {
    $personal[] = ["status" => "high", "text" => "Kadar garam/natrium produk ini tinggi untuk profilmu."];
}

if (isset($adjusted["Lemak jenuh"]) && ($satStatus["status"] === "high" || $daily[3]["status"] === "high")) {
    $personal[] = ["status" => "high", "text" => "Kadar lemak jenuh produk ini tinggi untuk profilmu."];
}

if ($profile["goal"] === "diet") {
    $personal[] = ["status" => "low", "text" => "Tujuan diet: produk ini ±" . round($energy) . " kkal per sajian (" . round($energy / $limitEnergy * 100) . "% dari 2.150 kkal)."];
} elseif ($profile["goal"] === "otot") {
    $personal[] = ["status" => "low", "text" => "Tujuan menambah otot: produk ini mengandung " . formatNumber($protein) . " g protein per sajian."];
}

function getGeminiAdvice(array $data, array $profile): string
{
    if (!geminiReady()) {
        return "Saran AI belum diaktifkan. Isi GEMINI_API_KEY pada file .env lalu restart container.";
    }

    $profileText = profileSummary($profile);
    $profileBlock = $profileText !== ""
        ? "\nProfil pengguna (sesuaikan saran dengan profil ini):\n" . $profileText . "\n"
        : "";

    $prompt = <<<PROMPT
Kamu adalah asisten edukasi pangan bernama Panganara AI.
Berikan saran singkat dan mudah dipahami dalam Bahasa Indonesia.
Jangan mendiagnosis penyakit.
Jangan mengatakan makanan ini pasti sehat atau pasti berbahaya.
Fokus pada edukasi berdasarkan data label yang diberikan.
$profileBlock
Produk: {$data["name"]}
Jenis: {$data["type"]}
Takaran saji: {$data["serving"]}
Sajian per kemasan: {$data["servings"]}
Kandungan per sajian:
Energi: {$data["energy"]} kkal
Lemak: {$data["fat"]} g
Lemak jenuh: {$data["sat"]} g
Gula: {$data["sugar"]} g
Natrium: {$data["sodium"]} mg
Komposisi:
{$data["composition"]}

Berikan:
1. Kesimpulan singkat.
2. Nutrisi yang paling perlu diperhatikan.
3. Saran konsumsi yang praktis.
Maksimal 120 kata.
Gunakan paragraf pendek.
Jangan menggunakan markdown heading.
PROMPT;

    $result = geminiGenerate([
        "contents" => [["parts" => [["text" => $prompt]]]],
        "generationConfig" => ["temperature" => 0.4, "maxOutputTokens" => 600]
    ], 25);

    if (!$result["ok"]) {
        return "Saran AI sementara tidak tersedia. Hasil nutrisi di atas tetap dapat digunakan sebagai analisis label.";
    }

    return $result["text"];
}

$aiAdvice = getGeminiAdvice([
    "name" => $productName,
    "type" => $productType === "drink" ? "Minuman" : "Makanan",
    "serving" => $servingSize,
    "servings" => $servings,
    "energy" => $energy,
    "fat" => $fat,
    "sat" => $saturatedFat,
    "sugar" => $sugar,
    "sodium" => $sodium,
    "composition" => $composition
], $profile);

$responsePayload = [
    "success" => true,
    "product_name" => $productName,
    "analysis" => $analysis,
    "daily" => $daily,
    "personal" => $personal,
    "reference_note" => "Acuan: lampu lalu lintas per 100 g/ml dari FSA (Inggris); batas harian dari Permenkes 30/2013 dan WHO (gula 50 g, natrium 2.000 mg, lemak 67 g) serta energi 2.150 kkal. Batas yang disesuaikan memakai acuan WHO (gula bebas 5% energi) dan AHA (natrium 1.500 mg, lemak jenuh 6% energi).",
    "ai_advice" => $aiAdvice
];

$userId = (int) $_SESSION["user_id"];
$slug = preg_replace('/[^a-z0-9]+/i', '-', strtolower($productName));
$slug = trim($slug, '-') ?: 'produk';
$objectKey = "reports/user_{$userId}/" . date("Ymd_His") . "_" . $slug . ".json";
$encodedPayload = json_encode($responsePayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$storedObjectKey = null;
if ($encodedPayload !== false && storagePutObject($objectKey, $encodedPayload, "application/json")) {
    $storedObjectKey = $objectKey;
}

try {
    $stmt = $pdo->prepare(
        "INSERT INTO label_analyses (user_id, product_name, product_type, payload_json, storage_object_key)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $userId,
        $productName,
        $productType,
        $encodedPayload ?: "{}",
        $storedObjectKey
    ]);
} catch (PDOException $e) {
    // Jangan gagalkan respons analisis jika pencatatan riwayat bermasalah
}

respond($responsePayload);
