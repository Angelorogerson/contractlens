<?php

// Texts of the Markdown changelog (O-03); rule texts and verdict banners as in resources/js/i18n/en.ts
return [
    'title' => '# Changelog :api: :base → :target',
    'verdict' => '**Verdict:** :banner  ·  Created: :created UTC',
    'sections' => [
        'breaking' => 'Breaking',
        'potential' => 'Potentially breaking',
        'compatible' => 'Compatible',
        'accepted' => 'Accepted',
    ],
    'none' => 'None.',
    'affected' => 'Affected: :consumers',
    'no_affected' => 'no registered consumer',
    'reason' => 'Reason: :reason',
    'carried' => '_carried over from an earlier comparison_',
    'banner' => [
        'block' => 'Block – :breaking {breaking|breaking change affects|breaking changes affect} :consumers {consumers|consumer|consumers}',
        'review' => 'Review – :breaking {breaking|breaking change|breaking changes} without a registered affected consumer, :potential {potential|potential change|potential changes}',
        'pass' => 'Release – no open breaking changes for registered consumers',
    ],
    'rules' => [
        'R01' => ['title' => 'Operation removed', 'sentence' => 'An operation exists in the old version but not in the new one, and its path has no operation left there at all.'],
        'R02' => ['title' => 'Method removed', 'sentence' => 'An operation is missing in the new version, but its path still has at least one other operation there.'],
        'R03' => ['title' => 'New required parameter', 'sentence' => 'An existing operation gains a new query, header or cookie parameter that is required.'],
        'R04' => ['title' => 'Parameter becomes required', 'sentence' => 'An existing parameter was optional and is required in the new version.'],
        'R05' => ['title' => 'Parameter type changed', 'sentence' => 'The type of a parameter, the request body or a request field has changed; a pure widening is compatible.'],
        'R06' => ['title' => 'New required request body field', 'sentence' => 'A field in the request body is new and required, or was optional and is now required.'],
        'R07' => ['title' => 'Response field removed', 'sentence' => 'A response field is missing in the new version although its parent object still exists.'],
        'R08' => ['title' => 'Response field type changed', 'sentence' => 'The type of the response or of a response field has changed; a pure narrowing is compatible.'],
        'R09' => ['title' => 'Response field no longer guaranteed', 'sentence' => 'A response field was required and is optional in the new version.'],
        'R10' => ['title' => 'Enum value removed (request)', 'sentence' => 'An allowed enum value of a parameter or request field is dropped.'],
        'R11' => ['title' => 'New enum value (response)', 'sentence' => 'A response field can return a new enum value; clients with an exhaustive switch may fail on it.'],
        'R12' => ['title' => 'Status code removed', 'sentence' => 'A status code of an operation that still exists is dropped.'],
        'R13' => ['title' => 'Authentication tightened', 'sentence' => 'An operation newly requires authentication, or none of the previous alternatives is sufficient any more; if only some of the alternatives are dropped, this is potentially breaking.'],
        'R14' => ['title' => 'Request constraint tightened', 'sentence' => 'A parameter or request field has a tighter or new limit (length, count, range) or a new or changed pattern or format.'],
        'R15' => ['title' => 'New enum in request', 'sentence' => 'A parameter or request field that used to accept any value now only allows a fixed list of values.'],
        'R16' => ['title' => 'JSON media type removed', 'sentence' => 'A request body or response offered a JSON media type that the new version no longer offers.'],
        'R17' => ['title' => 'Newly deprecated', 'sentence' => 'An operation, parameter or field is newly marked as deprecated; the verdict does not change, but affected consumers see it early.'],
        'R18' => ['title' => 'oneOf/anyOf variant changed', 'sentence' => 'A variant of a oneOf or anyOf has been dropped or changed; which variant a consumer uses is unknown.'],
    ],
];
