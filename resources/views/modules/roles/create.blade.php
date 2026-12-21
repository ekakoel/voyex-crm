@extends('layouts.master')

@section('page_title', ui_phrase('create page title'))
@section('page_subtitle', ui_phrase('create page subtitle'))
@section('page_actions')
    <a href="{{ route('roles.index') }}" class="btn-secondary">
        {{ ui_phrase('Back to Roles') }}
    </a>
@endsection

@section('content')
    <div class="space-y-6 module-page">
        <form method="POST" action="{{ route('roles.store') }}" class="module-form-wrap">
            @csrf
            @include('modules.roles._form', [
                'buttonLabel' => ui_phrase('Save Role'),
                'selectedPermissions' => $selectedPermissions ?? [],
                'selectedTemplateRoleId' => $selectedTemplateRoleId ?? null,
                'selectedTemplateRoleName' => $selectedTemplateRoleName ?? null,
            ])
        </form>
    </div>
@endsection


