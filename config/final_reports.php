<?php

return [
    'max_file_mb' => max(1, (int) env('FINAL_PRODUCT_MAX_FILE_MB', 20)),
    'require_final_products' => (bool) env('REQUIRE_FINAL_PRODUCTS', false),
];
