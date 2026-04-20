<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Accounts Management') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="mb-4 font-medium text-sm text-green-600">
                    {{ session('success') }}
                </div>
            @endif
            <div class="flex justify-between">
             <form method="GET" action="{{ route('admin.accounts.index') }}"> 
                <input type="search" name="search" id="search" min="1"
                           class=" border border-gray-300 rounded px-3 py-2"
                           value="{{ old('search', $search) }}">
                 <input type="submit" class="bg-blue-500 hover:bg-blue-700 text-black font-bold py-2 px-4 rounded" value="Search">
             </form>
            <div class="flex justify-end mb-4">
                <a href="{{ route('admin.accounts.create') }}"
                   class="bg-blue-500 hover:bg-blue-700 text-black font-bold py-2 px-4 rounded">
                    + Add New Account
                </a>
            </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
               <table class="w-full min-w-full text-left text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="py-2 px-4">#</th>
                            <th class="py-2 px-4">Email</th>
                            <th class="py-2 px-4">Password</th>
                            <!--<th class="py-2 px-4">Otp secret</th>-->
                            <!--<th class="py-2 px-4">Recovery code</th> -->
                            <th class="py-2 px-4">Members</th> 
                            
                            <th class="py-2 px-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($accounts as $account)
                            <tr class="border-b">
                                <td class="py-2 px-4">{{ $loop->iteration }}</td>
                                <td class="py-2 px-4">{{ $account->email }}</td>
                                <td class="py-2 px-4">{{ $account->password }}</td>
                                <!--<td class="py-2 px-4">{{ $account->otp_secret }}</td>-->
                                <!--<td class="py-2 px-4">{{ $account->recovery_code }}</td>-->
                                <td class="py-2 px-4"><a href="{{ route('admin.members.index') }}?account={{ $account->id }}"> {{ $account->members->count() }}</a> 
                               <button type="button" id="showLinksBtn-{{$account->id}}" style="margin-bottom:10px;">
                                   Show links
                                </button>
                                
                                <div id="linksBox-{{$account->id}}" style="display: none;">
                                    @php
                                        $links = $account->members
                                            ->map(fn($m) => route('account.public', $m->access_token).'?click-here-to-get-chat-gpt-plus')
                                            ->implode("\n");
                                    @endphp
                                                                        <textarea id="linksArea" rows="10" style="width:100%;">{{ $links }}</textarea>
                                </div>
                                
                                <script>
                                    document.getElementById('showLinksBtn-{{$account->id}}').addEventListener('click', function () {
                                        const box = document.getElementById('linksBox-{{$account->id}}');
                                
                                        if (box.style.display === 'none') {
                                            box.style.display = 'block';
                                            this.textContent = 'Hide Links'
                                        } else {
                                            box.style.display = 'none';
                                            this.textContent = 'Show links';
                                        }
                                    });
                                </script>



                                </td>
                      
                              
                            
                                <td class="py-2 px-4">
                                    <a href="{{ route('admin.accounts.edit', $account->id) }}"
                                       class="text-blue-600 hover:underline px-4">Edit</a>

                                    <form action="{{ route('admin.accounts.destroy', $account->id) }}" method="POST"
                                          style="display:inline-block;" 
                                          onsubmit="return confirm('Are you sure?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline ml-2  px-4">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="mt-4">
                    {{ $accounts->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
