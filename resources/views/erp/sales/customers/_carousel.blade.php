{{--
    3D customer carousel: cards sit on a ring and the ring turns as the page scrolls.
    The stage stays pinned (sticky) while the tall track underneath it scrolls past.
--}}
@php
    $gradients = [
        'from-rose-500 via-orange-400 to-amber-300',
        'from-sky-500 via-indigo-500 to-violet-500',
        'from-emerald-500 via-teal-400 to-cyan-300',
        'from-fuchsia-500 via-pink-500 to-rose-400',
        'from-amber-500 via-orange-500 to-red-500',
        'from-blue-600 via-sky-500 to-emerald-400',
    ];
    $status = function ($customer) {
        return match (true) {
            $customer->isAwaitingCustomer() => ['Awaiting customer', 'bg-amber-400'],
            $customer->isPendingApproval() => ['Pending approval', 'bg-amber-400'],
            $customer->isRejected() => ['Rejected', 'bg-red-500'],
            (bool) $customer->is_active => ['Active', 'bg-emerald-400'],
            default => ['Inactive', 'bg-gray-400'],
        };
    };
    $items = $customers->getCollection()->values();
@endphp

@if ($items->isEmpty())
    <div class="rounded-3xl border border-dashed border-gray-300 bg-white px-6 py-16 text-center text-sm text-gray-500">No customers yet.</div>
