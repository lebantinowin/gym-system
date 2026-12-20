@php
    $weeks = intdiv($gymActivity->count(), 7);
    $rgb = implode(',', sscanf($systemColor, '#%02x%02x%02x'));
    $colorFor = static function (int $count) use ($rgb): string {
        $alpha = \App\Support\GymActivity::opacity($count);

        return $alpha ? "rgba({$rgb},{$alpha})" : '#eef2f7';
    };
@endphp

<section class="mb-6 min-w-0 rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="gym-activity-title">
    <div class="mb-1 flex items-center justify-between">
        <h2 id="gym-activity-title" class="flex items-center gap-2 font-bold">
            <x-icon name="calendar-days" style="color:{{ $systemColor }}" />Gym Activity
        </h2>
        <span class="text-sm text-slate-500">{{ $activityYear }}</span>
    </div>

    <p class="mb-4 text-xs text-slate-500">Select a date to see check-ins and payment status.</p>

    <div class="activity-frame">
        <div class="activity-scroll">
            <div class="activity-grid" style="--weeks:{{ $weeks }}">
                <div class="activity-months">
                    @foreach($monthLabels as $week => $month)
                        <span style="grid-column:{{ $week + 1 }}">{{ $month }}</span>
                    @endforeach
                </div>
                <div class="activity-weekdays">
                    <span>Mon</span><span>Wed</span><span>Fri</span>
                </div>
                <div class="activity-days">
                    @foreach($gymActivity as $day)
                        @if($day['inYear'])
                            <button type="button" class="activity-day" aria-haspopup="dialog" data-date="{{ $day['date'] }}"
                                  tabindex="{{ $day['date'] === $activityToday ? 0 : -1 }}"
                                  aria-label="{{ $day['label'] }} · {{ $day['count'] }} {{ $day['count'] === 1 ? 'check-in' : 'check-ins' }}"
                                  style="background:{{ $colorFor($day['count']) }}"></button>
                        @else
                            <span aria-hidden="true"></span>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
        <div hidden class="activity-tooltip" role="tooltip"></div>
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500">
        <span class="inline-flex items-center gap-2">
            <span class="h-3 w-3 rounded-[3px]" style="background:{{ $colorFor(0) }}"></span>0 check-ins
        </span>
        <div class="flex items-center gap-1.5" role="img" aria-label="Daily check-ins from 1–5 at the lightest shade to 30 or more at the darkest">
            <span class="mr-1">Less</span>
            @foreach(\App\Support\GymActivity::SCALE as $count)
                <span class="grid w-6 gap-1 text-center text-[11px] tabular-nums">
                    <span class="h-3 rounded-[3px]" style="background:{{ $colorFor($count) }}"></span>
                    {{ $loop->first ? '1–5' : ($loop->last ? '30+' : $count) }}
                </span>
            @endforeach
            <span class="ml-1">More</span>
        </div>
    </div>

    <livewire:activity-details />

    <style>
        .activity-frame { position:relative; min-width:0 }
        .activity-scroll { overflow-x:auto; padding:3px 3px 6px }
        .activity-grid { display:grid; grid-template-columns:44px 1fr; gap:8px 0; min-width:calc(44px + var(--weeks) * 16px); font-size:10px; color:#64748b }
        .activity-months, .activity-days { display:grid; grid-column:2; grid-template-columns:repeat(var(--weeks), minmax(0,1fr)); gap:4px }
        .activity-days, .activity-weekdays { display:grid; grid-template-rows:repeat(7,14px); row-gap:4px; grid-auto-flow:column }
        .activity-weekdays { grid-column:1; align-items:center }
        .activity-weekdays span:nth-child(2) { grid-row:3 }
        .activity-weekdays span:nth-child(3) { grid-row:5 }
        .activity-day { position:relative; padding:0; border:0; border-radius:3px; cursor:pointer }
        .activity-day::before { content:""; position:absolute; inset:-2px }
        html:has(.activity-details[open]) { overflow:hidden }
        .activity-details { width:min(560px,calc(100vw - 28px)); max-width:none; max-height:86dvh; overflow:hidden }
        @media (pointer:coarse) {
            .activity-grid { min-width:calc(44px + var(--weeks) * 24px) }
            .activity-days, .activity-weekdays { grid-template-rows:repeat(7,20px) }
        }
        .activity-day:hover, .activity-day:focus-visible { outline:1px solid #475569; outline-offset:1px }
        .activity-tooltip { position:absolute; z-index:20; pointer-events:none; width:max-content; padding:6px 10px; border-radius:6px;
            font:500 12px/1.4 Inter,sans-serif; text-align:center; background:#0f172a; color:white; box-shadow:0 4px 12px #0f172a26 }
    </style>

    <script>
        (() => {
            const frame = document.currentScript.parentElement.querySelector('.activity-frame');
            const scroll = frame.querySelector('.activity-scroll');
            const tooltip = frame.querySelector('.activity-tooltip');
            const cells = [...frame.querySelectorAll('.activity-day')];
            const hide = () => { tooltip.hidden = true; };

            function show(event) {
                const day = event.target.closest('.activity-day');
                if (!day) return hide();

                // Measure outside the scrolling grid so edge cells cannot clip the label.
                const bounds = frame.getBoundingClientRect();
                const cell = day.getBoundingClientRect();
                const left = Math.max(bounds.left, 8);
                const right = Math.min(bounds.right, document.documentElement.clientWidth - 8);
                tooltip.textContent = day.getAttribute('aria-label');
                tooltip.style.maxWidth = Math.max(0, right - left) + 'px';
                tooltip.hidden = false;
                const {width, height} = tooltip.getBoundingClientRect();
                const centered = cell.left + (cell.width - width) / 2;
                const x = Math.max(left, Math.min(centered, right - width));
                const y = cell.top >= height + 16 ? cell.top - height - 8 : cell.bottom + 8;
                tooltip.style.left = (x - bounds.left) + 'px';
                tooltip.style.top = (y - bounds.top) + 'px';
            }

            scroll.addEventListener('click', event => {
                const day = event.target.closest('.activity-day');
                if (!day) return;
                hide();
                scroll.querySelector('.activity-day[tabindex="0"]')?.setAttribute('tabindex', '-1');
                day.tabIndex = 0;
                day.focus({ preventScroll: true });
                day.dispatchEvent(new CustomEvent('show-gym-check-ins', {
                    bubbles: true, detail: { date: day.dataset.date }
                }));
            });
            scroll.addEventListener('pointerover', show);
            scroll.addEventListener('pointerleave', hide);
            scroll.addEventListener('focusin', show);
            scroll.addEventListener('focusout', hide);
            scroll.addEventListener('scroll', hide, { passive: true });
            window.addEventListener('resize', hide);
            scroll.addEventListener('keydown', event => {
                if (event.key === 'Escape') return hide();
                const delta = { ArrowUp: -1, ArrowDown: 1, ArrowLeft: -7, ArrowRight: 7 }[event.key];
                const index = cells.indexOf(event.target);
                if (!delta || index < 0) return;
                event.preventDefault();
                const next = cells[index + delta];
                if (!next) return;
                event.target.tabIndex = -1;
                next.tabIndex = 0;
                next.focus();
            });
        })();
    </script>
</section>
