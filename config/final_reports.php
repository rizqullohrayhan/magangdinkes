<?php

return [
    // Limit each final report product upload in MiB, with a minimum configuration value of 1.
    'max_file_mb' => max(1, (int) env('FINAL_PRODUCT_MAX_FILE_MB', 20)),
    // When enabled, certificate eligibility requires a final report product on the placement.
    'require_final_products' => (bool) env('REQUIRE_FINAL_PRODUCTS', false),
];
