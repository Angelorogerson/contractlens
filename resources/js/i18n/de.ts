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
        retry: 'Erneut versuchen',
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
        main: 'Navigation',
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
            block: 'Blockieren – :breaking Breaking Changes betreffen :consumers Consumer',
            review: 'Prüfen – :breaking Breaking Changes ohne registrierten Betroffenen, :potential potenzielle Änderungen',
            pass: 'Freigeben – keine offenen brechenden Änderungen für registrierte Consumer',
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
        dropzone: {
            label: 'Datei auswählen',
            hint: 'Datei hierher ziehen oder auswählen (.json, .yaml, .yml, max. 2 MB)',
            selected: 'Ausgewählt: :name',
        },
        code_block: {
            before: 'Vorher',
            after: 'Nachher',
        },
        confirm: {
            title: 'Bist du sicher?',
        },
        skeleton: 'Wird geladen …',
    },
    pages: {
        dashboard: {
            title: 'Dashboard',
            heading: 'Deine APIs',
            open_breaking: ':count offene Breaking Changes',
            open_breaking_total: 'Offene Breaking Changes gesamt: :count',
            no_version: 'Noch keine Version',
            create: 'API anlegen',
            empty: {
                title: 'Noch keine API angelegt',
                description:
                    'Lege eine API an und lade ihre OpenAPI-Spezifikation hoch.',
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
            operations: ':count Operationen',
            openapi: 'OpenAPI :version',
            worker_hint:
                'Die Analyse wartet seit über 30 Sekunden. Läuft der Queue-Worker? (`php artisan queue:work`)',
            empty: {
                versions: 'Noch keine Version – lade v1 hoch.',
                second_version:
                    'Noch keine zweite Version – lade v2 hoch, um zu vergleichen',
                consumers:
                    'Noch keine Consumer – lege fest, wer diese API nutzt.',
                latest: 'Noch kein Vergleich vorhanden.',
            },
            consumer_table: {
                caption: 'Consumer dieser API',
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
            count: ':count Änderungen',
            open_impact: 'Impact-Matrix',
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
            selected: ':count ausgewählt',
            save: 'Speichern',
            delete: 'Consumer löschen',
            delete_confirm:
                'Der Consumer und seine Nutzung werden gelöscht. Urteile werden neu berechnet.',
            load_error: 'Die Knoten konnten nicht geladen werden.',
            version: 'Grundlage: Version :label',
            empty: {
                no_version:
                    'Lade zuerst eine Version hoch, um die Nutzung auszuwählen.',
            },
        },
    },
    errors: {
        generic: 'Etwas ist schiefgelaufen. Bitte lade die Seite neu.',
    },
} as const;
