@extends('layouts.master')

@section('page_title', ui_phrase('edit page title'))
@section('page_subtitle', ui_phrase('edit page subtitle'))
@section('page_actions')
    <a href="{{ route('roles.index') }}" class="btn-secondary">
        {{ ui_phrase('Back to Roles') }}
    </a>
@endsection

@section('content')
    <div class="space-y-6 module-page">
        <form method="POST" action="{{ route('roles.update', $role) }}" class="module-form-wrap">
            @csrf
            @method('PUT')
            @include('modules.roles._form', [
                'role' => $role,
                'buttonLabel' => ui_phrase('Update Role'),
                'selectedPermissions' => old('permissions', $selectedPermissions),
                'selectedTemplateRoleId' => null,
                'selectedTemplateRoleName' => null,
            ])
        </form>
    </div>
@endsection


