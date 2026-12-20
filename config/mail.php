<?php

return [
    "host" => getenv("MAIL_HOST") ?: "smtp.gmail.com",
    "username" => getenv("MAIL_USERNAME") ?: "thufailhakim46@gmail.com",
    "password" => getenv("MAIL_PASSWORD") ?: "ajag vtok pnpo ltvc",
    "port" => (int) (getenv("MAIL_PORT") ?: 587),
    "encryption" => "tls",
    "from_email" => getenv("MAIL_FROM_EMAIL") ?: "thufailhakim46@gmail.com",
    "from_name" => getenv("MAIL_FROM_NAME") ?: "Panganara"
];
