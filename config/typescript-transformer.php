<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Auto-discovery Paths
    |--------------------------------------------------------------------------
    |
    | Where should we look for classes to transform?
    |
    */
    'auto_discover_types' => [
        'app/Data', // <--- Scan all your Data objects here
        'app/Enums', // <--- Scan your Enums (OrderStatus, etc.)
    ],

    /*
    |--------------------------------------------------------------------------
    | Collectors
    |--------------------------------------------------------------------------
    |
    | These classes search your codebase for classes to transform.
    |
    */
    'collectors' => [
        Spatie\TypeScriptTransformer\Collectors\DefaultCollector::class,
        Spatie\TypeScriptTransformer\Collectors\EnumCollector::class, // Ensure Enums are collected
    ],

    /*
    |--------------------------------------------------------------------------
    | Transformers
    |--------------------------------------------------------------------------
    */
    'transformers' => [
        Spatie\LaravelData\Support\TypeScriptTransformer\DataTypeScriptTransformer::class,
        Spatie\TypeScriptTransformer\Transformers\EnumTransformer::class,
        Spatie\TypeScriptTransformer\Transformers\SpatieEnumTransformer::class,
        Spatie\TypeScriptTransformer\Transformers\DtoTransformer::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Output File
    |--------------------------------------------------------------------------
    |
    | Where should the generated TypeScript definition file be saved?
    | We point this relatively to the backend root, reaching out to frontend.
    |
    */
    'output_file' => base_path('../frontend/types/generated.d.ts'), // <--- Writes directly to frontend

    /*
    |--------------------------------------------------------------------------
    | Formatting
    |--------------------------------------------------------------------------
    */
    'writer' => Spatie\TypeScriptTransformer\Writers\TypeDefinitionWriter::class,
    
    'formatter' => null,
];
