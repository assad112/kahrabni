<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Account;
use App\Models\Member;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth; 

class UsersController extends Controller
{
  public function index(Request $request)
{
    $search = $request->query('search'); // كلمة البحث

    $users = User::query();

    if ($search) {
        $users->where(function($q) use ($search) {
            $q->where('name', 'LIKE', "%{$search}%")
              ->orWhere('email', 'LIKE', "%{$search}%")
              ->orWhere('phone', 'LIKE', "%{$search}%")
              ->orWhere('massage', 'LIKE', "%{$search}%")
              ->orWhere('instagram', 'LIKE', "%{$search}%")
              ->orWhere('store_name', 'LIKE', "%{$search}%");
        });
    }

    $users = $users->latest()->paginate(10);

    return view('admin.users.index', compact('users','search'));
}


    public function accounts(Request $request,$user = '')
{
    $user_id = $user ;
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



public function members(Request $request,$user = null)
{
    // $accountId = $account; 
    $user_id = $user ;
    $search    = $request->query('search'); // كلمة البحث

    $members = Member::with('account')
        ->whereHas('account', function($q) use ($user_id) {
            $q->where('user_id', $user_id);
        });

    // فلترة حسب الحساب
    // if ($accountId) {
    //     $members->where('account_id', $accountId);
    // }

    // فلترة حسب البحث
    if ($search) {
        $members->where(function($q) use ($search) {
            $q->where('name', 'LIKE', "%{$search}%")
              ->orWhere('phone', 'LIKE', "%{$search}%");
            //   ->orWhere('email', 'LIKE', "%{$search}%")  // مثال: أضفت email، غيّر حسب الحاجة
            //   ->orWhere('notes', 'LIKE', "%{$search}%"); // مثال آخر
        });
    }

    $members = $members->latest()->paginate(50);

    return view('admin.members.index', compact('members','search'));
}

    public function create()
    {
        return view('admin.users.create');
    }
    
    

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'store_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:255'],
            'instagram' => ['nullable', 'string', 'max:255'],
            'massage' => ['nullable'],
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string', 
            'role' => 'required|string', 
            'expires_at' => 'required', 
        ]);

        $user =  User::create([ 
            'name'       => $request->name,
            'store_name'       => $request->store_name,
            'phone'       => $request->phone,
            'instagram'       => $request->instagram,
            'massage'       => $request->massage,
            'email'       => $request->email,
            'password' => Hash::make($request->password),
            'role'  => $request->role, 
            'expires_at'  => now()->addMinutes(5), 
            'path'       => $request->path,
            'logo'       => $request->logo,
                
        ]);

        return redirect()->route('admin.users.edit',$user->id)->with('success', 'user created successfully.');
    }

    public function show(string $id)
    {
        $user = User::findOrFail($id);
        return view('admin.users.show', compact('user'));
    }

    public function edit(string $id)
    {
        $user = User::findOrFail($id);
        return view('admin.users.edit', compact('user'));
    }
 

    public function update(Request $request, string $id)
    {
        $user = User::findOrFail($id);
    
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'store_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:255'],
            'instagram' => ['nullable', 'string', 'max:255'],
            'massage' => ['nullable'],
            'email' => 'required|email|unique:users,email,' . $user->id,
            'role' => 'required|string',
            'expires_at' => 'required',
            'password' => ['nullable', 'string', 'min:6'], // مهم
        ]);
    
        $data = $request->only('name','email','store_name','role','expires_at','phone','instagram','massage');
    
        // update password only if not empty
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }
    
        $user->update($data);
    
        return redirect()->route('admin.users.index')->with('success', 'user updated.');
    }


    public function destroy(string $id)
    {
        $user = User::findOrFail($id);
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'user deleted.');
    }
}
