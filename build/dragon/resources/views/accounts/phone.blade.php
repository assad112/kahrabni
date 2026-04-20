<x-guest-layout>

 <div class="card my-5 py-5">  
        <h2 class="text-xl font-bold mb-4">مطلوب اضافة رقم هاتفك لمرة واحدة لدواعي تنظيمية للوصول الى حسابك في ChatGPT</h2>

        @if($error)
            <div class="text-red-500 mb-3">{{ $error }}</div>
        @endif

        <form method="POST" action="{{ route('account.update_member', $token) }}">
            @csrf 
            <input type="text" name="phone" class="border rounded px-3 py-2 w-full mb-4" placeholder="ادخل رقم هاتفك" required>
            <button type="submit" class="btn btn-primary px-4 py-2 rounded">الوصول الى الحساب</button>
        </form> 
</div>
</x-guest-layout>
