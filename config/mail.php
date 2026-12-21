<?php

return [
    "host" => getenv("MAIL_HOST") ?: "smtp.gmail.com",
    "username" => getenv("MAIL_USERNAME") ?: "",
    "password" => getenv("MAIL_PASSWORD") ?: "",
    "port" => (int) (getenv("MAIL_PORT") ?: 587),
    "encryption" => getenv("MAIL_ENCRYPTION") ?: "tls",
    "from_email" => getenv("MAIL_FROM_EMAIL") ?: "",
    "from_name" => getenv("MAIL_FROM_NAME") ?: "Panganara"
];