<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Member;
use App\Models\Account;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

class MemberController extends Controller
{
public function index(Request $request)
{
    $accountId = $request->account;
    $user_id   = Auth::id();
    $search    = $request->query('search');
    $duration  = $request->query('duration'); // ← (1 شهر — 3 أشهر)

    $members = Member::with('account')
        ->whereHas('account', function($q) use ($user_id) {
            $q->where('user_id', $user_id);
        });

    // فلترة حسب الحساب
    if ($accountId) {
        $members->where('account_id', $accountId);
    }

    // فلترة حسب البحث
    if ($search) {
        $members->where(function($q) use ($search) {
            $q->where('name', 'LIKE', "%{$search}%")
              ->orWhere('id', 'LIKE', "%{$search}%")
              ->orWhere('phone', 'LIKE', "%{$search}%");
        });
    }

    // ⭐ فلترة حسب مدة الاشتراك (شهر / 3 أشهر)
    if ($duration && in_array($duration, ['1','3'])) {
        $members->whereRaw("
            TIMESTAMPDIFF(DAY, created_at, expires_at) BETWEEN ? AND ?
        ", [
            ($duration * 30) - 5,   // سماحية بسيطة
            ($duration * 30) + 5
        ]);
    }
    
    // فلتر الحسابات المنتهية
    if ($request->expired !== null && $request->expired !== "") {
        if ($request->expired == "1") {
            // expired
            $members->where('expires_at', '<', now());
        } elseif ($request->expired == "0") {
            // active
            $members->where('expires_at', '>', now());
        }
    }
    
    
    // فلتر الحسابات المنتهية
    if ($request->more_use !== null && $request->more_use !== "") {
       
            $members->where('more_use', '>', '0');
        
    }


    $members = $members->latest()->paginate(50);

    return view('admin.members.index', compact('members','search'));
}



    public function create()
    {
        
        $user_id = Auth::id();
        $accounts = Account::where('user_id', $user_id)->get(); // لاختيار حساب مرتبط
        return view('admin.members.create', compact('accounts'));
    }
    
    
public function bulkStore(Request $request)
{
    $request->validate([
        'account_id' => 'required|exists:accounts,id',
        'names' => 'required|string',
        'phones' => 'nullable|string',
        'expires_at' => 'required|date',
        'link_password' => 'nullable|string',
        'max_use' => 'required|integer|min:1',
    ]);

    $names = array_filter(array_map('trim', explode("\n", $request->names)));
    $phones = $request->phones ? array_filter(array_map('trim', explode("\n", $request->phones))) : [];

    $countNames = count($names);
    $countPhones = count($phones);

    for ($i = 0; $i < $countNames; $i++) {
        $member = new Member();
        $member->account_id = $request->account_id;
        $member->name = $names[$i];
        $member->phone = $countPhones > $i ? $phones[$i] : null;
        $member->expires_at = $request->expires_at;
        $member->link_password = $request->link_password;
        $member->max_use = $request->max_use;
        $member->used = 0;
        $member->view_count = 0;
        $member->access_token = Str::random(32);
        $member->save();
    }

    return redirect()->route('admin.members.index')->with('success', "تم إنشاء $countNames عضو/أعضاء بنجاح.");
}

    public function store(Request $request)
    {
        $validated = $request->validate([
            'account_id' => 'required|exists:accounts,id',
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'link_password' => 'nullable|string|max:255',
            'expires_at' => 'required|date',
            'max_use' => 'nullable', 
        ]);

        $validated['access_token'] = Str::uuid();
        $validated['is_used'] = false;
        $validated['view_count'] = 0;

        Member::create($validated);

        return redirect()->route('admin.members.index')->with('success', 'Member created successfully');
    }

    public function show(Member $member)
    {
        if ($member->account->user_id != Auth::id()) {
            abort(404);
        }
    
        return view('admin.members.show', compact('member'));
    }

   public function edit(Member $member)
    {
        if ($member->account->user_id != Auth::id()) {
            abort(404);
        }
    
        $accounts = Account::where('user_id', Auth::id())->get();
    
        return view('admin.members.edit', compact('member', 'accounts'));
    }


   public function update(Request $request, Member $member)
    {
        if ($member->account->user_id != Auth::id()) {
            abort(404);
        }
    
        $validated = $request->validate([
            'account_id' => 'required|exists:accounts,id',
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'link_password' => 'nullable|string|max:255',
            'expires_at' => 'required|date', 
            'used' => 'nullable', 
            'max_use' => 'nullable', 
            'can_more_use' => 'nullable', 
            'more_use' => 'nullable', 
            'member_notes' => 'nullable',  
        ]);
    
        $member->update($validated);
    
        return redirect()->route('admin.members.index')->with('success', 'Member updated successfully');
    }


   public function destroy(Member $member)
    {
        if ($member->account->user_id != Auth::id()) {
            abort(404);
        }
    
        $member->delete();
    
        return redirect()->route('admin.members.index')->with('success', 'Member deleted');
    }

    
public function bulkDelete(Request $request)
{
    $ids = $request->input('selected_members', []);

    if (empty($ids)) {
        return redirect()->back()->with('error', 'لم يتم اختيار أي عضو للحذف.');
    }

    Member::whereIn('id', $ids)
        ->whereHas('account', function ($q) {
            $q->where('user_id', Auth::id());
        })
        ->delete();

    return redirect()->back()->with('success', 'تم حذف الأعضاء المحددين بنجاح.');
}

 

}
