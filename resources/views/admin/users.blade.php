@extends('admin._layout')
@section('title', __('Users'))
@section('admin-title', __('Users'))
@section('admin-content')
<form method="GET" class="mb-3 d-flex gap-2">
    <input type="search" name="search" value="{{ $search }}" class="form-control" placeholder="{{ __('Search by name, username or email') }}">
    <button class="btn btn-primary">{{ __('Search') }}</button>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Username') }}</th>
                    <th>{{ __('Email') }}</th>
                    <th>{{ __('Joined') }}</th>
                    <th>{{ __('Role') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td>{{ $user->first_name }} {{ $user->last_name }}</td>
                        <td>{{ $user->username }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->created_at?->toDateString() }}</td>
                        <td>
                            <form action="{{ route('admin.users.role', $user) }}" method="POST" class="d-flex gap-2">
                                @csrf
                                @method('PUT')
                                <select name="role" class="form-select form-select-sm" aria-label="{{ __('Role') }}">
                                    @foreach ($roles as $role)
                                        <option value="{{ $role }}" @selected($user->hasRole($role))>{{ __($role) }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-sm btn-outline-primary">{{ __('Save') }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
