<?php

namespace Tests\Support;

/**
 * Synthetische OpenAPI-Spec mit vielen Operationen für Last- und Paging-Tests (U-06, OP-5).
 *
 * Je Operation 9 Fingerprints (Operation, 2 Parameter, Response 200 mit 5 Feldern), damit 2 000 Operationen
 * unter `limits.max_fingerprints` (20 000) bleiben. Ausgabe wird unter `tests/Fixtures/generated/` (gitignored)
 * zwischengespeichert, weil sie deterministisch ist.
 */
final class LargeSpecGenerator
{
    public static function yaml(int $operations): string
    {
        $paths = '';

        for ($i = 1; $i <= $operations; $i++) {
            $resource = sprintf('res%04d', intdiv($i - 1, 2) + 1);
            $method = $i % 2 === 1 ? 'get' : 'delete';
            $paths .= $i % 2 === 1 ? "  /{$resource}/{id}:\n" : '';
            $paths .= "    {$method}:\n"
                ."      parameters:\n"
                ."        - { name: id, in: path, required: true, schema: { type: string } }\n"
                ."        - { name: limit, in: query, schema: { type: integer } }\n"
                ."      responses:\n"
                ."        \"200\":\n"
                ."          description: ok\n"
                ."          content: { application/json: { schema: { \$ref: '#/components/schemas/Item' } } }\n";
        }

        return "openapi: 3.0.3\n"
            ."info: { title: Large, version: \"1\" }\n"
            ."paths:\n".$paths
            ."components:\n"
            ."  schemas:\n"
            ."    Item:\n"
            ."      type: object\n"
            ."      required: [id]\n"
            ."      properties:\n"
            ."        id: { type: string }\n"
            ."        items: { type: array, items: { type: object, properties: { sku: { type: string }, price: { type: number } } } }\n";
    }

    /**
     * Pfad der zwischengespeicherten Datei (wird bei Bedarf erzeugt).
     */
    public static function file(int $operations): string
    {
        $path = dirname(__DIR__).'/Fixtures/generated/large-'.$operations.'.yaml';

        // Eine vorhandene Datei (gitignored) kann von einem älteren Generator stammen: nur wiederverwenden, wenn identisch
        $yaml = self::yaml($operations);

        if (! is_file($path) || file_get_contents($path) !== $yaml) {
            @mkdir(dirname($path), 0777, true);
            file_put_contents($path, $yaml);
        }

        return $path;
    }
}
