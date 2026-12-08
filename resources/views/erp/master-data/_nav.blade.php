@php
    $menu = ['Master data' => [], 'Website pages' => [], 'Website lists' => []];
    foreach ($groups as $key => $definition) { $menu['Master data'][$key] = [$definition['label'], route('masterdata.index', ['group' => $key])]; }
    $menu['Master data']['operating-hours'] = ['Operating Hours', route('masterdata.hours.edit')];
    $menu['Master data']['agreement'] = ['Agreement', route('masterdata.agreement.edit')];
    foreach (\App\Services\SiteContent::PAGES as $key => $definition) { $menu['Website pages']['site-page:'.$key] = [$definition['label'], route('masterdata.site.page.edit', $key)]; }
    foreach (\App\Models\SiteItem::TYPES as $key => $definition) { $menu['Website lists']['site-list:'.$key] = [$definition['label'], route('masterdata.site.items.index', $key)]; }
@endphp
<div class="lg:col-span-1">
    {{-- On phones the long list becomes one dropdown, so the page content starts right away. --}}
    <label class="lg:hidden block">
        <span class="sr-only">Master data section</span>
        <select onchange="window.location = this.value" class="w-full rounded-md border-gray-300 bg-white text-sm font-medium text-gray-800 shadow-sm focus:border-brand focus:ring-brand">
            @foreach ($menu as $heading => $items)
                <optgroup label="{{ $heading }}">
                    @foreach ($items as $key => [$label, $url])
                        <option value="{{ $url }}" @selected($key === $active)>{{ $label }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
    </label>

<nav class="hidden lg:block space-y-1">
    @foreach ($groups as $key => $definition)
        <a href="{{ route('masterdata.index', ['group' => $key]) }}"
           @class([
               'block rounded-md px-3 py-2 text-sm transition',
               'bg-gradient-to-br from-brand-light to-brand-dark text-white shadow-sm' => $key === $active,
               'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 hover:shadow-sm' => $key !== $active,
           ])>
            {{ $definition['label'] }}
        </a>
    @endforeach
    <a href="{{ route('masterdata.hours.edit') }}"
       @class([
           'mt-3 block rounded-md px-3 py-2 text-sm transition',
           'bg-gradient-to-br from-brand-light to-brand-dark text-white shadow-sm' => $active === 'operating-hours',
           'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 hover:shadow-sm' => $active !== 'operating-hours',
       ])>
        Operating Hours
    </a>
    <a href="{{ route('masterdata.agreement.edit') }}"
       @class([
           'block rounded-md px-3 py-2 text-sm transition',
           'bg-gradient-to-br from-brand-light to-brand-dark text-white shadow-sm' => $active === 'agreement',
           'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 hover:shadow-sm' => $active !== 'agreement',
       ])>
        Agreement
    </a>

    <p class="px-1 pt-4 pb-1 text-xs font-semibold uppercase tracking-wide text-gray-400">Website pages</p>
    @foreach (\App\Services\SiteContent::PAGES as $key => $definition)
        <a href="{{ route('masterdata.site.page.edit', $key) }}"
           @class([
               'block rounded-md px-3 py-2 text-sm transition',
               'bg-gradient-to-br from-brand-light to-brand-dark text-white shadow-sm' => $active === 'site-page:'.$key,
               'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 hover:shadow-sm' => $active !== 'site-page:'.$key,
           ])>
            {{ $definition['label'] }}
        </a>
    @endforeach

    <p class="px-1 pt-4 pb-1 text-xs font-semibold uppercase tracking-wide text-gray-400">Website lists</p>
    @foreach (\App\Models\SiteItem::TYPES as $key => $definition)
        <a href="{{ route('masterdata.site.items.index', $key) }}"
           @class([
               'block rounded-md px-3 py-2 text-sm transition',
               'bg-gradient-to-br from-brand-light to-brand-dark text-white shadow-sm' => $active === 'site-list:'.$key,
               'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 hover:shadow-sm' => $active !== 'site-list:'.$key,
           ])>
            {{ $definition['label'] }}
        </a>
    @endforeach
</nav>
</div>
