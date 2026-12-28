<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Search;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AccountController extends Controller
{
    public static function domain(): string
    {
        return (string) config('inbound.domain');
    }

    public function index(Request $request): View|Response
    {
        $q = trim((string) $request->query('q'));
        $accounts = User::query()
            ->withCount('messages')
            ->withCount(['messages as unread_count' => fn ($query) => $query->where('folder', 'inbox')->where('is_read', false)])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    Search::orContains($w, 'name', $q);
                    Search::orContains($w, 'email', $q);
                });
            })
            ->orderBy('email')
            ->paginate(50)
            ->withPath(url('/admin'))
            ->withQueryString();

        // Search box and page links: only the list comes back.
        if ($request->ajax()) {
            return response()->view('admin.account-list', ['accounts' => $accounts, 'q' => $q])
                ->header('X-Total-Count', (string) $accounts->total());
        }

        return view('admin.accounts', ['accounts' => $accounts, 'domain' => self::domain(), 'q' => $q]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['local' => mb_strtolower(trim((string) $request->input('local')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'local' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9]([a-z0-9._-]*[a-z0-9])?$/', 'not_regex:/\.\./'],
            'password' => ['required', 'string', 'min:8', 'max:200'],
            'recovery_email' => ['nullable', 'email', 'max:255'],
            'is_admin' => ['sometimes', 'boolean'],
        ]);
        $email = $data['local'].'@'.self::domain();
        $request->merge(['email' => $email]);
        $request->validate(['email' => ['email', Rule::unique('users', 'email')]]);

        User::create([
            'name' => $data['name'],
            'email' => $email,
            'password' => $data['password'],
            'recovery_email' => $data['recovery_email'] ?? null,
            'is_admin' => $request->boolean('is_admin'),
            'is_active' => true,
        ]);

        return redirect()->route('admin.accounts')->with('status', __('admin.created', ['email' => $email]));
    }

    public function update(Request $request, User $account): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'password' => ['nullable', 'string', 'min:8', 'max:200'],
            'recovery_email' => ['nullable', 'email', 'max:255'],
            'signature' => ['nullable', 'string', 'max:2000'],
            'is_admin' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $isSelf = $account->is($request->user());
        $account->fill([
            'name' => $data['name'],
            'recovery_email' => $data['recovery_email'] ?? null,
            'signature' => $data['signature'] ?? null,
            // An admin cannot lock themselves out of /admin.
            'is_admin' => $isSelf ? true : $request->boolean('is_admin'),
            'is_active' => $isSelf ? true : $request->boolean('is_active'),
        ]);
        if (! empty($data['password'])) {
            $account->password = $data['password'];
        }
        $account->save();

        if (! empty($data['password'])) {
            $account->apiTokens()->delete();
            // The admin's own "remember me" cookie must follow the new password.
            if ($isSelf && $request->hasCookie(Auth::guard('web')->getRecallerName())) {
                Auth::guard('web')->login($account, true);
            }
        }
        if (! $account->is_active || ! empty($data['password'])) {
            // An admin changing their own password stays signed in here.
            DB::table('sessions')->where('user_id', $account->id)->where('id', '!=', $request->session()->getId())->delete();
        }

        return redirect()->back()->with('status', __('admin.updated', ['email' => $account->email]));
    }

    /** A person lost the phone: the admin clears their 2FA so they can sign in and set it up again. */
    public function resetTwoFactor(Request $request, User $account): RedirectResponse
    {
        \App\Support\TwoFactor::reset($account);
        DB::table('sessions')->where('user_id', $account->id)->delete();

        return redirect()->back()->with('status', __('admin.twoFactorReset', ['email' => $account->email]));
    }

    public function destroy(Request $request, User $account): RedirectResponse
    {
        abort_if($account->is($request->user()), 422, __('admin.cannotDeleteSelf'));

        Storage::disk('local')->deleteDirectory('attachments/'.$account->id);
        Storage::disk('local')->deleteDirectory('raw/'.$account->id);
        if ($account->avatar_path) {
            Storage::disk('local')->delete($account->avatar_path);
        }
        DB::table('sessions')->where('user_id', $account->id)->delete();
        $email = $account->email;
        $account->delete();

        return redirect()->back()->with('status', __('admin.deletedMsg', ['email' => $email]));
    }
}
