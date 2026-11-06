<?php

namespace Tests\Unit\Domain\Ai;

use App\Domain\Ai\FakeMigrationNoteGenerator;
use App\Domain\Ai\FallbackTemplates;
use App\Domain\Ai\MigrationNoteInput;
use App\Domain\Ai\MigrationNoteValidator;
use PHPUnit\Framework\TestCase;

class FallbackTemplatesTest extends TestCase
{
    public function test_every_rule_code_has_a_sentence(): void
    {
        foreach (range(1, 18) as $n) {
            $code = sprintf('R%02d', $n);
            $text = FallbackTemplates::forChange(['code' => $code, 'location' => 'GET /orders › response.200.id', 'before' => ['type' => 'number'], 'after' => ['type' => 'string']]);

            $this->assertNotSame('', trim($text), $code);
            $this->assertStringContainsString('GET /orders › response.200.id', $text, $code);
            $this->assertStringNotContainsString(':location', $text, $code);
        }
    }

    public function test_r08_names_before_and_after_type(): void
    {
        $this->assertSame(
            'Feld GET /orders/{} › response.200.items[].price hat jetzt den Typ string statt number – Parsing anpassen.',
            FallbackTemplates::forChange(['code' => 'R08', 'location' => 'GET /orders/{} › response.200.items[].price', 'before' => ['type' => 'number'], 'after' => ['type' => 'string']]),
        );
    }

    public function test_new_rules_name_their_values(): void
    {
        $this->assertSame(
            'Operation GET /orders verlangt jetzt apiKey, oauth (read) statt keine Authentifizierung – Zugangsdaten für jeden Aufruf mitsenden.',
            FallbackTemplates::forChange(['code' => 'R13', 'location' => 'GET /orders', 'before' => ['security' => []], 'after' => ['security' => ['apiKey', 'oauth (read)']]]),
        );
        $this->assertSame(
            'Für POST /orders › request.n gilt jetzt maxLength 50, < 10 statt maxLength 100 – gesendete Werte gegen die neue Grenze prüfen.',
            FallbackTemplates::forChange(['code' => 'R14', 'location' => 'POST /orders › request.n', 'before' => ['constraints' => ['maxLength' => 100]], 'after' => ['constraints' => ['maxLength' => 50, 'max' => [10, true]]]]),
        );
        $this->assertSame(
            'Für GET /orders › param.query.s sind nur noch die Werte open, paid erlaubt – nur noch diese Werte senden.',
            FallbackTemplates::forChange(['code' => 'R15', 'location' => 'GET /orders › param.query.s', 'before' => ['type' => 'string'], 'after' => ['type' => 'string', 'enum' => ['open', 'paid']]]),
        );
    }

    public function test_fake_generator_is_deterministic_and_valid(): void
    {
        $input = new MigrationNoteInput([
            ['change_id' => 4, 'code' => 'R03', 'rule' => 'required_parameter_added', 'location' => 'GET /orders/{} › param.header.x-tenant', 'before' => null, 'after' => ['type' => 'string']],
            ['change_id' => 5, 'code' => 'R11', 'rule' => 'response_enum_value_added', 'location' => 'GET /orders › response.200[].status', 'before' => ['enum' => ['open']], 'after' => ['enum' => ['open', 'paid']]],
        ]);
        $generator = new FakeMigrationNoteGenerator;

        $note = $generator->generate($input);

        $this->assertSame('fake', $generator->model());
        $this->assertSame($note, $generator->generate($input));
        $this->assertSame('2 Änderungen betreffen diesen Consumer.', $note['summary']);
        $this->assertSame([4, 5], array_column($note['steps'], 'change_id'));
        $this->assertTrue(MigrationNoteValidator::validate($note, $input->changeIds()));
        $this->assertStringContainsString('open, paid', $note['steps'][1]['action']);
    }
}
