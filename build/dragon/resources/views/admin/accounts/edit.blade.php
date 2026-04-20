<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Account') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('admin.accounts.update', $account->id) }}">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Email -->
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                            <input id="email" type="email" name="email" value="{{ old('email', $account->email) }}" required
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        </div>

                        <!-- Password -->
                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                            <input id="password" type="text" name="password" value="{{ old('password', $account->password) }}" required
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        </div>
 

                        <!-- OTP Secret -->
                        <div>
                            <label for="otp_secret" class="block text-sm font-medium text-gray-700">OTP Secret</label>
                            <input id="otp_secret" type="text" name="otp_secret" value="{{ old('otp_secret', $account->otp_secret) }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        </div>

                        <!-- OTP Code -->
                        <div class="mb-4 md:col-span-2">
                            <label for="otp-code" class="block font-semibold mb-1">OTP Code</label>
                            <div class="flex items-center">
                                <input id="otp-code" type="text" readonly
                                    value="{{ $otpCode ?? 'N/A' }}"
                                    class="flex-grow border border-gray-300 rounded-l-md px-3 py-2 text-green-600 font-mono text-lg focus:outline-none" />
                                <button id="refresh-otp" type="button" class="bg-gray-200 px-4 hover:bg-gray-300 focus:outline-none">
                                    🔄
                                </button>
                                <button type="button" onclick="copyToClipboard('otp-code')"
                                        class="bg-gray-200 px-4 ml-2 rounded-r-md hover:bg-gray-300 focus:outline-none">
                                    Copy
                                </button>
                            </div>
                            <p class="mt-1 text-sm text-gray-500">Auto-refreshes every 30 seconds</p>
                        </div>
                             <!-- OTP Secret -->
                        <div>
                            <label for="recovery_code" class="block text-sm font-medium text-gray-700">Recovery code</label>
                            <input id="recovery_code" type="text" name="recovery_code" value="{{ old('recovery_code', $account->recovery_code) }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        </div>
                         
                    
                    </div>

                    <!-- Buttons -->
                    <div class="mt-6 flex justify-between items-center">
                        <button type="submit"
                                class="bg-blue-500 hover:bg-blue-700 text-black font-bold py-2 px-4 rounded">
                            Update Account
                        </button>

                        <a href="{{ route('admin.accounts.index') }}"
                           class="text-sm text-blue-500 hover:text-blue-700 underline">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div id="copy-toast" 
         class="fixed bottom-4 right-4 bg-green-500 text-white px-4 py-2 rounded shadow-lg opacity-0 transition-opacity duration-300 pointer-events-none">
        Copied to clipboard!
    </div>

    <script>
        const otpCodeInput = document.getElementById('otp-code');
        const refreshBtn = document.getElementById('refresh-otp');

        async function fetchOtp() {
            try {
                const response = await fetch(`{{ route('account.otp.account', ($account->otp_secret ??'none')) }}`);
                const data = await response.json();
                otpCodeInput.value = data.otp ?? 'N/A';
            } catch (err) {
                otpCodeInput.value = 'Error';
            }
        }

        refreshBtn.addEventListener('click', fetchOtp);

        // Auto-refresh every 30 seconds
        setInterval(fetchOtp, 30000);

        fetchOtp();

        // Toast show/hide
        function showToast() {
            const toast = document.getElementById('copy-toast');
            toast.classList.remove('opacity-0');
            toast.classList.add('opacity-100');
            toast.style.pointerEvents = 'auto';

            setTimeout(() => {
                toast.classList.remove('opacity-100');
                toast.classList.add('opacity-0');
                toast.style.pointerEvents = 'none';
            }, 2000);
        }

        // Copy text from input by id
        function copyToClipboard(id) {
            const input = document.getElementById(id);
            input.select();
            input.setSelectionRange(0, 99999); // For mobile devices
            navigator.clipboard.writeText(input.value)
                .then(() => {
                    showToast();
                })
                .catch(() => {
                    // Could handle copy error here
                });
        }
    </script>
</x-app-layout>
