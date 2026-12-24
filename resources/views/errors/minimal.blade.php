{{-- Gemeinsame Vorlage aller Fehlerseiten (ersetzt errors::minimal des Frameworks). Bewusst ohne Datenbank,
     Sitzung und JavaScript, damit sie auch dann erscheint, wenn einer dieser Teile ausgefallen ist. --}}
@php
    $code = isset($exception) && method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : 500;
    $key = Lang::has("errors.{$code}") ? $code : ($code >= 500 ? 500 : 404);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{{ __("errors.{$key}.title") }} – ContractLens</title>
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <style>
            :root { color-scheme: light dark; --bg: #fff; --fg: #0a0a0a; --muted: #595959; --line: #e5e5e5; --primary: #4f46e5; --on: #fff; }
            @media (prefers-color-scheme: dark) { :root { --bg: #0a0a0a; --fg: #fafafa; --muted: #a3a3a3; --line: #262626; --primary: #818cf8; --on: #030712; } }
            * { box-sizing: border-box; }
            body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1.5rem; background: var(--bg); color: var(--fg); font: 1rem/1.6 system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; }
            main { width: 100%; max-width: 32rem; border: 1px solid var(--line); border-radius: .75rem; padding: 2rem; }
            .code { margin: 0; color: var(--muted); font: .875rem ui-monospace, Consolas, monospace; }
            h1 { margin: .25rem 0 .75rem; font-size: 1.5rem; line-height: 1.25; }
            p { margin: 0 0 1.5rem; }
            a { display: inline-block; padding: .5rem 1rem; border-radius: .5rem; background: var(--primary); color: var(--on); font-weight: 500; text-decoration: none; }
            a:focus-visible { outline: 3px solid var(--fg); outline-offset: 2px; }
        </style>
    </head>
    <body>
        <main>
            <p class="code">{{ $code }}</p>
            <h1>{{ __("errors.{$key}.title") }}</h1>
            <p>{{ __("errors.{$key}.text") }}</p>
            <a href="/">{{ __('errors.home') }}</a>
        </main>
    </body>
</html>
