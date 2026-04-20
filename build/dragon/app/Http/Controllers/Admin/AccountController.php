<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Account;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use PragmaRX\Google2FA\Google2FA;

class AccountController extends Controller
{
    public function index(Request $request)
{
    $user_id = Auth::id();
    $search  = $request->query('search'); // كلمة البحث

    $accounts = Account::where('user_id', $user_id);

    if ($search) {
        $accounts->where(function($q) use ($search) {
            $q->where('password', 'LIKE', "%{$search}%")
              ->orWhere('email', 'LIKE', "%{$search}%");
            //   ->orWhere('username', 'LIKE', "%{$search}%")
            //   ->orWhere('notes', 'LIKE', "%{$search}%");
        });
    }

    $accounts = $accounts->latest()->paginate(50);

    return view('admin.accounts.index', compact('accounts','search'));
}

    public function create()
    {
        return view('admin.accounts.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'email' => 'required|email|unique:accounts,email',
            'password' => 'required|string',
            'otp_secret' => 'nullable|string',
            'link_password' => 'nullable|string',
        ]);

        $account =  Account::create([
            'user_id'     => Auth::id(),
            'email'       => $request->email,
            'password'    => $request->password,
            'otp_secret'  => $request->otp_secret, 
            // 'expires_at'  => now()->addMinutes(5), 
                
        ]);

        return redirect()->route('admin.accounts.edit',$account->id)->with('success', 'Account created successfully.');
    }

      public function show(string $id)
    {
        $account = Account::findOrFail($id);
    
        if ($account->user_id != Auth::id()) {
            abort(404);
        }
    
        return view('admin.accounts.show', compact('account'));
    }

    public function edit(string $id)
    {
        $account = Account::findOrFail($id);
    
        if ($account->user_id != Auth::id()) {
            abort(404);
        }
    
        return view('admin.accounts.edit', compact('account'));
    }
  
    public function update(Request $request, string $id)
    {
        $account = Account::findOrFail($id);
    
        if ($account->user_id != Auth::id()) {
            abort(404);
        }
    
        $request->validate([
            'email' => 'required|email|unique:accounts,email,' . $account->id,
            'password' => 'required|string',
            'otp_secret' => 'nullable|string', 
            'recovery_code'  => 'nullable|string',
        ]);
    
        $account->update($request->only('email', 'password', 'otp_secret','recovery_code'));
    
        return redirect()->route('admin.accounts.index')->with('success', 'Account updated.');
    }


    public function destroy(string $id)
    {
        $account = Account::findOrFail($id);
    
        if ($account->user_id != Auth::id()) {
            abort(404);
        }
    
        $account->delete();
    
        return redirect()->route('admin.accounts.index')->with('success', 'Account deleted.');
    }
}
