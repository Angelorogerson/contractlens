<?php

return [
    'api' => [
        'created' => 'API created.',
    ],
    'ci' => [
        'invalid_token' => 'Token invalid, revoked or expired.',
        'not_found' => 'API not found.',
        'no_base_version' => 'The API has no analysed version to compare with yet.',
        'invalid_spec' => 'The specification is invalid.',
        'rate_limited' => 'Too many requests. Please wait a minute.',
        'base_unavailable' => 'The base version has to be analysed again, but its specification file can no longer be read. Please upload the version again.',
    ],
    'ai' => [
        'opt_in_required' => 'AI notes are not allowed for this API. Enable the opt-in on the API page.',
        'requested' => 'Creating migration note …',
        'opt_in_saved' => 'Setting saved.',
    ],
    'acceptance' => [
        'carried_reason' => '[carried over] :reason',
        'opt_in_saved' => 'Setting saved.',
        'revoked' => 'Carried-over acceptance revoked.',
    ],
    'change' => [
        'already_accepted' => 'This change has already been accepted.',
    ],
    'comparison' => [
        'unexpected' => 'The comparison failed unexpectedly. Restart it or upload the version again.',
        'stale' => 'The comparison was not completed (queue worker interrupted?). Please restart it.',
        'retried' => 'The comparison is being restarted.',
        'not_retryable' => 'Only failed comparisons can be restarted.',
    ],
    'demo' => [
        'full' => 'A lot of demo accounts are open right now. Please try again in a few minutes.',
        'expired' => 'Your demo account has expired and was deleted with all its data. You can start a new demo at any time.',
        'api_description' => 'Orders and line items',
        'locked' => 'Account details, password and login methods cannot be changed in the demo account.',
    ],
    'quota' => [
        'apis' => 'The limit of :max APIs per account has been reached.',
        'versions' => 'The limit of :max versions per account has been reached.',
        'consumers' => 'The limit of :max consumers per account has been reached.',
        'tokens' => 'The limit of :max CI tokens per account has been reached.',
    ],
    'consumer' => [
        'created' => 'Consumer added.',
        'updated' => 'Consumer saved.',
        'deleted' => 'Consumer deleted.',
    ],
    'usage' => [
        'confirmed' => 'Usage confirmed as unchanged.',
        'no_version' => 'There is no analysed version yet that the list could be resolved against.',
        'too_many_lines' => 'The list may contain at most :max entries.',
    ],
    'tree' => [
        'param' => 'Parameters',
        'response' => 'Responses',
        'items' => '[] items',
    ],
    'token' => [
        'created' => 'CI token created.',
        'revoked' => 'CI token revoked.',
        'rotated' => 'New CI token created. The old one remains valid for another 24 hours.',
        'not_rotatable' => 'Revoked or expired tokens cannot be rotated. Please create a new token.',
    ],
    'version' => [
        'uploaded' => 'Version uploaded – analysis in progress',
    ],
    'fingerprints' => [
        'source_missing' => 'Version “:label” has to be analysed again for the new rules, but its specification file is missing. Please upload the version again.',
        'source_invalid' => 'Version “:label” has to be analysed again for the new rules, but its specification file can no longer be processed. Please upload the version again.',
    ],
];
