<?php

const PROFILE_LIST_FIELDS = ["allergies", "health_conditions", "avoid_foods", "nutrition_needs"];
const PROFILE_GOALS = ["diet" => "Diet / menurunkan berat badan", "otot" => "Menambah massa otot", "sehat" => "Menjaga kesehatan"];

function emptyProfile(): array
{
    return [
        "allergies" => [],
        "health_conditions" => [],
        "goal" => "",
        "avoid_foods" => [],
        "nutrition_needs" => []
    ];
}

function cleanProfileList($value): array
{
    if (!is_array($value)) {
        return [];
    }

    $items = [];

    foreach ($value as $item) {
        $item = trim(mb_substr(strip_tags((string) $item), 0, 60));

        if ($item !== "" && !in_array(mb_strtolower($item), array_map("mb_strtolower", $items), true)) {
            $items[] = $item;
        }

        if (count($items) >= 20) {
            break;
        }
    }

    return $items;
}

function loadUserProfile(PDO $pdo, int $userId): array
{
    $profile = emptyProfile();

    try {
        $stmt = $pdo->prepare("SELECT * FROM user_profiles WHERE user_id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
    } catch (PDOException $e) {
        return $profile;
    }

    if (!$row) {
        return $profile;
    }

    foreach (PROFILE_LIST_FIELDS as $field) {
        $profile[$field] = cleanProfileList(json_decode($row[$field] ?? "[]", true));
    }

    $profile["goal"] = array_key_exists($row["goal"] ?? "", PROFILE_GOALS) ? $row["goal"] : "";

    return $profile;
}

function saveUserProfile(PDO $pdo, int $userId, array $input): array
{
    $profile = emptyProfile();

    foreach (PROFILE_LIST_FIELDS as $field) {
        $profile[$field] = cleanProfileList($input[$field] ?? []);
    }

    $goal = (string) ($input["goal"] ?? "");
    $profile["goal"] = array_key_exists($goal, PROFILE_GOALS) ? $goal : "";

    $stmt = $pdo->prepare(
        "INSERT INTO user_profiles
            (user_id, allergies, health_conditions, goal, avoid_foods, nutrition_needs)
         VALUES (?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            allergies = VALUES(allergies),
            health_conditions = VALUES(health_conditions),
            goal = VALUES(goal),
            avoid_foods = VALUES(avoid_foods),
            nutrition_needs = VALUES(nutrition_needs)"
    );

    $stmt->execute([
        $userId,
        json_encode($profile["allergies"], JSON_UNESCAPED_UNICODE),
        json_encode($profile["health_conditions"], JSON_UNESCAPED_UNICODE),
        $profile["goal"],
        json_encode($profile["avoid_foods"], JSON_UNESCAPED_UNICODE),
        json_encode($profile["nutrition_needs"], JSON_UNESCAPED_UNICODE)
    ]);

    return $profile;
}

function profileHasData(array $profile): bool
{
    return $profile["goal"] !== ""
        || $profile["allergies"] || $profile["health_conditions"]
        || $profile["avoid_foods"] || $profile["nutrition_needs"];
}

function profileSummary(array $profile): string
{
    if (!profileHasData($profile)) {
        return "";
    }

    $lines = [];

    if ($profile["allergies"]) {
        $lines[] = "Alergi makanan: " . implode(", ", $profile["allergies"]);
    }

    if ($profile["health_conditions"]) {
        $lines[] = "Kondisi kesehatan: " . implode(", ", $profile["health_conditions"]);
    }

    if ($profile["goal"] !== "") {
        $lines[] = "Tujuan: " . PROFILE_GOALS[$profile["goal"]];
    }

    if ($profile["avoid_foods"]) {
        $lines[] = "Makanan yang ingin dihindari: " . implode(", ", $profile["avoid_foods"]);
    }

    if ($profile["nutrition_needs"]) {
        $lines[] = "Preferensi/kebutuhan nutrisi: " . implode(", ", $profile["nutrition_needs"]);
    }

    return implode("\n", $lines);
}
