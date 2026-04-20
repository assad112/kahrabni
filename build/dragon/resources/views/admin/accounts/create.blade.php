<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Add New Account') }}
        </h2>
    </x-slot>

    

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow-sm sm:rounded-lg p-6">
            <form method="POST" action="{{ route('admin.accounts.store') }}">
                @csrf

                <!-- Email -->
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

                <!-- OTP Secret -->
                <div class="mb-4">
                    <label for="otp_secret" class="block font-medium text-sm text-gray-700">OTP Secret (optional)</label>
                    <input id="otp_secret" type="text" name="otp_secret"
                           class="border-gray-300 rounded-md shadow-sm mt-1 block w-full"
                           value="{{ old('otp_secret') }}">
                    @error('otp_secret')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
 
 

                <div class="flex justify-between">
                    <a href="{{ route('admin.accounts.index') }}" class="mr-4 underline text-gray-600 hover:text-gray-900">Cancel</a>
                    <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-black font-bold py-2 px-4 rounded">Save</button>
                </div>
            </form>
        </div>
    </div>
    </div>
</x-app-layout>
