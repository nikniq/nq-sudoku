<div class="table-wrap">
<table class="table">
    <thead><tr><th>Name</th><th>Email</th><th>Sign-in</th><th>Joined</th>@if ($actions)<th></th>@endif</tr></thead>
    <tbody>
    @forelse ($users as $u)
        <tr>
            <td>{{ $u->name }} @if ($u->is_admin)<span class="tag">Admin</span>@endif</td>
            <td>{{ $u->email }} @unless ($u->email_verified_at)<span class="tag grey">unverified</span>@endunless</td>
            <td class="small">{{ collect(['Google' => $u->google_id, 'nikniq' => $u->nikniq_id, 'Password' => $u->password])->filter()->keys()->push('Email')->unique()->implode(', ') }}</td>
            <td class="small muted">{{ $u->created_at->diffForHumans() }}</td>
            @if ($actions)
            <td class="actions">
                @unless ($u->is(auth()->user()))
                    <form method="POST" action="{{ route('admin.users.admin', $u) }}">@csrf<button class="btn small ghost-dark">{{ $u->is_admin ? 'Remove admin' : 'Make admin' }}</button></form>
                    <form method="POST" action="{{ route('admin.users.destroy', $u) }}" onsubmit="return confirm('Delete {{ addslashes($u->email) }}?')">@csrf @method('DELETE')<button class="btn small red">Delete</button></form>
                @endunless
            </td>
            @endif
        </tr>
    @empty
        <tr><td colspan="5" class="muted">No players found.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
