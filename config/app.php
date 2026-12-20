<?php

function appBaseUrl(): string
{
    $configured = getenv("APP_URL");

    if ($configured) {
        return rtrim($configured, "/");
    }

    $host = $_SERVER["HTTP_HOST"] ?? "localhost";

    $public = preg_match(
        '/^((www\.)?sukingoding\.com|[a-z0-9-]+\.trycloudflare\.com)$/i',
        $host
    );

    $local = preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/i', $host);

    if (!$public && !$local) {
        $host = "localhost";
    }

    $https =
        $public
        || (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off")
        || ($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https";

    $path = preg_replace('#/(pages|auth|api)/[^/]*$#', "", $_SERVER["SCRIPT_NAME"] ?? "");

    return ($https ? "https://" : "http://") . $host . $path;
}