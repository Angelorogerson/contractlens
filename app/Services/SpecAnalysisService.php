<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Spec\Limits;
use App\Domain\Spec\Normalization\Normalizer;
use App\Domain\Spec\Parsing\SpecFormat;
use App\Domain\Spec\Parsing\SpecParser;
use App\Domain\Spec\Parsing\SpecSyntaxException;
use App\Domain\Spec\SpecException;
use App\Domain\Spec\Validation\SpecValidationException;
use App\Domain\Spec\Validation\SpecValidator;
use App\Domain\Spec\Validation\ValidatedSpec;

/**
 * Bindeglied zur Domain: Parser → Limits → Validator (→ Normalizer).
 */
final class SpecAnalysisService
{
    public function __construct(private readonly Limits $limits) {}

    /**
     * Synchrone Prüfung im Form Request, ohne Normalizer (E-06).
     */
    public function validateOnly(string $raw, SpecFormat $format): ValidatedSpec
    {
        $doc = (new SpecParser($this->limits))->parse($raw, $format);

        return (new SpecValidator($this->limits))->validate($doc);
    }

    public function analyze(string $raw, SpecFormat $format): AnalysisResult
    {
        $spec = $this->validateOnly($raw, $format);
        $fingerprints = (new Normalizer($this->limits))->normalize($spec);

        return new AnalysisResult($spec->openapiVersion, $fingerprints, count($fingerprints->operations()));
    }

    /**
     * Übersetzte Meldungen je Issue: „Zeile N: …“, „<pfad>: …“ oder nur der Text (9.2).
     * Die Parameter stammen aus der Spezifikation der Nutzerin – nur für die UI, nie fürs Log.
     *
     * @return list<string>
     */
    public static function messages(SpecException $e): array
    {
        if ($e instanceof SpecValidationException) {
            return array_map(static function ($issue): string {
                $text = (string) __($issue->messageKey, $issue->params);

                return $issue->path === '' ? $text : $issue->path.': '.$text;
            }, $e->issues());
        }

        $text = (string) __($e->getMessageKey(), $e->getParams());

        if ($e instanceof SpecSyntaxException) {
            $line = $e->getParams()['line'] ?? null;
            $unknown = __('spec.upload.line_unknown');

            // E-13: JSON liefert keine Zeilennummer
            return [__('spec.upload.line', ['line' => $line ?? (is_string($unknown) ? $unknown : '?')]).' '.$text];
        }

        return [$text];
    }
}
