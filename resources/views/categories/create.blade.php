<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Add New Category
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-lg mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">

                @if ($errors->any())
                    <div class="bg-red-100 text-red-800 px-4 py-3 rounded-lg mb-4 text-sm">
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('categories.store') }}" method="POST">
                    @csrf

                    <div class="mb-5">
                        <label class="block font-medium mb-1 text-gray-700" for="name">Category Name</label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}"
                               class="border border-gray-300 rounded-lg w-full p-2.5 focus:ring-2 focus:ring-blue-300 focus:outline-none"
                               placeholder="e.g. Footwear, Jerseys, Equipment…"
                               required autofocus>
                    </div>

                    <div class="flex gap-2">
                        <button type="submit"
                                class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-5 rounded-lg font-semibold text-sm transition-colors">
                            Save Category
                        </button>
                        <a href="{{ route('categories.index') }}"
                           class="bg-gray-100 hover:bg-gray-200 text-gray-700 py-2 px-5 rounded-lg font-semibold text-sm transition-colors">
                            Cancel
                        </a>
                    </div>
                </form>

            </div>
        </div>
    </div>
</x-app-layout>
