<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Users Management') }}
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
             <form method="GET" action="{{ route('admin.users.index') }}"> 
                <input type="search" name="search" id="search" min="1"
                           class=" border border-gray-300 rounded px-3 py-2"
                           value="{{ old('search', $search) }}">
                 <input type="submit" class="bg-blue-500 hover:bg-blue-700 text-black font-bold py-2 px-4 rounded" value="Search">
             </form>
            <div class="flex justify-end mb-4">
                <a href="{{ route('admin.users.create') }}"
                   class="bg-blue-500 hover:bg-blue-700 text-black font-bold py-2 px-4 rounded">
                    + Add New user
                </a>
            </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
               <table class="w-full min-w-full text-left text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="py-2 px-4">#</th>
                            <th class="py-2 px-4">Name</th> 
                            <th class="py-2 px-4">Store Name</th> 
                            <th class="py-2 px-4">Email</th>  
                            <th class="py-2 px-4">Accounts</th>  
                            <th class="py-2 px-4">Members</th>  
                            <th class="py-2 px-4">Created at</th>  
                            <th class="py-2 px-4">Expires at</th>  
                            <th class="py-2 px-4">Role</th>  
                            
                            <th class="py-2 px-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr class="border-b">
                                <td class="py-2 px-4">{{ $loop->iteration }}</td>
                                <td class="py-2 px-4">{{ $user->name }}</td>  
                                <td class="py-2 px-4">{{ $user->store_name }}</td>  
                                <td class="py-2 px-4">{{ $user->email }}</td>  
                                <td class="py-2 px-4"><a href="{{ route('admin.users.accounts', $user->id) }}">{{ $user->accounts->count()}}</a></td>
                                <td class="py-2 px-4"><a href="{{ route('admin.users.members', $user->id) }}">{{ $user->members->count()}}</a></td>
                                <td class="py-2 px-4">{{ $user->created_at}}</td>
                                <td class="py-2 px-4">{{ $user->expires_at}}</td>  
                                <td class="py-2 px-4">{{ $user->role}}</td>  
                              
                            
                                <td class="py-2 px-4">
                                    <a href="{{ route('admin.users.edit', $user->id) }}"
                                       class="text-blue-600 hover:underline px-4">Edit</a>

                                    <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST"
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
                    {{ $users->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
