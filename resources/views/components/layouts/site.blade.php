@props(['title' => null, 'header' => true, 'holding' => false])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title ?? config('app.name', 'Laravel') }}</title>

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body {{ $attributes->merge(['class' => 'font-sans']) }}>
        @if ($header)
            <x-site-header />
        @endif

        <main>
            {{ $slot }}
        </main>

        <x-site-footer :holding="$holding" />

        <x-cookie-consent-banner :holding="$holding" />
    </body>
</html>
