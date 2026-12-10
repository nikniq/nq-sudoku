@extends('layout')
@section('title', 'Players · Admin')
@section('content')
<div class="page wide">
    @include('admin._nav')
    <div class="panel">
        <form method="GET" class="search">
            <input name="q" value="{{ $q }}" placeholder="Search name or email" aria-label="Search players">
            <button class="btn small">Search</button>
            @if ($q)<a href="{{ route('admin.users') }}" class="small">Clear</a>@endif
        </form>
        @include('admin._table', ['actions' => true])
        <div class="pager">
            @if ($users->previousPageUrl())<a href="{{ $users->previousPageUrl() }}">← Prev</a>@endif
            <span class="muted small">Page {{ $users->currentPage() }} of {{ $users->lastPage() }} · {{ $users->total() }} players</span>
            @if ($users->nextPageUrl())<a href="{{ $users->nextPageUrl() }}">Next →</a>@endif
        </div>
    </div>
</div>
@endsection
