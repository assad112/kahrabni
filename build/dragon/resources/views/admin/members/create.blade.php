<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Add New Members') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if ($errors->any())
                <div class="mb-4 text-red-600">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('admin.members.bulkStore') }}" method="POST" class="bg-white p-6 shadow rounded-lg">
                @csrf

                <div class="mb-4">
                    <label for="account_id" class="block text-gray-700 font-bold mb-2">Select Account:</label>
                    <select name="account_id" id="account_id" required
                            class="w-full border border-gray-300 rounded px-3 py-2">
                        @foreach($accounts as $account)
                            <option value="{{ $account->id }}">{{ $account->email }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-4">
                    <label for="names" class="block text-gray-700 font-bold mb-2">Member Names (one per line):</label>
                    <textarea name="names" id="names" rows="5" required
                              class="w-full border border-gray-300 rounded px-3 py-2" placeholder="مثال:
أحمد
محمد
سارة">{{ old('names') }}</textarea>
                </div>

                <div class="mb-4">
                    <label for="phones" class="block text-gray-700 font-bold mb-2">Phones (optional, one per line):</label>
                    <textarea name="phones" id="phones" rows="5"
                              class="w-full border border-gray-300 rounded px-3 py-2" placeholder="مثال:
123456789
987654321
"></textarea>
                </div>

                <div class="mb-4">
                    <label for="expires_at" class="block text-gray-700 font-bold mb-2">
                        Expires At (Optional):
                    </label>
                
                    <div class="flex gap-2 mb-2">
                        <button type="button"
                                onclick="setExpirationDays(30)"
                                class="bg-blue-500 hover:bg-blue-600 text-dark px-4 py-2 rounded">
                            شهر 1
                        </button>
                
                        <button type="button"
                                onclick="setExpirationDays(90)"
                                class="bg-purple-500 hover:bg-purple-600 text-dark px-4 py-2 rounded">
                            3 أشهر
                        </button>
                    </div>
                
                    <input type="datetime-local" name="expires_at" id="expires_at"
                           class="w-full border border-gray-300 rounded px-3 py-2"
                           value="{{ old('expires_at') }}">
                </div>
                
                    <script>
                    function setExpirationDays(days) {
                        const now = new Date();
                        now.setDate(now.getDate() + days);
                    
                        // تجهيز فورمات datetime-local
                        const year   = now.getFullYear();
                        const month  = String(now.getMonth() + 1).padStart(2, '0');
                        const day    = String(now.getDate()).padStart(2, '0');
                        const hours  = String(now.getHours()).padStart(2, '0');
                        const minute = String(now.getMinutes()).padStart(2, '0');
                    
                        const formatted = `${year}-${month}-${day}T${hours}:${minute}`;
                        document.getElementById('expires_at').value = formatted;
                    }
                    </script>


                <div class="mb-4">
                    <label for="link_password" class="block text-gray-700 font-bold mb-2">Link Password (Optional):</label>
                    <input type="text" name="link_password" id="link_password"
                           class="w-full border border-gray-300 rounded px-3 py-2" value="{{ old('link_password') }}">
                </div>

                <div class="mb-4">
                    <label for="max_use" class="block text-gray-700 font-bold mb-2">Max use:</label>
                    <input type="number" name="max_use" id="max_use" min="1"
                           class="w-full border border-gray-300 rounded px-3 py-2"
                           value="{{ old('max_use', 1) }}">
                </div>

                <div class="flex justify-between">
                    <a href="{{ route('admin.members.index') }}" class="mr-4 text-gray-600 hover:text-gray-900">Cancel</a>
                    <button type="submit"
                            class="bg-blue-500 hover:bg-blue-700 text-black font-bold py-2 px-4 rounded">
                        Create Members
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
