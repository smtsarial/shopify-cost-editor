<x-filament-panels::page>
    <div class="space-y-4">
        @if($this->products && $this->products->count() > 0)
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($this->products as $product)
                    <div class="overflow-hidden rounded-lg bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                        <div class="p-6">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                        {{ $product->title }}
                                    </h3>
                                    <div class="mt-2 flex items-center gap-2">
                                        <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset
                                            @if($product->status === 'ACTIVE') bg-success-50 text-success-700 ring-success-600/20 dark:bg-success-400/10 dark:text-success-400 dark:ring-success-400/20
                                            @elseif($product->status === 'DRAFT') bg-warning-50 text-warning-700 ring-warning-600/20 dark:bg-warning-400/10 dark:text-warning-400 dark:ring-warning-400/20
                                            @elseif($product->status === 'ARCHIVED') bg-danger-50 text-danger-700 ring-danger-600/20 dark:bg-danger-400/10 dark:text-danger-400 dark:ring-danger-400/20
                                            @else bg-gray-50 text-gray-700 ring-gray-600/20 dark:bg-gray-400/10 dark:text-gray-400 dark:ring-gray-400/20
                                            @endif">
                                            {{ $product->status }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mt-4 space-y-2">
                                <div class="flex items-center justify-between text-sm">
                                    <span class="text-gray-500 dark:text-gray-400">Variants</span>
                                    <span class="font-medium text-gray-900 dark:text-white">{{ $product->variantsCount }}</span>
                                </div>
                                <div class="flex items-center justify-between text-sm">
                                    <span class="text-gray-500 dark:text-gray-400">Total Inventory</span>
                                    <span class="font-medium text-gray-900 dark:text-white">{{ $product->totalInventory }}</span>
                                </div>
                            </div>
                            
                            <div class="mt-4">
                                {{-- <a href="{{ route('filament.shopify.pages.product-cost-editor', ['productId' => $product->id]) }}" 
                                   class="inline-flex items-center justify-center rounded-lg bg-primary-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:bg-primary-500 dark:hover:bg-primary-400">
                                    <x-filament::icon icon="heroicon-o-pencil" class="mr-2 h-4 w-4" />
                                    Edit Costs
                                </a> --}}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="rounded-lg bg-white p-8 text-center shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <x-filament::icon icon="heroicon-o-inbox" class="mx-auto h-12 w-12 text-gray-400" />
                <h3 class="mt-4 text-sm font-semibold text-gray-900 dark:text-white">No products found</h3>
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">There are no products to display.</p>
            </div>
        @endif
    </div>
</x-filament-panels::page>

