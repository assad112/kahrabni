<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Member') }}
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

            <form action="{{ route('admin.members.update', $member->id) }}" method="POST" class="bg-white p-6 shadow rounded-lg">
                @csrf
                @method('PUT')

                <div class="mb-4">
                    <label for="account_id" class="block text-gray-700 font-bold mb-2">Select Account:</label>
                    <select name="account_id" id="account_id" required
                            class="w-full border border-gray-300 rounded px-3 py-2">
                        @foreach($accounts as $account)
                            <option value="{{ $account->id }}" {{ $account->id == $member->account_id ? 'selected' : '' }}>
                                {{ $account->email }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-4">
                    <label for="name" class="block text-gray-700 font-bold mb-2">Member Name:</label>
                    <input type="text" name="name" id="name" required
                           class="w-full border border-gray-300 rounded px-3 py-2"
                           value="{{ old('name', $member->name) }}">
                </div>

                <div class="mb-4">
                    <label for="phone" class="block text-gray-700 font-bold mb-2">Phone (Optional):</label>
                    <input type="text" name="phone" id="phone"
                           class="w-full border border-gray-300 rounded px-3 py-2"
                           value="{{ old('phone', $member->phone) }}">
                </div>

                <div class="mb-4">
                    <label for="expires_at" class="block text-gray-700 font-bold mb-2">Expires At (Optional):</label>
                    <input type="datetime-local" name="expires_at" id="expires_at"
                           class="w-full border border-gray-300 rounded px-3 py-2"
                           value="{{ old('expires_at', optional($member->expires_at)->format('Y-m-d\TH:i')) }}">
                </div>

                <div class="mb-4">
                    <label for="link_password" class="block text-gray-700 font-bold mb-2">Link Password (Optional):</label>
                    <input type="text" name="link_password" id="link_password"
                           class="w-full border border-gray-300 rounded px-3 py-2"
                           value="{{ old('link_password', $member->link_password) }}">
                </div>
                
                 <div class="mb-4">
                    <label for="max_use" class="block text-gray-700 font-bold mb-2">Max use:</label>
                    <input type="number" name="max_use" id="max_use" min="0"
                           class="w-full border border-gray-300 rounded px-3 py-2"
                           value="{{ old('max_use', $member->max_use) }}">
                </div>
                
                
                 <div class="mb-4">
                    <label for="used" class="block text-gray-700 font-bold mb-2">used time:</label>
                    <input type="number" name="used" id="used" min="0"
                           class="w-full border border-gray-300 rounded px-3 py-2"
                           value="{{ old('used', $member->used) }}">
                </div>
                
                 <div class="mb-4">
                    <label for="can_more_use" class="block text-gray-700 font-bold mb-2">Member can get more use:</label>
                        <select name="can_more_use" class="w-full border border-gray-300 rounded px-3 py-2">
                                <option value="0" {{$member->used == 0 ? 'selected' : ''}}>No</option>
                                <option value="1" {{$member->used == 1 ? 'selected' : ''}}>Yes</option>
                        </select>
                </div>
                
                 <div class="mb-4">
                    <label for="more_use" class="block text-gray-700 font-bold mb-2">Member Need more use:</label>
                    <input type="number" name="more_use" id="more_use" min="0"
                           class="w-full border border-gray-300 rounded px-3 py-2"
                           value="{{ old('more_use', $member->more_use) }}">
                </div>
                
                 <div class="mb-4">
                    <label for="member_notes" class="block text-gray-700 font-bold mb-2">Member notes:</label>
                    <input type="text" name="member_notes" id="member_notes"
                           class="w-full border border-gray-300 rounded px-3 py-2"
                           value="{{ old('member_notes', $member->member_notes) }}">
                </div>
                
                
              
 

                <div class="flex justify-between">
                    <a href="{{ route('admin.members.index') }}"
                       class="mr-4 text-gray-600 hover:text-gray-900">Cancel</a>
                    <button type="submit"
                            class="bg-blue-500 hover:bg-blue-700 text-black font-bold py-2 px-4 rounded">
                        Update Member
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
