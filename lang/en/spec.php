<?php

return [
    'syntax' => [
        'yaml' => 'YAML syntax error.',
        'yaml_line' => 'Line :line: YAML syntax error.',
        'json' => 'JSON syntax error (:detail).',
        'json_line' => 'Line :line: JSON syntax error (:detail).',
    ],
    'limit' => [
        'size' => 'The file is larger than 2 MB.',
        'depth' => 'The specification is nested too deeply (max. 64 levels).',
        'nodes' => 'The specification is too large (max. 200,000 elements).',
        'yaml_aliases' => 'Too many YAML aliases.',
        'ref_depth' => '`$ref` chain too deep (max. 50).',
        'fingerprints' => 'The specification is too complex (max. 20,000 entries).',
        'schema_work' => 'The specification nests `allOf` and `$ref` too heavily and cannot be evaluated in reasonable time.',
        'fingerprint_bytes' => 'The specification produces too much data (max. 8 MB after resolving all references).',
        'location' => 'A path or field name is too long (max. 1,024 characters per location).',
        'nul' => 'The specification contains a NUL character.',
    ],
    'validation' => [
        'invalid' => 'The specification is invalid.',
        'root_not_object' => 'The file must contain an OpenAPI object.',
        'swagger2' => 'Swagger/OpenAPI 2.0 is not supported. Please convert to OpenAPI 3.0 or 3.1.',
        'openapi_missing' => 'Required field `openapi` is missing.',
        'openapi_unsupported' => 'OpenAPI version :version is not supported (only 3.0.x and 3.1.x).',
        'paths_missing' => 'ContractLens needs the field `paths`.',
        'paths_empty' => '`paths` does not contain any paths.',
        'path_slash' => 'A path must start with `/`.',
        'path_item' => 'A path entry must be an object.',
        'ref_external' => 'External references are not supported (only `#/…`).',
        'ref_unresolvable' => 'Reference :ref does not exist.',
        'responses' => '`responses` must be an object.',
        'path_duplicate' => 'The path is equivalent to :other (only the placeholder names differ).',
    ],
    'upload' => [
        'duplicate' => 'This specification has already been uploaded as version :label.',
        'binary' => 'The file is not a text file (UTF-8).',
        'file_extension' => 'Allowed are .json, .yaml and .yml.',
        'too_large' => 'The file is larger than 2 MB.',
    ],
    'analysis' => [
        'unexpected' => 'The analysis failed unexpectedly. Please upload the file again.',
        'stale' => 'The analysis was not completed, for example because of a restart. Please upload the file again.',
    ],
    'location' => [
        'invalid' => 'Invalid path. Example: GET /orders/{id} > response.200.items[].price',
    ],
];
