<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Accounts;
use Illuminate\Support\Facades\Hash;
use App\Models\UserLog;

class AccountsController extends Controller
{
    public function create(Request $request)
    {
        $request->validate([
            'section' => 'required|in:mmd,mtes,mtss,mlss,asViewer',
            'username' => 'required|string|max:255|unique:accounts,username',
            'email' => 'nullable|email|max:255|unique:accounts,email',
            'password' => 'required|string|min:3',
            'allowed_sections' => 'nullable|array',
            'allowed_sections.*' => 'nullable|in:mtes,mtss,mlss',
        ]);

        // allow only one Chief/Admin account
        if (strtolower(trim($request->section)) === 'mmd') {
            $chiefCount = Accounts::whereRaw('LOWER(TRIM(section)) = ?', ['mmd'])->count();

            if ($chiefCount >= 2) {
                return response()->json([
                    'message' => 'Only 2 Chief/Admin accounts are allowed.'
                ], 422);
            }
        }

        $accounts = new Accounts();
        $accounts->section = $request->section;
        $accounts->username = $request->username;
        $accounts->email = $request->email;
        $accounts->password = Hash::make($request->password); // keep as-is for now if your login still uses plain text
        $accounts->status = 'active';

        $accounts->allowed_sections = $request->allowed_sections ?? [];
        $accounts->save();

        return response()->json([
            'message' => 'Account created successfully',
            'data' => $accounts
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $accounts = Accounts::findOrFail($id);

        $request->validate([
            'section' => 'required|in:mmd,mtes,mtss,mlss,asViewer',
            'username' => 'required|string|max:255|unique:accounts,username,' . $id,
            'email' => 'nullable|email|max:255|unique:accounts,email,' . $id,
            'password' => 'nullable|string|min:3',
            'allowed_sections' => 'nullable|array',
            'allowed_sections.*' => 'in:mtes,mtss,mlss',
        ]);

        // allow only one Chief/Admin account
        if (strtolower(trim($request->section)) === 'mmd') {
            $chiefCount = Accounts::whereRaw('LOWER(TRIM(section)) = ?', ['mmd'])
                ->where('id', '!=', $id)
                ->count();

            if ($chiefCount >= 2) {
                return response()->json([
                    'message' => 'Only 2 Chief/Admin accounts are allowed.'
                ], 422);
            }
        }

        $accounts->section = $request->section;
        $accounts->username = $request->username;
        $accounts->email = $request->email;

        if ($request->filled('password')) {
            $accounts->password = Hash::make($request->password);
        }

        $accounts->allowed_sections = $request->allowed_sections ?? [];
        $accounts->save();

        return response()->json([
            'message' => 'Account updated successfully',
            'data' => $accounts
        ], 200);
    }

    public function deactivate($id)
    {
        $account = Accounts::findOrFail($id);

        if (strtolower(trim($account->section)) === 'mmd') {
            return response()->json([
                'message' => 'Chief/Admin account cannot be deactivated.'
            ], 422);
        }

        $account->status = 'inactive';
        $account->save();

        // Immediately log this account out from every device.
        $account->tokens()->delete();

        return response()->json([
            'message' => 'Account deactivated successfully'
        ], 200);
    }

    public function activate($id)
    {
        $accounts = Accounts::findOrFail($id);

        $accounts->status = 'active';
        $accounts->save();

        return response()->json([
            'message' => 'Account activated successfully'
        ], 200);
    }

    public function getAccounts()
    {
        $accounts = Accounts::orderBy('id', 'asc')->get();
        return response()->json($accounts);
    }

    public function currentUser(Request $request)
    {
        $account = $request->user();

        return response()->json([
            'user' => [
                'id' => $account->id,
                'username' => $account->username,
                'section' => strtolower(trim($account->section)),
                'status' => $account->status,
                'allowed_sections' => $account->allowed_sections ?? [],
            ],
        ]);
    }
        
    public function changePassword(Request $request, $id)
    {
        $account = Accounts::findOrFail($id);

        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:3|confirmed',
        ]);

        if (!Hash::check($request->current_password, $account->password)) {
            return response()->json([
                'message' => 'Current password is incorrect.'
            ], 422);
        }

        if (Hash::check($request->new_password, $account->password)) {
            return response()->json([
                'message' => 'New password must be different from current password.'
            ], 422);
        }

        $account->password = Hash::make(
            $request->new_password
        );

        $account->save();

        // Log this account out from all devices.
        $account->tokens()->delete();

        return response()->json([
            'message' => 'Password changed successfully. Please log in again.'
        ], 200);
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);

        $account = Accounts::whereRaw('BINARY username = ?', [$request->username])->first();

        if (!$account) {
            return response()->json([
                'message' => 'Invalid username or password'
            ], 401);
        }

        if (strtolower(trim($account->status)) !== 'active') {
            return response()->json([
                'message' => 'Account is disabled'
            ], 403);
        }

        if (!Hash::check($request->password, $account->password)) {
            return response()->json([
                'message' => 'Invalid username or password'
            ], 401);
        }

        $log = UserLog::create([
            'account_id' => $account->id,
            'username' => $account->username,
            'section' => $account->section,
            'login_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => 'logged_in',
        ]);

        $token = $account
            ->createToken('mmdis-web')
            ->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'token' => $token,
            'log_id' => $log->id,
            'user' => [
                'id' => $account->id,
                'username' => $account->username,
                'section' => strtolower(trim($account->section)),
                'status' => $account->status,
                'allowed_sections' => $account->allowed_sections ?? [],
            ],
        ], 200);
    }
    public function signupViewer(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:255|unique:accounts,username',
            'email' => 'nullable|email|max:255|unique:accounts,email',
            'password' => 'required|min:3',
        ]);

        $account = new Accounts();
        $account->section = 'asViewer'; // 🔥 force viewer only
        $account->username = trim($request->username);
        $account->email = $request->email;
        $account->password = Hash::make($request->password);
        $account->status = 'active';

        $account->save();

        return response()->json([
            'message' => 'Viewer account created successfully'
        ], 201);
    }

    public function logout(Request $request)
    {
        $request->validate([
            'log_id' => ['nullable', 'integer'],
        ]);

        if ($request->filled('log_id')) {
            $log = UserLog::where('id', $request->log_id)
                ->where('account_id', $request->user()->id)
                ->first();

            if ($log) {
                $log->logout_at = now();
                $log->status = 'logged_out';
                $log->save();
            }
        }

        $request->user()
            ->currentAccessToken()
            ?->delete();

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }

    public function getUserLogs()
    {
        $logs = UserLog::orderBy('id', 'desc')->get();

        return response()->json($logs);
    }

    public function updateAllowedSections(Request $request, $id)
{
    $request->validate([
        'allowed_sections' => 'nullable|array',
        'allowed_sections.*' => 'in:mtes,mtss,mlss',
    ]);

    $account = Accounts::findOrFail($id);
    $account->allowed_sections = $request->allowed_sections ?? [];
    $account->save();

    return response()->json([
        'message' => 'Allowed sections updated successfully',
        'data' => $account
    ]);
}
}