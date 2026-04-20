<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit User') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('admin.users.update', $user->id) }}">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                             
                            <div class="mt-3">
                                <label for="name" class="block text-sm font-medium text-gray-700">Name</label>
                                <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            </div>
                            <div class="mt-3">
                                <label for="store_name" class="block text-sm font-medium text-gray-700">Store name</label>
                                <input id="store_name" type="text" name="store_name" value="{{ old('store_name', $user->store_name) }}" required
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            </div>
                            <div class="mt-3">
                                <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                                <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            </div>
    
                            <!-- Password -->
                            <div class="mt-3">
                                <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                                <input id="password" type="text" name="password" value="" 
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            </div> 
                             
                            <div class="mt-3">
                                <label for="phone" class="block text-sm font-medium text-gray-700">Phone</label>
                                <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" required
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            </div>
                            
                            <div class="mt-3">
                                <label for="instagram" class="block text-sm font-medium text-gray-700">Instagram</label>
                                <input id="instagram" type="text" name="instagram" value="{{ old('instagram', $user->instagram) }}" required
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            </div>
                            
                            <div class="mb-4">
                                <label for="massage" class="block font-medium text-sm text-gray-700">Massage</label>
                                <textarea id="massage" name="massage" 
                                       class="border-gray-300 rounded-md shadow-sm mt-1 block w-full"
                                       >{{ old('massage', $user->massage) }}</textarea>
                                @error('massage')
                                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                
                
                            <div class="mt-3">
                                <label for="role" class="block text-sm font-medium text-gray-700">Role</label>
                               <select name="role"   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                   <option value="admin" {{{$user->role =='admin' ? 'selected': ''}}}>Admin</option>
                                   <option value="user" {{{$user->role =='user' ? 'selected': ''}}}>User</option>
                               </select>
                            </div> 
                            
                            
                            <div class="mt-3">
                                <label for="expires_at" class="block text-sm font-medium text-gray-700">Expires at</label>
                                <input id="expires_at" type="date" name="expires_at" value="{{ old('expires_at', $user->expires_at) }}" required
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            </div>
                            
                            <div class="logo-area w-50 m-auto mt-4" style="width:25%">
                              <div class="appjad-image">
                              
                                <img id="logo-photo" src="{{{ !empty($user->logo) ? _image_path('users', $user->path, $user->logo) : asset('uploads/default-profile-profile.jpg') }}}" alt="logo Photo">
                              </div>
                              
                              <input type="hidden" name="logo" id="logoValue" value="{{ $user->logo }}">
                              <input
                                data-table="users"
                                data-type="users"
                                data-photo-type="logo"
                                data-id="{{ $user->id }}"
                                data-path="{{ $user->path }}"
                                data-url="{{ route('uploads.profile.photo', app()->getLocale()) }}"
                                type="file"
                                id="logoInput"
                                style="display: none;"
                              >
                                
                             <span class="change-logo-photo bg-light p-1 " id="change-logo-image">
                              <i id="logo-camera-icon" class="fa fa-camera" aria-hidden="true"></i> Upload Logo
                            </span>
                            </div> 
                        
                    
                    </div>

                    <!-- Buttons -->
                    <div class="mt-6 flex justify-between items-center">
                        <button type="submit"
                                class="bg-blue-500 hover:bg-blue-700 text-black font-bold py-2 px-4 rounded">
                            Update User
                        </button>

                        <a href="{{ route('admin.users.index') }}"
                           class="text-sm text-blue-500 hover:text-blue-700 underline">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

     
</x-app-layout>
