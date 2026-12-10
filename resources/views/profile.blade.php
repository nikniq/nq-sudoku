@extends('layout')
@section('title', 'Your profile')
@section('content')
<div class="page">
    <div class="profile-head panel">
        @if ($user->avatar)
            <img src="{{ $user->avatar }}" alt="" class="avatar big" referrerpolicy="no-referrer">
        @else
            <span class="avatar big initial">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
        @endif
        <div>
            <h1>{{ $user->name }}</h1>
            <p class="muted">{{ $user->email }} · Joined {{ $user->created_at->format('M Y') }}</p>
            @if ($user->is_admin)<a class="tag" href="{{ route('admin.dashboard') }}">Admin</a>@endif
        </div>
    </div>

    <form method="POST" action="{{ route('profile.update') }}" class="panel form">
        @csrf @method('PATCH')
        <h2>Details</h2>
        <label>Display name <input name="name" value="{{ old('name', $user->name) }}" required maxlength="50"></label>
        @error('name')<p class="error">{{ $message }}</p>@enderror
        <label>Email <input value="{{ $user->email }}" disabled></label>
        <button class="btn">Save</button>
    </form>

    <div class="panel">
        <h2>Sign-in methods</h2>
        <ul class="methods">
            <li><span>Email link</span><b class="ok">{{ $user->email_verified_at ? 'Verified' : 'Not verified' }}</b></li>
            <li><span>Password</span>
                <span>{!! filled($user->password) ? '<b class="ok">Set</b>' : '<b class="muted">Not set</b>' !!}
                <a href="{{ route('account.password') }}">{{ filled($user->password) ? 'Change' : 'Set one' }}</a></span></li>
            <li><span>Google</span>{!! $user->google_id ? '<b class="ok">Linked</b>' : '<b class="muted">Not linked</b>' !!}</li>
            <li><span>nikniq.com</span>{!! $user->nikniq_id ? '<b class="ok">Linked</b>' : '<b class="muted">Not linked</b>' !!}</li>
        </ul>
        <p class="small muted">Sign in with Google or nikniq.com using this same email to link them.</p>
    </div>

    <form method="POST" action="{{ route('profile.destroy') }}" class="panel form danger">
        @csrf @method('DELETE')
        <h2>Delete account</h2>
        <p class="small muted">This permanently removes your account. Type <b>DELETE</b> to confirm.</p>
        <label><input name="confirm" autocomplete="off" placeholder="DELETE"></label>
        @error('confirm')<p class="error">{{ $message }}</p>@enderror
        <button class="btn red">Delete my account</button>
    </form>
</div>
@endsection
