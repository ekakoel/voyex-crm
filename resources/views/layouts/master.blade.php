<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" x-data="siteData()" :class="dark ? 'dark' : ''">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('layouts.partials.page-transition-init')
    @php
        $appTitle = trim((string) ($companySettings->company_name ?? ui_phrase('CRM BALI KAMI')));
        $logoPath = $companySettings->logo_path ?? null;
        $logoVersion = !empty($companySettings?->updated_at) ? $companySettings->updated_at->timestamp : null;
        $logoUrl = $logoPath
            ? (\App\Support\ImageThumbnailGenerator::resolvePublicUrl($logoPath)
                ?? \App\Support\ImageThumbnailGenerator::resolveOriginalPublicUrl($logoPath))
            : null;
        if ($logoUrl && $logoVersion) {
            $logoUrl .= '?v=' . $logoVersion;
        }
        $faviconPath = $companySettings->favicon_path ?? null;
        $faviconVersion = !empty($companySettings?->updated_at) ? $companySettings->updated_at->timestamp : null;
        $faviconUrl = $faviconPath
            ? \App\Support\ImageThumbnailGenerator::resolveOriginalPublicUrl($faviconPath)
            : null;
        if ($faviconUrl && $faviconVersion) {
            $faviconUrl .= '?v=' . $faviconVersion;
        }
        $faviconExt = $faviconPath ? strtolower((string) pathinfo($faviconPath, PATHINFO_EXTENSION)) : null;
        $faviconMime = match ($faviconExt) {
            'png' => 'image/png',
            'ico' => 'image/x-icon',
            'webp' => 'image/webp',
            'jpg', 'jpeg' => 'image/jpeg',
            default => 'image/x-icon',
        };
    @endphp
    <title>{{ $appTitle !== '' ? $appTitle : ui_phrase('CRM BALI KAMI') }}</title>
    <meta name="theme-color" content="#0f172a">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ $appTitle !== '' ? $appTitle : ui_phrase('CRM BALI KAMI') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    @if ($faviconUrl)
        <link rel="icon" type="{{ $faviconMime }}" href="{{ $faviconUrl }}">
        <link rel="shortcut icon" type="{{ $faviconMime }}" href="{{ $faviconUrl }}">
        <link rel="apple-touch-icon" href="{{ $faviconUrl }}">
    @else
        <link rel="apple-touch-icon" href="{{ asset('favicon.ico') }}">
    @endif
    @vite(['resources/css/app.css','resources/js/app.js'])
    @stack('styles')
</head>

<body class="mb-4 app-shell bg-gray-100 dark:bg-gray-900 transition-colors duration-300" data-currency="{{ $currentCurrency ?? 'IDR' }}" data-editor-placeholder="{{ ui_phrase('write here') }}...">
<div class="page-spinner" data-page-spinner aria-hidden="true">
    <div class="page-spinner__inner">
        <div class="page-spinner__ring" aria-hidden="true"></div>
        <div class="page-spinner__text">{{ ui_phrase('Loading...') }}</div>
    </div>
</div>

