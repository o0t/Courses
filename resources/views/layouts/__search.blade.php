{{-- Search box with suggestions. Enter opens the results page. Works more than once on a page; see public/js/site-search.js. --}}
@php($large ??= false)
<form action="{{ route('search') }}" method="GET" role="search" class="position-relative w-100" style="max-width: {{ $large ? '560px' : '320px' }}"
      data-site-search data-url="{{ route('search.suggestions') }}"
      data-label-all="{{ __('See all results for') }}" data-label-empty="{{ __('No results found') }}" data-label-error="{{ __('Error retrieving data') }}">
    <div class="input-icon">
        <span class="input-icon-addon"><i class="bx bx-search fs-3"></i></span>
        <input type="search" name="q" value="{{ request()->routeIs('search') ? $search ?? '' : '' }}" maxlength="100" autocomplete="off"
               @class(['form-control', 'form-control-lg' => $large])
               placeholder="{{ $large ? __('Search courses, lessons, articles…') : __('Search') }}" aria-label="{{ __('Search') }}"
               role="combobox" aria-autocomplete="list" aria-expanded="false">
    </div>
    <div class="dropdown-menu w-100 mt-1 site-search-menu" role="listbox" aria-label="{{ __('Search results') }}"></div>
</form>
