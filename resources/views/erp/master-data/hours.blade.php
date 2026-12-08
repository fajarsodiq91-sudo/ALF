<x-layouts.erp title="Master Data — Operating Hours">
    @php
        $hoursErrors = collect($errors->keys())->filter(fn ($key) => str_starts_with($key, 'hours'))->flatMap(fn ($key) => $errors->get($key))->unique();
        $initialDays = old('hours')
            ? collect(array_replace(array_fill_keys(range(1, 7), []), old('hours')))
                ->map(fn ($slots) => collect($slots)->map(fn ($slot) => [
                    'start' => $slot['start'] ?? '',
                    'end' => $slot['end'] ?? '',
                    'corporate' => filter_var($slot['corporate'] ?? false, FILTER_VALIDATE_BOOLEAN),
                ])->values()->all())->all()
            : $days;
        $timeInput = 'rounded-md border-gray-300 shadow-sm focus:border-brand focus:ring-brand sm:text-sm';
    @endphp

    <div class="max-w-6xl">

        <p class="mb-4 text-sm text-gray-500">
            Kelola pilihan dropdown yang dipakai di seluruh ERP, termasuk jam operasional untuk penjadwalan pertemuan.
        </p>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            @include('erp.master-data._nav', ['active' => 'operating-hours'])

            @php
                $initialTab = $hoursErrors->isNotEmpty() ? 'edit' : ($errors->has('date') ? 'block' : null);
                $tabs = ['block' => 'Block slots', 'edit' => 'Edit slots', 'week' => 'Weekly schedule'];
            @endphp
            <div class="lg:col-span-3 space-y-4" x-data='{
                days: @json($initialDays),
                tab: @json($initialTab) || (() => { try { return localStorage.getItem("erp.hoursTab"); } catch (e) { return null; } })() || "block",
                show(t) { this.tab = t; try { localStorage.setItem("erp.hoursTab", t); } catch (e) {} },
            }'>
                <div class="bg-white rounded-lg shadow-md border border-gray-200 p-4" x-data="{ info: false }">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-semibold text-gray-800">Operating Hours</h2>
                        <button type="button" @click="info = !info" class="sm:hidden text-xs font-medium text-brand" x-text="info ? 'Hide info' : 'What is this?'"></button>
                    </div>
                    <p class="text-sm text-gray-500 hidden sm:block" :class="info && '!block'">The days and time windows in which meetings and classes can be scheduled. Programs with a session length let customers pick any start time inside a window. Customers see them in the booking calendar and in their portal.</p>
                </div>

                <div class="sticky top-14 z-10 -mx-1 px-1 py-1 bg-steel-50/90 backdrop-blur" role="tablist">
                    <div class="grid grid-cols-3 gap-1 rounded-lg bg-gray-200/70 p-1 text-sm">
                        @foreach ($tabs as $key => $label)
                            <button type="button" role="tab" @click="show('{{ $key }}')" :aria-selected="tab === '{{ $key }}'"
                                    class="rounded-md px-2 py-2 font-medium transition-colors"
                                    :class="tab === '{{ $key }}' ? 'bg-white text-gray-800 shadow-sm' : 'text-gray-500 hover:text-gray-700'">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                <div x-show="tab === 'week'" x-cloak class="bg-white rounded-lg shadow-md border border-gray-200 p-4">
                    <h3 class="text-sm font-semibold text-gray-800">Weekly schedule <span class="font-normal text-gray-400">(updates as you edit slots)</span></h3>
                    <div class="mt-3">
                        <p class="mb-2 flex items-center gap-3 text-xs text-gray-500">
                            <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-gradient-to-br from-brand-light to-brand-dark"></span> Open to everyone</span>
                            <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-gradient-to-br from-purple-500 to-purple-700"></span> Corporate training only</span>
                        </p>
                        @include('erp.partials.week-calendar')
                    </div>
                </div>

                <div x-show="tab === 'block'" x-cloak class="bg-white rounded-lg shadow-md border border-gray-200 p-4">
                    <h3 class="text-sm font-semibold text-gray-800">Block slots</h3>
                    <p class="mb-3 text-xs text-gray-500 sm:hidden">Tap a day, then a green time to block it. Tap a grey time to free it.</p>
                    <p class="mb-3 text-xs text-gray-500 hidden sm:block">Click a day's operating window to block the time you are busy (from–until); it will show as booked to customers. Click a grey blocked time to free it again.</p>
                    @if ($errors->has('date'))
                        <p class="mb-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $errors->first('date') }}</p>
                    @endif
                    @include('erp.partials.availability-calendar', ['manage' => true, 'blocks' => $blocks, 'blockUrl' => route('masterdata.blocked.store'), 'unblockUrl' => route('masterdata.blocked.destroy', '__ID__')])
                </div>

                <form x-show="tab === 'edit'" x-cloak action="{{ route('masterdata.hours.update') }}" method="POST" class="bg-white rounded-lg shadow-md border border-gray-200 p-4 space-y-4">
                    @csrf
                    @method('PUT')

                    <h3 class="text-sm font-semibold text-gray-800">Edit slots</h3>
                    <p class="text-xs text-gray-500 hidden sm:block">Tick "Corporate training only" on a slot to restrict it to sessions of a program marked as corporate training (see Training → Programs). It stays hidden from other bookings.</p>

                    @if ($hoursErrors->isNotEmpty())
                        <ul class="list-disc rounded-md border border-red-200 bg-red-50 py-2 pl-8 pr-4 text-sm text-red-700">
                            @foreach ($hoursErrors as $message)<li>{{ $message }}</li>@endforeach
                        </ul>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach (\App\Services\OperatingHours::DAY_NAMES as $iso => $dayName)
                            <div class="rounded-md border border-gray-200 p-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-medium text-gray-800">{{ $dayName }}</span>
                                    <button type="button" @click="days[{{ $iso }}].push({ start: '', end: '', corporate: false })" class="text-xs font-medium text-brand hover:text-brand-dark">+ Add slot</button>
                                </div>
                                <p x-show="days[{{ $iso }}].length === 0" class="mt-1 text-xs text-gray-400">Closed</p>
                                <div class="mt-1.5 space-y-1.5">
                                    <template x-for="(slot, i) in days[{{ $iso }}]" :key="i">
                                        <div class="rounded border border-gray-100 p-1">
                                            <div class="flex items-center gap-1">
                                                <input type="time" required :name="`hours[{{ $iso }}][${i}][start]`" x-model="slot.start" class="{{ $timeInput }} w-full py-1 text-xs">
                                                <span class="shrink-0 text-xs text-gray-400">–</span>
                                                <input type="time" required :name="`hours[{{ $iso }}][${i}][end]`" x-model="slot.end" class="{{ $timeInput }} w-full py-1 text-xs">
                                                <button type="button" @click="days[{{ $iso }}].splice(i, 1)" title="Remove slot" aria-label="Remove slot" class="shrink-0 text-gray-400 hover:text-red-600">&times;</button>
                                            </div>
                                            <label class="mt-1 flex items-center gap-1.5 text-[11px] text-gray-600">
                                                <input type="hidden" :name="`hours[{{ $iso }}][${i}][corporate]`" :value="slot.corporate ? '1' : '0'">
                                                <input type="checkbox" :checked="slot.corporate" @change="slot.corporate = $event.target.checked" class="h-3 w-3 rounded border-gray-300 text-purple-600 focus:ring-purple-500">
                                                Corporate training only
                                            </label>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <label class="flex items-start gap-2 text-sm text-gray-700">
                        <input type="hidden" name="enforced" value="0">
                        <input type="checkbox" name="enforced" value="1" @checked(old('enforced', $enforced)) class="mt-0.5 rounded border-gray-300 text-brand focus:ring-brand">
                        <span>
                            <span class="font-medium">Only allow meetings inside these hours</span>
                            <span class="block text-xs text-gray-500">When on, a meeting must be on an open day and exactly match one of its slots. Turn off to allow exceptions.</span>
                        </span>
                    </label>

                    <button type="submit" class="inline-flex items-center rounded-md bg-gradient-to-br from-brand-light to-brand-dark px-4 py-2 text-sm font-medium text-white hover:from-brand-dark hover:to-brand-dark shadow-sm hover:shadow-md hover:-translate-y-px active:translate-y-0 transition-all duration-150">Save Operating Hours</button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.erp>