@else
    <div data-carousel class="relative" style="height: calc({{ max(2, $items->count()) }} * 45vh + 100vh);">
        <div data-carousel-stage class="sticky top-16 h-[calc(100vh-5rem)] overflow-hidden rounded-3xl bg-gray-950">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(60%_50%_at_50%_45%,rgba(255,255,255,0.08),transparent_70%)]"></div>

            {{-- The ring --}}
            <div class="absolute inset-0 flex items-center justify-center" style="perspective: 1600px;">
                <div data-carousel-ring class="relative" style="transform-style: preserve-3d; width: var(--card-w); aspect-ratio: 3 / 4;">
                    @foreach ($items as $i => $customer)
                        @php [$statusLabel, $statusDot] = $status($customer); @endphp
                        <a href="{{ route('sales.show', $customer) }}" data-carousel-item="{{ $i }}"
                           class="group absolute inset-0 block overflow-hidden rounded-2xl shadow-2xl shadow-black/50 ring-1 ring-white/10 transition-[filter] duration-300"
                           style="backface-visibility: hidden;"
                           aria-label="{{ $customer->name ?: 'Customer awaiting details' }}">
                            @if ($customer->photoUrl())
                                <img src="{{ $customer->photoUrl() }}" alt="" class="h-full w-full object-cover" loading="lazy">
                            @else
                                <div class="flex h-full w-full items-center justify-center bg-gradient-to-br {{ $gradients[$i % count($gradients)] }}">
                                    <span class="text-7xl font-light tracking-tight text-white/90 drop-shadow">{{ $customer->name ? strtoupper(mb_substr($customer->name, 0, 1)) : '?' }}</span>
                                </div>
                            @endif
                            <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/70 to-transparent p-4">
                                <div class="flex items-center justify-between gap-2 text-xs text-white/80">
                                    <span class="font-mono">{{ $customer->customer_code ?? '—' }}</span>
                                    <span class="inline-flex items-center gap-1.5"><span class="h-1.5 w-1.5 rounded-full {{ $statusDot }}"></span>{{ $statusLabel }}</span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Details of the card in front --}}
            <div class="absolute inset-x-0 top-0 bg-gradient-to-b from-gray-950 via-gray-950/80 to-transparent px-6 pb-16 pt-16 sm:px-10">
                @foreach ($items as $i => $customer)
                    @php [$statusLabel, $statusDot] = $status($customer); @endphp
                    <div data-carousel-panel="{{ $i }}" @class(['flex flex-wrap items-end justify-between gap-4 transition duration-300', 'hidden' => $i !== 0])>
                        <div class="min-w-0">
                            <p class="text-xs uppercase tracking-[0.2em] text-white/50">{{ \App\Services\MasterData::label('customer_type', $customer->customer_type) }}@if ($customer->city) · {{ $customer->city }}@endif</p>
                            <h2 class="mt-1 truncate text-4xl font-light tracking-tight text-white sm:text-5xl">
                                {{ $customer->isAwaitingCustomer() ? 'Waiting for customer to fill in' : $customer->name }}
                            </h2>
                            <p class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-white/60">
                                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full {{ $statusDot }}"></span>{{ $statusLabel }}</span>
                                @if ($customer->email)<span>{{ $customer->email }}</span>@endif
                                @if ($customer->phone)<span>{{ $customer->phone }}</span>@endif
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            @can('sales.manage')
                                @if ($customer->isPendingApproval())
                                    <a href="{{ route('sales.review', $customer) }}" class="rounded-full border border-white/30 px-4 py-2 text-sm font-medium text-white transition hover:bg-white/10">Review</a>
                                @elseif ($customer->isAwaitingCustomer())
                                    <a href="{{ route('sales.invite.show', $customer) }}" class="rounded-full border border-white/30 px-4 py-2 text-sm font-medium text-white transition hover:bg-white/10">QR Code</a>
                                @endif
                            @endcan
                            <a href="{{ route('sales.show', $customer) }}" class="rounded-full bg-white px-5 py-2 text-sm font-semibold text-gray-900 transition hover:bg-gray-100">View customer</a>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Counter and arrows --}}
            <div class="absolute left-6 top-6 text-sm text-white/60 sm:left-10">
                <span data-carousel-index class="font-medium text-white">01</span> / {{ str_pad($items->count(), 2, '0', STR_PAD_LEFT) }}
                <span class="ml-3 hidden text-white/40 sm:inline">Scroll to browse</span>
            </div>
            <div class="absolute right-6 top-6 flex gap-2 sm:right-10">
                <button type="button" data-carousel-prev class="flex h-10 w-10 items-center justify-center rounded-full border border-white/20 text-white transition hover:bg-white/10 disabled:opacity-30" aria-label="Previous customer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                </button>
                <button type="button" data-carousel-next class="flex h-10 w-10 items-center justify-center rounded-full border border-white/20 text-white transition hover:bg-white/10 disabled:opacity-30" aria-label="Next customer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                </button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const root = document.querySelector('[data-carousel]');
            if (!root) return;

            const stage = root.querySelector('[data-carousel-stage]');
            const ring = root.querySelector('[data-carousel-ring]');
            const items = [...root.querySelectorAll('[data-carousel-item]')];
            const panels = [...root.querySelectorAll('[data-carousel-panel]')];
            const counter = root.querySelector('[data-carousel-index]');
            const prev = root.querySelector('[data-carousel-prev]');
            const next = root.querySelector('[data-carousel-next]');
            const count = items.length;
            const step = 360 / Math.max(count, 12); // degrees between neighbouring cards
            const STICKY_TOP = 64; // matches the stage's `top-16`
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            let radius = 0;
            let current = 0; // eased rotation progress, in cards
            let target = 0;
            let active = -1;
            let frame = null;

            function layout() {
                const width = Math.min(window.innerWidth < 768 ? window.innerWidth * 0.6 : window.innerWidth * 0.22, 340);
                ring.style.setProperty('--card-w', width + 'px');
                const gap = width * 0.35;
                radius = (width / 2) / Math.tan((step / 2) * Math.PI / 180) + gap;
                items.forEach((item, i) => {
                    item.style.transform = `rotateY(${i * step}deg) translateZ(${radius}px)`;
                });
                read();
            }

            // How far through the track the page has scrolled, as a card index.
            function read() {
                const travel = root.offsetHeight - stage.offsetHeight;
                const progress = Math.min(1, Math.max(0, (STICKY_TOP - root.getBoundingClientRect().top) / travel));
                target = progress * (count - 1);
                kick();
            }

            function render() {
                current += (target - current) * (reduceMotion ? 1 : 0.12);
                ring.style.transform = `translateZ(${-radius}px) rotateY(${-current * step}deg)`;

                items.forEach((item, i) => {
                    const distance = Math.abs(i - current);
                    item.style.opacity = String(Math.max(0, 1 - distance * 0.22));
                    item.style.filter = distance < 0.5 ? 'none' : `brightness(${Math.max(0.35, 1 - distance * 0.18)})`;
                    item.style.pointerEvents = distance < 0.5 ? 'auto' : 'none';
                });

                const index = Math.round(current);
                if (index !== active) {
                    active = index;
                    panels.forEach((panel, i) => panel.classList.toggle('hidden', i !== index));
                    counter.textContent = String(index + 1).padStart(2, '0');
                    prev.disabled = index <= 0;
                    next.disabled = index >= count - 1;
                }

                // Keep animating only while the ring is still catching up.
                if (Math.abs(target - current) > 0.001) {
                    frame = requestAnimationFrame(render);
                } else {
                    frame = null;
                }
            }

            function kick() {
                if (frame === null) frame = requestAnimationFrame(render);
            }

            // Scroll the page so that card `index` sits in front.
            function goTo(index) {
                const clamped = Math.min(count - 1, Math.max(0, index));
                const travel = root.offsetHeight - stage.offsetHeight;
                const top = window.scrollY + root.getBoundingClientRect().top - STICKY_TOP;
                window.scrollTo({ top: top + (count > 1 ? clamped / (count - 1) : 0) * travel, behavior: 'smooth' });
            }

            prev.addEventListener('click', () => goTo(active - 1));
            next.addEventListener('click', () => goTo(active + 1));
            document.addEventListener('keydown', (event) => {
                if (event.target.closest('input, textarea, select')) return;
                if (event.key === 'ArrowRight') goTo(active + 1);
                if (event.key === 'ArrowLeft') goTo(active - 1);
            });
            window.addEventListener('scroll', read, { passive: true });
            window.addEventListener('resize', layout);

            layout();
            current = target;
            render();
        })();
    </script>
@endif
