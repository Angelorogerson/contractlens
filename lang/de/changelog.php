<?php

// Texte des Markdown-Changelogs (O-03); Regeltexte und Urteilsbanner wie in resources/js/i18n/de.ts
return [
    'title' => '# Changelog :api: :base → :target',
    'verdict' => '**Urteil:** :banner  ·  Erstellt: :created UTC',
    'sections' => [
        'breaking' => 'Breaking',
        'potential' => 'Potenziell breaking',
        'compatible' => 'Kompatibel',
        'accepted' => 'Akzeptiert',
    ],
    'none' => 'Keine.',
    'affected' => 'Betroffen: :consumers',
    'no_affected' => 'kein registrierter Consumer',
    'reason' => 'Begründung: :reason',
    'carried' => '_übernommen aus früherem Vergleich_',
    'banner' => [
        'block' => 'Blockieren – :breaking {breaking|Breaking Change betrifft|Breaking Changes betreffen} :consumers Consumer',
        'review' => 'Prüfen – :breaking {breaking|Breaking Change|Breaking Changes} ohne registrierten Betroffenen, :potential {potential|potenzielle Änderung|potenzielle Änderungen}',
        'pass' => 'Freigeben – keine offenen brechenden Änderungen für registrierte Consumer',
    ],
    'rules' => [
        'R01' => ['title' => 'Operation entfernt', 'sentence' => 'Eine Operation existiert in der alten Version, aber nicht in der neuen, und zu ihrem Pfad gibt es dort gar keine Operation mehr.'],
        'R02' => ['title' => 'Methode entfernt', 'sentence' => 'Eine Operation fehlt in der neuen Version, zu ihrem Pfad existiert dort aber mindestens eine andere Operation.'],
        'R03' => ['title' => 'Pflicht-Parameter neu', 'sentence' => 'An einer bestehenden Operation kommt ein neuer Query-, Header- oder Cookie-Parameter hinzu, der Pflicht ist.'],
        'R04' => ['title' => 'Parameter wird Pflicht', 'sentence' => 'Ein bestehender Parameter war optional und ist in der neuen Version Pflicht.'],
        'R05' => ['title' => 'Parametertyp geändert', 'sentence' => 'Der Typ eines Parameters, des Request-Bodys oder eines Request-Felds hat sich geändert; eine reine Erweiterung ist kompatibel.'],
        'R06' => ['title' => 'Request-Body-Pflichtfeld neu', 'sentence' => 'Im Request-Body ist ein Feld neu und Pflicht oder war bisher optional und ist jetzt Pflicht.'],
        'R07' => ['title' => 'Response-Feld entfernt', 'sentence' => 'Ein Feld der Response fehlt in der neuen Version, obwohl sein Elternobjekt weiter existiert.'],
        'R08' => ['title' => 'Response-Feldtyp geändert', 'sentence' => 'Der Typ der Response oder eines Response-Felds hat sich geändert; eine reine Einengung ist kompatibel.'],
        'R09' => ['title' => 'Response-Feld nicht mehr garantiert', 'sentence' => 'Ein Response-Feld war Pflicht und ist in der neuen Version optional.'],
        'R10' => ['title' => 'Enum-Wert entfernt (Request)', 'sentence' => 'Ein erlaubter Enum-Wert eines Parameters oder Request-Felds fällt weg.'],
        'R11' => ['title' => 'Enum-Wert neu (Response)', 'sentence' => 'Ein Response-Feld kann einen neuen Enum-Wert liefern; Clients mit erschöpfendem switch können daran scheitern.'],
        'R12' => ['title' => 'Statuscode entfernt', 'sentence' => 'Ein Statuscode einer weiterhin existierenden Operation entfällt.'],
        'R13' => ['title' => 'Authentifizierung verschärft', 'sentence' => 'Eine Operation verlangt neu eine Authentifizierung oder keine der bisherigen Alternativen reicht mehr aus; fällt nur ein Teil der Alternativen weg, ist das potenziell breaking.'],
        'R14' => ['title' => 'Request-Einschränkung verschärft', 'sentence' => 'Für einen Parameter oder ein Request-Feld gilt eine engere oder neue Grenze (Länge, Anzahl, Wertebereich) oder ein neues bzw. geändertes pattern oder format.'],
        'R15' => ['title' => 'Enum im Request neu', 'sentence' => 'Ein Parameter oder Request-Feld, das bisher jeden Wert annahm, erlaubt jetzt nur noch eine feste Werteliste.'],
        'R16' => ['title' => 'JSON-Medientyp entfernt', 'sentence' => 'Ein Request-Body oder eine Response bot einen JSON-Medientyp an, den die neue Version nicht mehr anbietet.'],
        'R17' => ['title' => 'Neu abgekündigt', 'sentence' => 'Eine Operation, ein Parameter oder ein Feld ist neu als deprecated markiert; das Urteil ändert sich nicht, Betroffene sehen es aber früh.'],
        'R18' => ['title' => 'oneOf/anyOf-Variante geändert', 'sentence' => 'Eine Variante eines oneOf oder anyOf ist entfallen oder hat sich geändert; welche Variante ein Consumer nutzt, ist unbekannt.'],
    ],
];
