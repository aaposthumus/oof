{{-- One stamp's details as a page, where a spot leads without JavaScript. --}}
<x-layouts.site :title="$spot->stamp['name'].' · Stamp Book '.$year.' · OOF!'" class="stamp-book-page">
    <div class="stamp-book book-stamp">
        <nav class="book-stamp__top" aria-label="Stamp Book">
            <a href="{{ $backUrl }}" class="book-stamp__back">← Stamp Book {{ $year }}</a>
        </nav>

        <h1 class="sr-only">Stamp Book {{ $year }}: {{ $spot->stamp['name'] }}</h1>

        <div class="book-stamp__panel">
            <x-stamp-overlay.book-sheet :spot="$spot" :year="$year" :is-archive="$isArchive" :most-shown="$mostShown" />
        </div>
    </div>
</x-layouts.site>
