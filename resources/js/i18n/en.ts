import type { Messages } from './de';

// English interface texts. Same keys and placeholders as de.ts (checked by the type and by i18n.test.ts).
export const en: Messages = {
    app: {
        name: 'ContractLens',
    },
    common: {
        cancel: 'Cancel',
        save: 'Save',
        saving: 'Saving …',
        delete: 'Delete',
        copy: 'Copy',
        copied: 'Copied',
        copy_failed: 'Could not copy – please select the text manually',
        retry: 'Try again',
        loading: 'Loading …',
        close: 'Close',
        none: '—',
        yes: 'Yes',
        no: 'No',
    },
    nav: {
        dashboard: 'Dashboard',
        apis: 'APIs',
        show_all: 'Show all',
        settings: 'Settings',
        rules: 'Rules & terms',
        main: 'Navigation',
        status: 'System status',
    },
    severity: {
        breaking: 'Breaking',
        potential: 'Potentially breaking',
        compatible: 'Compatible',
        legend: 'Legend',
    },
    verdict: {
        block: 'Block',
        review: 'Review',
        pass: 'Release',
        none: 'No verdict yet',
        banner: {
            block: 'Block – :breaking {breaking|breaking change affects|breaking changes affect} :consumers {consumers|consumer|consumers}',
            review: 'Review – :breaking {breaking|breaking change|breaking changes} without a registered affected consumer, :potential {potential|potential change|potential changes}',
            pass: 'Release – no open breaking changes for registered consumers',
        },
        explain: {
            block: 'Do not roll out before the affected consumers have been adapted – or accept the change and state a reason.',
            review: 'No registered consumer is certain to be affected. Check whether the recorded usage is complete.',
            pass: 'As far as the registered consumers are concerned, this version can be rolled out.',
        },
    },
    rules: {
        R01: {
            title: 'Operation removed',
            sentence:
                'An operation exists in the old version but not in the new one, and its path has no operation left there at all.',
        },
        R02: {
            title: 'Method removed',
            sentence:
                'An operation is missing in the new version, but its path still has at least one other operation there.',
        },
        R03: {
            title: 'New required parameter',
            sentence:
                'An existing operation gains a new query, header or cookie parameter that is required.',
        },
        R04: {
            title: 'Parameter becomes required',
            sentence:
                'An existing parameter was optional and is required in the new version.',
        },
        R05: {
            title: 'Parameter type changed',
            sentence:
                'The type of a parameter, the request body or a request field has changed; a pure widening is compatible.',
        },
        R06: {
            title: 'New required request body field',
            sentence:
                'A field in the request body is new and required, or was optional and is now required.',
        },
        R07: {
            title: 'Response field removed',
            sentence:
                'A response field is missing in the new version although its parent object still exists.',
        },
        R08: {
            title: 'Response field type changed',
            sentence:
                'The type of the response or of a response field has changed; a pure narrowing is compatible.',
        },
        R09: {
            title: 'Response field no longer guaranteed',
            sentence:
                'A response field was required and is optional in the new version.',
        },
        R10: {
            title: 'Enum value removed (request)',
            sentence:
                'An allowed enum value of a parameter or request field is dropped.',
        },
        R11: {
            title: 'New enum value (response)',
            sentence:
                'A response field can return a new enum value; clients with an exhaustive switch may fail on it.',
        },
        R12: {
            title: 'Status code removed',
            sentence:
                'A status code of an operation that still exists is dropped.',
        },
        R13: {
            title: 'Authentication tightened',
            sentence:
                'An operation newly requires authentication, or none of the previous alternatives is sufficient any more; if only some of the alternatives are dropped, this is potentially breaking.',
        },
        R14: {
            title: 'Request constraint tightened',
            sentence:
                'A parameter or request field has a tighter or new limit (length, count, range) or a new or changed pattern or format.',
        },
        R15: {
            title: 'New enum in request',
            sentence:
                'A parameter or request field that used to accept any value now only allows a fixed list of values.',
        },
        R16: {
            title: 'JSON media type removed',
            sentence:
                'A request body or response offered a JSON media type that the new version no longer offers.',
        },
        R17: {
            title: 'Newly deprecated',
            sentence:
                'An operation, parameter or field is newly marked as deprecated; the verdict does not change, but affected consumers see it early.',
        },
        R18: {
            title: 'oneOf/anyOf variant changed',
            sentence:
                'A variant of a oneOf or anyOf has been dropped or changed; which variant a consumer uses is unknown.',
        },
    },
    status: {
        version: {
            pending: 'waiting',
            parsed: 'parsed',
            failed: 'failed',
        },
        comparison: {
            pending: 'waiting',
            running: 'running',
            done: 'done',
            failed: 'failed',
        },
    },
    stepper: {
        label: 'Progress',
        uploaded: 'uploaded',
        parsed: 'parsed',
        compared: 'compared',
        not_needed: 'not needed (first version)',
        state: {
            done: 'done',
            active: 'in progress',
            error: 'error',
            waiting: 'open',
            skipped: 'not needed',
        },
    },
    components: {
        ui: {
            breadcrumb: 'Breadcrumb navigation',
            more: 'More',
            close: 'Close',
            sidebar: 'Navigation',
            sidebar_description: 'Shows the navigation on small screens.',
            toggle_sidebar: 'Show or hide the sidebar',
            loading: 'Loading',
        },
        dropzone: {
            label: 'Choose file',
            hint: 'Drop a file here or choose one (.json, .yaml, .yml, max. 2 MB)',
            selected: 'Selected: :name',
        },
        code_block: {
            before: 'Before',
            after: 'After',
        },
        ci_snippet: {
            title: 'Use it in your CI pipeline',
            copy: 'Copy CI call',
            lead: 'Checks a new specification against the latest version of this API and returns the verdict as JSON. Nothing is stored. Create the token under',
            tokens_link: 'Settings → CI tokens.',
            exit: 'The pipeline fails if the call fails (token, file, limit) or if the verdict is “block”. Without `set -e` in your CI script, check the exit code of both commands.',
        },
        confirm: {
            title: 'Are you sure?',
        },
        skeleton: 'Loading …',
    },
    pages: {
        welcome: {
            head: 'ContractLens – find breaking changes and the consumers they affect',
            meta: 'ContractLens compares two versions of an OpenAPI specification, finds breaking changes with 18 fixed rules and shows which consumers they hit – with a release verdict for the app and for CI.',
            skip: 'Skip to content',
            nav: 'Main navigation',
            hero: {
                eyebrow: 'OpenAPI 3.0 and 3.1 · JSON and YAML',
                title: 'One field changes – who breaks?',
                lead: 'ContractLens compares two versions of your OpenAPI specification, finds breaking changes with 18 fixed rules and shows which consumers they really hit. The result is a release verdict – in the app and as JSON for your CI pipeline.',
                note: 'Deterministic rules instead of guesswork – every finding names the rule, the location and who is affected.',
            },
            mock: {
                hero_title: 'Order Service · Comparison v1 → v2',
                parsed: 'parsed',
                compared: 'compared',
                uploaded: 'uploaded',
                first_version: 'first version – no comparison needed',
                change: 'Change',
                more: '+ :count more {count|change|changes}',
                affected: ':severity for :name',
                not_affected: 'does not affect :name',
                openapi_meta: 'OpenAPI 3.0.3 · 3 operations',
                validation_note:
                    'Invalid files are rejected – with the line or path of the error.',
                consumer: 'Consumer',
                tree_checked: 'used',
                tree_mixed: 'partly used',
                tree_unchecked: 'not used',
                usage_note:
                    'Matching works segment by segment: price does not match priceNet.',
                ci_label: 'Response of the CI endpoint (excerpt)',
            },
            problem: {
                eyebrow: 'Why',
                title: 'Diff lists are long. The question is shorter.',
                lead: 'Before a release, not every change matters. What matters is: who is affected, and can this version ship?',
                before: {
                    title: 'Without usage data',
                    text: 'A classic diff reports every change equally loudly – even those nobody uses. Finding out whether a team is affected remains manual work.',
                },
                lens: {
                    title: 'With a usage register',
                    text: 'For each consumer, the register holds which operations and fields it uses. ContractLens matches every change against it.',
                },
                after: {
                    title: 'Result',
                    text: 'An impact matrix and a clear verdict: release, review or block – with a reason for every change.',
                },
            },
            workflow: {
                eyebrow: 'How it works',
                heading: 'From specification to release verdict',
                lead: 'Four steps that you will find in the app exactly like this. Shown here is the bundled “Order Service” demo.',
                progress: 'Steps of the workflow',
                goto: 'Go to step :n: :title',
                upload: {
                    kicker: 'Upload',
                    title: 'Upload two versions',
                    text: 'Upload a file or paste text – OpenAPI 3.0 or 3.1, JSON or YAML. Internal $refs are resolved. Every new version is automatically compared with the previous one.',
                    window: 'Order Service · Versions',
                },
                diff: {
                    kicker: 'Compare',
                    title: '18 rules find what breaks',
                    text: 'A deterministic engine checks operations, parameters, request and response fields, enum values and status codes. Every change gets a rule and a severity: breaking, potentially breaking or compatible.',
                    window: 'Order Service · Diff v1 → v2',
                },
                usage: {
                    kicker: 'Assign',
                    title: 'Mark the usage of each consumer',
                    text: 'For every team, app or service you pick the operations and fields it uses in a tree – with keyboard support and search. That way only what somebody really uses counts.',
                    window: 'Edit consumer · Usage',
                },
                verdict: {
                    kicker: 'Decide',
                    title: 'A verdict for release and CI',
                    text: 'The impact matrix shows which change hits whom. The verdict follows from it – visible in the app and as the JSON response of the CI endpoint, so the pipeline stops on “Block”.',
                    window: 'Order Service · Impact v1 → v2',
                },
            },
            outcomes: {
                eyebrow: 'Results',
                heading: 'What you end up with',
                lead: 'Everything from the same comparison – no copying between tools.',
                changelog: {
                    title: 'Changelog as Markdown',
                    text: 'Grouped by severity, with the verdict and affected consumers – to download or copy.',
                },
                ci: {
                    title: 'Release gate in the pipeline',
                    text: 'One token per API, one call with the new specification. The response contains the verdict; the specification is not stored.',
                },
                accept: {
                    title: 'Accept on purpose',
                    text: 'Is a change intended? Accept it with a reason – only for this comparison, visible in the changelog.',
                    label: 'Reason:',
                    example: 'No consumer evaluates the 404 case.',
                },
                ai: {
                    title: 'Migration note per consumer',
                    text: 'Optional, and switched on per API. The default is rule-based text without any network access; a local language model (Ollama) is possible and is labelled as an AI suggestion.',
                    summary: '2 changes affect this consumer.',
                },
            },
            trust: {
                eyebrow: 'Trust',
                heading: 'What happens to your specifications',
                lead: 'Only properties that are implemented and tested in the code – and honest limits.',
                private: {
                    title: 'Stored privately',
                    text: 'Uploaded specifications are stored outside the public web directory under a random name.',
                },
                isolation: {
                    title: 'For your account only',
                    text: 'Every API belongs to exactly one account. Other people’s data cannot be accessed – not even by guessing addresses.',
                },
                logs: {
                    title: 'Logs without content',
                    text: 'Only IDs and metrics from an allow list are logged, never content from specifications.',
                },
                tokens: {
                    title: 'Hashed CI tokens',
                    text: 'Tokens are stored only as a hash and shown in plain text exactly once.',
                },
                ai: {
                    title: 'AI only with opt-in',
                    text: 'Migration notes are off by default and run without network access. Consumer names are never sent to a language model.',
                },
                deterministic: {
                    title: 'Traceable rules',
                    text: '18 fixed rules with fixture tests. Same input, same result – every finding can be explained.',
                },
                export: {
                    title: 'Export and deletion',
                    text: 'You can export all your data; deleting the account also removes the files.',
                },
                fonts: {
                    title: 'No third-party resources',
                    text: 'No web fonts and no CDNs – the interface loads nothing from other servers.',
                },
                limits: {
                    heading: 'Deliberate limits',
                    refs: 'Internal $refs only, no external files',
                    versions: 'No Swagger 2.0 and no OpenAPI 3.2',
                    combinators: 'oneOf and anyOf are treated as “unknown”',
                    additions:
                        'Additions (new operation, new optional field) are not reported',
                    media: 'JSON media types only',
                },
            },
            final: {
                title: 'Ship the next release with certainty',
                text: 'Create an account, upload two versions and see who a change hits. No file at hand? You can insert the “Order Service” example right on the upload page.',
                text_demo:
                    'The demo signs you in with the ready-made “Order Service” API – no registration needed.',
                text_user: 'Back to your APIs and comparisons.',
            },
            footer: {
                tagline: 'ContractLens – breaking change radar for OpenAPI.',
                nav: 'Footer',
            },
            optional: 'optional',
            cta: {
                register: 'Create account',
                demo_loading: 'Preparing the demo …',
                demo_note:
                    'The button creates your own demo account, which is deleted after 24 hours. No registration, no email address.',
                demo: 'Try the demo',
                rules: 'Rules & terms',
                dashboard: 'Go to dashboard',
            },
        },
        status: {
            title: 'System status',
            description:
                'Is everything that works in the background running? Analysis, comparison and AI notes need a queue worker; the scheduler cleans up stuck comparisons.',
            refresh: 'Refresh',
            refreshing: 'Refreshing …',
            auto: 'Refreshes every 10 seconds, for 5 minutes at most.',
            auto_stopped:
                'Automatic refresh is paused. Use “Refresh” to reload.',
            checked_at: 'As of: :time',
            overall: {
                ok: 'All systems normal',
                warning: 'Degraded',
                error: 'Disrupted',
            },
            level: {
                ok: 'OK',
                warning: 'Warning',
                error: 'Error',
            },
            never: 'never',
            ago: ':duration ago',
            duration: {
                seconds: ':count s',
                minutes: ':count min',
                hours: ':count h',
                days: ':count d',
            },
            command_label: 'Command',
            worker: {
                title: 'Queue worker',
                value: 'Last seen: :when',
                sync: 'Synchronous queue: jobs run directly in the request, no worker is needed.',
                ok: 'The worker is processing the queue.',
                warning:
                    'No sign of life for more than 2 minutes. Nothing is waiting right now, but new uploads will not be processed.',
                error: 'Jobs are waiting but no worker responds. Analyses and comparisons are stuck.',
                action: 'Start the worker in a separate terminal:',
            },
            scheduler: {
                title: 'Scheduler',
                value: 'Last seen: :when',
                ok: 'The scheduler is running and regularly cleans up stuck comparisons.',
                warning:
                    'No sign of life for more than 2 minutes. Stuck comparisons are not cleaned up automatically.',
                action: 'Start the scheduler in a separate terminal:',
            },
            pending: {
                title: 'Waiting jobs',
                value: ':count waiting',
                oldest: 'oldest for :duration',
                none: 'No jobs in the queue.',
                ok: 'The queue is being processed quickly.',
                warning: 'Jobs have been waiting for more than a minute.',
                error: 'Jobs have been waiting for more than 5 minutes. Is the worker running?',
                action: 'Start or restart the worker:',
            },
            failed: {
                title: 'Failed jobs',
                value: ':count failed',
                unknown: 'Number not available',
                ok: 'No failed jobs.',
                warning:
                    'Details are only available in the console, not here. You can clear the list after checking it.',
                action: 'View and clean up:',
            },
            banner: {
                title: 'Background jobs are waiting',
                text: 'No queue worker has responded for more than 2 minutes. Analyses and comparisons are not being processed.',
                link: 'View system status',
            },
        },
        dashboard: {
            title: 'Dashboard',
            heading: 'Your APIs',
            open_breaking: ':count open breaking {count|change|changes}',
            affected_consumers:
                ':count {count|consumer|consumers} affected (breaking or potential)',
            open_breaking_total: 'Open breaking changes in total: :count',
            no_version: 'No version yet',
            create: 'Create API',
            empty: {
                title: 'No API yet',
                description:
                    'Three steps to a release verdict: create an API and upload v1, upload v2, then mark consumers and their usage. You can insert an example (Order Service) right on the upload page.',
                action: 'Create your first API',
            },
        },
        api_create: {
            title: 'Create API',
            name: 'Name',
            description: 'Description (optional)',
            submit: 'Create',
        },
        api: {
            ai_opt_in: {
                label: 'Allow AI notes (opt-in)',
                help: 'Allows only the structured changes (rule, location, before/after) to be processed for migration notes. The default is a local generator without network access.',
            },
            upload: 'Upload version',
            add_consumer: 'Add consumer',
            tabs: {
                label: 'Sections of the API',
                versions: 'Versions',
                consumers: 'Consumers',
                latest: 'Latest comparison',
            },
            timeline: 'Versions, newest first',
            uploaded_at: 'uploaded on :date',
            operations: ':count {count|operation|operations}',
            openapi: 'OpenAPI :version',
            open_comparison_for: 'Open comparison for :label',
            worker_hint_demo:
                'The analysis is taking a little longer than usual. You can leave this page open, it refreshes by itself.',
            worker_hint:
                'The analysis has been waiting for more than 30 seconds. Is the queue worker running? (`php artisan queue:work`)',
            empty: {
                versions: 'No version yet – upload v1.',
                second_version: 'No second version yet – upload v2 to compare',
                second_version_hint:
                    'ContractLens automatically compares every new version with the previous one and shows what breaks.',
                consumers: 'No consumers yet – define who uses this API.',
                consumers_hint:
                    'A consumer is a team, an app or a service that calls this API. Once you mark which operations and fields it uses, ContractLens shows exactly who a change hits.',
                latest: 'No comparison yet.',
            },
            consumer_table: {
                caption: 'Consumers of this API',
                no_usage: 'no usage recorded',
                name: 'Name',
                contact: 'Contact',
                usages: 'Usages',
                actions: 'Actions',
                edit: 'edit',
            },
            consumer_form: {
                name: 'Consumer name',
                contact: 'Contact note (optional)',
                submit: 'Add consumer',
            },
            latest: {
                heading: 'Comparison :base → :target',
                open: 'Open comparison',
                impact: 'Impact matrix',
            },
        },
        upload: {
            title: 'Upload version',
            label: 'Label',
            mode: 'Input type',
            mode_file: 'File',
            mode_text: 'Paste text',
            text: 'Specification (JSON or YAML)',
            submit: 'Upload',
            submitting: 'Checking …',
            errors: 'Errors in the specification',
            too_large: 'The file is larger than 2 MB.',
            example: 'No file at hand?',
            example_v1: 'Insert example v1',
            example_v2: 'Insert example v2',
            mode_hint:
                'No file of your own? Choose “Paste text” and load the “Order Service” example (v1, then v2).',
        },
        rules: {
            title: 'Rules & terms',
            lead: 'ContractLens compares two versions of an OpenAPI specification with 18 fixed, tested rules. Whether a change hits anyone is decided by the consumers’ usage register – not by an estimate.',
            back_app: 'Back to the app',
            back_home: 'To the home page',
            verdict_heading: 'Release verdict',
            verdict: {
                block: 'At least one open breaking change hits a registered consumer – or there are no consumers at all and at least one breaking change.',
                review: 'Breaking changes without a registered affected consumer, or a potentially breaking change hits a consumer (without consumers: any potentially breaking change).',
                pass: 'No open change breaks a registered consumer.',
            },
            terms_heading: 'Terms',
            terms: {
                consumer: {
                    title: 'Consumer',
                    text: 'A team, an app or a service that calls the API – for example “Web-Shop” or “Mobile-App”.',
                },
                usage: {
                    title: 'Usage',
                    text: 'The operations and fields that a consumer actually uses. A marked parent includes everything below it.',
                },
                impact: {
                    title: 'Impact',
                    text: 'Request and operation changes hit everyone who uses the operation; response changes only those who use the field (or one of its parents).',
                },
                accept: {
                    title: 'Accept',
                    text: 'Exclude a change that has been agreed with the consumer, stating a reason. It stays visible but no longer counts towards the verdict in this comparison – in CI it still does.',
                },
            },
            rules_heading: 'The 18 rules',
            rules_lead:
                'For R05, R08, R12 and R13 the severity depends on the individual case, for example whether a type is only widened or narrowed. R17 is only a notice and does not change the verdict.',
            limits_heading: 'Limits',
            limits: 'Internal $refs only, no Swagger 2.0 and no OpenAPI 3.2. oneOf/anyOf are compared only by their variants, not field by field. Additions are not reported. JSON media types only. At most 2 MB per file.',
        },
        comparison: {
            title: 'Comparison',
            heading: 'Comparison :base → :target',
            filter: 'Filter',
            severity_filter: 'Severity',
            consumer_filter: 'Consumer',
            all_consumers: 'all',
            empty: 'No changes found',
            filtered_empty: 'No changes for this filter',
            affected: 'Affected consumers',
            no_affected: 'no registered consumer',
            count: ':count {count|change|changes}',
            open_impact: 'Impact matrix',
            download_changelog: 'Download changelog',
            accept: 'Accept',
            accepted: 'Accepted',
            unaccept: 'Undo',
            accept_title: 'Accept change',
            accept_description:
                'Accepted means: agreed with the affected consumer. The change stays visible but no longer counts towards the verdict, in this comparison only.',
            reason: 'Reason',
            accepted_on: 'accepted on :date',
            retry: 'Restart',
            retrying: 'Starting …',
            unused_consumers:
                'No usage has been recorded for these consumers yet – they can therefore never show up as affected, and the verdict looks safer than it is:',
            empty_hint:
                'None of the 18 rules matched. ContractLens deliberately does not report new operations, fields and status codes because they do not break any consumer.',
            rule_filter: 'Rule',
            all_rules: 'all',
            search: 'Search path or field',
            visible_count: ':visible of :total changes visible',
            reset_filter: 'Reset filter',
            rule_link: 'Rule :code explained',
            changelog_preview: 'Changelog preview (Markdown to copy)',
            changelog_error:
                'The changelog could not be loaded. You can still download it.',
        },
        impact: {
            title: 'Impact',
            caption: 'Affected consumers per change (:base → :target)',
            change: 'Change',
            affected: 'affected',
            not_affected: 'not affected',
            only_affected: 'Affected changes only',
            all_changes: 'All changes',
            empty: 'No change affects a registered consumer.',
            no_consumers: 'No consumers yet – define who uses this API.',
            add_consumer: 'Add consumer',
            list_heading: 'Affected changes per consumer',
            brief: {
                copy: 'Brief',
                copy_for: 'Copy brief for :name as Markdown',
                heading: ':api · :base → :target – changes for :name',
                intro: ':count open {count|change affects|changes affect} :name:',
                none: 'No open changes affect :name.',
                source: 'Created with ContractLens – rule-based, without AI.',
            },
            note: {
                heading: 'Migration notes',
                request: 'Migration note',
                request_for: 'Create migration note for :name',
                title: 'Migration note for :name',
                pending: 'Creating …',
                fallback: 'AI note not available – standard texts',
                ready: 'The migration note for :name is ready.',
                ai_badge:
                    'AI suggestion – not verified. The changes found by the diff engine are authoritative.',
                origin: 'Source: language model :model',
                origin_templates:
                    'Source: rule-based standard texts (no language model)',
            },
        },
        consumer: {
            title: 'Edit consumer',
            name: 'Name',
            contact: 'Contact note',
            usage: 'Usage',
            usage_hint:
                'Select the operations and fields this consumer uses. A selected node covers all its children.',
            tree_label: 'Select usage',
            search: 'Search usage (press /)',
            search_results: 'Search results',
            search_truncated: 'There are more results – please refine.',
            search_none: 'No results',
            to_impact: 'To the impact matrix',
            orphans: {
                title: 'Usage without a match',
                text: 'These stored entries no longer exist in version :label – the operation or field was probably removed or renamed. Remove them or pick the new location in the tree.',
                remove: 'Remove',
                remove_for: 'Remove :prefix from usage',
            },
            copy_from: 'Copy usage from',
            copy_option: ':name (:count {count|entry|entries})',
            copy_apply: 'Apply',
            copy_done: 'Usage of :name copied – confirm with “Save”.',
            unsaved: 'Unsaved changes',
            search_error:
                'Search is not available right now. Please try again in a moment.',
            selected: ':count selected',
            save: 'Save',
            delete: 'Delete consumer',
            delete_confirm:
                'The consumer and its usage will be deleted. Verdicts will be recalculated.',
            load_error: 'The nodes could not be loaded.',
            load_more: 'Load more',
            load_more_count: 'Load more (:shown of :total shown)',
            load_more_done:
                ':count more {count|entry|entries} loaded, :shown of :total shown.',
            version: 'Based on version :label',
            empty: {
                no_version: 'Upload a version first to select the usage.',
            },
        },
        usage_list: {
            import: {
                heading: 'Import as a list',
                hint: 'One location per line, e.g. “GET /orders/{orderId} › response.200.items[].price”. You can use “>” instead of “›”. Empty lines and lines starting with # are ignored. At most :max entries.',
                label: 'List of used locations',
                mode: 'Mode',
                mode_add: 'add to selection',
                mode_replace: 'replace selection',
                submit: 'Resolve list',
                submitting: 'Resolving …',
                too_many:
                    'The list has :count entries, at most :max are allowed.',
                empty: 'The list is empty.',
                error: 'The list could not be resolved. Please try again in a moment.',
                result: 'Added to the selection: :count (version :label) – confirm with “Save”.',
                result_none:
                    'No line matches version :label. The selection is unchanged.',
                unknown: 'Not found in version :label (not added):',
                invalid: 'Not a valid location format (not added):',
                line: 'Line :line',
            },
            export: {
                heading: 'Export as a list',
                hint: 'Stored usage in display format, one location per line – to pass on to the consumer team.',
                label: 'Stored usage as text',
                empty: 'No usage stored yet.',
                download: 'Download as .txt',
            },
            confirm: {
                button: 'Confirm usage unchanged',
                never: 'The usage has never been confirmed.',
                at: 'Last confirmed :days {days|day|days} ago.',
                today: 'Confirmed today.',
                stale_hint:
                    'Check with the consumer team whether the usage is still correct, then confirm or adjust it.',
            },
            stale: {
                never: 'Usage never confirmed',
                days: 'Usage not confirmed for :days {days|day|days}',
                hint: 'The usage of these consumers has not been confirmed in the last :days {days|day|days}. The verdict relies on it – check whether it is still correct:',
                item_never: ':name (never confirmed)',
                item_days: ':name (:days {days|day|days} ago)',
            },
        },
        acceptances: {
            opt_in: {
                label: 'Carry acceptances over to later comparisons and CI',
                help: 'Off (default): an acceptance only applies to the comparison it was made in, and the CI check counts every change as open. On: an accepted change counts as accepted in all comparisons of this API and in the CI check as long as rule, location and before/after stay the same – until it expires or you revoke it.',
            },
            heading: 'Carried-over acceptances',
            description:
                'These acceptances are carried over to later comparisons and the CI check.',
            inactive:
                'Carrying over is switched off – these acceptances currently have no effect.',
            empty: 'No active acceptances. Accept a change in a comparison to see it here.',
            caption: 'Active carried-over acceptances',
            change: 'Change',
            reason: 'Reason',
            valid: 'Valid',
            carried: 'Carried over',
            actions: 'Actions',
            until: 'until :date',
            never: 'no expiry',
            carried_count: 'in :count {count|comparison|comparisons}',
            revoke: 'Revoke',
            revoke_label: '(acceptance for :location)',
            revoke_title: 'Revoke carried-over acceptance?',
            revoke_text:
                'The acceptance will then no longer apply to other comparisons or the CI check. Carried-over acceptances are reopened and verdicts recalculated. The direct acceptance in the original comparison remains.',
            badge: 'Carried over',
            badge_hint: 'Carried over from an earlier comparison',
            badge_until:
                'Carried over from an earlier comparison, valid until :date',
            badge_never: 'Carried over from an earlier comparison, no expiry',
            expiry_label: 'Validity for later comparisons and CI',
            expiry_30: '30 days',
            expiry_90: '90 days',
            expiry_never: 'no expiry',
            accept_description:
                'Accepted means: agreed with the affected consumer. Because carrying over is switched on for this API, the acceptance also applies to later comparisons and the CI check as long as the change stays the same.',
            unaccept_carried: 'Revoke carry-over',
            unaccept_carried_text:
                'This acceptance comes from an earlier comparison. If you revoke it, it no longer applies to any comparison of this API or to the CI check. The direct acceptance in the original comparison remains.',
        },
    },
    poll: {
        stalled_demo:
            'This is taking unusually long. Automatic refresh is paused – check again in a minute.',
        stalled:
            'This is taking unusually long. Is the queue worker running (`php artisan queue:work`)? Automatic refresh is paused.',
        error: 'The current state could not be loaded. Automatic refresh is paused.',
        retry: 'Check again',
    },
    language: 'Language',
    errors: {
        generic: 'Something went wrong. Please reload the page.',
        forbidden: 'You do not have permission to do this.',
        not_found: 'This content no longer exists.',
        expired: 'Your session has expired. Please reload the page.',
        rate_limited: 'Too many requests. Please wait a minute and try again.',
        server: 'The server reported an error. Please try again in a moment.',
        offline:
            'The server cannot be reached. Check your connection and try again.',
    },
    legal: {
        source: 'Source code on GitHub',
        email: 'Email',
        phone: 'Phone',
        incomplete: 'The operator’s details have not been completed yet.',
        placeholder: {
            name: '[Name]',
            street: '[Street and number]',
            city: '[Postal code and city]',
            email: '[Email address]',
        },
        imprint: {
            title: 'Legal notice',
            operator: 'Operator',
            notice: {
                title: 'Note',
                text: 'ContractLens is a non-commercial reference project. Its results are based on fixed rules and the uploaded specifications and do not replace your own review before a release.',
            },
        },
        privacy: {
            title: 'Privacy',
            operator: 'Controller',
            summary: {
                title: 'In short',
                text: 'This site uses no tracking, no advertising and no content from other servers. The demo works without giving a name or email address.',
            },
            visit: {
                title: 'When you visit the site',
                text: 'On each visit the server processes technically necessary data: IP address, time, requested address and browser identifier. The IP address is also used to limit the number of requests and is stored in the session together with the browser identifier for as long as the session exists. The legal basis is the legitimate interest in secure operation (Art. 6(1)(f) GDPR).',
            },
            cookies: {
                title: 'Cookies',
                text: 'Only cookies needed for the site to work are set: session and protection against forged requests, “Stay logged in” if you choose it, and your choice of language, appearance and sidebar. That is why there is no consent dialog.',
            },
            demo: {
                title: 'Demo account',
                text: '“Try the demo” creates a separate account with a random address and sample data. It is deleted after 24 hours together with everything you add to it, at the latest as soon as the application runs again after that. If the demo is full, an unused account may be removed earlier.',
            },
            account: {
                title: 'Your own account',
                text: 'If registration is enabled, your name, email address and hashed password are stored until you delete the account (Art. 6(1)(b) GDPR). In the settings you can export your data and delete the account yourself.',
            },
            uploads: {
                title: 'Uploaded specifications',
                text: 'Specifications are stored in order to compare them and are visible only in your own account. Logs do not contain any of their content. Please do not upload confidential files or personal data to the public demo.',
            },
            hosting: {
                title: 'Hosting',
                text: 'The application and database run at hosting providers that process the data on our behalf. Access from countries outside the EU cannot be ruled out.',
            },
            rights: {
                title: 'Your rights',
                text: 'You have the right to access, rectification, erasure, restriction of processing, data portability and objection. Please write to the email address above. You can also lodge a complaint with a data protection supervisory authority.',
            },
        },
    },
    demo: {
        banner_title: 'Demo account',
        banner_text:
            'Try everything – upload, compare, add consumers. This account and all its data will be deleted automatically on :date. Account details and password cannot be changed here.',
        settings_locked:
            'This is a demo account: name, email and password cannot be changed, and it will be deleted automatically. You can still download an export of your data.',
    },
    auth: {
        email: 'Email address',
        email_placeholder: 'name@example.com',
        password: 'Password',
        password_confirm: 'Confirm password',
        name: 'Name',
        name_placeholder: 'Full name',
        show_password: 'Show password',
        hide_password: 'Hide password',
        login: {
            head: 'Log in',
            title: 'Log in to your account',
            description: 'Enter your email address and password to log in',
            forgot: 'Forgot your password?',
            remember: 'Stay logged in',
            submit: 'Log in',
            no_account: 'No account yet?',
            demo: 'Start the demo without registering',
            signup: 'Sign up',
        },
        register: {
            head: 'Sign up',
            title: 'Create an account',
            description: 'Enter your details to create an account',
            submit: 'Create account',
            have_account: 'Already have an account?',
            login: 'Log in',
        },
        confirm: {
            title: 'Confirm password',
            description:
                'This is a protected area. Please confirm your password before you continue.',
            passkey: 'Confirm with passkey',
            passkey_loading: 'Confirming …',
            separator: 'Or confirm with password',
            submit: 'Confirm password',
        },
        forgot: {
            title: 'Forgot password',
            description: 'Enter your email address to receive a reset link',
            submit: 'Send reset link',
            return: 'Or go back to',
            login: 'log in',
        },
        reset: {
            title: 'Reset password',
            description: 'Please enter your new password below',
            email: 'Email',
            submit: 'Reset password',
        },
        two_factor: {
            head: 'Two-factor authentication',
            recovery_title: 'Recovery code',
            recovery_description:
                'Confirm access to your account with one of your emergency recovery codes.',
            recovery_toggle: 'log in with an authentication code',
            code_title: 'Authentication code',
            code_description: 'Enter the code from your authenticator app.',
            code_toggle: 'log in with a recovery code',
            recovery_placeholder: 'Enter recovery code',
            continue: 'Continue',
            or: 'or you can ',
        },
        passkey: {
            sign_in: 'Log in with passkey',
            loading: 'Checking …',
            or_email: 'Or continue with email',
        },
    },
    user_menu: {
        settings: 'Settings',
        logout: 'Log out',
    },
    settings: {
        tokens: {
            title: 'CI tokens',
            description:
                'Tokens for the CI endpoint, one API each. The plain text is shown only once; only a hash is stored.',
            api: 'API',
            name: 'Name',
            name_placeholder: 'e.g. GitHub Actions',
            create: 'Create token',
            new_title: 'New token',
            only_now: 'Only shown now.',
            created: 'Created',
            last_used: 'Last used',
            status: 'Status',
            active: 'active',
            revoked: 'revoked',
            revoke: 'Revoke',
            revoke_confirm:
                'The token “:name” becomes invalid immediately. Pipelines that use it will then receive 401.',
            no_apis: 'Create an API first.',
            expiry: {
                label: 'Lifetime',
                option_30: '30 days',
                option_90: '90 days (default)',
                option_180: '180 days',
                option_never: 'No expiry',
                column: 'Expires',
                never: 'never',
                expired: 'expired',
                expiring_soon: 'expires soon',
                expiring_hint:
                    'At least one active token expires within 14 days. Rotate it in time and store the new token in the pipeline; after a rotation, the old one expires after 24 hours.',
                rotate: 'Rotate',
                rotate_title: 'Rotate token?',
                rotate_confirm:
                    'A new token with the same lifetime is created for “:name” and shown once. The old token remains valid for another 24 hours so that you can replace it in the pipeline.',
                never_warning:
                    'Tokens without expiry stay valid until you revoke them. A token leaked in CI logs could be used permanently.',
            },
        },
        title: 'Settings',
        description: 'Manage your profile and account',
        nav: {
            label: 'Settings',
            profile: 'Profile',
            security: 'Security',
            appearance: 'Appearance',
            tokens: 'CI tokens',
        },
        profile: {
            head: 'Profile settings',
            title: 'Profile',
            description: 'Change your name and email address',
            save: 'Save',
        },
        export: {
            title: 'Export data',
            description:
                'Download all your APIs, versions (including the specification text), consumers and comparisons as JSON.',
            button: 'Export data (JSON)',
        },
        security: {
            head: 'Security settings',
            title: 'Change password',
            description:
                'Use a long, random password to keep your account secure',
            current: 'Current password',
            new: 'New password',
            confirm: 'Confirm password',
            save: 'Save',
        },
        appearance: {
            head: 'Appearance',
            title: 'Appearance',
            description: 'Adjust the appearance for your account',
            light: 'Light',
            dark: 'Dark',
            system: 'System',
        },
        delete: {
            title: 'Delete account',
            description: 'Delete your account and all associated data',
            warning_label: 'Warning',
            warning: 'Please be careful: this cannot be undone.',
            button: 'Delete account',
            confirm_title: 'Do you really want to delete your account?',
            confirm_text:
                'Once your account is deleted, all associated data is permanently deleted. Enter your password to confirm the deletion.',
            warning_contractlens:
                'All APIs, versions, uploaded files and consumers will be permanently deleted.',
        },
        two_factor: {
            title: 'Two-factor authentication',
            description: 'Manage two-factor authentication',
            enabled_text:
                'When you log in you will be asked for a secure, random PIN, which you can find in the TOTP app on your phone.',
            disabled_text:
                'When you enable two-factor authentication, you will be asked for a secure PIN when you log in. A TOTP app on your phone provides this PIN.',
            disable: 'Disable 2FA',
            enable: 'Enable 2FA',
            continue_setup: 'Continue setup',
            enabled_title: 'Two-factor authentication enabled',
            enabled_description:
                'Two-factor authentication is active. Scan the QR code or enter the key in your authenticator app.',
            verify_title: 'Verify authentication code',
            verify_description:
                'Enter the 6-digit code from your authenticator app',
            setup_title: 'Enable two-factor authentication',
            setup_description:
                'To finish, scan the QR code or enter the key in your authenticator app',
            manual: 'or enter the code manually',
            close: 'Close',
            continue: 'Continue',
            back: 'Back',
            error_qr: 'The QR code could not be loaded.',
            error_key: 'The setup key could not be loaded.',
            error_codes: 'The recovery codes could not be loaded.',
            confirm: 'Confirm',
        },
        recovery: {
            title: '2FA recovery codes',
            description:
                'Recovery codes give you access again if you lose your 2FA device. Keep them in a secure password manager.',
            show: 'Show recovery codes',
            hide: 'Hide recovery codes',
            regenerate: 'Regenerate codes',
            list: 'Recovery codes',
            loading: 'Loading recovery codes',
            hint: 'Each recovery code works exactly once and is then removed. If you need more, choose “Regenerate codes” above.',
        },
        passkeys: {
            title: 'Passkeys',
            description: 'Manage passkeys for logging in without a password',
            empty_title: 'No passkeys yet',
            empty_text: 'Add a passkey to log in without a password',
            added: 'Added :time',
            device: ':browser on :os',
            last_used: 'Last used :time',
            remove: 'Remove',
            remove_title: 'Remove passkey',
            remove_text:
                'Do you really want to remove the passkey “:name”? You will no longer be able to log in with it.',
            removing: 'Removing …',
            unsupported: 'This browser does not support passkeys.',
            add: 'Add passkey',
            name: 'Passkey name',
            name_placeholder: 'e.g. MacBook Pro, iPhone',
            name_hint: 'The name helps you recognise the passkey later.',
            register: 'Register passkey',
            registering: 'Registering …',
        },
    },
    welcome: {
        head: 'Welcome',
        login: 'Log in',
        dashboard: 'Dashboard',
    },
};
