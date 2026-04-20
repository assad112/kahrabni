<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Member;
use Illuminate\Http\Request;
use PragmaRX\Google2FA\Google2FA;

class AccountPublicController extends Controller
{
      public function show(Request $request, $token)
    {
        $memberData = Member::with('account')->where('access_token', $token)->firstOrFail();

        // تحقق من انتهاء الصلاحية
        if ($memberData->expires_at && now()->greaterThan($memberData->expires_at)) {
            // abort(403, 'This link has expired.');
        }

            // إذا كانت كلمة مرور مطلوبة، تحقق منها
            if ($memberData->link_password) {
                // تحقق من الجلسة إذا تم التحقق مسبقًا
                if (!$request->session()->get("access_granted_{$token}")) {
                    return view('accounts.password', [
                        'token' => $token,
                        'error' => null,
                    ]);
                }
            }
            
              // إذا كانت كلمة مرور مطلوبة، تحقق منها
            if (empty($memberData->phone)) { 
                    return view('accounts.phone', [
                        'token' => $token,
                        'error' => null,
                    ]); 
            }


        $member = $memberData;
       

        // زيادة عدد مرات المشاهدة
        $memberData->view_count += 1;
        $memberData->save();

        $account = $memberData->account;
        
        
        $title = $memberData->account->user->store_name;

        return view('accounts.public_show', compact('account', 'member','title'));
    }
    
    public function getOtpAccount($token)
    {
        $account = Account::where('otp_secret', $token)->firstOrFail();

        if (!$account->otp_secret) {
            return response()->json(['otp' => null]);
        }

        $google2fa = new  Google2FA();
        $otp = $google2fa->getCurrentOtp($account->otp_secret);

        return response()->json(['otp' => $otp]);
    }
    
 
public function getOtp($token)
{
    $member = Member::where('access_token', $token)->firstOrFail();

    if ($member->used >= $member->max_use) {
        return response()->json([
            'otp' => null,
            'error' => 'عذرًا، لقد تجاوزت الحد الأقصى لعدد الاستخدامات.'
        ]);
    }

    $otp_secret = $member->account->otp_secret;

    if (!$otp_secret) {
        return response()->json(['otp' => null, 'error' => 'لا يوجد OTP Secret.']);
    }

    $google2fa = new Google2FA();
    $otp = $google2fa->getCurrentOtp($otp_secret);

    $member->used += 1;
    $member->save();

    return response()->json([
        'otp' => $otp,
        'expires_in' => 30  // فقط للواجهة الأمامية
    ]);
}

    public function logout(Request $request, $token)
    {
        $request->session()->forget("access_granted_{$token}");
        return redirect()->route('account.public', $token);
    }
     public function checkPassword(Request $request, $token)
    {
        $member = Member::where('access_token', $token)->firstOrFail();

        if ($request->password === $member->link_password) {
            // حفظ الجلسة للسماح له بالدخول لاحقًا دون إدخال كلمة مرور
            $request->session()->put("access_granted_{$token}", true);
            return redirect()->route('account.public', $token);
        }

        // كلمة مرور خاطئة -> إعادة الصفحة مع رسالة خطأ
        return view('accounts.password', [
            'token' => $token,
            'error' => 'كلمة المرور غير صحيحة',
        ]);
    }
    
    public function updateMember(Request $request, $token)
    {
        $member = Member::where('access_token', $token)->firstOrFail();
        if(!empty($request->more_use)){ 
            $member->more_use = $request->more_use;
            $member->member_notes = $request->member_notes; 
        }
        
        if(!empty($request->phone)){ 
        $member->phone = $request->phone;
        }
        $member->save();
    
        // إعادة التوجيه بشكل صحيح
        return redirect()->route('account.public', [
            'token' => $token,
        ]);
    }

}
