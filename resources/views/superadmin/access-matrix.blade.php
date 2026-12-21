@extends('layouts.master')

@section('page_title', ui_phrase('Access Matrix'))
@section('page_subtitle', ui_phrase('View permissions assigned to each role.'))

@section('content')
    <div class="space-y-6">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <section class="app-card border border-slate-100 bg-slate-50 p-4 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                <p class="text-xs font-semibold uppercase tracking-wide">{{ ui_phrase('Roles') }}</p>
                <p class="mt-1 text-2xl font-bold">{{ $roles->count() }}</p>
            </section>
            <section class="app-card border border-indigo-100 bg-indigo-50 p-4 text-indigo-700 dark:border-indigo-900 dark:bg-indigo-900/30 dark:text-indigo-200">
                <p class="text-xs font-semibold uppercase tracking-wide">{{ ui_phrase('Permissions') }}</p>
                <p class="mt-1 text-2xl font-bold">{{ $permissions->flatten()->count() }}</p>
            </section>
        </div>

        <div class="app-card p-4">
            <div class="space-y-5">
                @foreach ($permissions as $group => $groupPermissions)
                    <div class="app-card">
                        <div class="border-b border-gray-200 bg-gray-50 px-3 py-2 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:border-gray-700 dark:bg-gray-900/40 dark:text-gray-300">
                            {{ \Illuminate\Support\Str::of($group)->replace(['-', '_'], ' ')->title() }}
                        </div>
                        <div class="overflow-x-auto">
                            <table class="app-table w-full min-w-[780px] divide-y divide-gray-200 text-sm dark:divide-gray-700">
                                <thead class="bg-white dark:bg-gray-800">
                                    <tr>
                                        <th class="sticky left-0 z-10 bg-white px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-600 dark:bg-gray-800 dark:text-gray-300">{{ ui_phrase('Permission') }}</th>
                                        @foreach ($roles as $role)
                                            <th class="px-3 py-2 text-center text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">{{ $role->name }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                    @foreach ($groupPermissions as $permission)
                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                            <td class="sticky left-0 z-10 bg-white px-3 py-2 text-gray-700 dark:bg-gray-800 dark:text-gray-200">
                                                {{ $permission->name }}
                                            </td>
                                            @foreach ($roles as $role)
                                                @php
                                                    $hasAccess = isset($rolePermissionMap[$role->id][$permission->name]);
                                                @endphp
                                                <td class="px-3 py-2 text-center">
                                                    @if ($hasAccess)
                                                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">
                                                            <i class="fa-solid fa-check text-[10px]"></i>
                                                        </span>
                                                    @else
                                                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-rose-100 text-rose-600 dark:bg-rose-900/30 dark:text-rose-300">
                                                            <i class="fa-solid fa-xmark text-[10px]"></i>
                                                        </span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection

