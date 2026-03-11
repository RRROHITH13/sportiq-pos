<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dashboard
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <p>You're logged in!</p>

                <!-- Add links to Products / POS -->
                <div class="mt-4 space-x-4">
                    <a href="{{ route('products.index') }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                        Manage Products
                    </a>

                    <!-- You can create POS route later -->
                    <a href="#" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
                        POS Selling Screen
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
