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
            hero: {
                title: 'Ein Feld ändert sich – wer bricht?',
                lead: 'ContractLens vergleicht OpenAPI-Versionen, zeigt, welche Consumer von brechenden Änderungen betroffen sind, und liefert ein Release-Urteil – auch für die CI-Pipeline.',
            },
            steps: {
                heading: 'So funktioniert es',
                one: 'API anlegen und die aktuelle OpenAPI-Datei (v1) hochladen',
                two: 'Neue Version (v2) hochladen – der Vergleich startet automatisch',
                three: 'Consumer und ihre genutzten Felder markieren – das Urteil zeigt, wer bricht',
            },
            cards: {
                engine: {
                    title: 'Regelbasierte Diff-Engine',
                    text: '12 feste Regeln erkennen Breaking Changes nach Schweregrad – deterministisch und mit Fixtures getestet.',
                },
                impact: {
                    title: 'Consumer-Impact',
                    text: 'Ein Nutzungsregister je Consumer zeigt, wen eine Änderung wirklich trifft: Impact-Matrix statt langer Diff-Liste.',
                },
                ci: {
                    title: 'Release-Gate für CI',
                    text: 'Ein JSON-Urteil (freigeben, prüfen, blockieren) für deine Pipeline.',
                },
            },
            optional: 'optional',
            screenshot_alt:
                'Impact-Matrix: Zeilen sind Änderungen, Spalten sind Consumer; betroffene Zellen sind markiert.',
            cta: {
                register: 'Registrieren',
                demo: 'Demo ansehen',
                rules: 'Regeln & Begriffe',
            },
        },
        dashboard: {
            title: 'Dashboard',
            heading: 'Deine APIs',
            open_breaking: ':count offene Breaking Changes',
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
            operations: ':count Operationen',
            openapi: 'OpenAPI :version',
            open_comparison_for: 'Vergleich zu :label öffnen',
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
            lead: 'ContractLens vergleicht zwei Versionen einer OpenAPI-Spezifikation mit 12 festen, getesteten Regeln. Ob eine Änderung jemanden trifft, entscheidet das Nutzungsregister der Consumer – nicht eine Schätzung.',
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
            rules_heading: 'Die 12 Regeln',
            rules_lead:
                'Bei R05, R08 und R12 hängt der Schweregrad vom Einzelfall ab, etwa ob ein Typ nur erweitert oder eingeengt wird.',
            limits_heading: 'Grenzen',
            limits: 'Nur interne $ref, kein Swagger 2.0 und keine OpenAPI 3.2. oneOf/anyOf gelten als „unbekannt“. Hinzufügungen werden nicht gemeldet. Nur JSON-Medientypen. Höchstens 2 MB je Datei.',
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
                'Keine der 12 Regeln hat angeschlagen. Neue Operationen, Felder und Statuscodes meldet ContractLens bewusst nicht, weil sie keinen Consumer brechen.',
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
                intro: ':count offene Änderungen betreffen :name:',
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
            copy_option: ':name (:count Einträge)',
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
            version: 'Grundlage: Version :label',
            empty: {
                no_version:
                    'Lade zuerst eine Version hoch, um die Nutzung auszuwählen.',
            },
        },
    },
    poll: {
        stalled:
            'Das dauert ungewöhnlich lange. Läuft der Queue-Worker (`php artisan queue:work`)? Die automatische Aktualisierung ist pausiert.',
        error: 'Der aktuelle Stand konnte nicht abgerufen werden. Die automatische Aktualisierung ist pausiert.',
        retry: 'Erneut prüfen',
    },
    errors: {
        generic: 'Etwas ist schiefgelaufen. Bitte lade die Seite neu.',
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
