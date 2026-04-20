<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Add New User') }}
        </h2>
    </x-slot>

    

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow-sm sm:rounded-lg p-6">
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                <input type="hidden" name="path" value="{{ date('Y/md') }}" />
                <div class="mb-4">
                    <label for="name" class="block font-medium text-sm text-gray-700">Name</label>
                    <input id="name" type="text" name="name" required
                           class="border-gray-300 rounded-md shadow-sm mt-1 block w-full"
                           value="{{ old('name') }}">
                    @error('name')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div class="mb-4">
                    <label for="store_name" class="block font-medium text-sm text-gray-700">Store name</label>
                    <input id="store_name" type="text" name="store_name" required
                           class="border-gray-300 rounded-md shadow-sm mt-1 block w-full"
                           value="{{ old('store_name') }}">
                    @error('store_name')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                
                <div class="mb-4">
                    <label for="email" class="block font-medium text-sm text-gray-700">Email</label>
                    <input id="email" type="email" name="email" required
                           class="border-gray-300 rounded-md shadow-sm mt-1 block w-full"
                           value="{{ old('email') }}">
                    @error('email')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Password -->
                <div class="mb-4">
                    <label for="password" class="block font-medium text-sm text-gray-700">Password</label>
                    <input id="password" type="text" name="password" required
                           class="border-gray-300 rounded-md shadow-sm mt-1 block w-full"
                           value="{{ old('password') }}">
                    @error('password')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="mb-4">
                    <label for="phone" class="block font-medium text-sm text-gray-700">Phone</label>
                    <input id="phone" type="text" name="phone" required
                           class="border-gray-300 rounded-md shadow-sm mt-1 block w-full"
                           value="{{ old('phone') }}">
                    @error('phone')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="mb-4">
                    <label for="instagram" class="block font-medium text-sm text-gray-700">Instagram</label>
                    <input id="instagram" type="text" name="instagram" required
                           class="border-gray-300 rounded-md shadow-sm mt-1 block w-full"
                           value="{{ old('instagram') }}">
                    @error('instagram')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                

                <div class="mb-4">
                    <label for="massage" class="block font-medium text-sm text-gray-700">Massage</label>
                    <textarea id="massage" name="massage" 
                           class="border-gray-300 rounded-md shadow-sm mt-1 block w-full"
                           >{{ old('massage') }}</textarea>
                    @error('massage')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
               
                             
                <div class="mt-3">
                    <label for="role" class="block text-sm font-medium text-gray-700">Role</label>
                   <select name="role"   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                       <option value="admin"  >Admin</option>
                       <option value="user" selected >User</option>
                   </select>
                </div> 
                
                
                <div class="mt-3">
                    <label for="expires_at" class="block font-medium text-sm text-gray-700">Expires at</label>
                    <input id="expires_at" type="date" name="expires_at" required
                           class="border-gray-300 rounded-md shadow-sm mt-1 block w-full"
                           value="{{ old('expires_at') }}">
                    @error('expires_at')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="logo-area  m-auto mt-4" style="width:25%">
                      <div class="appjad-image"> 
                        <img id="logo-photo" src="{{ old('logo',asset('uploads/default-profile-profile.jpg')) }}" alt="logo Photo">
                      </div> 
                      <input type="hidden" name="logo" id="logoValue" value="{{ old('logo') }}">
                      <input
                        data-table="users"
                        data-type="users"
                        data-photo-type="logo"
                        data-id="{{ old('id') }}"
                        data-path="{{ date('Y/md') }}"
                        data-url="{{ route('uploads.profile.photo', app()->getLocale()) }}"
                        type="file"
                        id="logoInput"
                        style="display: none;"
                      >
                      <span class="change-logo-photo bg-light p-1 " id="change-logo-image">
                          <i id="logo-camera-icon" class="fa fa-camera" aria-hidden="true"></i> Upload Logo
                        </span>
                    </div>

 

                <div class="flex justify-between mt-3">
                    <a href="{{ route('admin.users.index') }}" class="mr-4 underline text-gray-600 hover:text-gray-900">Cancel</a>
                    <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-black font-bold py-2 px-4 rounded">Save</button>
                </div>
            </form>
        </div>
    </div>
    </div>
</x-app-layout>
