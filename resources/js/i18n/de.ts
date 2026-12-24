// Alle sichtbaren Texte der Oberfläche (E-09). Schlüssel englisch, Werte deutsch.
export const de = {
    app: {
        name: 'ContractLens',
    },
    common: {
        cancel: 'Abbrechen',
        save: 'Speichern',
        saving: 'Wird gespeichert …',
        delete: 'Löschen',
        copy: 'Kopieren',
        copied: 'Kopiert',
        copy_failed: 'Kopieren nicht möglich – bitte manuell markieren',
        retry: 'Erneut versuchen',
        loading: 'Wird geladen …',
        close: 'Schließen',
        none: '—',
        yes: 'Ja',
        no: 'Nein',
    },
    nav: {
        dashboard: 'Dashboard',
        apis: 'APIs',
        show_all: 'Alle anzeigen',
        settings: 'Einstellungen',
        rules: 'Regeln & Begriffe',
        main: 'Navigation',
        status: 'Systemstatus',
    },
    severity: {
        breaking: 'Breaking',
        potential: 'Potenziell breaking',
        compatible: 'Kompatibel',
        legend: 'Legende',
    },
    verdict: {
        block: 'Blockieren',
        review: 'Prüfen',
        pass: 'Freigeben',
        none: 'Noch kein Urteil',
        banner: {
            block: 'Blockieren – :breaking {breaking|Breaking Change betrifft|Breaking Changes betreffen} :consumers Consumer',
            review: 'Prüfen – :breaking {breaking|Breaking Change|Breaking Changes} ohne registrierten Betroffenen, :potential {potential|potenzielle Änderung|potenzielle Änderungen}',
            pass: 'Freigeben – keine offenen brechenden Änderungen für registrierte Consumer',
        },
        explain: {
            block: 'Nicht ausrollen, bevor die betroffenen Consumer angepasst sind – oder die Änderung mit Begründung akzeptieren.',
            review: 'Kein registrierter Consumer ist sicher betroffen. Prüfe, ob die Nutzung vollständig erfasst ist.',
            pass: 'Aus Sicht der registrierten Consumer kann diese Version ausgerollt werden.',
        },
    },
    rules: {
        R01: {
            title: 'Operation entfernt',
            sentence:
                'Eine Operation existiert in der alten Version, aber nicht in der neuen, und zu ihrem Pfad gibt es dort gar keine Operation mehr.',
        },
        R02: {
            title: 'Methode entfernt',
            sentence:
                'Eine Operation fehlt in der neuen Version, zu ihrem Pfad existiert dort aber mindestens eine andere Operation.',
        },
        R03: {
            title: 'Pflicht-Parameter neu',
            sentence:
                'An einer bestehenden Operation kommt ein neuer Query-, Header- oder Cookie-Parameter hinzu, der Pflicht ist.',
        },
        R04: {
            title: 'Parameter wird Pflicht',
            sentence:
                'Ein bestehender Parameter war optional und ist in der neuen Version Pflicht.',
        },
        R05: {
            title: 'Parametertyp geändert',
            sentence:
                'Der Typ eines Parameters, des Request-Bodys oder eines Request-Felds hat sich geändert; eine reine Erweiterung ist kompatibel.',
        },
        R06: {
            title: 'Request-Body-Pflichtfeld neu',
            sentence:
                'Im Request-Body ist ein Feld neu und Pflicht oder war bisher optional und ist jetzt Pflicht.',
        },
        R07: {
            title: 'Response-Feld entfernt',
            sentence:
                'Ein Feld der Response fehlt in der neuen Version, obwohl sein Elternobjekt weiter existiert.',
        },
        R08: {
            title: 'Response-Feldtyp geändert',
            sentence:
                'Der Typ der Response oder eines Response-Felds hat sich geändert; eine reine Einengung ist kompatibel.',
        },
        R09: {
            title: 'Response-Feld nicht mehr garantiert',
            sentence:
                'Ein Response-Feld war Pflicht und ist in der neuen Version optional.',
        },
        R10: {
            title: 'Enum-Wert entfernt (Request)',
            sentence:
                'Ein erlaubter Enum-Wert eines Parameters oder Request-Felds fällt weg.',
        },
        R11: {
            title: 'Enum-Wert neu (Response)',
            sentence:
                'Ein Response-Feld kann einen neuen Enum-Wert liefern; Clients mit erschöpfendem switch können daran scheitern.',
        },
        R12: {
            title: 'Statuscode entfernt',
            sentence:
                'Ein Statuscode einer weiterhin existierenden Operation entfällt.',
        },
        R13: {
            title: 'Authentifizierung verschärft',
            sentence:
                'Eine Operation verlangt neu eine Authentifizierung oder keine der bisherigen Alternativen reicht mehr aus; fällt nur ein Teil der Alternativen weg, ist das potenziell breaking.',
        },
        R14: {
            title: 'Request-Einschränkung verschärft',
            sentence:
                'Für einen Parameter oder ein Request-Feld gilt eine engere oder neue Grenze (Länge, Anzahl, Wertebereich) oder ein neues bzw. geändertes pattern oder format.',
        },
        R15: {
            title: 'Enum im Request neu',
            sentence:
                'Ein Parameter oder Request-Feld, das bisher jeden Wert annahm, erlaubt jetzt nur noch eine feste Werteliste.',
        },
        R16: {
            title: 'JSON-Medientyp entfernt',
            sentence:
                'Ein Request-Body oder eine Response bot einen JSON-Medientyp an, den die neue Version nicht mehr anbietet.',
        },
        R17: {
            title: 'Neu abgekündigt',
            sentence:
                'Eine Operation, ein Parameter oder ein Feld ist neu als deprecated markiert; das Urteil ändert sich nicht, Betroffene sehen es aber früh.',
        },
        R18: {
            title: 'oneOf/anyOf-Variante geändert',
            sentence:
                'Eine Variante eines oneOf oder anyOf ist entfallen oder hat sich geändert; welche Variante ein Consumer nutzt, ist unbekannt.',
        },
    },
    status: {
        version: {
            pending: 'wartet',
            parsed: 'geparst',
            failed: 'fehlgeschlagen',
        },
        comparison: {
            pending: 'wartend',
            running: 'läuft',
            done: 'fertig',
            failed: 'fehlgeschlagen',
        },
    },
    stepper: {
        label: 'Fortschritt',
        uploaded: 'hochgeladen',
        parsed: 'geparst',
        compared: 'verglichen',
        not_needed: 'nicht nötig (erste Version)',
        state: {
            done: 'erledigt',
            active: 'in Arbeit',
            error: 'Fehler',
            waiting: 'offen',
            skipped: 'nicht nötig',
        },
    },
    components: {
        ui: {
            breadcrumb: 'Breadcrumb-Navigation',
            more: 'Mehr',
            close: 'Schließen',
            sidebar: 'Navigation',
            sidebar_description:
                'Zeigt die Navigation auf kleinen Bildschirmen.',
            toggle_sidebar: 'Seitenleiste ein- oder ausblenden',
            loading: 'Wird geladen',
        },
        dropzone: {
            label: 'Datei auswählen',
            hint: 'Datei hierher ziehen oder auswählen (.json, .yaml, .yml, max. 2 MB)',
            selected: 'Ausgewählt: :name',
        },
        code_block: {
            before: 'Vorher',
            after: 'Nachher',
        },
        ci_snippet: {
            title: 'In der CI-Pipeline nutzen',
            copy: 'CI-Aufruf kopieren',
            lead: 'Prüft eine neue Spezifikation gegen die neueste Version dieser API und liefert das Urteil als JSON. Gespeichert wird dabei nichts. Das Token erzeugst du unter',
            tokens_link: 'Einstellungen → CI-Tokens.',
            exit: 'Die Pipeline schlägt fehl, wenn der Aufruf scheitert (Token, Datei, Limit) oder das Urteil „blockieren“ lautet. Ohne `set -e` in deinem CI-Skript den Exit-Code beider Befehle prüfen.',
        },
        confirm: {
            title: 'Bist du sicher?',
        },
        skeleton: 'Wird geladen …',
    },
    pages: {
        welcome: {
            head: 'ContractLens – Breaking Changes und betroffene Consumer erkennen',
            meta: 'ContractLens vergleicht zwei Versionen einer OpenAPI-Spezifikation, findet brechende Änderungen nach 18 festen Regeln und zeigt, welche Consumer sie treffen – mit Release-Urteil für App und CI.',
            skip: 'Zum Inhalt springen',
            nav: 'Hauptnavigation',
            hero: {
                eyebrow: 'OpenAPI 3.0 und 3.1 · JSON und YAML',
                title: 'Ein Feld ändert sich – wer bricht?',
                lead: 'ContractLens vergleicht zwei Versionen deiner OpenAPI-Spezifikation, findet brechende Änderungen nach 18 festen Regeln und zeigt, welche Consumer sie wirklich treffen. Am Ende steht ein Release-Urteil – in der App und als JSON für deine CI-Pipeline.',
                note: 'Deterministische Regeln statt Schätzung – jede Meldung nennt Regel, Ort und Betroffene.',
            },
            mock: {
                hero_title: 'Order Service · Vergleich v1 → v2',
                parsed: 'geparst',
                compared: 'verglichen',
                uploaded: 'hochgeladen',
                first_version: 'erste Version – kein Vergleich nötig',
                change: 'Änderung',
                more: '+ :count weitere {count|Änderung|Änderungen}',
                affected: ':severity für :name',
                not_affected: 'betrifft :name nicht',
                openapi_meta: 'OpenAPI 3.0.3 · 3 Operationen',
                validation_note:
                    'Ungültige Dateien werden abgelehnt – mit Zeile oder Pfad des Fehlers.',
                consumer: 'Consumer',
                tree_checked: 'genutzt',
                tree_mixed: 'teilweise genutzt',
                tree_unchecked: 'nicht genutzt',
                usage_note:
                    'Verglichen wird segmentweise: price trifft nicht priceNet.',
                ci_label: 'Antwort des CI-Endpunkts (Auszug)',
            },
            problem: {
                eyebrow: 'Warum',
                title: 'Diff-Listen sind lang. Die Frage ist kürzer.',
                lead: 'Vor einem Release interessiert nicht jede Änderung, sondern: Wer ist betroffen, und darf die Version raus?',
                before: {
                    title: 'Ohne Nutzungswissen',
                    text: 'Ein klassischer Diff meldet jede Änderung gleich laut – auch die, die niemand verwendet. Ob ein Team betroffen ist, bleibt Handarbeit.',
                },
                lens: {
                    title: 'Mit Nutzungsregister',
                    text: 'Je Consumer ist erfasst, welche Operationen und Felder er nutzt. ContractLens gleicht jede Änderung damit ab.',
                },
                after: {
                    title: 'Ergebnis',
                    text: 'Eine Impact-Matrix und ein klares Urteil: freigeben, prüfen oder blockieren – mit Begründung je Änderung.',
                },
            },
            workflow: {
                eyebrow: 'Ablauf',
                heading: 'Von der Spezifikation zum Release-Urteil',
                lead: 'Vier Schritte, die du in der App genauso wiederfindest. Gezeigt wird die mitgelieferte Demo „Order Service“.',
                progress: 'Schritte des Ablaufs',
                goto: 'Zu Schritt :n: :title',
                upload: {
                    kicker: 'Hochladen',
                    title: 'Zwei Versionen hochladen',
                    text: 'Datei hochladen oder Text einfügen – OpenAPI 3.0 oder 3.1, JSON oder YAML. Interne $ref werden aufgelöst. Jede neue Version wird automatisch mit der vorherigen verglichen.',
                    window: 'Order Service · Versionen',
                },
                diff: {
                    kicker: 'Vergleichen',
                    title: '18 Regeln finden, was bricht',
                    text: 'Eine deterministische Engine prüft Operationen, Parameter, Request- und Response-Felder, Enum-Werte und Statuscodes. Jede Änderung bekommt eine Regel und einen Schweregrad: breaking, potenziell breaking oder kompatibel.',
                    window: 'Order Service · Diff v1 → v2',
                },
                usage: {
                    kicker: 'Zuordnen',
                    title: 'Nutzung je Consumer markieren',
                    text: 'Für jedes Team, jede App oder jeden Dienst wählst du im Baum, welche Operationen und Felder genutzt werden – mit Tastatur und Suche. So zählt nur, was wirklich jemand verwendet.',
                    window: 'Consumer bearbeiten · Nutzung',
                },
                verdict: {
                    kicker: 'Entscheiden',
                    title: 'Urteil für Release und CI',
                    text: 'Die Impact-Matrix zeigt, welche Änderung wen trifft. Daraus folgt das Urteil – sichtbar in der App und als JSON-Antwort des CI-Endpunkts, damit die Pipeline bei „Blockieren“ anhält.',
                    window: 'Order Service · Impact v1 → v2',
                },
            },
            outcomes: {
                eyebrow: 'Ergebnisse',
                heading: 'Was am Ende vorliegt',
                lead: 'Alles aus demselben Vergleich – ohne Kopieren zwischen Werkzeugen.',
                changelog: {
                    title: 'Changelog als Markdown',
                    text: 'Gruppiert nach Schweregrad, mit Urteil und betroffenen Consumern – zum Herunterladen oder Kopieren.',
                },
                ci: {
                    title: 'Release-Gate in der Pipeline',
                    text: 'Ein Token je API, ein Aufruf mit der neuen Spezifikation. Die Antwort enthält das Urteil; die Spezifikation wird dabei nicht gespeichert.',
                },
                accept: {
                    title: 'Bewusst akzeptieren',
                    text: 'Eine Änderung ist gewollt? Mit Begründung akzeptieren – nur für diesen Vergleich, sichtbar im Changelog.',
                    label: 'Begründung:',
                    example:
                        'Der 404-Fall wird von keinem Consumer ausgewertet.',
                },
                ai: {
                    title: 'Migrationshinweis je Consumer',
                    text: 'Optional und pro API einzeln einzuschalten. Standard sind regelbasierte Texte ohne Netzwerk; ein lokales Sprachmodell (Ollama) ist möglich und wird als KI-Vorschlag gekennzeichnet.',
                    summary: '2 Änderungen betreffen diesen Consumer.',
                },
            },
            trust: {
                eyebrow: 'Vertrauen',
                heading: 'Was mit deinen Spezifikationen passiert',
                lead: 'Nur Eigenschaften, die im Code umgesetzt und getestet sind – und ehrliche Grenzen.',
                private: {
                    title: 'Privat gespeichert',
                    text: 'Hochgeladene Spezifikationen liegen außerhalb des öffentlichen Webverzeichnisses unter einem Zufallsnamen.',
                },
                isolation: {
                    title: 'Nur für dein Konto',
                    text: 'Jede API gehört genau einem Konto. Fremde Daten sind nicht abrufbar – auch nicht über erratene Adressen.',
                },
                logs: {
                    title: 'Logs ohne Inhalte',
                    text: 'Protokolliert werden nur IDs und Kennzahlen aus einer Positivliste, keine Inhalte aus Spezifikationen.',
                },
                tokens: {
                    title: 'CI-Tokens gehasht',
                    text: 'Tokens werden nur als Hash gespeichert und im Klartext genau einmal angezeigt.',
                },
                ai: {
                    title: 'KI nur mit Opt-in',
                    text: 'Migrationshinweise sind standardmäßig aus und laufen ohne Netzwerk. Consumer-Namen gehen nie an ein Sprachmodell.',
                },
                deterministic: {
                    title: 'Nachvollziehbare Regeln',
                    text: '18 feste Regeln mit Fixture-Tests. Gleiche Eingabe, gleiches Ergebnis – jede Meldung ist erklärbar.',
                },
                export: {
                    title: 'Export und Löschung',
                    text: 'Alle eigenen Daten lassen sich exportieren; beim Löschen des Kontos werden auch die Dateien entfernt.',
                },
                fonts: {
                    title: 'Keine Dritt-Ressourcen',
                    text: 'Keine Web-Fonts und keine CDNs – die Oberfläche lädt nichts von fremden Servern.',
                },
                limits: {
                    heading: 'Bewusste Grenzen',
                    refs: 'Nur interne $ref, keine externen Dateien',
                    versions: 'Kein Swagger 2.0 und keine OpenAPI 3.2',
                    combinators:
                        'oneOf und anyOf werden als „unbekannt“ geführt',
                    additions:
                        'Hinzufügungen (neue Operation, neues optionales Feld) werden nicht gemeldet',
                    media: 'Nur JSON-Medientypen',
                },
            },
            final: {
                title: 'Das nächste Release mit Gewissheit',
                text: 'Konto anlegen, zwei Versionen hochladen und sehen, wen eine Änderung trifft. Keine eigene Datei zur Hand? Das Beispiel „Order Service“ lässt sich beim Hochladen direkt einfügen.',
                text_demo:
                    'Die Demo meldet dich mit der fertigen API „Order Service“ an – ohne Registrierung.',
                text_user: 'Zurück zu deinen APIs und Vergleichen.',
            },
            footer: {
                tagline: 'ContractLens – Breaking-Change-Radar für OpenAPI.',
                nav: 'Fußzeile',
            },
            optional: 'optional',
            cta: {
                register: 'Konto anlegen',
                demo_loading: 'Demo wird vorbereitet …',
                demo_note:
                    'Der Knopf legt ein eigenes Demo-Konto an, das nach 24 Stunden gelöscht wird. Keine Anmeldung, keine E-Mail-Adresse.',
                demo: 'Demo ansehen',
                rules: 'Regeln & Begriffe',
                dashboard: 'Zum Dashboard',
            },
        },
        // Funktion 10: Systemstatus
        status: {
            title: 'Systemstatus',
            description:
                'Läuft alles, was im Hintergrund arbeitet? Analyse, Vergleich und KI-Hinweise brauchen einen Queue-Worker; der Scheduler räumt hängende Vergleiche auf.',
            refresh: 'Aktualisieren',
            refreshing: 'Wird aktualisiert …',
            auto: 'Aktualisiert sich alle 10 Sekunden, höchstens 5 Minuten lang.',
            auto_stopped:
                'Automatische Aktualisierung pausiert. Mit „Aktualisieren“ neu laden.',
            checked_at: 'Stand: :time',
            overall: {
                ok: 'Alles in Ordnung',
                warning: 'Eingeschränkt',
                error: 'Gestört',
            },
            level: {
                ok: 'In Ordnung',
                warning: 'Warnung',
                error: 'Fehler',
            },
            never: 'noch nie',
            ago: 'vor :duration',
            duration: {
                seconds: ':count s',
                minutes: ':count min',
                hours: ':count h',
                days: ':count Tg.',
            },
            command_label: 'Befehl',
            worker: {
                title: 'Queue-Worker',
                value: 'Zuletzt gesehen: :when',
                sync: 'Synchrone Queue: Jobs laufen direkt im Request, ein Worker ist nicht nötig.',
                ok: 'Der Worker arbeitet die Warteschlange ab.',
                warning:
                    'Kein Lebenszeichen seit über 2 Minuten. Aktuell wartet nichts, neue Uploads bleiben aber liegen.',
                error: 'Jobs warten, aber kein Worker meldet sich. Analysen und Vergleiche bleiben hängen.',
                action: 'Worker in einem eigenen Terminal starten:',
            },
            scheduler: {
                title: 'Scheduler',
                value: 'Zuletzt gesehen: :when',
                ok: 'Der Scheduler läuft und räumt regelmäßig hängende Vergleiche auf.',
                warning:
                    'Kein Lebenszeichen seit über 2 Minuten. Hängende Vergleiche werden nicht automatisch aufgeräumt.',
                action: 'Scheduler in einem eigenen Terminal starten:',
            },
            pending: {
                title: 'Wartende Jobs',
                value: ':count wartend',
                oldest: 'ältester seit :duration',
                none: 'Keine Jobs in der Warteschlange.',
                ok: 'Die Warteschlange wird zügig abgearbeitet.',
                warning: 'Jobs warten länger als eine Minute.',
                error: 'Jobs warten länger als 5 Minuten. Läuft der Worker?',
                action: 'Worker starten bzw. neu starten:',
            },
            failed: {
                title: 'Fehlgeschlagene Jobs',
                value: ':count fehlgeschlagen',
                unknown: 'Anzahl nicht verfügbar',
                ok: 'Keine fehlgeschlagenen Jobs.',
                warning:
                    'Details stehen nur in der Konsole, nicht hier. Nach der Prüfung kannst du die Liste leeren.',
                action: 'Ansehen und aufräumen:',
            },
            banner: {
                title: 'Hintergrundjobs warten',
                text: 'Seit über 2 Minuten meldet sich kein Queue-Worker. Analysen und Vergleiche bleiben liegen.',
                link: 'Systemstatus ansehen',
            },
        },
        dashboard: {
            title: 'Dashboard',
            heading: 'Deine APIs',
            open_breaking:
                ':count {count|offener Breaking Change|offene Breaking Changes}',
            affected_consumers:
                ':count Consumer betroffen (breaking oder potenziell)',
            open_breaking_total: 'Offene Breaking Changes gesamt: :count',
            no_version: 'Noch keine Version',
            create: 'API anlegen',
            empty: {
                title: 'Noch keine API angelegt',
                description:
                    'In drei Schritten zum Release-Urteil: API anlegen und v1 hochladen, v2 hochladen, Consumer und ihre Nutzung markieren. Ein Beispiel (Order Service) kannst du beim Hochladen direkt einfügen.',
                action: 'Erste API anlegen',
            },
        },
        api_create: {
            title: 'API anlegen',
            name: 'Name',
            description: 'Beschreibung (optional)',
            submit: 'Anlegen',
        },
        api: {
            ai_opt_in: {
                label: 'KI-Hinweise erlauben (Opt-in)',
                help: 'Erlaubt, für Migrationshinweise nur die strukturierten Änderungen (Regel, Ort, vorher/nachher) zu verarbeiten. Standard ist ein lokaler Generator ohne Netzwerk.',
            },
            upload: 'Version hochladen',
            add_consumer: 'Consumer anlegen',
            tabs: {
                label: 'Bereiche der API',
                versions: 'Versionen',
                consumers: 'Consumer',
                latest: 'Letzter Vergleich',
            },
            timeline: 'Versionen, neueste zuerst',
            uploaded_at: 'hochgeladen am :date',
            operations: ':count {count|Operation|Operationen}',
            openapi: 'OpenAPI :version',
            open_comparison_for: 'Vergleich zu :label öffnen',
            worker_hint_demo:
                'Die Analyse dauert gerade etwas länger als üblich. Du kannst die Seite offen lassen, sie aktualisiert sich von selbst.',
            worker_hint:
                'Die Analyse wartet seit über 30 Sekunden. Läuft der Queue-Worker? (`php artisan queue:work`)',
            empty: {
                versions: 'Noch keine Version – lade v1 hoch.',
                second_version:
                    'Noch keine zweite Version – lade v2 hoch, um zu vergleichen',
                second_version_hint:
                    'ContractLens vergleicht jede neue Version automatisch mit der vorherigen und zeigt, was bricht.',
                consumers:
                    'Noch keine Consumer – lege fest, wer diese API nutzt.',
                consumers_hint:
                    'Ein Consumer ist ein Team, eine App oder ein Dienst, der diese API aufruft. Markierst du, welche Operationen und Felder er nutzt, zeigt ContractLens genau, wen eine Änderung trifft.',
                latest: 'Noch kein Vergleich vorhanden.',
            },
            consumer_table: {
                caption: 'Consumer dieser API',
                no_usage: 'keine Nutzung erfasst',
                name: 'Name',
                contact: 'Kontakt',
                usages: 'Nutzungen',
                actions: 'Aktionen',
                edit: 'bearbeiten',
            },
            consumer_form: {
                name: 'Name des Consumers',
                contact: 'Kontaktnotiz (optional)',
                submit: 'Consumer anlegen',
            },
            latest: {
                heading: 'Vergleich :base → :target',
                open: 'Vergleich öffnen',
                impact: 'Impact-Matrix',
            },
        },
        upload: {
            title: 'Version hochladen',
            label: 'Label',
            mode: 'Eingabeart',
            mode_file: 'Datei',
            mode_text: 'Text einfügen',
            text: 'Spezifikation (JSON oder YAML)',
            submit: 'Hochladen',
            submitting: 'Wird geprüft …',
            errors: 'Fehler in der Spezifikation',
            too_large: 'Die Datei ist größer als 2 MB.',
            example: 'Keine eigene Datei zur Hand?',
            example_v1: 'Beispiel v1 einfügen',
            example_v2: 'Beispiel v2 einfügen',
            mode_hint:
                'Keine eigene Datei? Wähle „Text einfügen“ und lade das Beispiel „Order Service“ (v1, danach v2).',
        },
        rules: {
            title: 'Regeln & Begriffe',
            lead: 'ContractLens vergleicht zwei Versionen einer OpenAPI-Spezifikation mit 18 festen, getesteten Regeln. Ob eine Änderung jemanden trifft, entscheidet das Nutzungsregister der Consumer – nicht eine Schätzung.',
            back_app: 'Zurück zur App',
            back_home: 'Zur Startseite',
            verdict_heading: 'Release-Urteil',
            verdict: {
                block: 'Mindestens eine offene breaking-Änderung trifft einen registrierten Consumer – oder es gibt gar keine Consumer und mindestens eine breaking-Änderung.',
                review: 'Breaking-Änderungen ohne registrierten Betroffenen, oder eine potenziell brechende Änderung trifft einen Consumer (ohne Consumer: jede potenziell brechende Änderung).',
                pass: 'Keine offene Änderung bricht einen registrierten Consumer.',
            },
            terms_heading: 'Begriffe',
            terms: {
                consumer: {
                    title: 'Consumer',
                    text: 'Ein Team, eine App oder ein Dienst, der die API aufruft – zum Beispiel „Web-Shop“ oder „Mobile-App“.',
                },
                usage: {
                    title: 'Nutzung',
                    text: 'Die Operationen und Felder, die ein Consumer tatsächlich verwendet. Ein markierter Oberbegriff schließt alles darunter ein.',
                },
                impact: {
                    title: 'Impact',
                    text: 'Request- und Operationsänderungen treffen jeden, der die Operation nutzt; Response-Änderungen nur, wer das Feld (oder einen Oberbegriff) nutzt.',
                },
                accept: {
                    title: 'Akzeptieren',
                    text: 'Eine mit dem Consumer abgestimmte Änderung mit Begründung ausnehmen. Sie bleibt sichtbar, zählt aber in diesem Vergleich nicht mehr für das Urteil – im CI weiterhin schon.',
                },
            },
            rules_heading: 'Die 18 Regeln',
            rules_lead:
                'Bei R05, R08, R12 und R13 hängt der Schweregrad vom Einzelfall ab, etwa ob ein Typ nur erweitert oder eingeengt wird. R17 ist nur ein Hinweis und ändert das Urteil nicht.',
            limits_heading: 'Grenzen',
            limits: 'Nur interne $ref, kein Swagger 2.0 und keine OpenAPI 3.2. oneOf/anyOf werden nur über ihre Varianten verglichen, nicht Feld für Feld. Hinzufügungen werden nicht gemeldet. Nur JSON-Medientypen. Höchstens 2 MB je Datei.',
        },
        comparison: {
            title: 'Vergleich',
            heading: 'Vergleich :base → :target',
            filter: 'Filter',
            severity_filter: 'Schweregrad',
            consumer_filter: 'Consumer',
            all_consumers: 'alle',
            empty: 'Keine Änderungen gefunden',
            filtered_empty: 'Keine Änderungen für diesen Filter',
            affected: 'Betroffene Consumer',
            no_affected: 'kein registrierter Consumer',
            count: ':count {count|Änderung|Änderungen}',
            open_impact: 'Impact-Matrix',
            download_changelog: 'Changelog herunterladen',
            accept: 'Akzeptieren',
            accepted: 'Akzeptiert',
            unaccept: 'Zurücknehmen',
            accept_title: 'Änderung akzeptieren',
            accept_description:
                'Akzeptiert heißt: mit dem betroffenen Consumer abgestimmt. Die Änderung bleibt sichtbar, zählt aber nur in diesem Vergleich nicht mehr für das Urteil.',
            reason: 'Begründung',
            accepted_on: 'akzeptiert am :date',
            retry: 'Erneut starten',
            retrying: 'Wird gestartet …',
            unused_consumers:
                'Für diese Consumer ist noch keine Nutzung erfasst – sie können deshalb nie als betroffen erscheinen und das Urteil wirkt sicherer, als es ist:',
            empty_hint:
                'Keine der 18 Regeln hat angeschlagen. Neue Operationen, Felder und Statuscodes meldet ContractLens bewusst nicht, weil sie keinen Consumer brechen.',
            rule_filter: 'Regel',
            all_rules: 'alle',
            search: 'Pfad oder Feld suchen',
            visible_count: ':visible von :total Änderungen sichtbar',
            reset_filter: 'Filter zurücksetzen',
            rule_link: 'Regel :code erklärt',
            changelog_preview: 'Changelog-Vorschau (Markdown zum Kopieren)',
            changelog_error:
                'Der Changelog konnte nicht geladen werden. Du kannst ihn weiterhin herunterladen.',
        },
        impact: {
            title: 'Impact',
            caption: 'Betroffene Consumer je Änderung (:base → :target)',
            change: 'Änderung',
            affected: 'betroffen',
            not_affected: 'nicht betroffen',
            only_affected: 'Nur betroffene Änderungen',
            all_changes: 'Alle Änderungen',
            empty: 'Keine Änderung betrifft einen registrierten Consumer.',
            no_consumers:
                'Noch keine Consumer – lege fest, wer diese API nutzt.',
            add_consumer: 'Consumer anlegen',
            list_heading: 'Betroffene Änderungen je Consumer',
            brief: {
                copy: 'Kurzinfo',
                copy_for: 'Kurzinfo für :name als Markdown kopieren',
                heading: ':api · :base → :target – Änderungen für :name',
                intro: ':count {count|offene Änderung betrifft|offene Änderungen betreffen} :name:',
                none: 'Keine offenen Änderungen betreffen :name.',
                source: 'Erstellt mit ContractLens – regelbasiert, ohne KI.',
            },
            note: {
                heading: 'Migrationshinweise',
                request: 'Migrationshinweis',
                request_for: 'Migrationshinweis für :name erzeugen',
                title: 'Migrationshinweis für :name',
                pending: 'Wird erzeugt …',
                fallback: 'KI-Hinweis nicht verfügbar – Standardtexte',
                ready: 'Migrationshinweis für :name ist fertig.',
                ai_badge:
                    'KI-Vorschlag – ungeprüft. Maßgeblich sind die Änderungen aus der Diff-Engine.',
                origin: 'Herkunft: Sprachmodell :model',
                origin_templates:
                    'Herkunft: regelbasierte Standardtexte (ohne Sprachmodell)',
            },
        },
        consumer: {
            title: 'Consumer bearbeiten',
            name: 'Name',
            contact: 'Kontaktnotiz',
            usage: 'Nutzung',
            usage_hint:
                'Wähle die Operationen und Felder, die dieser Consumer nutzt. Ein gewählter Knoten deckt alle Kinder ab.',
            tree_label: 'Nutzung auswählen',
            search: 'Nutzung durchsuchen (Taste /)',
            search_results: 'Suchtreffer',
            search_truncated: 'Es gibt mehr Treffer – bitte genauer suchen.',
            search_none: 'Keine Treffer',
            to_impact: 'Zur Impact-Matrix',
            orphans: {
                title: 'Nutzung ohne Gegenstück',
                text: 'Diese gespeicherten Einträge kommen in Version :label nicht mehr vor – vermutlich wurde die Operation oder das Feld entfernt oder umbenannt. Entferne sie oder wähle den neuen Ort im Baum.',
                remove: 'Entfernen',
                remove_for: ':prefix aus der Nutzung entfernen',
            },
            copy_from: 'Nutzung übernehmen von',
            copy_option: ':name (:count {count|Eintrag|Einträge})',
            copy_apply: 'Übernehmen',
            copy_done:
                'Nutzung von :name übernommen – mit „Speichern“ bestätigen.',
            unsaved: 'Ungespeicherte Änderungen',
            search_error:
                'Die Suche ist gerade nicht möglich. Bitte versuche es gleich noch einmal.',
            selected: ':count ausgewählt',
            save: 'Speichern',
            delete: 'Consumer löschen',
            delete_confirm:
                'Der Consumer und seine Nutzung werden gelöscht. Urteile werden neu berechnet.',
            load_error: 'Die Knoten konnten nicht geladen werden.',
            load_more: 'Mehr laden',
            load_more_count: 'Mehr laden (:shown von :total angezeigt)',
            load_more_done:
                ':count weitere Einträge geladen, :shown von :total angezeigt.',
            version: 'Grundlage: Version :label',
            empty: {
                no_version:
                    'Lade zuerst eine Version hoch, um die Nutzung auszuwählen.',
            },
        },
        // F8/F9: Nutzung als Liste importieren/exportieren, bestätigen und Verfall anzeigen
        usage_list: {
            import: {
                heading: 'Als Liste importieren',
                hint: 'Eine Location pro Zeile, z. B. „GET /orders/{orderId} › response.200.items[].price“. Statt „›“ geht auch „>“. Leere Zeilen und Zeilen mit # werden ignoriert. Höchstens :max Einträge.',
                label: 'Liste der genutzten Locations',
                mode: 'Übernahme',
                mode_add: 'zur Auswahl hinzufügen',
                mode_replace: 'Auswahl ersetzen',
                submit: 'Liste auflösen',
                submitting: 'Wird aufgelöst …',
                too_many:
                    'Die Liste hat :count Einträge, erlaubt sind höchstens :max.',
                empty: 'Die Liste ist leer.',
                error: 'Die Liste konnte nicht aufgelöst werden. Bitte versuche es gleich noch einmal.',
                result: 'In die Auswahl übernommen: :count (Version :label) – mit „Speichern“ bestätigen.',
                result_none:
                    'Keine Zeile passt zu Version :label. Die Auswahl ist unverändert.',
                unknown: 'Nicht in Version :label gefunden (nicht übernommen):',
                invalid: 'Kein gültiges Location-Format (nicht übernommen):',
                line: 'Zeile :line',
            },
            export: {
                heading: 'Als Liste exportieren',
                hint: 'Gespeicherte Nutzung im Anzeigeformat, eine Location pro Zeile – zum Weitergeben an das Consumer-Team.',
                label: 'Gespeicherte Nutzung als Text',
                empty: 'Noch keine Nutzung gespeichert.',
                download: 'Als .txt herunterladen',
            },
            confirm: {
                button: 'Nutzung unverändert bestätigen',
                never: 'Die Nutzung wurde noch nie bestätigt.',
                at: 'Zuletzt bestätigt vor :days {days|Tag|Tagen}.',
                today: 'Heute bestätigt.',
                stale_hint:
                    'Prüfe mit dem Consumer-Team, ob die Nutzung noch stimmt, und bestätige sie oder passe sie an.',
            },
            stale: {
                never: 'Nutzung nie bestätigt',
                days: 'Nutzung seit :days {days|Tag|Tagen} nicht bestätigt',
                hint: 'Die Nutzung dieser Consumer wurde in den letzten :days Tagen nicht bestätigt. Das Urteil verlässt sich darauf – prüfe, ob sie noch stimmt:',
                item_never: ':name (nie bestätigt)',
                item_days: ':name (vor :days {days|Tag|Tagen})',
            },
        },
        // K16 / Funktion 7: Akzeptanzen in Folgevergleiche und CI übernehmen
        acceptances: {
            opt_in: {
                label: 'Akzeptanzen in Folgevergleiche und CI übernehmen',
                help: 'Aus (Standard): Eine Akzeptanz gilt nur im Vergleich, in dem sie gesetzt wurde, und der CI-Check zählt jede Änderung als offen. An: Eine akzeptierte Änderung gilt in allen Vergleichen dieser API und im CI-Check als akzeptiert, solange Regel, Ort und Vorher/Nachher gleich bleiben – bis sie abläuft oder du sie widerrufst.',
            },
            heading: 'Übernommene Akzeptanzen',
            description:
                'Diese Akzeptanzen werden in Folgevergleiche und den CI-Check übernommen.',
            inactive:
                'Die Übernahme ist ausgeschaltet – diese Akzeptanzen wirken derzeit nicht.',
            empty: 'Keine aktiven Akzeptanzen. Akzeptiere eine Änderung in einem Vergleich, damit sie hier erscheint.',
            caption: 'Aktive übernommene Akzeptanzen',
            change: 'Änderung',
            reason: 'Begründung',
            valid: 'Gültig',
            carried: 'Übernommen',
            actions: 'Aktionen',
            until: 'bis :date',
            never: 'ohne Ablauf',
            carried_count: 'in :count {count|Vergleich|Vergleichen}',
            revoke: 'Widerrufen',
            revoke_label: '(Akzeptanz für :location)',
            revoke_title: 'Übernommene Akzeptanz widerrufen?',
            revoke_text:
                'Die Akzeptanz gilt danach weder in weiteren Vergleichen noch im CI-Check. Übernommene Akzeptanzen werden wieder offen und die Urteile neu berechnet. Die direkte Akzeptanz im ursprünglichen Vergleich bleibt bestehen.',
            badge: 'Übernommen',
            badge_hint: 'Übernommen aus früherem Vergleich',
            badge_until: 'Übernommen aus früherem Vergleich, gültig bis :date',
            badge_never: 'Übernommen aus früherem Vergleich, ohne Ablauf',
            expiry_label: 'Gültigkeit für Folgevergleiche und CI',
            expiry_30: '30 Tage',
            expiry_90: '90 Tage',
            expiry_never: 'ohne Ablauf',
            accept_description:
                'Akzeptiert heißt: mit dem betroffenen Consumer abgestimmt. Weil die Übernahme für diese API eingeschaltet ist, gilt die Akzeptanz auch in Folgevergleichen und im CI-Check, solange die Änderung gleich bleibt.',
            unaccept_carried: 'Übernahme widerrufen',
            unaccept_carried_text:
                'Diese Akzeptanz stammt aus einem früheren Vergleich. Widerrufst du sie, gilt sie in keinem Vergleich dieser API und nicht mehr im CI-Check. Die direkte Akzeptanz im ursprünglichen Vergleich bleibt bestehen.',
        },
    },
    poll: {
        stalled_demo:
            'Das dauert ungewöhnlich lange. Die automatische Aktualisierung ist pausiert – prüfe den Stand in einer Minute noch einmal.',
        stalled:
            'Das dauert ungewöhnlich lange. Läuft der Queue-Worker (`php artisan queue:work`)? Die automatische Aktualisierung ist pausiert.',
        error: 'Der aktuelle Stand konnte nicht abgerufen werden. Die automatische Aktualisierung ist pausiert.',
        retry: 'Erneut prüfen',
    },
    language: 'Sprache',
    errors: {
        generic: 'Etwas ist schiefgelaufen. Bitte lade die Seite neu.',
        forbidden: 'Dafür fehlt dir die Berechtigung.',
        not_found: 'Dieser Inhalt existiert nicht mehr.',
        expired: 'Deine Sitzung ist abgelaufen. Bitte lade die Seite neu.',
        rate_limited:
            'Zu viele Anfragen. Bitte warte eine Minute und versuche es noch einmal.',
        server: 'Der Server hat einen Fehler gemeldet. Bitte versuche es gleich noch einmal.',
        offline:
            'Der Server ist nicht erreichbar. Prüfe deine Verbindung und versuche es noch einmal.',
    },
    legal: {
        source: 'Quellcode auf GitHub',
        email: 'E-Mail',
        phone: 'Telefon',
        incomplete:
            'Die Angaben zum Betreiber sind noch nicht vollständig eingetragen.',
        placeholder: {
            name: '[Name]',
            street: '[Straße und Hausnummer]',
            city: '[PLZ und Ort]',
            email: '[E-Mail-Adresse]',
        },
        imprint: {
            title: 'Impressum',
            operator: 'Angaben zum Betreiber',
            notice: {
                title: 'Hinweis',
                text: 'ContractLens ist ein nicht kommerzielles Referenzprojekt. Die Ergebnisse beruhen auf festen Regeln und den hochgeladenen Spezifikationen und ersetzen keine eigene Prüfung vor einem Release.',
            },
        },
        privacy: {
            title: 'Datenschutz',
            operator: 'Verantwortlich',
            summary: {
                title: 'Kurz gesagt',
                text: 'Diese Seite nutzt kein Tracking, keine Werbung und keine Inhalte von fremden Servern. Die Demo funktioniert ohne Angabe von Name oder E-Mail-Adresse.',
            },
            visit: {
                title: 'Beim Besuch der Seite',
                text: 'Beim Aufruf verarbeitet der Server technisch notwendige Daten: IP-Adresse, Zeitpunkt, aufgerufene Adresse und Browserkennung. Die IP-Adresse dient außerdem dazu, die Zahl der Anfragen zu begrenzen, und steht mit der Browserkennung in der Sitzung, solange diese besteht. Rechtsgrundlage ist das berechtigte Interesse an einem sicheren Betrieb (Art. 6 Abs. 1 lit. f DSGVO).',
            },
            cookies: {
                title: 'Cookies',
                text: 'Es werden nur Cookies gesetzt, die für die Funktion nötig sind: Sitzung und Schutz vor gefälschten Anfragen, auf Wunsch „Angemeldet bleiben“ sowie deine Wahl von Sprache, Darstellung und Seitenleiste. Deshalb gibt es kein Einwilligungsfenster.',
            },
            demo: {
                title: 'Demo-Konto',
                text: 'Mit „Demo ansehen“ entsteht ein eigenes Konto mit Zufallsadresse und Beispieldaten. Es wird mit allem, was du darin anlegst, nach 24 Stunden gelöscht, spätestens sobald die Anwendung danach wieder läuft. Ist die Demo voll, kann ein unbenutztes Konto früher entfernt werden.',
            },
            account: {
                title: 'Eigenes Konto',
                text: 'Falls die Registrierung freigeschaltet ist, werden Name, E-Mail-Adresse und das gehashte Passwort gespeichert, bis du das Konto löschst (Art. 6 Abs. 1 lit. b DSGVO). In den Einstellungen kannst du deine Daten exportieren und das Konto selbst löschen.',
            },
            uploads: {
                title: 'Hochgeladene Spezifikationen',
                text: 'Spezifikationen werden gespeichert, um sie zu vergleichen, und sind nur im eigenen Konto sichtbar. Protokolle enthalten keine Inhalte daraus. Bitte lade in die öffentliche Demo keine vertraulichen Dateien und keine personenbezogenen Daten hoch.',
            },
            hosting: {
                title: 'Hosting',
                text: 'Anwendung und Datenbank laufen bei Hosting-Dienstleistern, die die Daten im Auftrag verarbeiten. Dabei kann ein Zugriff aus Ländern außerhalb der EU nicht ausgeschlossen werden.',
            },
            rights: {
                title: 'Deine Rechte',
                text: 'Du hast das Recht auf Auskunft, Berichtigung, Löschung, Einschränkung der Verarbeitung, Datenübertragbarkeit und Widerspruch. Schreib dazu an die oben genannte E-Mail-Adresse. Außerdem kannst du dich bei einer Datenschutz-Aufsichtsbehörde beschweren.',
            },
        },
    },
    demo: {
        banner_title: 'Demo-Konto',
        banner_text:
            'Probiere alles aus – hochladen, vergleichen, Consumer anlegen. Dieses Konto und alle Daten werden am :date automatisch gelöscht. Kontodaten und Passwort lassen sich hier nicht ändern.',
        settings_locked:
            'Das ist ein Demo-Konto: Name, E-Mail und Passwort lassen sich nicht ändern, und es wird automatisch gelöscht. Den Export deiner Daten kannst du trotzdem herunterladen.',
    },
    auth: {
        email: 'E-Mail-Adresse',
        email_placeholder: 'name@beispiel.de',
        password: 'Passwort',
        password_confirm: 'Passwort bestätigen',
        name: 'Name',
        name_placeholder: 'Vollständiger Name',
        show_password: 'Passwort anzeigen',
        hide_password: 'Passwort verbergen',
        login: {
            head: 'Anmelden',
            title: 'Bei deinem Konto anmelden',
            description:
                'Gib E-Mail-Adresse und Passwort ein, um dich anzumelden',
            forgot: 'Passwort vergessen?',
            remember: 'Angemeldet bleiben',
            submit: 'Anmelden',
            no_account: 'Noch kein Konto?',
            demo: 'Demo ohne Registrierung starten',
            signup: 'Registrieren',
        },
        register: {
            head: 'Registrieren',
            title: 'Konto erstellen',
            description: 'Gib deine Daten ein, um ein Konto zu erstellen',
            submit: 'Konto erstellen',
            have_account: 'Schon ein Konto?',
            login: 'Anmelden',
        },
        confirm: {
            title: 'Passwort bestätigen',
            description:
                'Dies ist ein geschützter Bereich. Bitte bestätige dein Passwort, bevor du fortfährst.',
            passkey: 'Mit Passkey bestätigen',
            passkey_loading: 'Wird bestätigt …',
            separator: 'Oder mit Passwort bestätigen',
            submit: 'Passwort bestätigen',
        },
        forgot: {
            title: 'Passwort vergessen',
            description:
                'Gib deine E-Mail-Adresse ein, um einen Link zum Zurücksetzen zu erhalten',
            submit: 'Link zum Zurücksetzen senden',
            return: 'Oder zurück zur',
            login: 'Anmeldung',
        },
        reset: {
            title: 'Passwort zurücksetzen',
            description: 'Bitte gib unten dein neues Passwort ein',
            email: 'E-Mail',
            submit: 'Passwort zurücksetzen',
        },
        two_factor: {
            head: 'Zwei-Faktor-Authentifizierung',
            recovery_title: 'Wiederherstellungscode',
            recovery_description:
                'Bestätige den Zugriff auf dein Konto mit einem deiner Notfall-Wiederherstellungscodes.',
            recovery_toggle: 'mit einem Authentifizierungscode anmelden',
            code_title: 'Authentifizierungscode',
            code_description: 'Gib den Code aus deiner Authenticator-App ein.',
            code_toggle: 'mit einem Wiederherstellungscode anmelden',
            recovery_placeholder: 'Wiederherstellungscode eingeben',
            continue: 'Weiter',
            or: 'oder du kannst ',
        },
        passkey: {
            sign_in: 'Mit Passkey anmelden',
            loading: 'Wird geprüft …',
            or_email: 'Oder weiter mit E-Mail',
        },
    },
    user_menu: {
        settings: 'Einstellungen',
        logout: 'Abmelden',
    },
    settings: {
        tokens: {
            title: 'CI-Tokens',
            description:
                'Tokens für den CI-Endpunkt je API. Der Klartext erscheint nur einmal; gespeichert wird nur ein Hash.',
            api: 'API',
            name: 'Name',
            name_placeholder: 'z. B. GitHub Actions',
            create: 'Token erzeugen',
            new_title: 'Neuer Token',
            only_now: 'Wird nur jetzt angezeigt.',
            created: 'Erstellt',
            last_used: 'Zuletzt benutzt',
            status: 'Status',
            active: 'aktiv',
            revoked: 'widerrufen',
            revoke: 'Widerrufen',
            revoke_confirm:
                'Der Token „:name“ wird sofort ungültig. Pipelines, die ihn nutzen, erhalten danach 401.',
            no_apis: 'Lege zuerst eine API an.',
            // Funktion 11: Ablauf und Rotation
            expiry: {
                label: 'Laufzeit',
                option_30: '30 Tage',
                option_90: '90 Tage (Standard)',
                option_180: '180 Tage',
                option_never: 'Ohne Ablauf',
                column: 'Läuft ab',
                never: 'nie',
                expired: 'abgelaufen',
                expiring_soon: 'läuft bald ab',
                expiring_hint:
                    'Mindestens ein aktives Token läuft in höchstens 14 Tagen ab. Rotiere es rechtzeitig und hinterlege das neue Token in der Pipeline; nach einer Rotation läuft das alte nach 24 Stunden ab.',
                rotate: 'Rotieren',
                rotate_title: 'Token rotieren?',
                rotate_confirm:
                    'Für „:name“ wird ein neues Token mit derselben Laufzeit erzeugt und einmalig angezeigt. Das alte Token gilt noch 24 Stunden, damit du es in der Pipeline austauschen kannst.',
                never_warning:
                    'Unbefristete Tokens bleiben gültig, bis du sie widerrufst. Ein in CI-Logs geleaktes Token wäre dauerhaft nutzbar.',
            },
        },
        title: 'Einstellungen',
        description: 'Profil und Konto verwalten',
        nav: {
            label: 'Einstellungen',
            profile: 'Profil',
            security: 'Sicherheit',
            appearance: 'Darstellung',
            tokens: 'CI-Tokens',
        },
        profile: {
            head: 'Profileinstellungen',
            title: 'Profil',
            description: 'Name und E-Mail-Adresse ändern',
            save: 'Speichern',
        },
        export: {
            title: 'Daten exportieren',
            description:
                'Lade alle deine APIs, Versionen (inklusive Spezifikationstext), Consumer und Vergleiche als JSON herunter.',
            button: 'Daten exportieren (JSON)',
        },
        security: {
            head: 'Sicherheitseinstellungen',
            title: 'Passwort ändern',
            description:
                'Verwende ein langes, zufälliges Passwort, damit dein Konto sicher bleibt',
            current: 'Aktuelles Passwort',
            new: 'Neues Passwort',
            confirm: 'Passwort bestätigen',
            save: 'Speichern',
        },
        appearance: {
            head: 'Darstellung',
            title: 'Darstellung',
            description: 'Darstellung für dein Konto anpassen',
            light: 'Hell',
            dark: 'Dunkel',
            system: 'System',
        },
        delete: {
            title: 'Konto löschen',
            description: 'Konto und alle zugehörigen Daten löschen',
            warning_label: 'Achtung',
            warning:
                'Bitte vorsichtig: Das lässt sich nicht rückgängig machen.',
            button: 'Konto löschen',
            confirm_title: 'Willst du dein Konto wirklich löschen?',
            confirm_text:
                'Wenn dein Konto gelöscht ist, werden alle zugehörigen Daten endgültig gelöscht. Gib dein Passwort ein, um das Löschen zu bestätigen.',
            warning_contractlens:
                'Alle APIs, Versionen, hochgeladenen Dateien und Consumer werden endgültig gelöscht.',
        },
        two_factor: {
            title: 'Zwei-Faktor-Authentifizierung',
            description: 'Zwei-Faktor-Authentifizierung verwalten',
            enabled_text:
                'Bei der Anmeldung wirst du nach einer sicheren, zufälligen PIN gefragt, die du in der TOTP-App auf deinem Telefon findest.',
            disabled_text:
                'Wenn du die Zwei-Faktor-Authentifizierung aktivierst, wirst du bei der Anmeldung nach einer sicheren PIN gefragt. Diese PIN liefert eine TOTP-App auf deinem Telefon.',
            disable: '2FA deaktivieren',
            enable: '2FA aktivieren',
            continue_setup: 'Einrichtung fortsetzen',
            enabled_title: 'Zwei-Faktor-Authentifizierung aktiviert',
            enabled_description:
                'Die Zwei-Faktor-Authentifizierung ist aktiv. Scanne den QR-Code oder gib den Schlüssel in deiner Authenticator-App ein.',
            verify_title: 'Authentifizierungscode prüfen',
            verify_description:
                'Gib den 6-stelligen Code aus deiner Authenticator-App ein',
            setup_title: 'Zwei-Faktor-Authentifizierung aktivieren',
            setup_description:
                'Scanne zum Abschluss den QR-Code oder gib den Schlüssel in deiner Authenticator-App ein',
            manual: 'oder gib den Code manuell ein',
            close: 'Schließen',
            continue: 'Weiter',
            back: 'Zurück',
            error_qr: 'Der QR-Code konnte nicht geladen werden.',
            error_key: 'Der Einrichtungsschlüssel konnte nicht geladen werden.',
            error_codes:
                'Die Wiederherstellungscodes konnten nicht geladen werden.',
            confirm: 'Bestätigen',
        },
        recovery: {
            title: '2FA-Wiederherstellungscodes',
            description:
                'Mit Wiederherstellungscodes erhältst du wieder Zugang, wenn du dein 2FA-Gerät verlierst. Bewahre sie in einem sicheren Passwortmanager auf.',
            show: 'Wiederherstellungscodes anzeigen',
            hide: 'Wiederherstellungscodes verbergen',
            regenerate: 'Codes neu erzeugen',
            list: 'Wiederherstellungscodes',
            loading: 'Wiederherstellungscodes werden geladen',
            hint: 'Jeder Wiederherstellungscode funktioniert genau einmal und wird danach entfernt. Brauchst du mehr, wähle oben „Codes neu erzeugen“.',
        },
        passkeys: {
            title: 'Passkeys',
            description: 'Passkeys für die Anmeldung ohne Passwort verwalten',
            empty_title: 'Noch keine Passkeys',
            empty_text:
                'Füge einen Passkey hinzu, um dich ohne Passwort anzumelden',
            added: 'Hinzugefügt :time',
            device: ':browser auf :os',
            last_used: 'Zuletzt benutzt :time',
            remove: 'Entfernen',
            remove_title: 'Passkey entfernen',
            remove_text:
                'Willst du den Passkey „:name“ wirklich entfernen? Du kannst dich danach nicht mehr damit anmelden.',
            removing: 'Wird entfernt …',
            unsupported: 'Dieser Browser unterstützt keine Passkeys.',
            add: 'Passkey hinzufügen',
            name: 'Name des Passkeys',
            name_placeholder: 'z. B. MacBook Pro, iPhone',
            name_hint: 'Mit dem Namen erkennst du den Passkey später wieder.',
            register: 'Passkey registrieren',
            registering: 'Wird registriert …',
        },
    },
    welcome: {
        head: 'Willkommen',
        login: 'Anmelden',
        dashboard: 'Dashboard',
    },
} as const;

/** Gleiche Struktur mit beliebigen Texten – für en.ts. */
type Texts<T> = {
    readonly [K in keyof T]: T[K] extends string ? string : Texts<T[K]>;
};

export type Messages = Texts<typeof de>;