<div class="mb-4 flex h-screen overflow-hidden">

    <!-- SIDEBAR -->
    <aside  class="fixed inset-y-0 left-0 z-40 bg-primary text-white transform transition-all duration-300
                  w-64 md:static md:translate-x-0 md:flex-shrink-0 overflow-y-auto max-h-screen" :class="{
                      'translate-x-0': sidebarOpen,
                      '-translate-x-full md:translate-x-0': !sidebarOpen,
                      'md:w-20 sidebar-is-collapsed': sidebarCollapsed,
                      'md:w-64': !sidebarCollapsed
                  }">

        <div class="p-4 border-b border-gray-700 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0 overflow-hidden">
                @if ($logoUrl)
                    <img
                        src="{{ $logoUrl }}"
                        alt="{{ $appTitle !== '' ? $appTitle : ui_phrase('CRM BALI KAMI') }} {{ ui_phrase('Logo') }}"
                        class="h-8 w-8 rounded-lg object-cover border border-white/20 shrink-0"
                    >
                @endif
                <div class="text-xl font-bold whitespace-nowrap overflow-hidden"
                     :class="sidebarCollapsed ? 'md:hidden' : 'block'">
                    {{ $appTitle !== '' ? $appTitle : ui_phrase('CRM BALI KAMI') }}
                </div>
            </div>

            <button type="button"
                     class="hidden md:inline-flex items-center justify-center h-9 w-9 rounded-lg hover:bg-gray-700 transition"
                    @click="toggleSidebar()"
                     :title="sidebarCollapsed ? '{{ ui_phrase('Show icons + labels') }}' : '{{ ui_phrase('Show icons only') }}'">
                <svg x-show="sidebarCollapsed" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M12.293 15.707a1 1 0 010-1.414L15.586 11H4a1 1 0 110-2h11.586l-3.293-3.293a1 1 0 111.414-1.414l5 5a1 1 0 010 1.414l-5 5a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                </svg>
                <svg x-show="!sidebarCollapsed" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M7.707 4.293a1 1 0 010 1.414L4.414 9H16a1 1 0 010 2H4.414l3.293 3.293a1 1 0 01-1.414 1.414l-5-5a1 1 0 010-1.414l5-5a1 1 0 011.414 0z" clip-rule="evenodd" />
                </svg>
            </button>
        </div>

        <nav class="mt-6 space-y-2 px-4">
            @php
                $backgroundLoadRoutes = [
                    'dashboard.administrator',
                    'dashboard.manager',
                    'dashboard.reservation',
                    'dashboard.finance',
                    'dashboard.director',
                ];
                $translateMenuTitle = function (array $entry): string {
                    $rawTitle = (string) ($entry['title'] ?? '');
                    if (function_exists('ui_phrase')) {
                        return ui_phrase($rawTitle);
                    }

                    return $rawTitle;
                };
            @endphp
            @isset($menuItems)
                @foreach ($menuItems as $item)
                    @if (($item['type'] ?? null) === 'separator')
                        <div class="my-2 border-t border-white/25"></div>
                        @continue
                    @endif
                    @if (($item['type'] ?? null) === 'label')
                        <div class="px-4 pt-2 text-[11px] font-semibold uppercase tracking-[0.08em] text-white/55 sidebar-label">{{ $translateMenuTitle($item) }}</div>
                        @continue
                    @endif

                    @php
                        $itemTitle = $translateMenuTitle($item);
                        $hasChildren = ! empty($item['children']) && is_array($item['children']);
                        $isDashboardShortcut = ($item['route'] ?? '') === 'dashboard' && request()->routeIs('dashboard.*');
                        $isItemActive = $isDashboardShortcut || request()->routeIs($item['route']) || request()->routeIs($item['route'].'.*');
                        $isChildActive = false;
                        if ($hasChildren) {
                            foreach ($item['children'] as $child) {
                                if (Route::has($child['route']) && (request()->routeIs($child['route']) || request()->routeIs($child['route'].'.*'))) {
                                    $isChildActive = true;
                                    break;
                                }
                            }
                        }

                        $icon = strtolower($item['icon'] ?? 'grid');
                    @endphp

                    @if ($hasChildren)
                        <div x-data="{ openChildren: {{ $isChildActive ? 'true' : 'false' }} }" 
                             @keydown.escape="openChildren = false">
                            <button type="button"
                                    class="sidebar-nav-item w-full group flex items-center gap-3 px-4 py-2 rounded-lg transition-colors duration-200 text-left text-white/90 hover:text-white
                                           {{ $isChildActive ? 'bg-gray-700 font-semibold is-active' : 'hover:bg-gray-700' }}"
                                    :class="sidebarCollapsed ? 'md:justify-center md:px-2' : ''"
                                    :title="sidebarCollapsed ? '{{ $itemTitle }}' : ''"
                                    @click="if (sidebarCollapsed) { sidebarCollapsed = false; openChildren = true } else { openChildren = !openChildren }">
                                <span class="inline-flex h-5 w-5 items-center justify-center">
                                    <i class="fa-solid fa-{{ $icon }}"></i>
                                </span>
                                <span class="flex-1 truncate sidebar-label">{{ $itemTitle }}</span>
                                <span class="text-xs transition-transform duration-200 sidebar-arrow" :class="openChildren ? 'rotate-90' : ''">
                                    <i class="fa-solid fa-caret-right"></i>
                                </span>
                            </button>

                            <template x-if="!sidebarCollapsed">
                                <div x-show="openChildren" x-transition class="mt-1 ml-6 space-y-1">
                                    @foreach ($item['children'] as $child)
                                        @if (Route::has($child['route']))
                                            @php
                                                $isBackgroundLoadChildRoute = in_array((string) $child['route'], $backgroundLoadRoutes, true);
                                                $childTitle = $translateMenuTitle($child);
                                            @endphp
                                            <a href="{{ route($child['route']) }}"
                                                data-page-spinner="{{ $isBackgroundLoadChildRoute ? 'off' : 'on' }}"
                                                class="sidebar-sub-item flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-white/85 hover:text-white transition-colors duration-200
                                                      {{ request()->routeIs($child['route']) || request()->routeIs($child['route'].'.*') ? 'bg-gray-700/80 font-semibold is-active' : 'hover:bg-gray-700/70' }}">
                                                <span class="inline-flex h-4 w-4 items-center justify-center text-xs">
                                                    <i class="fa-solid fa-{{ $child['icon'] ?? 'list' }}"></i>
                                                </span>
                                                <span>{{ $childTitle }}</span>
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            </template>
                        </div>
                    @else
                        @if (Route::has($item['route']))
                            @php
                                $isBackgroundLoadRoute = in_array((string) $item['route'], $backgroundLoadRoutes, true);
                            @endphp
                            <a href="{{ route($item['route']) }}"
                                data-page-spinner="{{ $isBackgroundLoadRoute ? 'off' : 'on' }}"
                                class="sidebar-nav-item group flex items-center gap-3 px-4 py-2 rounded-lg transition-colors duration-200 text-white/90 hover:text-white
                                      {{ $isItemActive ? 'bg-gray-700 font-semibold is-active' : 'hover:bg-gray-700' }}"
                               :class="sidebarCollapsed ? 'md:justify-center md:px-2' : ''"
                               :title="sidebarCollapsed ? '{{ $itemTitle }}' : ''">
                                <span class="inline-flex h-5 w-5 items-center justify-center">
                                    <i class="fa-solid fa-{{ $icon }}"></i>
                                </span>
                                <span class="truncate sidebar-label">{{ $itemTitle }}</span>
                            </a>
                        @endif
                    @endif
                @endforeach
            @endisset
        </nav>
    </aside>

    <!-- Overlay mobile -->
    <div
        x-show="sidebarOpen"
        @click="sidebarOpen = false"
        class="fixed inset-0 z-30 bg-black/50 md:hidden"
        x-transition.opacity>
    </div>

    <!-- MAIN CONTENT -->
    <div class="flex-1 flex flex-col min-h-0">

        <header class="app-top-nav sticky top-0 z-20 bg-white/95 dark:bg-gray-800/95 backdrop-blur shadow-sm px-3 py-3 sm:px-4 sm:py-3 md:px-6 md:py-4 flex items-center justify-between gap-2 sm:gap-3">
            <!-- mobile-only button -->
            <button @click="sidebarOpen = !sidebarOpen"  class="md:hidden inline-flex items-center justify-center h-9 w-9 rounded-lg border border-gray-200 text-gray-600 dark:border-gray-700 dark:text-gray-200">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <div class="hidden md:flex items-center gap-2 min-w-0 overflow-x-auto">
                <span class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ ui_phrase('Rates') }}</span>
                @php
                    $nonIdrCurrencyOptions = collect($currencyOptions ?? [])->filter(function ($currency) {
                        $rate = $currency->rate_to_idr ?? null;

                        return strtoupper((string) ($currency->code ?? '')) !== 'IDR'
                            && is_numeric($rate)
                            && (float) $rate > 0;
                    });
                @endphp
                @if($nonIdrCurrencyOptions->isNotEmpty())
                    @foreach ($nonIdrCurrencyOptions as $currencyRate)
                        @php
                            $rateValue = (float) $currencyRate->rate_to_idr;
                            $rateSymbol = \App\Support\Currency::symbol((string) $currencyRate->code, $currencyRate->symbol);
                            $rateLabel = number_format($rateValue, 0, ',', '.');
                        @endphp
                        <span class="inline-flex items-center gap-1 rounded-full border px-2 py-1 text-[11px] font-medium whitespace-nowrap {{ ($currentCurrency ?? 'IDR') === $currencyRate->code ? 'border-indigo-300 bg-indigo-50 text-indigo-700 dark:border-indigo-700 dark:bg-indigo-900/20 dark:text-indigo-300' : 'border-gray-200 bg-white text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">
                            <span class="font-semibold">{{ $rateSymbol }} {{ strtoupper((string) $currencyRate->code) }}</span>
                            <span>=</span>
                            <span>{{ $rateLabel }} IDR</span>
                        </span>
                    @endforeach
                @else
                    <span class="inline-flex items-center rounded-full border border-gray-200 bg-white px-2 py-1 text-[11px] text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        {{ ui_phrase('No non-IDR rates') }}
                    </span>
                @endif
            </div>

            <div class="ml-auto flex items-center gap-1 sm:gap-2 min-w-0">
                @php
                    $editorManualNotif = is_array($editorManualItemNotification ?? null) ? $editorManualItemNotification : ['visible' => false, 'count' => 0];
                    $editorManualCount = (int) ($editorManualNotif['count'] ?? 0);
                    $bookingNotif = is_array($bookingNotification ?? null) ? $bookingNotification : ['visible' => false, 'count' => 0];
                    $bookingCount = (int) ($bookingNotif['count'] ?? 0);
                    $quotationFollowUpNotif = is_array($quotationFollowUpNotification ?? null) ? $quotationFollowUpNotification : ['visible' => false, 'count' => 0];
                    $quotationFollowUpCount = (int) ($quotationFollowUpNotif['count'] ?? 0);
                    $inquiryNotif = is_array($inquiryNotification ?? null) ? $inquiryNotification : ['visible' => false, 'count' => 0];
                    $inquiryCount = (int) ($inquiryNotif['count'] ?? 0);
                    $itineraryAssignmentNotif = is_array($itineraryAssignmentNotification ?? null) ? $itineraryAssignmentNotification : ['visible' => false, 'count' => 0];
                    $itineraryAssignmentCount = (int) ($itineraryAssignmentNotif['count'] ?? 0);
                    $paymentReviewNotif = is_array($paymentReviewNotification ?? null) ? $paymentReviewNotification : ['visible' => false, 'count' => 0];
                    $paymentReviewCount = (int) ($paymentReviewNotif['count'] ?? 0);
                    $mobileNotificationHasModules = (bool) (
                        ($paymentReviewNotif['visible'] ?? false)
                        || ($bookingNotif['visible'] ?? false)
                        || ($quotationFollowUpNotif['visible'] ?? false)
                        || ($editorManualNotif['visible'] ?? false)
                        || ($inquiryNotif['visible'] ?? false)
                        || ($itineraryAssignmentNotif['visible'] ?? false)
                    );
                    $mobileNotificationTotal = (($paymentReviewNotif['visible'] ?? false) ? $paymentReviewCount : 0)
                        + (($bookingNotif['visible'] ?? false) ? $bookingCount : 0)
                        + (($quotationFollowUpNotif['visible'] ?? false) ? $quotationFollowUpCount : 0)
                        + (($editorManualNotif['visible'] ?? false) ? $editorManualCount : 0)
                        + (($inquiryNotif['visible'] ?? false) ? $inquiryCount : 0)
                        + (($itineraryAssignmentNotif['visible'] ?? false) ? $itineraryAssignmentCount : 0);
                @endphp

                @if ($mobileNotificationHasModules)
                    <div class="md:hidden" x-data="{ open: false }" data-mobile-notification-center="1">
                        <button
                            type="button"
                            class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:border-indigo-300 hover:text-indigo-600 dark:border-gray-700 dark:text-gray-200 dark:hover:border-indigo-600 dark:hover:text-indigo-300"
                            title="{{ ui_phrase('Notifications') }}"
                            aria-label="{{ ui_phrase('Notifications') }}"
                            aria-haspopup="true"
                            x-bind:aria-expanded="open ? 'true' : 'false'"
                            x-on:click="open = !open"
                            data-mobile-notification-bell="1"
                        >
                            <i class="fa-solid fa-bell" aria-hidden="true"></i>
                            <span class="absolute -right-1.5 -top-1.5 inline-flex min-w-[18px] items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white {{ $mobileNotificationTotal > 0 ? '' : 'hidden' }}" data-mobile-notification-total="1">
                                {{ $mobileNotificationTotal > 99 ? '99+' : $mobileNotificationTotal }}
                            </span>
                        </button>
                        <div
                            x-show="open"
                            x-cloak
                            x-on:click.outside="open = false"
                            x-on:keydown.escape.window="open = false"
                            class="absolute left-3 right-3 top-full z-40 mt-2 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-xl dark:border-gray-700 dark:bg-gray-900 sm:left-auto sm:right-4 sm:w-80"
                        >
                            <div class="border-b border-gray-100 px-3 py-2 text-xs font-semibold text-gray-700 dark:border-gray-800 dark:text-gray-200">
                                {{ ui_phrase('Notifications') }}
                            </div>
                            <div class="max-h-[70vh] overflow-y-auto" data-mobile-notification-groups="1">
                                <div class="px-3 py-6 text-center text-xs text-gray-500 dark:text-gray-400 {{ $mobileNotificationTotal > 0 ? 'hidden' : '' }}" data-mobile-notification-empty="1">
                                    {{ ui_phrase('No unread notifications') }}
                                </div>

                                @if (($paymentReviewNotif['visible'] ?? false))
                                    <section
                                        class="border-b border-gray-100 last:border-b-0 dark:border-gray-800 {{ $paymentReviewCount > 0 ? '' : 'hidden' }}"
                                        data-mobile-notification-group="1"
                                        data-mobile-notification-module="payments"
                                        data-mobile-notification-initial-count="{{ $paymentReviewCount }}"
                                    >
                                        <div class="flex items-center justify-between gap-2 bg-gray-50 px-3 py-1.5 dark:bg-gray-800">
                                            <span class="flex min-w-0 items-center gap-2 text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                                <i class="fa-solid fa-money-bill-wave text-amber-600 dark:text-amber-300" aria-hidden="true"></i>
                                                <span class="truncate">{{ ui_phrase('Payments') }}</span>
                                            </span>
                                            <span class="inline-flex min-w-[20px] items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white" data-mobile-notification-count="1">
                                                {{ $paymentReviewCount > 99 ? '99+' : $paymentReviewCount }}
                                            </span>
                                        </div>
                                        <a href="{{ route('payments.index', ['status' => 'pending']) }}" class="flex items-center justify-between gap-2 px-3 py-2 text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800">
                                            <span class="min-w-0 break-words">{{ ui_phrase('Payments awaiting verification') }}</span>
                                            <i class="fa-solid fa-chevron-right text-[10px] text-gray-400" aria-hidden="true"></i>
                                        </a>
                                    </section>
                                @endif

                                @if (($bookingNotif['visible'] ?? false))
                                    <section
                                        class="border-b border-gray-100 last:border-b-0 dark:border-gray-800 {{ $bookingCount > 0 ? '' : 'hidden' }}"
                                        data-mobile-notification-group="1"
                                        data-mobile-notification-module="bookings"
                                        data-mobile-notification-initial-count="{{ $bookingCount }}"
                                    >
                                        <div class="flex items-center justify-between gap-2 bg-gray-50 px-3 py-1.5 dark:bg-gray-800">
                                            <span class="flex min-w-0 items-center gap-2 text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                                <i class="fa-solid fa-suitcase-rolling text-blue-600 dark:text-blue-300" aria-hidden="true"></i>
                                                <span class="truncate">{{ ui_phrase('Bookings') }}</span>
                                            </span>
                                            <span class="inline-flex min-w-[20px] items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white" data-mobile-notification-count="1">
                                                {{ $bookingCount > 99 ? '99+' : $bookingCount }}
                                            </span>
                                        </div>
                                        <div data-mobile-notification-list="bookings">
                                            <div class="px-3 py-4 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Loading') }}</div>
                                        </div>
                                    </section>
                                @endif

                                @if (($quotationFollowUpNotif['visible'] ?? false))
                                    <section
                                        class="border-b border-gray-100 last:border-b-0 dark:border-gray-800 {{ $quotationFollowUpCount > 0 ? '' : 'hidden' }}"
                                        data-mobile-notification-group="1"
                                        data-mobile-notification-module="quotations"
                                        data-mobile-notification-initial-count="{{ $quotationFollowUpCount }}"
                                    >
                                        <div class="flex items-center justify-between gap-2 bg-gray-50 px-3 py-1.5 dark:bg-gray-800">
                                            <span class="flex min-w-0 items-center gap-2 text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                                <i class="fa-solid fa-headset text-blue-600 dark:text-blue-300" aria-hidden="true"></i>
                                                <span class="truncate">{{ ui_phrase('Quotations') }}</span>
                                            </span>
                                            <span class="inline-flex min-w-[20px] items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white" data-mobile-notification-count="1">
                                                {{ $quotationFollowUpCount > 99 ? '99+' : $quotationFollowUpCount }}
                                            </span>
                                        </div>
                                        <div data-mobile-notification-list="quotations">
                                            <div class="px-3 py-4 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Loading') }}</div>
                                        </div>
                                    </section>
                                @endif

                                @if (($editorManualNotif['visible'] ?? false))
                                    <section
                                        class="border-b border-gray-100 last:border-b-0 dark:border-gray-800 {{ $editorManualCount > 0 ? '' : 'hidden' }}"
                                        data-mobile-notification-group="1"
                                        data-mobile-notification-module="item_validation"
                                        data-mobile-notification-initial-count="{{ $editorManualCount }}"
                                    >
                                        <div class="flex items-center justify-between gap-2 bg-gray-50 px-3 py-1.5 dark:bg-gray-800">
                                            <span class="flex min-w-0 items-center gap-2 text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                                <i class="fa-solid fa-clipboard-check text-cyan-600 dark:text-cyan-300" aria-hidden="true"></i>
                                                <span class="truncate">{{ ui_phrase('Item Validation') }}</span>
                                            </span>
                                            <span class="inline-flex min-w-[20px] items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white" data-mobile-notification-count="1">
                                                {{ $editorManualCount > 99 ? '99+' : $editorManualCount }}
                                            </span>
                                        </div>
                                        <div data-mobile-notification-list="item_validation">
                                            <a href="{{ route('itineraries.manual-item-validation-queue') }}" class="block px-3 py-2 text-xs font-medium text-cyan-700 hover:bg-gray-50 dark:text-cyan-300 dark:hover:bg-gray-800">{{ ui_phrase('Open Item Validation Queue') }}</a>
                                        </div>
                                    </section>
                                @endif

                                @if (($inquiryNotif['visible'] ?? false))
                                    <section
                                        class="border-b border-gray-100 last:border-b-0 dark:border-gray-800 {{ $inquiryCount > 0 ? '' : 'hidden' }}"
                                        data-mobile-notification-group="1"
                                        data-mobile-notification-module="inquiries"
                                        data-mobile-notification-initial-count="{{ $inquiryCount }}"
                                    >
                                        <div class="flex items-center justify-between gap-2 bg-gray-50 px-3 py-1.5 dark:bg-gray-800">
                                            <span class="flex min-w-0 items-center gap-2 text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                                <i class="fa-solid fa-file-lines text-indigo-600 dark:text-indigo-300" aria-hidden="true"></i>
                                                <span class="truncate">{{ ui_phrase('Inquiries') }}</span>
                                            </span>
                                            <span class="inline-flex min-w-[20px] items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white" data-mobile-notification-count="1">
                                                {{ $inquiryCount > 99 ? '99+' : $inquiryCount }}
                                            </span>
                                        </div>
                                        <div data-mobile-notification-list="inquiries">
                                            <div class="px-3 py-4 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Loading') }}</div>
                                        </div>
                                    </section>
                                @endif

                                @if (($itineraryAssignmentNotif['visible'] ?? false))
                                    <section
                                        class="border-b border-gray-100 last:border-b-0 dark:border-gray-800 {{ $itineraryAssignmentCount > 0 ? '' : 'hidden' }}"
                                        data-mobile-notification-group="1"
                                        data-mobile-notification-module="itineraries"
                                        data-mobile-notification-initial-count="{{ $itineraryAssignmentCount }}"
                                    >
                                        <div class="flex items-center justify-between gap-2 bg-gray-50 px-3 py-1.5 dark:bg-gray-800">
                                            <span class="flex min-w-0 items-center gap-2 text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                                <i class="fa-solid fa-route text-green-600 dark:text-green-300" aria-hidden="true"></i>
                                                <span class="truncate">{{ ui_phrase('Itineraries') }}</span>
                                            </span>
                                            <span class="inline-flex min-w-[20px] items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white" data-mobile-notification-count="1">
                                                {{ $itineraryAssignmentCount > 99 ? '99+' : $itineraryAssignmentCount }}
                                            </span>
                                        </div>
                                        <div data-mobile-notification-list="itineraries">
                                            <div class="px-3 py-4 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Loading') }}</div>
                                        </div>
                                    </section>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                <div class="hidden md:flex items-center gap-2" data-desktop-notification-group="1">
                @if (($paymentReviewNotif['visible'] ?? false))
                    <a
                        href="{{ route('payments.index', ['status' => 'pending']) }}"
                        class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg border border-amber-300 bg-amber-50 text-amber-700 hover:bg-amber-100 dark:border-amber-700 dark:bg-amber-900/20 dark:text-amber-300 dark:hover:bg-amber-900/30"
                        title="{{ ui_phrase('Payments awaiting verification') }}"
                        aria-label="{{ ui_phrase('Payments awaiting verification') }}"
                        data-payment-review-bell="1"
                    >
                        <i class="fa-solid fa-money-bill-wave"></i>
                        <span class="absolute -right-1.5 -top-1.5 inline-flex min-w-[18px] items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white {{ $paymentReviewCount > 0 ? '' : 'hidden' }}" data-payment-review-count="1">
                            {{ $paymentReviewCount > 99 ? '99+' : $paymentReviewCount }}
                        </span>
                    </a>
                    <span class="hidden" data-payment-review-notifier="1" data-endpoint="{{ route('payments.pending-count') }}"></span>
                @endif

                @if (($bookingNotif['visible'] ?? false))
                    <div
                        class="relative"
                        x-data="{ open: false, items: [] }"
                        data-booking-notification-wrapper="1"
                    >
                        <button
                            type="button"
                            class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg border border-blue-300 bg-blue-50 text-blue-700 hover:bg-blue-100 dark:border-blue-700 dark:bg-blue-900/20 dark:text-blue-300 dark:hover:bg-blue-900/30"
                            title="{{ ui_phrase('Booking Notifications') }}"
                            aria-label="{{ ui_phrase('Booking Notifications') }}"
                            data-booking-notification-bell="1"
                            x-on:click="open = ! open"
                        >
                            <i class="fa-solid fa-suitcase-rolling"></i>
                            <span class="absolute -right-1.5 -top-1.5 inline-flex min-w-[18px] items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white {{ $bookingCount > 0 ? '' : 'hidden' }}" data-booking-notification-count="1">
                                {{ $bookingCount > 99 ? '99+' : $bookingCount }}
                            </span>
                        </button>
                        <div
                            x-show="open"
                            x-cloak
                            x-on:click.outside="open = false"
                            class="absolute right-0 z-20 mt-2 w-80 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900"
                        >
                            <div class="border-b border-gray-100 px-3 py-2 text-xs font-semibold text-gray-700 dark:border-gray-800 dark:text-gray-200">
                                {{ ui_phrase('Booking Notifications') }}
                            </div>
                            <div class="max-h-80 overflow-y-auto" data-booking-notification-list="1">
                                <div class="px-3 py-4 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Loading') }}</div>
                            </div>
                        </div>
                    </div>
                    <span
                        class="hidden"
                        data-booking-notification-notifier="1"
                        data-endpoint="{{ route('bookings.notifications.poll') }}"
                        data-read-endpoint-template="{{ url('bookings/notifications/__ID__/read') }}"
                        data-user-id="{{ auth()->id() }}"
                    ></span>
                @endif

                @if (($quotationFollowUpNotif['visible'] ?? false))
                    <div
                        class="relative"
                        x-data="{ open: false, items: [] }"
                        data-quotation-follow-up-wrapper="1"
                    >
                        <button
                            type="button"
                            class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg border border-blue-300 bg-blue-50 text-blue-700 hover:bg-blue-100 dark:border-blue-700 dark:bg-blue-900/20 dark:text-blue-300 dark:hover:bg-blue-900/30 {{ $quotationFollowUpCount > 0 ? '' : 'hidden' }}"
                            title="{{ ui_phrase('Quotation Follow-up Notifications') }}"
                            aria-label="{{ ui_phrase('Quotation Follow-up Notifications') }}"
                            data-quotation-follow-up-bell="1"
                            x-on:click="open = ! open"
                        >
                            <i class="fa-solid fa-headset"></i>
                            <span class="absolute -right-1.5 -top-1.5 inline-flex min-w-[18px] items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white" data-quotation-follow-up-count="1">
                                {{ $quotationFollowUpCount > 99 ? '99+' : $quotationFollowUpCount }}
                            </span>
                        </button>
                        <div
                            x-show="open"
                            x-cloak
                            x-on:click.outside="open = false"
                            class="absolute right-0 z-20 mt-2 w-80 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900"
                        >
                            <div class="border-b border-gray-100 px-3 py-2 text-xs font-semibold text-gray-700 dark:border-gray-800 dark:text-gray-200">
                                {{ ui_phrase('Quotation Follow-up Notifications') }}
                            </div>
                            <div class="max-h-80 overflow-y-auto" data-quotation-follow-up-list="1">
                                <div class="px-3 py-4 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Loading') }}</div>
                            </div>
                        </div>
                    </div>
                    <span
                        class="hidden"
                        data-quotation-follow-up-notifier="1"
                        data-endpoint="{{ route('quotation-follow-up-notifications.poll') }}"
                        data-read-endpoint-template="{{ url('quotation-follow-up-notifications/__ID__/read') }}"
                        data-user-id="{{ auth()->id() }}"
                    ></span>
                @endif

                @if (($editorManualNotif['visible'] ?? false))
                    <a
                        href="{{ route('itineraries.manual-item-validation-queue') }}"
                        class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg border border-cyan-300 bg-cyan-50 text-cyan-700 hover:bg-cyan-100 dark:border-cyan-700 dark:bg-cyan-900/20 dark:text-cyan-300 dark:hover:bg-cyan-900/30 {{ $editorManualCount > 0 ? '' : 'hidden' }}"
                        title="{{ ui_phrase('Manual itinerary items need editor validation') }}"
                        aria-label="{{ ui_phrase('Manual itinerary items need editor validation') }}"
                        data-editor-manual-item-bell="1"
                    >
                        <i class="fa-solid fa-clipboard-check"></i>
                        <span class="absolute -right-1.5 -top-1.5 inline-flex min-w-[18px] items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white" data-editor-manual-item-count="1">
                            {{ $editorManualCount > 99 ? '99+' : $editorManualCount }}
                        </span>
                    </a>
                    <span
                        class="hidden"
                        data-editor-manual-item-notifier="1"
                        data-endpoint="{{ route('itineraries.manual-item-notifications.poll') }}"
                        data-user-id="{{ auth()->id() }}"
                    ></span>
                @endif

                @if (($inquiryNotif['visible'] ?? false))
                    <div class="relative" x-data="{ open: false }" data-inquiry-notification-wrapper="1">
                        <button type="button" class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg border border-indigo-300 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 dark:border-indigo-700 dark:bg-indigo-900/20 dark:text-indigo-300 dark:hover:bg-indigo-900/30 {{ $inquiryCount > 0 ? '' : 'hidden' }}" title="{{ ui_phrase('Inquiry Notifications') }}" aria-label="{{ ui_phrase('Inquiry Notifications') }}" data-inquiry-notification-bell="1" x-on:click="open = ! open">
                            <i class="fa-solid fa-file-lines"></i>
                            <span class="absolute -right-1.5 -top-1.5 inline-flex min-w-[18px] items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white" data-inquiry-notification-count="1">{{ $inquiryCount > 99 ? '99+' : $inquiryCount }}</span>
                        </button>
                        <div x-show="open" x-cloak x-on:click.outside="open = false" class="absolute right-0 z-20 mt-2 w-80 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900">
                            <div class="flex items-center justify-between border-b border-gray-100 px-3 py-2 text-xs font-semibold text-gray-700 dark:border-gray-800 dark:text-gray-200">
                                <span>{{ ui_phrase('Inquiry Notifications') }}</span>
                                <a href="{{ route('inquiries.index') }}" class="font-medium text-indigo-600 hover:underline dark:text-indigo-300">{{ ui_phrase('View all') }}</a>
                            </div>
                            <div class="max-h-80 overflow-y-auto" data-inquiry-notification-list="1"><div class="px-3 py-4 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Loading') }}</div></div>
                        </div>
                    </div>
                    <span class="hidden" data-inquiry-notifier="1" data-endpoint="{{ route('inquiries.notifications.poll') }}" data-user-id="{{ auth()->id() }}"></span>
                @endif
                @if (($itineraryAssignmentNotif['visible'] ?? false))
                    <div
                        class="relative"
                        x-data="{ open: false, items: [] }"
                        data-itinerary-assignment-wrapper="1"
                    >
                        <button
                            type="button"
                            class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg border border-green-300 bg-green-50 text-green-700 hover:bg-green-100 dark:border-green-700 dark:bg-green-900/20 dark:text-green-300 dark:hover:bg-green-900/30 {{ $itineraryAssignmentCount > 0 ? '' : 'hidden' }}"
                            title="{{ ui_phrase('Itinerary Assignment Notifications') }}"
                            aria-label="{{ ui_phrase('Itinerary Assignment Notifications') }}"
                            data-itinerary-assignment-bell="1"
                            x-on:click="open = ! open"
                        >
                            <i class="fa-solid fa-route"></i>
                            <span class="absolute -right-1.5 -top-1.5 inline-flex min-w-[18px] items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white" data-itinerary-assignment-count="1">
                                {{ $itineraryAssignmentCount > 99 ? '99+' : $itineraryAssignmentCount }}
                            </span>
                        </button>
                        <div
                            x-show="open"
                            x-cloak
                            x-on:click.outside="open = false"
                            class="absolute right-0 z-20 mt-2 w-80 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900"
                        >
                            <div class="border-b border-gray-100 px-3 py-2 text-xs font-semibold text-gray-700 dark:border-gray-800 dark:text-gray-200">
                                {{ ui_phrase('Itinerary Assignment Notifications') }}
                            </div>
                            <div class="max-h-80 overflow-y-auto" data-itinerary-assignment-list="1">
                                <div class="px-3 py-4 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Loading') }}</div>
                            </div>
                        </div>
                    </div>
                    <span
                        class="hidden"
                        data-itinerary-assignment-notifier="1"
                        data-endpoint="{{ route('itineraries.assignment-notifications.poll') }}"
                        data-user-id="{{ auth()->id() }}"
                    ></span>
                @endif
                </div>

                @php
                    $supportedLocales = (array) config('app.supported_locales', []);
                    $activeLocale = (string) app()->getLocale();
                    $localeShortLabels = [
                        'en' => 'EN',
                        'zh_Hant' => '繁',
                        'zh_Hans' => '简',
                    ];
                    $activeLocaleShort = $localeShortLabels[$activeLocale] ?? strtoupper(substr($activeLocale, 0, 2));
                @endphp

                <!-- Language Switch -->
                <div x-data="{ open: false }" class="relative shrink-0">
                    <button
                        type="button"
                        @click="open = !open"
                        class="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-2.5 py-1.5 text-gray-700 dark:border-gray-700 dark:text-gray-200"
                        title="{{ ui_phrase('Switch Language') }}"
                        aria-label="{{ ui_phrase('Switch Language') }}"
                    >
                        <i class="fa-solid fa-language"></i>
                        <span class="hidden sm:inline truncate max-w-[140px] md:max-w-[180px]">{{ $activeLocaleShort }}</span>
                        <i class="fa-solid fa-chevron-down text-[10px] transition-transform" :class="open ? 'rotate-180' : ''"></i>
                    </button>

                    <div
                        x-show="open"
                        @click.outside="open = false"
                        x-cloak
                        class="absolute right-0 mt-2 w-44 rounded-lg border bg-white py-1 shadow-lg dark:border-gray-700 dark:bg-gray-800 z-10"
                    >
                        @foreach ($supportedLocales as $localeKey => $localeLabel)
                            <form method="POST" action="{{ route('locale.set') }}">
                                @csrf
                                <input type="hidden" name="locale" value="{{ $localeKey }}">
                                <button
                                    type="submit"
                                    class="flex w-full items-center justify-between px-3 py-2 text-left text-sm hover:bg-gray-100 dark:hover:bg-gray-700 {{ $activeLocale === $localeKey ? 'font-semibold text-indigo-600 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-200' }}"
                                >
                                    <span>{{ $localeLabel }}</span>
                                    @if ($activeLocale === $localeKey)
                                        <i class="fa-solid fa-check text-xs"></i>
                                    @endif
                                </button>
                            </form>
                        @endforeach
                    </div>
                </div>

                @can('module.currencies.access')
                    <a href="{{ route('currencies.index') }}" class="hidden sm:inline-flex h-9 w-9 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:border-indigo-300 hover:text-indigo-600 dark:border-gray-700 dark:text-gray-200" title="{{ ui_phrase('Currencies') }}">
                        <i class="fa-solid fa-coins"></i>
                    </a>
                @endcan

                <button
                    type="button"
                    id="fullscreen-toggle-btn"
                    class="hidden sm:inline-flex items-center justify-center h-9 w-9 rounded-lg border border-gray-200 text-gray-600 hover:border-indigo-300 hover:text-indigo-600 dark:border-gray-700 dark:text-gray-200 dark:hover:border-indigo-600 dark:hover:text-indigo-300"
                    title="{{ ui_phrase('Toggle fullscreen') }}"
                    aria-label="Toggle fullscreen"
                >
                    <i class="fa-solid fa-expand" data-fullscreen-icon></i>
                </button>

                <!-- Dark Mode Toggle -->
                <button @click="toggleTheme()"
                         class="inline-flex items-center justify-center h-9 w-9 rounded-lg border border-gray-200 transition-colors duration-200 dark:border-gray-700"
                        :class="dark ? 'text-yellow-400 hover:text-yellow-300' : 'text-gray-500 hover:text-amber-500'"
                        :title="dark ? '{{ ui_phrase('Dark mode on') }}' : '{{ ui_phrase('Light mode on') }}'">
                    <svg x-show="!dark" xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                    </svg>
                    <svg x-show="dark" xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/>
                    </svg>
                </button>

                <!-- User Dropdown -->
                <div x-data="{ open: false }" class="relative shrink-0">
                    <button @click="open = !open"
                             class="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-2.5 py-1.5 text-gray-700 dark:border-gray-700 dark:text-gray-200">
                        <span class="inline-flex h-4 w-4 items-center justify-center text-xs">
                            <i class="fa-solid fa-user"></i>
                        </span>
                        <span class="hidden sm:inline truncate max-w-[140px] md:max-w-[180px]">{{ auth()->user()->name }}</span>
                        <span class="sm:hidden text-sm font-medium">{{ ui_phrase('User') }}</span>
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 transition-transform" :class="open ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                    </button>

                    <div x-show="open"
                         @click.outside="open = false"
                         x-cloak class="absolute right-0 mt-2 w-44 sm:w-48 bg-white dark:bg-gray-800 rounded-lg shadow-lg border dark:border-gray-700 py-1 z-10">

                        <a href="{{ route('profile.edit') }}"  class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">
                            {{ ui_phrase('Profile') }}
                        </a>
                        @can('module.quotations.access')
                            @if (Route::has('quotations.my'))
                                <a href="{{ route('quotations.my') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">
                                    {{ ui_phrase('My Quotations') }}
                                </a>
                            @endif
                        @endcan

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"  class="w-full text-left px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">
                                {{ ui_phrase('Logout') }}
                            </button>
                        </form>

                    </div>
                </div>

            </div>

        </header>

        <!-- PAGE CONTENT -->
        <main class="app-content flex-1 min-h-0 overflow-y-auto px-3 pt-6 pb-6 sm:px-5 sm:py-5 lg:px-5 xl:px-6" data-page-progressive-content>
            <div class="app-page-shell">
            @php
                $routeName = (string) (Route::currentRouteName() ?? '');
                $routeParts = $routeName !== '' ? explode('.', $routeName) : [];
                $routeAction = !empty($routeParts) ? strtolower((string) end($routeParts)) : 'index';
                $routeResource = !empty($routeParts) ? strtolower((string) $routeParts[0]) : 'dashboard';
                $defaultTitleBase = \Illuminate\Support\Str::headline(str_replace(['-', '_'], ' ', $routeResource));
                $defaultTitle = ui_phrase($defaultTitleBase);
                $defaultSubtitle = ui_phrase(match ($routeAction) {
                    'index' => 'Browse and manage data.',
                    'create', 'store' => 'Create a new record.',
                    'edit', 'update' => 'Update existing data.',
                    'show' => 'Review complete detail information.',
                    default => 'Page information and actions.',
                });
                $rawPageTitle = trim((string) $__env->yieldContent('page_title'));
                $rawPageSubtitle = trim((string) $__env->yieldContent('page_subtitle'));

                // Guard against unfinished placeholder copy such as
                // "page title", "show page title", "page subtitle", etc.
                $hasPlaceholderTitle = $rawPageTitle !== ''
                    && str_contains(strtolower($rawPageTitle), 'page title');
                $hasPlaceholderSubtitle = $rawPageSubtitle !== ''
                    && str_contains(strtolower($rawPageSubtitle), 'page subtitle');

                $pageTitle = ($rawPageTitle !== '' && ! $hasPlaceholderTitle)
                    ? ui_phrase($rawPageTitle)
                    : $defaultTitle;
                $pageSubtitle = ($rawPageSubtitle !== '' && ! $hasPlaceholderSubtitle)
                    ? ui_phrase($rawPageSubtitle)
                    : $defaultSubtitle;
                $hidePageHeader = trim((string) $__env->yieldContent('page_header_hidden')) === '1';
                $rawPageActions = (string) $__env->yieldContent('page_actions');
                $normalizeBreadcrumbToken = function (string $value): string {
                    $value = \Illuminate\Support\Str::replace('-', '_', trim($value));
                    $value = \Illuminate\Support\Str::snake($value);
                    $value = preg_replace('/[^a-z0-9_]+/', '_', (string) $value) ?? '';
                    $value = preg_replace('/_+/', '_', (string) $value) ?? '';

                    return trim((string) $value, '_');
                };
                $actionLabel = (function () use ($routeAction, $normalizeBreadcrumbToken): string {
                    $normalized = $normalizeBreadcrumbToken($routeAction);
                    $actionAlias = match ($normalized) {
                        'store' => 'create',
                        'update' => 'edit',
                        default => $normalized,
                    };
                    $label = \Illuminate\Support\Str::headline(str_replace('_', ' ', $actionAlias));
                    return ui_phrase($label);
                })();
                $resourceLabel = (function () use ($routeResource, $normalizeBreadcrumbToken): string {
                    $normalized = $normalizeBreadcrumbToken($routeResource);
                    if (function_exists('ui_phrase')) {
                        return ui_phrase($routeResource);
                    }

                    return \Illuminate\Support\Str::headline(str_replace('-', ' ', $routeResource));
                })();
                $breadcrumbs = [
                    [
                        'label' => ui_phrase('Dashboard'),
                        'url' => \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : url('/'),
                    ],
                ];
                if ($routeResource !== 'dashboard') {
                    $indexRoute = $routeResource . '.index';
                    $breadcrumbs[] = [
                        'label' => $resourceLabel,
                        'url' => \Illuminate\Support\Facades\Route::has($indexRoute) ? route($indexRoute) : null,
                    ];
                    if (! in_array($routeAction, ['index'], true)) {
                        $breadcrumbs[] = [
                            'label' => $actionLabel,
                        ];
                    }
                }
                $backRoute = $routeResource . '.index';
                $backUrl = \Illuminate\Support\Facades\Route::has($backRoute)
                    ? route($backRoute)
                    : url()->previous();
                $showDefaultBackAction = in_array($routeAction, ['show', 'edit', 'create'], true)
                    && ! str_contains($rawPageActions, 'data-page-back-action');
            @endphp
            @unless ($hidePageHeader)
                <section class="mb-3">
                    <x-page-header :title="$pageTitle" :description="$pageSubtitle" :breadcrumbs="$breadcrumbs">
                        @if ($showDefaultBackAction)
                            <a href="{{ $backUrl }}" class="btn-ghost" data-page-back-action>
                                <svg xmlns="http://www.w3.org/2000/svg"
                                width="18"
                                height="18"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M19 12H5"/>
                                <path d="m12 19-7-7 7-7"/>
                            </svg>
                            {{ ui_phrase('Back') }}
                        </a>
                        @endif
                        @hasSection('page_actions')
                            @yield('page_actions')
                        @endif
                    </x-page-header>
                </section>
            @endunless
            @include('components.flash-messages')
            @yield('content')
            </div>
        </main>

    </div>
