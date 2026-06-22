<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __("Reçu #$recu->id") }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="mb-4">
                <a href="{{ route('recus.index') }}" class="text-sm text-indigo-600 hover:text-indigo-900">&larr; Retour à la liste</a>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6 text-gray-900">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-medium">Statut</h3>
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
                    </div>

                    <div class="mb-4">
                        <h3 class="text-lg font-medium mb-2">Texte source</h3>
                        <pre class="bg-gray-50 p-4 rounded-md text-sm whitespace-pre-wrap">{{ $recu->texte_source }}</pre>
                    </div>

                    @if ($recu->total_estime)
                        <div class="text-sm text-gray-600">
                            Total estimé : <strong>{{ number_format($recu->total_estime, 2) }} {{ $recu->devise ?? 'MAD' }}</strong>
                        </div>
                    @endif
                </div>
            </div>

            @if ($recu->statut->value === 'traité')
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        <h3 class="text-lg font-medium mb-4">Dépenses extraites</h3>
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Libellé</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Quantité</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Prix unitaire</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Catégorie</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @forelse ($recu->depenses as $depense)
                                    <tr>
                                        <td class="px-4 py-3">{{ $depense->libelle }}</td>
                                        <td class="px-4 py-3">{{ $depense->quantite }}</td>
                                        <td class="px-4 py-3">{{ number_format($depense->prix_unitaire, 2) }}</td>
                                        <td class="px-4 py-3">{{ $depense->categorie->value }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-3 text-gray-500">Aucune dépense extraite.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @elseif ($recu->statut->value === 'échoué')
                <div class="bg-red-50 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-red-700">
                        Le traitement de ce reçu a échoué. Veuillez réessayer.
                    </div>
                </div>
            @else
                <div class="bg-yellow-50 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-yellow-700">
                        Reçu en cours de traitement...
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
