@extends('layout')
@section('title', 'How to play')
@section('content')
<article class="panel prose">
    <h1>How to play Sudoku</h1>
    <p>Fill the 9×9 grid so that every <b>row</b>, every <b>column</b> and every <b>3×3 box</b> contains the digits 1 to 9 exactly once. Some cells start filled in; each puzzle has exactly one solution.</p>
    <h2>Controls</h2>
    <ul>
        <li>Click a cell, then press a number (keyboard or the pad below the board).</li>
        <li>Arrow keys move the selection. Backspace / Delete / 0 clears a cell.</li>
        <li><b>Notes</b> (or press <kbd>N</kbd>) toggles pencil marks for candidates.</li>
        <li><b>Undo</b> (<kbd>Ctrl</kbd>+<kbd>Z</kbd>) and <b>Hint</b> are always available.</li>
    </ul>
    <h2 id="tips">Solving tips</h2>
    <ul>
        <li><b>Single candidate:</b> if only one digit can go in a cell, place it.</li>
        <li><b>Hidden single:</b> if a digit fits in only one cell of a row, column or box, it goes there.</li>
        <li><b>Pencil marks:</b> on harder puzzles, note candidates and eliminate as you go.</li>
    </ul>
    <p><a class="btn" href="{{ route('play') }}">Play now</a></p>
</article>
@endsection
