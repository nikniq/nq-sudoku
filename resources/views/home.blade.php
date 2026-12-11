@extends('layout')
@section('title', 'Free online Sudoku')
@section('content')
<div class="home">
    <section class="hero">
        <div class="hero-copy">
            <span class="eyebrow">Free · No ads · No sign-up needed</span>
            <h1>Sudoku that's calm, clean and <em>fun</em>.</h1>
            <p class="lead">Fresh puzzles in four levels, with a daily challenge everyone shares. Start in one click; it saves in your browser as you go.</p>
            <div class="hero-cta">
                <a href="{{ route('play') }}" class="btn big-cta">Play now</a>
                <a href="{{ route('play') }}?daily=1" class="btn ghost-dark big-cta">📅 Today's daily puzzle</a>
            </div>
            <p class="small muted">Every puzzle has exactly one solution, and none needs guessing.</p>
        </div>
        <div class="hero-board" aria-hidden="true">
            @php $demo = '530070000600195000098000060800060003400803001700020006060000280000419005000080079'; @endphp
            <div class="mini">
                @foreach (str_split($demo) as $i => $d)
                    <span @class(['b' => $i % 9 === 2 || $i % 9 === 5, 'u' => intdiv($i, 9) === 2 || intdiv($i, 9) === 5, 'hl' => $i === 40])>{{ $d !== '0' ? $d : '' }}</span>
                @endforeach
            </div>
        </div>
    </section>

    <section class="features">
        <div class="feature"><b>📅</b><h3>Daily challenge</h3><p>The same puzzle for everyone, every day. Keep your streak going.</p></div>
        <div class="feature"><b>✎</b><h3>Smart notes</h3><p>Pencil marks, one-tap auto notes, and notes that clear themselves as you solve.</p></div>
        <div class="feature"><b>🏆</b><h3>Personal bests</h3><p>Beat your best no-hint time on every level.</p></div>
        <div class="feature"><b>💡</b><h3>Hints, not spoilers</h3><p>Stuck? Reveal one cell and keep going.</p></div>
        <div class="feature"><b>🎨</b><h3>Three themes</h3><p>Light, dark and paper, each easy on the eyes.</p></div>
        <div class="feature"><b>⌨️</b><h3>Keyboard friendly</h3><p>Arrows, digits, <kbd>N</kbd> for notes, <kbd>P</kbd> to pause, <kbd>Ctrl</kbd>+<kbd>Z</kbd> to undo.</p></div>
    </section>

    <section class="levels-strip">
        <h2>Pick your level</h2>
        <div class="level-cards">
            @foreach (['easy' => ['Easy', '40 clues · warm-up'], 'medium' => ['Medium', '32 clues · steady'], 'hard' => ['Hard', '27 clues · think ahead'], 'expert' => ['Expert', '23 clues · true test']] as $k => [$label, $desc])
                <a class="level-card {{ $k }}" href="{{ route('play') }}?level={{ $k }}"><h3>{{ $label }}</h3><p>{{ $desc }}</p></a>
            @endforeach
        </div>
    </section>

    <section class="cta-band">
        <h2>Ready for your first grid?</h2>
        <p>Play as a guest straight away, or make a free account to keep your name.</p>
        <a href="{{ route('play') }}" class="btn big-cta">Start playing</a>
        @guest <a href="{{ route('register') }}" class="btn ghost-dark big-cta">Create free account</a> @endguest
    </section>
</div>
@endsection
