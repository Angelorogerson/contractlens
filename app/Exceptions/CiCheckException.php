<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;

/**
 * Fehler der CI-API im JSON-Format aus 9.3: {"error": {"code", "message"}} (+ "issues" bei 422).
 */
final class CiCheckException extends \RuntimeException
{
    /**
     * @param  list<array{path: string, line: int|null, message: string}>  $issues
     */
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        public readonly array $issues = [],
    ) {
        parent::__construct($errorCode);
    }

    /**
     * @param  list<array{path: string, line: int|null, message: string}>  $issues
     */
    public static function response(int $status, string $code, array $issues = []): JsonResponse
    {
        $body = ['error' => ['code' => $code, 'message' => __('contractlens.ci.'.$code)]];

        if ($issues !== []) {
            $body['issues'] = $issues;
        }

        return new JsonResponse($body, $status);
    }

    public function render(): JsonResponse
    {
        return self::response($this->status, $this->errorCode, $this->issues);
    }
}