</div>

<div id="pwa-install-banner" class="pwa-install-banner hidden" role="dialog" aria-live="polite" aria-label="Install app banner">
    <div class="pwa-install-banner__card">
        <div class="pwa-install-banner__header">
            <p class="pwa-install-banner__title">{{ ui_phrase('Install Aplikasi') }}</p>
            <button type="button" id="pwa-install-close" class="pwa-install-banner__close" aria-label="Tutup banner install">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <p id="pwa-install-message" class="pwa-install-banner__message"></p>
        <div class="pwa-install-banner__actions">
            <button type="button" id="pwa-install-action" class="btn-primary-sm hidden">{{ ui_phrase('Install Sekarang') }}</button>
            <button type="button" id="pwa-install-later" class="btn-ghost-sm">{{ ui_phrase('Nanti') }}</button>
        </div>
    </div>
</div>

<script>
    function siteData() {
        return {
            dark: @json((auth()->user()->theme_preference ?? 'light') === 'dark'),
            sidebarOpen: false,
            sidebarCollapsed: false,
            toggleSidebar() {
                this.sidebarCollapsed = !this.sidebarCollapsed;
            },
            async toggleTheme() {
                this.dark = !this.dark;
                try {
                    await fetch(@json(route('profile.theme')), {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').getAttribute('content'),
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            theme: this.dark ? 'dark' : 'light'
                        })
                    });
                } catch (e) {
                    // Keep UI responsive even if request fails.
                }
            }
        };
    }

    @php
        $currencyMeta = \App\Support\Currency::meta($currentCurrency ?? 'IDR');
        $currencyRateToIdr = is_array($currencyMeta) ? (float) ($currencyMeta['rate_to_idr'] ?? 1) : 1;
        $currencyDecimals = is_array($currencyMeta) ? (int) ($currencyMeta['decimal_places'] ?? 0) : 0;
        $currencySymbol = is_array($currencyMeta) ? (string) ($currencyMeta['symbol'] ?? '') : '';
        if ($currencySymbol === '') {
            $currencySymbol = strtoupper((string) ($currentCurrency ?? 'IDR')) === 'IDR' ? 'Rp' : strtoupper((string) ($currentCurrency ?? 'IDR'));
        }
    @endphp
    window.appCurrency = @json($currentCurrency ?? 'IDR');
    window.appCurrencyRateToIdr = @json($currencyRateToIdr);
    window.appCurrencyDecimals = @json($currencyDecimals);
    window.appCurrencySymbol = @json($currencySymbol);
    window.currencyDecimalPlaces = @json(\App\Support\Currency::precisionMap());

    function attachRequiredMarkers(root = document) {
        const fields = root.querySelectorAll('input[required], select[required], textarea[required]');

        fields.forEach((field) => {
            if (field.type === 'hidden' || field.disabled) {
                return;
            }

            let label = null;
            if (field.id) {
                label = document.querySelector(`label[for="${CSS.escape(field.id)}"]`);
            }

            if (!label) {
                label = field.closest('label');
            }

            if (!label) {
                return;
            }

            if (label.querySelector('.required-asterisk')) {
                return;
            }

            const marker = document.createElement('span');
            marker.className = 'required-asterisk';
            marker.setAttribute('aria-hidden', 'true');
            marker.textContent = '*';
            label.appendChild(marker);
        });
    }

    const moneyPrecisionForField = (field) => {
        if (field?.dataset?.moneyPercent === '1') return 2;

        const explicitPrecision = field?.dataset?.moneyPrecision;
        if (explicitPrecision !== undefined && explicitPrecision !== '') {
            const precision = Number(explicitPrecision);
            if (Number.isFinite(precision)) return Math.min(8, Math.max(0, Math.trunc(precision)));
        }

        const currencyCode = String(field?.dataset?.moneyCurrency || window.appCurrency || 'IDR').toUpperCase();
        const mappedPrecision = Number(window.currencyDecimalPlaces?.[currencyCode]);
        if (Number.isFinite(mappedPrecision) && mappedPrecision >= 0) {
            return Math.min(8, Math.max(0, Math.trunc(mappedPrecision)));
        }

        return Math.max(0, Number(window.appCurrencyDecimals) || 0);
    };

    const moneyLocaleForField = (field) => {
        if (field?.dataset?.moneyPercent === '1') return 'en-US';
        if (field?.dataset?.moneyLocale) return String(field.dataset.moneyLocale);

        const currencyCode = String(field?.dataset?.moneyCurrency || window.appCurrency || 'IDR').toUpperCase();
        return currencyCode === 'IDR' && moneyPrecisionForField(field) === 0 ? 'id-ID' : 'en-US';
    };

    const normalizeMoneyInputValue = (value, field) => {
        const raw = String(value ?? '').trim();
        if (raw === '') return '';

        const precision = moneyPrecisionForField(field);
        const locale = moneyLocaleForField(field);
        let normalized = raw;

        if (locale === 'id-ID') {
            if (precision === 0) {
                normalized = normalized.replace(/[.,]/g, '');
            } else if (normalized.includes(',')) {
                normalized = normalized.replace(/\./g, '').replace(',', '.');
            } else if (/^\d{1,3}(?:\.\d{3})+$/.test(normalized)) {
                normalized = normalized.replace(/\./g, '');
            }
        } else {
            normalized = normalized.replace(/,/g, '');
        }

        normalized = normalized.replace(/[^\d.-]/g, '');
        const isNegative = normalized.startsWith('-');
        normalized = normalized.replace(/-/g, '');

        const parts = normalized.split('.');
        const whole = String(parts.shift() || '').replace(/\D/g, '') || '0';
        const fraction = parts.join('').replace(/\D/g, '').slice(0, precision);
        const canonical = (isNegative ? '-' : '') + whole + (precision > 0 && fraction.length ? '.' + fraction : '');

        return Number.isFinite(Number(canonical)) ? canonical : '';
    };

    const formatMoneyInputValue = (value, field) => {
        const raw = String(value ?? '').trim();
        if (raw === '') return '';

        const precision = moneyPrecisionForField(field);
        const locale = moneyLocaleForField(field);
        const decimalSeparator = locale === 'id-ID' ? ',' : '.';
        const trailingDecimal = precision > 0 && raw.endsWith(decimalSeparator);
        const normalized = normalizeMoneyInputValue(raw, field);
        if (normalized === '') return '';

        const number = Number(normalized);
        if (!Number.isFinite(number)) return '';

        const formatted = new Intl.NumberFormat(locale, {
            minimumFractionDigits: 0,
            maximumFractionDigits: precision,
        }).format(number);

        return trailingDecimal ? formatted + decimalSeparator : formatted;
    };

    function attachMoneyHints(root = document) {
        const moneyPattern = /(contract_rate|publish_rate|unit_price|overtime_rate|optional_rate|kick_back|markup|price|amount|fee|cost|discount|total|final_amount|sub_total)/i;
        const fields = root.querySelectorAll('input[data-money-input="1"], input[type="number"], input[inputmode="decimal"], input[inputmode="numeric"], input[type="text"]');
        const currencyBadgeText = window.appCurrencySymbol || window.appCurrency || 'IDR';
        const badgeTextForField = (field) => String(field?.dataset?.moneyBadgeDefault || currencyBadgeText);

        const ensureLeftAffixWrapper = (field) => {
            if (!(field instanceof HTMLInputElement)) {
                return null;
            }

            const existingWrapper = field.closest('.input-with-left-affix');
            if (existingWrapper) {
                let existingBadge = existingWrapper.querySelector('[data-money-badge="1"]');
                if (!existingBadge) {
                    existingBadge = document.createElement('span');
                    existingBadge.className = 'input-left-affix rounded-md border border-gray-200 bg-gray-50 px-1.5 py-0.5 text-[10px] font-semibold text-gray-600 shadow-sm dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200';
                    existingBadge.setAttribute('data-money-badge', '1');
                    const fieldBadgeText = badgeTextForField(field);
                    existingBadge.setAttribute('data-money-badge-default', fieldBadgeText);
                    existingBadge.textContent = fieldBadgeText;
                    existingWrapper.appendChild(existingBadge);
                }
                return existingBadge;
            }

            const wrapper = document.createElement('div');
            wrapper.className = 'input-with-left-affix';

            const parent = field.parentElement;
            if (!parent) {
                return null;
            }

            parent.insertBefore(wrapper, field);
            wrapper.appendChild(field);

            const badge = document.createElement('span');
            badge.className = 'input-left-affix rounded-md border border-gray-200 bg-gray-50 px-1.5 py-0.5 text-[10px] font-semibold text-gray-600 shadow-sm dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200';
            badge.setAttribute('data-money-badge', '1');
            const fieldBadgeText = badgeTextForField(field);
            badge.setAttribute('data-money-badge-default', fieldBadgeText);
            badge.textContent = fieldBadgeText;
            wrapper.appendChild(badge);

            return badge;
        };

        const findRelatedMarkupTypeSelect = (field) => {
            if (!(field instanceof HTMLInputElement)) {
                return null;
            }

            const fieldName = String(field.getAttribute('name') || '').trim();
            const isMarkupField = /\bmarkup\b/i.test(fieldName) || field.dataset.hotelRate === 'markup';
            const isFeeField = /\[fee_value\]|\bfee_value\b/i.test(fieldName);
            if (!isMarkupField && !isFeeField) {
                return null;
            }

            const candidates = [];
            if (fieldName.includes('[markup]')) {
                candidates.push(fieldName.replace('[markup]', '[markup_type]'));
            }
            if (fieldName.includes('[fee_value]')) {
                candidates.push(fieldName.replace('[fee_value]', '[fee_type]'));
            }
            if (/_markup$/i.test(fieldName)) {
                candidates.push(fieldName.replace(/_markup$/i, '_markup_type'));
            }
            if (/\bmarkup$/i.test(fieldName)) {
                candidates.push(fieldName.replace(/\bmarkup$/i, 'markup_type'));
            }

            const form = field.closest('form');
            if (form && typeof CSS !== 'undefined' && typeof CSS.escape === 'function') {
                for (const candidate of candidates) {
                    const select = form.querySelector(`select[name="${CSS.escape(candidate)}"]`);
                    if (select) {
                        return select;
                    }
                }
            }

            const rowScope = field.closest('[data-row], tr, .grid, .space-y-3, .space-y-4');
            if (rowScope) {
                const rowSelect = rowScope.querySelector('[data-hotel-rate="markup_type"], select[name*="markup_type"], select[name*="fee_type"]');
                if (rowSelect) {
                    return rowSelect;
                }
            }

            return null;
        };

        fields.forEach((field) => {
            if (field.dataset.moneySkip === '1') {
                return;
            }

            if (field.dataset.moneyHintBound === '1') {
                return;
            }

            const name = (field.getAttribute('name') || field.id || '').trim();
            const explicitMoneyInput = field.dataset.moneyInput === '1';
            const looksLikeMoneyField = name && moneyPattern.test(name);
            if (!explicitMoneyInput && !looksLikeMoneyField) {
                return;
            }

            field.dataset.moneyHintBound = '1';
            field.dataset.moneyFormatBound = '1';
            field.dataset.moneyCurrency = String(field.dataset.moneyCurrency || window.appCurrency || 'IDR').toUpperCase();
            field.classList.add('pl-14', 'text-right');
            field.setAttribute('inputmode', moneyPrecisionForField(field) > 0 ? 'decimal' : 'numeric');
            field.setAttribute('autocomplete', 'off');

            if (field.type === 'number') {
                field.type = 'text';
            }

            const badge = ensureLeftAffixWrapper(field);
            const markupTypeSelect = findRelatedMarkupTypeSelect(field);
            const syncBadge = () => {
                const isPercent = markupTypeSelect && String(markupTypeSelect.value || 'fixed').toLowerCase() === 'percent';
                field.dataset.moneyPercent = isPercent ? '1' : '0';
                field.setAttribute('inputmode', moneyPrecisionForField(field) > 0 ? 'decimal' : 'numeric');

                if (!badge) {
                    return;
                }

                const fieldCurrencyBadge = badge.dataset.moneyBadgeDefault || currencyBadgeText;
                badge.textContent = isPercent ? '%' : fieldCurrencyBadge;
            };

            const applyFormat = () => {
                field.value = formatMoneyInputValue(field.value, field);
            };

            syncBadge();
            if (field.value) {
                applyFormat();
            }

            field.addEventListener('input', applyFormat);
            field.addEventListener('change', applyFormat);
            if (markupTypeSelect && markupTypeSelect.dataset.moneyBadgeBound !== '1') {
                markupTypeSelect.dataset.moneyBadgeBound = '1';
                markupTypeSelect.addEventListener('change', () => {
                    syncBadge();
                    applyFormat();
                });
            }

            // Money inputs follow the selected currency metadata and precision.
        });
    }

    function normalizeMoneyInputsBeforeSubmit() {
        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) {
                return;
            }

            form.querySelectorAll('input[data-money-format-bound="1"]').forEach((field) => {
                if (!(field instanceof HTMLInputElement)) {
                    return;
                }
                field.value = normalizeMoneyInputValue(field.value, field);
            });
        }, true);
    }

    document.addEventListener('DOMContentLoaded', () => {
        normalizeMoneyInputsBeforeSubmit();
        attachRequiredMarkers(document);
        attachMoneyHints(document);
        enhanceAddButtons(document);
        enhanceRemoveButtons(document);

        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                mutation.addedNodes.forEach((node) => {
                    if (node.nodeType === Node.ELEMENT_NODE) {
                        attachRequiredMarkers(node);
                        attachMoneyHints(node);
                        enhanceAddButtons(node);
                        enhanceRemoveButtons(node);
                    }
                });
            });
        });

        observer.observe(document.body, { childList: true, subtree: true });
    });

    document.addEventListener('DOMContentLoaded', () => {
        enhanceAddButtons(document);
        enhanceRemoveButtons(document);
        localizeTimes(document);
        initBookingNotificationNotifier();
        initQuotationFollowUpNotifier();
        initPaymentReviewNotifier();
        initEditorManualItemNotifier();
        initInquiryNotifier();
        initItineraryAssignmentNotifier();

        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                mutation.addedNodes.forEach((node) => {
                    if (node.nodeType === Node.ELEMENT_NODE) {
                        enhanceAddButtons(node);
                        enhanceRemoveButtons(node);
                        localizeTimes(node);
                    }
                });
            });
        });

        observer.observe(document.body, { childList: true, subtree: true });
    });

    function enhanceAddButtons(root = document) {
        const nodes = root.querySelectorAll('a, button');
        nodes.forEach((node) => {
            if (node.dataset.addStyled === '1' || node.dataset.skipAddStyle === '1') {
                return;
            }

            const label = (node.textContent || '').trim();
            if (!/^(add|tambah)\b/i.test(label)) {
                return;
            }

            const classList = node.classList;
            const isSmall = Array.from(classList).some((item) => item.endsWith('-sm'));
            const removeList = [
                'btn-ghost', 'btn-outline', 'btn-secondary', 'btn-muted', 'btn-danger', 'btn-warning',
                'btn-ghost-sm', 'btn-outline-sm', 'btn-secondary-sm', 'btn-muted-sm', 'btn-danger-sm', 'btn-warning-sm',
            ];
            removeList.forEach((cls) => classList.remove(cls));
            classList.add(isSmall ? 'btn-primary-sm' : 'btn-primary');

            if (!node.querySelector('.btn-add-icon')) {
                const icon = document.createElement('i');
                icon.className = 'fa-solid fa-plus btn-add-icon';
                node.insertAdjacentElement('afterbegin', icon);
            }

            node.dataset.addStyled = '1';
        });
    }

    function enhanceRemoveButtons(root = document) {
        const nodes = root.querySelectorAll('a, button');
        nodes.forEach((node) => {
            if (node.dataset.removeStyled === '1' || node.dataset.skipRemoveStyle === '1') {
                return;
            }

            if (node.closest('table') || node.closest('.app-table')) {
                return;
            }

            const label = (node.textContent || '').trim();
            if (!/^(remove|hapus)\b/i.test(label)) {
                return;
            }

            const classList = node.classList;
            const isSmall = Array.from(classList).some((item) => item.endsWith('-sm'));
            const removeList = [
                'btn-ghost', 'btn-outline', 'btn-secondary', 'btn-muted', 'btn-warning',
                'btn-ghost-sm', 'btn-outline-sm', 'btn-secondary-sm', 'btn-muted-sm', 'btn-warning-sm',
            ];
            removeList.forEach((cls) => classList.remove(cls));
            classList.add(isSmall ? 'btn-danger-sm' : 'btn-danger');

            if (!node.querySelector('.btn-remove-icon')) {
                const icon = document.createElement('i');
                icon.className = 'fa-solid fa-trash btn-remove-icon';
                node.insertAdjacentElement('afterbegin', icon);
            }

            node.dataset.removeStyled = '1';
        });
    }

    function localizeTimes(root = document) {
        const nodes = root.querySelectorAll('[data-local-time="1"]');
        if (!nodes.length) {
            return;
        }

        const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
        nodes.forEach((node) => {
            const iso = node.getAttribute('datetime');
            if (!iso) return;

            const parsed = new Date(iso);
            if (Number.isNaN(parsed.getTime())) return;

            const showTimezone = node.hasAttribute('data-local-timezone');
            const parts = new Intl.DateTimeFormat('en-CA', {
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
                hour12: false,
                timeZone: timezone,
            }).formatToParts(parsed);
            const map = Object.fromEntries(parts.map((part) => [part.type, part.value]));
            const formatted = `${map.year}-${map.month}-${map.day} (${map.hour}:${map.minute})`;

            if (showTimezone) {
                const tzName = new Intl.DateTimeFormat('en', {
                    timeZone: timezone,
                    timeZoneName: 'short',
                }).formatToParts(parsed).find((part) => part.type === 'timeZoneName')?.value;
                node.textContent = tzName ? `${formatted} ${tzName}` : formatted;
            } else {
                node.textContent = formatted;
            }
            node.setAttribute('title', `${iso} UTC`);
        });
    }

    function updateMobileNotificationModule(moduleKey, count) {
        const counts = window.__mobileNotificationModuleCounts || (window.__mobileNotificationModuleCounts = {});
        if (Object.keys(counts).length === 0) {
            document.querySelectorAll('[data-mobile-notification-group][data-mobile-notification-module]').forEach((node) => {
                const key = node.getAttribute('data-mobile-notification-module');
                if (!key || Object.prototype.hasOwnProperty.call(counts, key)) {
                    return;
                }
                const initial = Number(node.getAttribute('data-mobile-notification-initial-count') || 0);
                counts[key] = Number.isFinite(initial) ? Math.max(0, initial) : 0;
            });
        }
        if (!moduleKey) {
            return;
        }

        const safeCount = Number.isFinite(Number(count)) ? Math.max(0, Number(count)) : 0;
        counts[moduleKey] = safeCount;

        const groupNode = document.querySelector(`[data-mobile-notification-group][data-mobile-notification-module="${moduleKey}"]`);
        if (groupNode) {
            groupNode.classList.toggle('hidden', safeCount < 1);
            const groupCountNode = groupNode.querySelector('[data-mobile-notification-count="1"]');
            if (groupCountNode) {
                groupCountNode.textContent = safeCount > 99 ? '99+' : String(safeCount);
            }
        }

        const total = Object.values(counts).reduce((sum, value) => {
            const safeValue = Number.isFinite(Number(value)) ? Math.max(0, Number(value)) : 0;
            return sum + safeValue;
        }, 0);
        const totalNode = document.querySelector('[data-mobile-notification-total="1"]');
        if (totalNode) {
            totalNode.textContent = total > 99 ? '99+' : String(total);
            totalNode.classList.toggle('hidden', total < 1);
        }
        const emptyNode = document.querySelector('[data-mobile-notification-empty="1"]');
        if (emptyNode) {
            emptyNode.classList.toggle('hidden', total > 0);
        }
    }

    function initBookingNotificationNotifier() {
        const configNode = document.querySelector('[data-booking-notification-notifier="1"]');
        if (!configNode || configNode.dataset.bound === '1') {
            return;
        }
        configNode.dataset.bound = '1';

        const endpoint = configNode.getAttribute('data-endpoint');
        const readEndpointTemplate = configNode.getAttribute('data-read-endpoint-template') || '';
        const userId = configNode.getAttribute('data-user-id') || '0';
        const bellNode = document.querySelector('[data-booking-notification-bell="1"]');
        const countNode = bellNode ? bellNode.querySelector('[data-booking-notification-count="1"]') : null;
        const listNode = document.querySelector('[data-booking-notification-list="1"]');
        const mobileListNode = document.querySelector('[data-mobile-notification-list="bookings"]');
        const storageKey = `booking_notification_latest_${userId}`;

        if (!endpoint || !bellNode || !countNode || !listNode) {
            return;
        }

        let bootstrapped = false;

        const severityClass = (severity) => {
            if (severity === 'danger') return 'border-l-rose-500';
            if (severity === 'warning') return 'border-l-amber-500';
            return 'border-l-blue-500';
        };
        const escapeHtml = (value) => String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');

        const setBellCount = (count) => {
            const safeCount = Number.isFinite(Number(count)) ? Math.max(0, Number(count)) : 0;
            bellNode.classList.remove('hidden');
            if (safeCount > 0) {
                countNode.classList.remove('hidden');
                countNode.textContent = safeCount > 99 ? '99+' : String(safeCount);
            } else {
                countNode.classList.add('hidden');
                countNode.textContent = '0';
            }
            updateMobileNotificationModule('bookings', safeCount);
        };

        const markRead = async (id) => {
            if (!id || !readEndpointTemplate) return;
            try {
                await fetch(readEndpointTemplate.replace('__ID__', String(id)), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    },
                    credentials: 'same-origin',
                });
            } catch (_) {
                // Ignore read marker network error.
            }
        };

        const bindReadHandlers = (container) => {
            if (!container) {
                return;
            }
            container.querySelectorAll('[data-booking-notification-read-id]').forEach((node) => {
                node.addEventListener('click', () => {
                    markRead(node.getAttribute('data-booking-notification-read-id'));
                });
            });
        };

        const renderItems = (items) => {
            const emptyHtml = `<div class="px-3 py-4 text-xs text-gray-500 dark:text-gray-400">${@json(ui_phrase('No unread booking notifications'))}</div>`;
            const html = (!Array.isArray(items) || items.length === 0)
                ? emptyHtml
                : items.map((item) => {
                    const id = item.id || '';
                    const title = escapeHtml(item.title || '');
                    const booking = escapeHtml(item.booking_number || item.quotation_number || '-');
                    const customer = escapeHtml(item.customer_name || '-');
                    const due = escapeHtml(item.due_at ? new Date(item.due_at).toLocaleString() : '-');
                    const url = item.action_url || '#';
                    return `
                        <a href="${url}" data-booking-notification-read-id="${id}" class="block border-l-4 ${severityClass(item.severity)} border-b border-gray-100 px-3 py-2 text-xs hover:bg-gray-50 dark:border-b-gray-800 dark:hover:bg-gray-800">
                            <div class="flex items-center gap-2 font-semibold text-gray-800 dark:text-gray-100">
                                <i class="fa-solid fa-suitcase-rolling"></i>
                                <span>${title}</span>
                            </div>
                            <div class="mt-1 text-gray-600 dark:text-gray-300">${booking} - ${customer}</div>
                            <div class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">${due}</div>
                        </a>
                    `;
                }).join('');

            listNode.innerHTML = html;
            bindReadHandlers(listNode);
            if (mobileListNode) {
                mobileListNode.innerHTML = html;
                bindReadHandlers(mobileListNode);
            }
        };

        const poll = async () => {
            if (document.hidden) {
                return;
            }
            try {
                const response = await fetch(endpoint, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                if (!response.ok) {
                    return;
                }
                const payload = await response.json();
                if (!payload || payload.enabled !== true) {
                    setBellCount(0);
                    renderItems([]);
                    return;
                }

                setBellCount(Number(payload.count || 0));
                renderItems(payload.items || []);

                const latestId = payload.latest && payload.latest.id ? String(payload.latest.id) : '';
                const previousLatestId = sessionStorage.getItem(storageKey) || '';
                if (!bootstrapped) {
                    if (latestId) sessionStorage.setItem(storageKey, latestId);
                    bootstrapped = true;
                    return;
                }
                if (latestId && latestId !== previousLatestId) {
                    sessionStorage.setItem(storageKey, latestId);
                }
            } catch (_) {
                // Ignore polling network error.
            }
        };

        poll();
        if (window.__bookingNotificationPollIntervalId) {
            window.clearInterval(window.__bookingNotificationPollIntervalId);
        }
        window.__bookingNotificationPollIntervalId = window.setInterval(poll, 20000);
    }

    function initQuotationFollowUpNotifier() {
        const configNode = document.querySelector('[data-quotation-follow-up-notifier="1"]');
        if (!configNode || configNode.dataset.bound === '1') {
            return;
        }
        configNode.dataset.bound = '1';

        const endpoint = configNode.getAttribute('data-endpoint');
        const readEndpointTemplate = configNode.getAttribute('data-read-endpoint-template') || '';
        const userId = configNode.getAttribute('data-user-id') || '0';
        const bellNode = document.querySelector('[data-quotation-follow-up-bell="1"]');
        const countNode = bellNode ? bellNode.querySelector('[data-quotation-follow-up-count="1"]') : null;
        const listNode = document.querySelector('[data-quotation-follow-up-list="1"]');
        const mobileListNode = document.querySelector('[data-mobile-notification-list="quotations"]');
        const storageKey = `quotation_follow_up_latest_${userId}`;

        if (!endpoint || !bellNode || !countNode || !listNode) {
            return;
        }

        let bootstrapped = false;

        const severityClass = (severity) => {
            if (severity === 'danger') return 'border-l-rose-500';
            if (severity === 'warning') return 'border-l-amber-500';
            return 'border-l-blue-500';
        };
        const escapeHtml = (value) => String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');

        const setBellCount = (count) => {
            const safeCount = Number.isFinite(Number(count)) ? Math.max(0, Number(count)) : 0;
            if (safeCount > 0) {
                bellNode.classList.remove('hidden');
                countNode.textContent = safeCount > 99 ? '99+' : String(safeCount);
            } else {
                bellNode.classList.add('hidden');
                countNode.textContent = '0';
            }
            updateMobileNotificationModule('quotations', safeCount);
        };

        const markRead = async (id) => {
            if (!id || !readEndpointTemplate) return;
            try {
                await fetch(readEndpointTemplate.replace('__ID__', String(id)), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    },
                    credentials: 'same-origin',
                });
            } catch (_) {
                // Ignore read marker network error.
            }
        };

        const bindReadHandlers = (container) => {
            if (!container) {
                return;
            }
            container.querySelectorAll('[data-quotation-follow-up-read-id]').forEach((node) => {
                node.addEventListener('click', () => {
                    markRead(node.getAttribute('data-quotation-follow-up-read-id'));
                });
            });
        };

        const renderItems = (items) => {
            const emptyHtml = `<div class="px-3 py-4 text-xs text-gray-500 dark:text-gray-400">${@json(ui_phrase('No unread follow-up notifications'))}</div>`;
            const html = (!Array.isArray(items) || items.length === 0)
                ? emptyHtml
                : items.map((item) => {
                    const id = item.id || '';
                    const title = escapeHtml(item.title || '');
                    const quotation = escapeHtml(item.quotation_number || '-');
                    const customer = escapeHtml(item.customer_name || '-');
                    const due = escapeHtml(item.due_at ? new Date(item.due_at).toLocaleString() : '-');
                    const url = item.action_url || '#';
                    return `
                        <a href="${url}" data-quotation-follow-up-read-id="${id}" class="block border-l-4 ${severityClass(item.severity)} border-b border-gray-100 px-3 py-2 text-xs hover:bg-gray-50 dark:border-b-gray-800 dark:hover:bg-gray-800">
                            <div class="flex items-center gap-2 font-semibold text-gray-800 dark:text-gray-100">
                                <i class="fa-solid fa-headset"></i>
                                <span>${title}</span>
                            </div>
                            <div class="mt-1 text-gray-600 dark:text-gray-300">${quotation} - ${customer}</div>
                            <div class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">${due}</div>
                        </a>
                    `;
                }).join('');

            listNode.innerHTML = html;
            bindReadHandlers(listNode);
            if (mobileListNode) {
                mobileListNode.innerHTML = html;
                bindReadHandlers(mobileListNode);
            }
        };

        const poll = async () => {
            if (document.hidden) {
                return;
            }
            try {
                const response = await fetch(endpoint, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                if (!response.ok) {
                    return;
                }
                const payload = await response.json();
                if (!payload || payload.enabled !== true) {
                    setBellCount(0);
                    renderItems([]);
                    return;
                }

                setBellCount(Number(payload.count || 0));
                renderItems(payload.items || []);

                const latestId = payload.latest && payload.latest.id ? String(payload.latest.id) : '';
                const previousLatestId = sessionStorage.getItem(storageKey) || '';
                if (!bootstrapped) {
                    if (latestId) sessionStorage.setItem(storageKey, latestId);
                    bootstrapped = true;
                    return;
                }
                if (latestId && latestId !== previousLatestId) {
                    sessionStorage.setItem(storageKey, latestId);
                }
            } catch (_) {
                // Ignore polling network error.
            }
        };

        poll();
        if (window.__quotationFollowUpPollIntervalId) {
            window.clearInterval(window.__quotationFollowUpPollIntervalId);
        }
        window.__quotationFollowUpPollIntervalId = window.setInterval(poll, 20000);
    }

    function initPaymentReviewNotifier() {
        if (window.__paymentReviewNotifierBound === true) return;
        const configNode = document.querySelector('[data-payment-review-notifier="1"]');
        const bellNode = document.querySelector('[data-payment-review-bell="1"]');
        const countNode = bellNode?.querySelector('[data-payment-review-count="1"]');
        const endpoint = configNode?.getAttribute('data-endpoint');
        if (!configNode || !bellNode || !countNode || !endpoint) return;

        window.__paymentReviewNotifierBound = true;
        const poll = async () => {
            try {
                const response = await fetch(endpoint, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                if (!response.ok) return;
                const payload = await response.json();
                const count = Math.max(0, Number(payload.count) || 0);
                countNode.textContent = count > 99 ? '99+' : String(count);
                countNode.classList.toggle('hidden', count === 0);
                updateMobileNotificationModule('payments', count);
            } catch (_) {
                // Keep the server-rendered count if polling is temporarily unavailable.
            }
        };

        poll();
        if (window.__paymentReviewPollIntervalId) window.clearInterval(window.__paymentReviewPollIntervalId);
        window.__paymentReviewPollIntervalId = window.setInterval(poll, 20000);
    }

    function initEditorManualItemNotifier() {
        if (window.__editorManualItemNotifierBound === true) {
            return;
        }

        const configNode = document.querySelector('[data-editor-manual-item-notifier="1"]');
        if (!configNode || configNode.dataset.bound === '1') {
            return;
        }
        configNode.dataset.bound = '1';
        window.__editorManualItemNotifierBound = true;

        const endpoint = configNode.getAttribute('data-endpoint');
        const userId = configNode.getAttribute('data-user-id') || '0';
        const bellNode = document.querySelector('[data-editor-manual-item-bell="1"]');
        const countNode = bellNode ? bellNode.querySelector('[data-editor-manual-item-count="1"]') : null;
        const listUrl = `{{ route('itineraries.manual-item-validation-queue') }}`;
        const listPath = new URL(listUrl, window.location.origin).pathname;
        const mobileListNode = document.querySelector('[data-mobile-notification-list="item_validation"]');
        const openQueueLabel = @json(ui_phrase('Open Item Validation Queue'));
        const manualValidationLabel = @json(ui_phrase('Manual item needs validation'));
        const storageKey = `editor_manual_item_latest_v2_${userId}`;

        if (!endpoint || !bellNode || !countNode) {
            return;
        }

        let bootstrapped = false;

        const escapeHtml = (value) => String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');

        const setBellCount = (count) => {
            const safeCount = Number.isFinite(Number(count)) ? Math.max(0, Number(count)) : 0;
            if (safeCount > 0) {
                bellNode.classList.remove('hidden');
                countNode.textContent = safeCount > 99 ? '99+' : String(safeCount);
            } else {
                bellNode.classList.add('hidden');
                countNode.textContent = '0';
            }
            updateMobileNotificationModule('item_validation', safeCount);
        };

        const renderMobileItems = (latest = null) => {
            if (!mobileListNode) {
                return;
            }
            const queueLink = `<a href="${escapeHtml(listUrl)}" class="block px-3 py-2 text-xs font-medium text-cyan-700 hover:bg-gray-50 dark:text-cyan-300 dark:hover:bg-gray-800">${escapeHtml(openQueueLabel)}</a>`;
            if (!latest || typeof latest !== 'object') {
                mobileListNode.innerHTML = queueLink;
                return;
            }

            const itemType = String(latest.item_type || '').trim();
            const itemName = String(latest.item_name || '').trim();
            const creatorName = String(latest.creator_name || '').trim();
            const editUrl = latest.edit_url ? String(latest.edit_url) : listUrl;
            const itemSummary = [itemType.toUpperCase(), itemName].filter(Boolean).join(' · ') || '-';

            mobileListNode.innerHTML = `
                <a href="${escapeHtml(editUrl)}" class="block border-b border-gray-100 px-3 py-2 text-xs hover:bg-gray-50 dark:border-b-gray-800 dark:hover:bg-gray-800">
                    <div class="flex items-center gap-2 font-semibold text-gray-800 dark:text-gray-100">
                        <i class="fa-solid fa-clipboard-check text-cyan-500" aria-hidden="true"></i>
                        <span>${escapeHtml(manualValidationLabel)}</span>
                    </div>
                    <div class="mt-1 text-gray-600 dark:text-gray-300">${escapeHtml(itemSummary)}</div>
                    ${creatorName ? `<div class="mt-1 flex items-center gap-1 text-[11px] text-gray-500 dark:text-gray-400"><i class="fa-regular fa-user" aria-hidden="true"></i><span>${escapeHtml(creatorName)}</span></div>` : ''}
                </a>
                ${queueLink}
            `;
        };

        const showPopupNotification = (itemType = '', itemName = '', creatorName = '', editUrl = '') => {
            if (window.location.pathname === listPath) {
                return;
            }

            const playNotificationTone = () => {
                try {
                    const AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (!AudioCtx) {
                        return;
                    }
                    const context = new AudioCtx();
                    const oscillator = context.createOscillator();
                    const gainNode = context.createGain();

                    oscillator.type = 'triangle';
                    oscillator.frequency.setValueAtTime(740, context.currentTime);
                    gainNode.gain.setValueAtTime(0.0001, context.currentTime);
                    gainNode.gain.exponentialRampToValueAtTime(0.1, context.currentTime + 0.02);
                    gainNode.gain.exponentialRampToValueAtTime(0.0001, context.currentTime + 0.3);

                    oscillator.connect(gainNode);
                    gainNode.connect(context.destination);
                    oscillator.start();
                    oscillator.stop(context.currentTime + 0.31);
                } catch (_) {
                    // Ignore audio runtime error.
                }
            };

            const safeType = String(itemType || '').trim() || 'item';
            const safeName = String(itemName || '').trim() || 'manual item';
            const safeCreator = String(creatorName || '').trim();
            const title = @json(ui_phrase('Manual item needs validation'));
            const bodyWithCreatorTemplate = @json(ui_phrase(':type: :name was created by :creator.'));
            const bodyWithoutCreatorTemplate = @json(ui_phrase(':type: :name was created and needs validation.'));
            const body = safeCreator !== ''
                ? bodyWithCreatorTemplate
                    .replace(':type', safeType.toUpperCase())
                    .replace(':name', safeName)
                    .replace(':creator', safeCreator)
                : bodyWithoutCreatorTemplate
                    .replace(':type', safeType.toUpperCase())
                    .replace(':name', safeName);

            if (!('Notification' in window)) {
                playNotificationTone();
                return;
            }

            const trigger = () => {
                try {
                    const notification = new Notification(title, {
                        body,
                        icon: '/favicon.ico',
                    });
                    notification.onclick = () => {
                        window.focus();
                        window.location.href = editUrl || listUrl;
                    };
                } catch (_) {
                    // Ignore notification API runtime error.
                }
            };

            if (Notification.permission === 'granted') {
                playNotificationTone();
                trigger();
                return;
            }

            if (Notification.permission === 'default') {
                Notification.requestPermission().then((permission) => {
                    if (permission === 'granted') {
                        playNotificationTone();
                        trigger();
                    }
                }).catch(() => {});
            }
        };

        const poll = async () => {
            if (document.hidden) {
                return;
            }
            try {
                const response = await fetch(endpoint, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                if (!response.ok) {
                    return;
                }
                const payload = await response.json();
                if (!payload || payload.enabled !== true) {
                    setBellCount(0);
                    renderMobileItems(null);
                    return;
                }

                const count = Number(payload.count || 0);
                setBellCount(count);
                renderMobileItems(payload.latest || null);

                const latestId = payload.latest && payload.latest.id ? String(payload.latest.id) : '';
                const latestItemType = payload.latest && payload.latest.item_type ? String(payload.latest.item_type) : '';
                const latestItemName = payload.latest && payload.latest.item_name ? String(payload.latest.item_name) : '';
                const latestCreatorName = payload.latest && payload.latest.creator_name ? String(payload.latest.creator_name) : '';
                const latestEditUrl = payload.latest && payload.latest.edit_url ? String(payload.latest.edit_url) : '';
                const previousLatestId = localStorage.getItem(storageKey) || '';

                if (!bootstrapped) {
                    if (latestId) {
                        localStorage.setItem(storageKey, latestId);
                    }
                    bootstrapped = true;
                    return;
                }

                if (latestId && latestId !== previousLatestId) {
                    localStorage.setItem(storageKey, latestId);
                    showPopupNotification(latestItemType, latestItemName, latestCreatorName, latestEditUrl);
                }
            } catch (_) {
                // Ignore polling network error.
            }
        };

        poll();
        if (window.__editorManualItemPollIntervalId) {
            window.clearInterval(window.__editorManualItemPollIntervalId);
        }
        window.__editorManualItemPollIntervalId = window.setInterval(poll, 20000);
    }

    function initInquiryNotifier() {
        const configNode = document.querySelector('[data-inquiry-notifier="1"]');
        if (!configNode || configNode.dataset.bound === '1') return;
        configNode.dataset.bound = '1';
        const endpoint = configNode.getAttribute('data-endpoint');
        const bellNode = document.querySelector('[data-inquiry-notification-bell="1"]');
        const countNode = bellNode?.querySelector('[data-inquiry-notification-count="1"]');
        const listNode = document.querySelector('[data-inquiry-notification-list="1"]');
        const mobileListNode = document.querySelector('[data-mobile-notification-list="inquiries"]');
        if (!endpoint || !bellNode || !countNode || !listNode) return;

        const escapeHtml = (value) => String(value ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
        const markRead = async (id) => {
            if (!id) return;
            try {
                await fetch(`{{ route('notifications.read') }}`, {
                    method: 'POST',
                    headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '', 'Content-Type': 'application/json'},
                    body: JSON.stringify({notification_id: id}), credentials: 'same-origin',
                });
            } catch (_) {}
        };
        const bindReadHandlers = (container) => {
            if (!container) return;
            container.querySelectorAll('[data-inquiry-read-id]').forEach((node) => node.addEventListener('click', () => markRead(node.getAttribute('data-inquiry-read-id'))));
        };
        const renderItems = (items) => {
            const emptyHtml = `<div class="px-3 py-4 text-xs text-gray-500 dark:text-gray-400">${@json(ui_phrase('No inquiries need attention'))}</div>`;
            const html = (!Array.isArray(items) || items.length === 0)
                ? emptyHtml
                : items.map((item) => {
                    const isAssignment = item.type === 'assignment';
                    const title = escapeHtml(item.title || '');
                    const number = escapeHtml(item.inquiry_number || '-');
                    const customer = escapeHtml(item.customer_name || '-');
                    const meta = isAssignment ? `${escapeHtml(item.status_label || item.status || '-')} · ${escapeHtml(item.priority || '')}` : (item.type === 'deadline' ? `${escapeHtml(item.deadline_label || '')} · ${escapeHtml(item.deadline || '-')} · ${escapeHtml(item.priority || '')}` : `${escapeHtml(item.status_label || item.status || '-')} · ${escapeHtml(item.priority || '')}`);
                    const borderClass = item.type === 'deadline' ? 'border-l-rose-500' : (isAssignment ? 'border-l-blue-500' : 'border-l-indigo-500');
                    return `<a href="${escapeHtml(item.url || '#')}" ${item.notification_id ? `data-inquiry-read-id="${escapeHtml(item.notification_id)}"` : ''} class="block border-l-4 ${borderClass} border-b border-gray-100 px-3 py-2 text-xs hover:bg-gray-50 dark:border-b-gray-800 dark:hover:bg-gray-800"><div class="flex items-center gap-2 font-semibold text-gray-800 dark:text-gray-100"><i class="fa-solid fa-file-lines text-indigo-500"></i><span>${title}</span></div><div class="mt-1 font-medium text-gray-700 dark:text-gray-200">${number} - ${customer}</div><div class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">${meta}</div></a>`;
                }).join('');
            listNode.innerHTML = html;
            bindReadHandlers(listNode);
            if (mobileListNode) {
                mobileListNode.innerHTML = html;
                bindReadHandlers(mobileListNode);
            }
        };
        const poll = async () => {
            if (document.hidden) return;
            try {
                const response = await fetch(endpoint, {method: 'GET', headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, credentials: 'same-origin'});
                if (!response.ok) return;
                const payload = await response.json();
                const count = payload?.enabled === true ? Number(payload.count || 0) : 0;
                bellNode.classList.toggle('hidden', count < 1);
                countNode.textContent = count > 99 ? '99+' : String(count);
                updateMobileNotificationModule('inquiries', count);
                renderItems(payload?.enabled === true ? (payload.items || []) : []);
            } catch (_) {}
        };
        poll();
        if (window.__inquiryPollIntervalId) window.clearInterval(window.__inquiryPollIntervalId);
        window.__inquiryPollIntervalId = window.setInterval(poll, 20000);
    }
    function initItineraryAssignmentNotifier() {
        const configNode = document.querySelector('[data-itinerary-assignment-notifier="1"]');
        if (!configNode || configNode.dataset.bound === '1') {
            return;
        }
        configNode.dataset.bound = '1';

        const endpoint = configNode.getAttribute('data-endpoint');
        const userId = configNode.getAttribute('data-user-id') || '0';
        const bellNode = document.querySelector('[data-itinerary-assignment-bell="1"]');
        const countNode = bellNode ? bellNode.querySelector('[data-itinerary-assignment-count="1"]') : null;
        const listNode = document.querySelector('[data-itinerary-assignment-list="1"]');
        const mobileListNode = document.querySelector('[data-mobile-notification-list="itineraries"]');
        const storageKey = `itinerary_assignment_latest_${userId}`;

        if (!endpoint || !bellNode || !countNode || !listNode) {
            return;
        }

        let bootstrapped = false;

        const setBellCount = (count) => {
            const safeCount = Number.isFinite(Number(count)) ? Math.max(0, Number(count)) : 0;
            if (safeCount > 0) {
                bellNode.classList.remove('hidden');
                countNode.textContent = safeCount > 99 ? '99+' : String(safeCount);
            } else {
                bellNode.classList.add('hidden');
                countNode.textContent = '0';
            }
            updateMobileNotificationModule('itineraries', safeCount);
        };

        const escapeHtml = (value) => String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');

        const bindReadHandlers = (container) => {
            if (!container) {
                return;
            }
            container.querySelectorAll('[data-itinerary-assignment-read-id]').forEach((node) => {
                node.addEventListener('click', () => {
                    markRead(node.getAttribute('data-itinerary-assignment-read-id'));
                });
            });
        };

        const renderItems = (items) => {
            const emptyHtml = `<div class="px-3 py-4 text-xs text-gray-500 dark:text-gray-400">${@json(ui_phrase('No unread assignment notifications'))}</div>`;
            const html = (!Array.isArray(items) || items.length === 0)
                ? emptyHtml
                : items.map((item) => {
                    const id = item.id || '';
                    const title = escapeHtml(item.title || '');
                    const itineraryTitle = escapeHtml(item.itinerary_title || '-');
                    const duration = escapeHtml(item.itinerary_duration || '-');
                    const destination = escapeHtml(item.destination || '-');
                    const url = item.url || '#';
                    const color = item.color || 'green';
                    return `
                        <a href="${url}" data-itinerary-assignment-read-id="${id}" class="block border-l-4 border-l-${color}-500 border-b border-gray-100 px-3 py-2 text-xs hover:bg-gray-50 dark:border-b-gray-800 dark:hover:bg-gray-800">
                            <div class="flex items-center gap-2 font-semibold text-gray-800 dark:text-gray-100">
                                <i class="fa-solid fa-${item.icon || 'route'}"></i>
                                <span>${title}</span>
                            </div>
                            <div class="mt-1 text-gray-600 dark:text-gray-300">${itineraryTitle} (${duration})</div>
                            <div class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">${destination}</div>
                        </a>
                    `;
                }).join('');

            listNode.innerHTML = html;
            bindReadHandlers(listNode);
            if (mobileListNode) {
                mobileListNode.innerHTML = html;
                bindReadHandlers(mobileListNode);
            }
        };

        const markRead = async (id) => {
            if (!id) return;
            try {
                await fetch(`{{ route('notifications.read') }}`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ notification_id: id }),
                    credentials: 'same-origin',
                });
            } catch (_) {
                // Ignore read marker network error.
            }
        };

        const poll = async () => {
            if (document.hidden) {
                return;
            }
            try {
                const response = await fetch(endpoint, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                if (!response.ok) {
                    return;
                }
                const payload = await response.json();
                if (!payload || payload.enabled !== true) {
                    setBellCount(0);
                    renderItems([]);
                    return;
                }

                setBellCount(Number(payload.count || 0));
                renderItems(payload.notifications || []);

                const latestId = payload.notifications && payload.notifications[0] && payload.notifications[0].id ? String(payload.notifications[0].id) : '';
                const previousLatestId = sessionStorage.getItem(storageKey) || '';
                if (!bootstrapped) {
                    if (latestId) sessionStorage.setItem(storageKey, latestId);
                    bootstrapped = true;
                    return;
                }
                if (latestId && latestId !== previousLatestId) {
                    sessionStorage.setItem(storageKey, latestId);
                }
            } catch (_) {
                // Ignore polling network error.
            }
        };

        poll();
        if (window.__itineraryAssignmentPollIntervalId) {
            window.clearInterval(window.__itineraryAssignmentPollIntervalId);
        }
        window.__itineraryAssignmentPollIntervalId = window.setInterval(poll, 20000);
    }
