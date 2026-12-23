<x-layouts.site title="Privacy · OOF!" class="privacy-page">
    <div class="privacy">
        <img
            src="{{ Vite::asset('resources/images/ui/footprints-race-gag.png') }}"
            alt=""
            aria-hidden="true"
            class="privacy-footprints"
            width="1665"
            height="714"
        >

        <nav class="privacy-toc" aria-label="On this page" data-privacy-toc>
            <span class="privacy-toc__title">On this page</span>

            @foreach ($sections as $id => $title)
                <a href="#{{ $id }}" class="privacy-toc__link" data-privacy-toc-link>
                    <span class="privacy-toc__number">{{ $loop->iteration }}</span>{{ $title }}
                </a>
            @endforeach
        </nav>

        @include('privacy.article', ['popup' => false])
    </div>
</x-layouts.site>
