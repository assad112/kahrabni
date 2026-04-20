<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Members Management') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-9xl mx-auto sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="mb-4 font-medium text-sm text-green-600">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 font-medium text-sm text-red-600">
                    {{ session('error') }}
                </div>
            @endif
            
                <div class="flex justify-between">
           
             
             <form method="GET" action="{{ route('admin.members.index') }}" >

                <input type="search" name="search" id="search" min="1"
                       class="border border-gray-300 rounded px-3 py-2"
                       value="{{ old('search', $search) }}">
            
                <select name="duration" class="border border-gray-300 rounded px-3 py-2">
                    <option value="">All</option>
                    <option value="1" {{ request('duration') == '1' ? 'selected' : '' }}>1 Month</option>
                    <option value="3" {{ request('duration') == '3' ? 'selected' : '' }}>3 Months</option>
                </select>
                
                   <select name="expired" class="border border-gray-300 rounded px-3 py-2">
                    <option value="">All</option>
                    <option value="1" {{ request('expired') == '1' ? 'selected' : '' }}>Expired</option>
                    <option value="0" {{ request('expired') == '0' ? 'selected' : '' }}>Active</option> 
                </select>
               <select name="more_use" class="border border-gray-300 rounded px-3 py-2">
                    <option value="">All</option> 
                    <option value="0" {{ request('more_use') == '0' ? 'selected' : '' }}>More use</option>
                </select>
                
            
                <input type="submit"
                       class="bg-blue-500 hover:bg-blue-700 text-black font-bold py-2 px-4 rounded"
                       value="Search">
            </form>


             

            <div class="flex justify-end mb-4">
                <a href="{{ route('admin.members.create') }}"
                   class="bg-blue-500 hover:bg-blue-700 text-black font-bold py-2 px-4 rounded">
                    + Add New Member
                </a>
            </div>
            </div>

            {{-- نموذج الحذف المتعدد --}}
            <form method="POST" action="{{ route('admin.members.bulkDelete') }}" id="bulk-delete-form">
                @csrf 

                <div class="w-full min-w-full bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 overflow-auto">
                    <table class=" text-left text-sm ">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="py-2 px-4">
                                    <input type="checkbox" id="select-all" />
                                </th>
                                <th class="py-2 px-4">#</th>
                                <th class="py-2 px-4">Account</th>
                                <th class="py-2 px-4">Name</th> 
                                <th class="py-2 px-4">Access Token</th>
                                <th class="py-2 px-4">Link Password</th>
                                <th class="py-2 px-4">Max Used</th>
                                <th class="py-2 px-4">Used</th>
                                <th class="py-2 px-4">Views</th>
                                <th class="py-2 px-4">Expires</th>
                                <th class="py-2 px-4">Can get more</th>
                                <th class="py-2 px-4">Need More use</th>
                                <th class="py-2 px-4">Member notes</th>
                                <th class="py-2 px-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($members as $member)
                             <tr class="{{ $member->expires_at < now() ? 'text-red-600 font-bold' : '' }}">

                                    <td class="py-2 px-4">
                                        <input type="checkbox" name="selected_members[]" value="{{ $member->id }}" class="select-checkbox" />
                                    </td>
                                    <td class="py-2 px-4">{{ $member->id }}</td>
                                    <td class="py-2 px-4">
                                        <a href="{{ route('admin.members.index') }}?account={{ $member->account->id }}">{{ $member->account->email }}</a>
                                    </td>
                                    <td class="py-2 px-4">  <a href="{{ route('admin.members.edit', $member->id) }}" class="text-blue-600 hover:underline px-4">{{ $member->name }}</a></td>
                                    <td class="py-2 px-4">
                                        <a href="{{ route('account.public', $member->access_token) }}?click-here-to-get-chat-gpt-plus" target="_blank" class="text-blue-600 underline">
                                            Account Link
                                        </a>
                                        <br>
                                        @php
                                            $message = "💢 Account Access Link:\n" . route('account.public', $member->access_token)."?click-here-to-get-chat-gpt-plus";
                                            if ($member->link_password) {
                                                $message .= "\n🔒 Password: " . $member->link_password;
                                            }
                                        @endphp
                                        <a href="https://wa.me/?text={{ urlencode($message) }}" target="_blank">
                                            <button class="text-green-600 hover:underline">Send via WhatsApp</button>
                                        </a>
                                        <br>
                                        <img width="100" src="https://api.qrserver.com/v1/create-qr-code/?size=500x500&data={{ urlencode(route('account.public', $member->access_token)) }}?click-here-to-get-chat-gpt-plus" alt="QR Code">
                                    </td>
                                    <td class="py-2 px-4">{{ $member->link_password }}</td>
                                    <td class="py-2 px-4">{{ $member->max_use }}</td>
                                    <td class="py-2 px-4">{{ $member->used }}</td>
                                    <td class="py-2 px-4">{{ $member->view_count }}</td>
                                    <td class="py-2 px-4">{{ $member->expires_at }}</td>
                                    <td class="py-2 px-4">{{ $member->can_more_use == 1 ? 'Yes' : 'No' }}</td>
                                    <td class="py-2 px-4">{{ $member->more_use }}</td>
                                    <td class="py-2 px-4">{{ $member->member_notes }}</td>
                                    <td class="py-2 px-4">
                                        <a href="{{ route('admin.members.edit', $member->id) }}" class="text-blue-600 hover:underline px-4">Edit</a>
                                       
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="mt-4">
                        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded"
                                onclick="return confirm('هل أنت متأكد من حذف الأعضاء المختارين؟')">
                            Delete selected
                        </button>
                    </div>

                    <div class="mt-4">
                       {{$members->withQueryString()->links() }}
                    </div>
                </div>
            </form>

        </div>
    </div>

    <script>
        // اختيار/إلغاء اختيار الكل
        document.getElementById('select-all').addEventListener('change', function(e) {
            const checkboxes = document.querySelectorAll('.select-checkbox');
            checkboxes.forEach(cb => cb.checked = e.target.checked);
        });
    </script>
</x-app-layout>
