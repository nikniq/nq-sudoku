@extends('layout')
@section('title', 'Admin')
@section('content')
<div class="page wide">
    @include('admin._nav')
    <div class="stat-grid">
        @foreach ($stats as $label => $n)
            <div class="panel stat"><span>{{ $label }}</span><b>{{ number_format($n) }}</b></div>
        @endforeach
    </div>
    <div class="panel">
        <h2>Newest players</h2>
        @include('admin._table', ['users' => $recent, 'actions' => false])
        <p><a href="{{ route('admin.users') }}">All players →</a></p>
    </div>
</div>
@endsection
