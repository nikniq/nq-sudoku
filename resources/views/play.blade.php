@extends('layout')
@section('title', 'Play Sudoku')
@section('content')
<div class="game" id="game">
    <div class="game-head">
        <div class="levels" role="group" aria-label="Difficulty">
            @foreach (['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard', 'expert' => 'Expert'] as $k => $label)
                <button type="button" class="lvl" data-level="{{ $k }}">{{ $label }}</button>
            @endforeach
            <button type="button" class="lvl daily" id="daily" title="Same puzzle for everyone today">📅 Daily</button>
        </div>
        <div class="stats">
            <span>Mistakes <b id="mistakes">0</b></span>
            <span>⏱ <b id="timer">00:00</b></span>
            <span title="Your best clean (no-hint) time on this level">🏆 <b id="best">—</b></span>
        </div>
    </div>

    <div class="progress" aria-hidden="true"><span id="progress"></span></div>

    <div class="board-wrap">
        <div id="board" class="board" role="grid" aria-label="Sudoku board"></div>
        <div id="win" class="win" hidden>
            <div class="panel">
                <h2>Solved! 🎉</h2>
                <p id="win-msg"></p>
                @guest<p class="small"><a href="{{ route('register') }}">Create a free account</a> to keep your name on your games.</p>@endguest
                <button type="button" class="btn" id="win-new">New game</button>
            </div>
        </div>
    </div>

    <div class="tools">
        <button type="button" class="tool" id="undo">↶<span>Undo</span></button>
        <button type="button" class="tool" id="erase">⌫<span>Erase</span></button>
        <button type="button" class="tool" id="notes">✎<span>Notes <i id="notes-state">off</i></span></button>
        <button type="button" class="tool" id="auto" title="Fill every empty cell with its candidates">✦<span>Auto notes</span></button>
        <button type="button" class="tool" id="hint">💡<span>Hint</span></button>
        <button type="button" class="tool" id="pause" title="Pause (P)">⏸<span>Pause</span></button>
        <button type="button" class="tool" id="new">＋<span>New</span></button>
    </div>
    <div class="pad" id="pad">
        @for ($n = 1; $n <= 9; $n++)<button type="button" data-n="{{ $n }}">{{ $n }}</button>@endfor
    </div>
    <div class="themes" role="group" aria-label="Board theme">
        <span class="muted small">Theme</span>
        <button type="button" class="sw" data-theme="light" title="Light" aria-label="Light theme"></button>
        <button type="button" class="sw" data-theme="dark" title="Dark" aria-label="Dark theme"></button>
        <button type="button" class="sw" data-theme="paper" title="Paper" aria-label="Paper theme"></button>
    </div>
    @guest<p class="small center muted">Playing as a guest — your game is saved in this browser. <a href="{{ route('login') }}">Log in</a> any time.</p>@endguest
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/sudoku.js') }}?v={{ filemtime(public_path('js/sudoku.js')) }}"></script>
@endpush
