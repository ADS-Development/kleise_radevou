{{-- The last call of a page, on the spark's tile: a heading, an optional line under it and the one action to the signup. --}}
        <section class="{{ $class }} site-section" aria-labelledby="{{ $id }}">
            <div class="site-tile mx-2 bg-brand-accent px-5 py-16 sm:mx-4 sm:px-8 sm:py-24">
                @include('site.partials.arcs', ['class' => '-right-32 -bottom-40 w-[36rem] text-brand-ink/20 sm:-right-10'])
                <div class="mx-auto flex max-w-[71rem] flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                    <div class="max-w-3xl">
                        <h2 id="{{ $id }}" class="{{ $class }}-line text-[2.5rem] leading-[1.04] font-semibold tracking-[-0.045em] sm:text-6xl">{{ $heading }}</h2>
@if (($body ?? null) !== null)
                        <p class="{{ $class }}-body mt-5 max-w-xl text-lg leading-relaxed">{{ $body }}</p>
@endif
                    </div>
                    <p><a href="{{ $signup }}" class="site-button {{ $button }} bg-brand-ink hover:bg-black">{{ $action }}</a></p>
                </div>
            </div>
        </section>
