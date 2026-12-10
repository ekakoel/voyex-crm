@php
    $nextAction = $lifecycle['next_action'] ?? null;
    $blockers = $lifecycle['blockers'] ?? [];
    $canRunAction = $nextAction
        ? (empty($nextAction['permission']) || auth()->user()?->can($nextAction['permission']))
        : false;
@endphp

@if ($nextAction || $blockers !== [])
    <div class="module-card border-l-4 border-primary-500 p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="space-y-1">
                <p class="text-xs font-semibold uppercase tracking-wide text-primary-600">{{ ui_phrase('Next Best Action') }}</p>
                @if ($nextAction)
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ $nextAction['label'] }}</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-300">{{ $nextAction['description'] }}</p>
                @else
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ ui_phrase('Resolve the blockers below to continue.') }}</h3>
                @endif
            </div>
            @if ($nextAction && $canRunAction)
                @if ($nextAction['method'] === 'POST')
                    <form method="POST" action="{{ $nextAction['url'] }}">
                        @csrf
                        <button type="submit" class="btn-primary">{{ $nextAction['label'] }}</button>
                    </form>
                @else
                    <a href="{{ $nextAction['url'] }}" class="btn-primary">{{ $nextAction['label'] }}</a>
                @endif
            @elseif ($nextAction)
                <span class="text-xs text-amber-700 dark:text-amber-300">{{ ui_phrase('You do not have permission to run this action.') }}</span>
            @endif
        </div>

        @if ($blockers !== [])
            <div class="mt-4 space-y-2">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ ui_phrase('Blockers') }}</p>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    @foreach ($blockers as $blocker)
                        <div class="flex items-center justify-between gap-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900 dark:border-amber-900/40 dark:bg-amber-900/20 dark:text-amber-200">
                            <span>{{ $blocker['label'] }}@if (($blocker['count'] ?? 1) > 1) ({{ (int) $blocker['count'] }})@endif</span>
                            @if (! empty($blocker['url']))
                                <a href="{{ $blocker['url'] }}" class="text-xs font-semibold underline">{{ ui_phrase('Open') }}</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endif
