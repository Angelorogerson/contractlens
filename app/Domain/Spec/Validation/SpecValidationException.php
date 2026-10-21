<?php

declare(strict_types=1);

namespace App\Domain\Spec\Validation;

use App\Domain\Spec\SpecException;

final class SpecValidationException extends SpecException
{
    /**
     * @param  list<ValidationIssue>  $issues
     */
    public function __construct(private readonly array $issues)
    {
        parent::__construct('spec.validation.invalid');
    }

    public static function single(string $path, string $messageKey): self
    {
        return new self([new ValidationIssue($path, $messageKey)]);
    }

    /**
     * @return list<ValidationIssue>
     */
    public function issues(): array
    {
        return $this->issues;
    }
}