</script>
<script>
    (function () {
        const storageDismissKey = 'pwa_install_banner_dismissed';
        const storageSeenKey = 'pwa_install_banner_seen';
        const fullscreenPrefKey = 'mobile_fullscreen_pref';
        const banner = document.getElementById('pwa-install-banner');
        const messageNode = document.getElementById('pwa-install-message');
        const actionBtn = document.getElementById('pwa-install-action');
        const closeBtn = document.getElementById('pwa-install-close');
        const laterBtn = document.getElementById('pwa-install-later');
        const fullscreenToggleBtn = document.getElementById('fullscreen-toggle-btn');
        const fullscreenIconNode = document.querySelector('[data-fullscreen-icon]');
        let deferredInstallPrompt = null;

        const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        if (isStandalone) {
            document.documentElement.classList.add('app-standalone');
            document.body.classList.add('app-standalone');
        }

        const isMobileViewport = window.matchMedia('(max-width: 1024px)').matches;
        const ua = window.navigator.userAgent || '';
        const isIOS = /iPhone|iPad|iPod/i.test(ua);
        const isAndroid = /Android/i.test(ua);
        const wasDismissed = window.localStorage.getItem(storageDismissKey) === '1';
        const wasSeen = window.localStorage.getItem(storageSeenKey) === '1';
        const fullscreenSupported = !!(document.documentElement.requestFullscreen
            || document.documentElement.webkitRequestFullscreen
            || document.documentElement.msRequestFullscreen);
        let fullscreenPreferenceOn = window.localStorage.getItem(fullscreenPrefKey) === 'on';

        const isFullscreenNow = () => !!(
            document.fullscreenElement
            || document.webkitFullscreenElement
            || document.msFullscreenElement
        );

        const exitFullscreen = async () => {
            const fn = document.exitFullscreen || document.webkitExitFullscreen || document.msExitFullscreen;
            if (!fn) return;
            try {
                await fn.call(document);
            } catch (_) {
                // Ignore browser-specific fullscreen exit failures.
            }
        };

        const updateFullscreenToggleUi = () => {
            if (!fullscreenToggleBtn || !fullscreenIconNode) {
                return;
            }

            if (!fullscreenSupported || !isMobileViewport || isStandalone) {
                fullscreenToggleBtn.classList.add('hidden');
                return;
            }

            fullscreenToggleBtn.classList.remove('hidden');
            const active = fullscreenPreferenceOn || isFullscreenNow();
            fullscreenIconNode.className = active ? 'fa-solid fa-compress' : 'fa-solid fa-expand';
            fullscreenToggleBtn.title = active ? @json(ui_phrase('Disable fullscreen')) : @json(ui_phrase('Enable fullscreen'));
            fullscreenToggleBtn.setAttribute('aria-label', fullscreenToggleBtn.title);
        };

        const hideBanner = (persist = false) => {
            if (!banner) return;
            banner.classList.add('hidden');
            if (persist) {
                window.localStorage.setItem(storageDismissKey, '1');
            }
        };

        const tryEnterFullscreen = async () => {
            if (isStandalone || !isMobileViewport || isFullscreenNow() || !fullscreenPreferenceOn) {
                return;
            }

            const root = document.documentElement;
            const requestFullscreen = root.requestFullscreen
                || root.webkitRequestFullscreen
                || root.msRequestFullscreen;

            if (!requestFullscreen) {
                return;
            }

            try {
                await requestFullscreen.call(root);
            } catch (_) {
                // Ignore fullscreen rejection in restricted browsers.
            }
        };

        const bindAutoFullscreenAttempt = () => {
            if (isStandalone || !isMobileViewport || !fullscreenPreferenceOn) {
                return;
            }

            let attempted = false;
            const autoAttempt = () => {
                if (attempted) return;
                attempted = true;
                tryEnterFullscreen();
                window.removeEventListener('touchend', autoAttempt, true);
                window.removeEventListener('click', autoAttempt, true);
                window.removeEventListener('keydown', autoAttempt, true);
            };

            window.addEventListener('touchend', autoAttempt, true);
            window.addEventListener('click', autoAttempt, true);
            window.addEventListener('keydown', autoAttempt, true);
        };

        const showBanner = () => {
            if (!banner || !isMobileViewport || isStandalone || wasDismissed || wasSeen) {
                return;
            }
            window.localStorage.setItem(storageSeenKey, '1');
            banner.classList.remove('hidden');
        };

        const setBannerContent = (message, showActionButton) => {
            if (!messageNode || !actionBtn) return;
            messageNode.textContent = message;
            actionBtn.classList.toggle('hidden', !showActionButton);
        };

        if (closeBtn) {
            closeBtn.addEventListener('click', () => hideBanner(true));
        }

        if (laterBtn) {
            laterBtn.addEventListener('click', () => hideBanner(true));
        }

        if (actionBtn) {
            actionBtn.addEventListener('click', async () => {
                if (!deferredInstallPrompt) return;
                deferredInstallPrompt.prompt();
                try {
                    await deferredInstallPrompt.userChoice;
                } catch (_) {
                    // Ignore install prompt runtime error.
                }
                deferredInstallPrompt = null;
                hideBanner(true);
            });
        }

        if (fullscreenToggleBtn) {
            fullscreenToggleBtn.addEventListener('click', async () => {
                if (!fullscreenSupported || !isMobileViewport || isStandalone) {
                    return;
                }

                if (fullscreenPreferenceOn) {
                    fullscreenPreferenceOn = false;
                    window.localStorage.setItem(fullscreenPrefKey, 'off');
                    if (isFullscreenNow()) {
                        await exitFullscreen();
                    }
                } else {
                    fullscreenPreferenceOn = true;
                    window.localStorage.setItem(fullscreenPrefKey, 'on');
                    bindAutoFullscreenAttempt();
                    await tryEnterFullscreen();
                }

                updateFullscreenToggleUi();
            });
        }

        document.addEventListener('fullscreenchange', () => {
            if (!isFullscreenNow() && fullscreenPreferenceOn) {
                fullscreenPreferenceOn = false;
                window.localStorage.setItem(fullscreenPrefKey, 'off');
            }
            updateFullscreenToggleUi();
        });

        window.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();
            deferredInstallPrompt = event;
            setBannerContent('Install aplikasi ini ke Home Screen agar tampil fullscreen seperti mobile app.', true);
            showBanner();
        });

        window.addEventListener('appinstalled', () => {
            hideBanner(true);
        });

        if (!isStandalone && !wasDismissed && isMobileViewport) {
            if (isIOS) {
                setBannerContent('Di iPhone/iPad: ketuk Share lalu pilih "Add to Home Screen" untuk mode fullscreen.', false);
                showBanner();
            } else if (isAndroid) {
                setBannerContent('Gunakan menu browser lalu pilih "Install app" atau "Add to Home screen".', false);
                showBanner();
            }
        }

        bindAutoFullscreenAttempt();
        updateFullscreenToggleUi();

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('{{ asset('service-worker.js') }}').catch(function () {
                    // Ignore registration error in unsupported/restricted environments.
                });
            });
        }
    })();
</script>
@stack('scripts')

</body>
</html>
