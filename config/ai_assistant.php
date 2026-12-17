<?php

$configuredBaseUrl = getenv("LM_STUDIO_BASE_URL");

return [
    "base_url" => $configuredBaseUrl === false || trim($configuredBaseUrl) === ""
        ? "http://127.0.0.1:1235/v1"
        : trim($configuredBaseUrl),
    "connect_timeout" => 5,
    "timeout" => 45,
];
