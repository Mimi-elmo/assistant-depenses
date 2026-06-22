<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __("Mes Reçus") }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="mb-4">
                <a href="{{ route('recus.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    + Nouveau Reçu
                </a>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    @forelse ($recus as $recu)
                        <div class="flex items-center justify-between py-4 border-b border-gray-200 last:border-b-0">
                            <div>
                                <a href="{{ route('recus.show', $recu) }}" class="text-lg font-medium text-gray-900 hover:text-indigo-600">
                                    Reçu #{{ $recu->id }}
                                </a>
                                <p class="text-sm text-gray-500 mt-1">
                                    {{ $recu->created_at->format('d/m/Y H:i') }} —
                                    {{ $recu->depenses_count }} dépense(s)
                                </p>
                            </div>
                            <div class="flex items-center gap-4">
                                @php
                                    $badgeClass = match($recu->statut->value) {
                                        'en_attente' => 'bg-yellow-100 text-yellow-800',
                                        'traité' => 'bg-green-100 text-green-800',
                                        'échoué' => 'bg-red-100 text-red-800',
                                        default => 'bg-gray-100 text-gray-800',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium {{ $badgeClass }}">
                                    {{ ucfirst($recu->statut->value) }}
                                </span>
                                <form action="{{ route('recus.destroy', $recu) }}" method="POST" onsubmit="return confirm('Supprimer ce reçu ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm text-red-600 hover:text-red-900">Supprimer</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-gray-500">Aucun reçu pour le moment.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
