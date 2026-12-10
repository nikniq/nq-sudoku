<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard', [
            'stats' => [
                'Players' => User::count(),
                'Verified' => User::whereNotNull('email_verified_at')->count(),
                'New (7 days)' => User::where('created_at', '>=', now()->subDays(7))->count(),
                'Google' => User::whereNotNull('google_id')->count(),
                'nikniq.com' => User::whereNotNull('nikniq_id')->count(),
                'Admins' => User::where('is_admin', true)->count(),
            ],
            'recent' => User::latest()->limit(8)->get(),
        ]);
    }

    public function users(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $users = User::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
            ->latest()->paginate(25)->withQueryString();

        return view('admin.users', compact('users', 'q'));
    }

    public function toggleAdmin(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 422, 'You cannot change your own admin rights.');
        $user->forceFill(['is_admin' => ! $user->is_admin])->save();

        return back()->with('status', $user->name.($user->is_admin ? ' is now an admin.' : ' is no longer an admin.'));
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 422, 'You cannot delete yourself here.');
        $user->delete();

        return back()->with('status', 'Deleted '.$user->email.'.');
    }
}
