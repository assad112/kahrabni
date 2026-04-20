<x-guest-layout>

 <div class="card my-5 py-5">  
        <h2 class="text-xl font-bold mb-4">هذا الرابط محمي بكلمة مرور</h2>

        @if($error)
            <div class="text-red-500 mb-3">{{ $error }}</div>
        @endif

        <form method="POST" action="{{ route('account.check_password', $token) }}">
            @csrf 
            <input type="password" name="password" class="border rounded px-3 py-2 w-full mb-4" placeholder="ادخل كلمة المرور" required>
            <button type="submit" class="btn btn-primary px-4 py-2 rounded">الوصول الى الحساب</button>
        </form> 
</div>
</x-guest-layout>
