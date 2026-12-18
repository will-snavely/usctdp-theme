{{--
Component: program-card
Usage: @include('components.program-card', ['program' => $program])
--}}

@php
  $typeLabel = match (true) {
    ($program['subtype'] ?? null) === 'travel_team' => 'Travel Team',
    ($program['type'] ?? '') === 'cardio' => 'Cardio Tennis',
    default => ucfirst($program['type'] ?? ''),
  };
  $accentColor = $accent['card-bg'] ?? $program['ball_color'];
  // Listed product with no current (non-archived) session.
  $outOfSeason = empty($program['sessions']);
  $iconUrl = isset($accent['icon']) ? Vite::asset('resources/images/' . $accent['icon']) : null;
@endphp

<article data-program-card x-transition:enter="transition duration-200 ease-out"
  x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
  x-data="{ scheduleOpen: false }"
  class="bg-white rounded-2xl border-[1.5px] border-stone-200 overflow-hidden transition-shadow duration-200 hover:shadow-xl"
  aria-label="{{ $program['name'] }}">

  {{-- Accent bar --}}
  <div class="h-[5px]" style="background: {{ $accentColor }};" aria-hidden="true"></div>

  {{-- Body --}}
  <div class="p-6 pb-0">

    {{-- Name + age range --}}
    <div class="flex items-center gap-3 flex-wrap mb-2">
      @if ($iconUrl)
        <img src="{{ $iconUrl }}" alt="" class="w-8 h-8 shrink-0" aria-hidden="true">
      @endif
      <h2 class="font-sans font-bold text-[24px] tracking-[-0.01em] leading-none text-stone-900 m-0">
        {{ $program['name'] }}
      </h2>
      <span
        class="text-sm font-semibold text-stone-500">{{ $program['subtitle_label'] ?? ($program['age_range'] ?? '') }}</span>
    </div>

    {{-- Level + type pills --}}
    <div class="flex gap-2 flex-wrap mb-3">
      @if (!empty($program['level_label']))
        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border"
          style="background-color: {{ $program['ball_color'] }}1a; color: {{ $program['ball_color'] }}; border-color: {{ $program['ball_color'] }}40;">
          <span class="inline-block w-1.5 h-1.5 rounded-full shrink-0" style="background: {{ $program['ball_color'] }};"
            aria-hidden="true"></span>
          {{ $program['level_label'] }}
        </span>
      @endif
      @if ($typeLabel)
        <span
          class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-stone-100 text-stone-500 border border-stone-200">
          {{ $typeLabel }}
        </span>
      @endif
    </div>

    <p class="text-[14px] text-stone-600 leading-relaxed">
      {{ \App\Support\Linkify::html($program['description'] ?? null) }}
    </p>

  </div>

  {{-- Footer --}}
  <div class="px-6 py-4 flex items-center justify-between gap-4 flex-wrap">
    @if ($outOfSeason)
      {{-- Nothing scheduled: a note instead of the schedule toggle and flyer. --}}
      {{-- items-start + mt-0.5 centres the icon on the first line's cap height
           (12px DM Sans, 18px line), and keeps it there if the text wraps. --}}
      <p class="flex items-start gap-1.5 text-[12px] leading-[18px] font-medium text-stone-500 m-0" data-testid="no-sessions-notice">
        <svg class="shrink-0 mt-0.5" width="13" height="13" viewBox="0 0 16 16" fill="none" aria-hidden="true">
          <circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.3" />
          <path d="M8 7.25v4" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" />
          <circle cx="8" cy="4.9" r="0.9" fill="currentColor" />
        </svg>
        <span>No sessions currently scheduled &mdash; check back soon for dates.</span>
      </p>
    @else
    <div class="flex items-center gap-3 flex-wrap">
      <button
        class="inline-flex items-center gap-1.5 bg-stone-100 hover:bg-stone-200 text-stone-500 hover:text-stone-800 rounded-md px-3 py-1.5 text-[12px] font-medium transition-colors"
        :aria-expanded="scheduleOpen.toString()" @click="scheduleOpen = !scheduleOpen">
        <svg class="transition-transform duration-200 shrink-0" :class="{ 'rotate-180': scheduleOpen }" width="12"
          height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true">
          <path d="M2 4l4 4 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
        </svg>
        <span x-text="scheduleOpen ? 'Hide Schedule' : 'View Schedule'"></span>
      </button>
      @if (!empty($program['flyer_url']))
        <a href="{{ $program['flyer_url'] }}" target="_blank" rel="noopener"
          class="inline-flex items-center gap-1.5 text-stone-500 hover:text-stone-800 text-[12px] font-medium transition-colors no-underline"
          aria-label="View flyer for {{ $program['name'] }} (opens PDF in a new tab)">
          <svg class="shrink-0" width="13" height="13" viewBox="0 0 16 16" fill="none" aria-hidden="true">
            <path d="M4 1.5h6l3 3V14a.5.5 0 0 1-.5.5h-8a.5.5 0 0 1-.5-.5v-12a.5.5 0 0 1 .5-.5Z" stroke="currentColor"
              stroke-width="1.3" stroke-linejoin="round" />
            <path d="M10 1.5V4a1 1 0 0 0 1 1h2.5" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round" />
          </svg>
          Flyer
        </a>
      @endif
    </div>
    @endif
    @if ($outOfSeason)
      {{-- Nothing scheduled: same "Out of Season" treatment as the store grid. --}}
      <span
        class="inline-block bg-stone-100 text-stone-400 rounded-lg px-5 py-2 text-[12px] font-bold tracking-widest uppercase cursor-default select-none"
        aria-label="{{ $program['name'] }} is out of season">
        Out of Season
      </span>
    @else
      <a href="{{ $program['product_url'] }}"
        class="inline-block bg-blue-900 hover:bg-blue-950 text-white rounded-lg px-5 py-2 text-[12px] font-bold tracking-widest uppercase transition-colors no-underline"
        aria-label="Register for {{ $program['name'] }}">
        Register &rarr;
      </a>
    @endif
  </div>

  {{-- Schedule drawer --}}
  @unless ($outOfSeason)
    @include('components.schedule-drawer', [
      'schedule' => $program['schedule'],
      'sessions' => $program['sessions'],
      'packages' => $program['packages'] ?? [],
      'season' => $program['season'],
      'accentColor' => $accentColor,
    ])
  @endunless

</article>
