<?php

namespace App\Filament\Pages;

use App\Services\ShopifyService;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Actions\Action;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ProductCostEditor extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationLabel = null;

    protected static ?string $title = 'Edit Product Costs';

    protected static ?string $slug = 'product-cost-editor/{productId}';
    protected string $view = 'filament.pages.product-cost-editor';


    public ?string $productId = null;

    public ?array $productData = null;

    public ?array $variants = [];

    public ?array $data = [];

    private ShopifyService $shopify;

    public function mount(?string $productId = null): void
    {
        $this->productId = $productId ?? request()->route('productId');

        if (!$this->productId) {
            Notification::make()
                ->danger()
                ->title('Product ID required')
                ->body('Please select a product to edit.')
                ->send();

            $this->redirect(route('filament.shopify.pages.products'));
            return;
        }

        try {
            $this->shopify = app(ShopifyService::class);
            // Convert numeric ID to GID format if needed (Shopify API expects GID)
            $shopifyProductId = $this->productId;
            if (!str_starts_with($shopifyProductId, 'gid://')) {
                $shopifyProductId = "gid://shopify/Product/{$this->productId}";
            }
            $this->productData = $this->shopify->getProductWithVariants($shopifyProductId);
            $this->variants = Arr::get($this->productData, 'variants.nodes', []);

            // Prepare form data
            $formData = [];
            foreach ($this->variants as $variant) {
                $inventoryItem = $variant['inventoryItem'] ?? null;
                $unitCost = $inventoryItem['unitCost'] ?? null;
                
                // Handle null values safely using Arr::get
                $currentCost = Arr::get($unitCost, 'amount', '0.00');
                $currencyCode = Arr::get($unitCost, 'currencyCode', 'USD');
                $sku = $variant['sku'] ?? '';
                $variantTitle = $variant['title'] ?? 'Default Title';
                $inventoryItemId = Arr::get($inventoryItem, 'id');

                // Skip variants without inventory items
                if (!$inventoryItemId) {
                    continue;
                }

                $formData[] = [
                    'variant_id' => $variant['id'] ?? '',
                    'variant_title' => $variantTitle,
                    'sku' => $sku,
                    'inventory_item_id' => $inventoryItemId,
                    'current_cost' => $currentCost,
                    'currency_code' => $currencyCode,
                    'new_cost' => $currentCost,
                ];
            }

            // Set form data - statePath('data') means form state is at $this->data
            $this->data = ['variants' => $formData];
            
            // Also fill the form to ensure it's properly initialized
            $this->form->fill(['variants' => $formData]);
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title('Error loading product')
                ->body($e->getMessage())
                ->send();

            $this->redirect(route('filament.shopify.pages.products'));
        }
    }

    public function form(Schema $form): Schema
    {
        return $form
            ->schema([
                Section::make('Product Variants')
                    ->description('Update the cost for each variant. Cost is stored at the inventory item level.')
                    ->schema([
                        Repeater::make('variants')
                            ->label('Variants')
                            ->schema([
                                TextInput::make('variant_title')
                                    ->label('Variant')
                                    ->disabled()
                                    ->dehydrated(false),
                                TextInput::make('sku')
                                    ->label('SKU')
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->placeholder('No SKU')
                                    ->formatStateUsing(fn ($state) => $state ?: 'No SKU'),
                                TextInput::make('current_cost')
                                    ->label('Current Cost')
                                    ->disabled()
                                    ->prefix(fn ($record) => $record['currency_code'] ?? 'USD')
                                    ->dehydrated(false),
                                TextInput::make('new_cost')
                                    ->label('New Cost')
                                    ->numeric()
                                    ->prefix(fn ($record) => $record['currency_code'] ?? 'USD')
                                    ->required()
                                    ->minValue(0)
                                    ->step(0.01)
                                    ->default(0),
                                TextInput::make('inventory_item_id')
                                    ->hidden()
                                    ->required(),
                                TextInput::make('variant_id')
                                    ->hidden(),
                                TextInput::make('currency_code')
                                    ->hidden(),
                            ])
                            ->columns(4)
                            ->itemLabel(function (array $state): string {
                                $title = $state['variant_title'] ?? 'Variant';
                                $sku = $state['sku'] ?? '';
                                return $sku ? "{$title} ({$sku})" : $title;
                            })
                            ->collapsible()
                            ->defaultItems(count($this->variants))
                            ->addable(false)
                            ->deletable(false)
                            ->reorderable(false)
                            ->hiddenLabel(),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        try {
            // Ensure shopify service is initialized
            if (!isset($this->shopify)) {
                $this->shopify = app(ShopifyService::class);
            }
            
            // Validate form first
            $this->form->validate();
            
            // With statePath('data'), getState() returns the data at that path
            $formState = $this->form->getState();
            
            // Debug: log what we're getting
            Log::debug('Form state data:', ['formState' => $formState, 'this->data' => $this->data]);
            
            // Get form variants (may only contain new_cost)
            $formVariants = $formState['variants'] ?? [];
            
            // Get original variant data with all fields
            $originalVariants = $this->data['variants'] ?? [];
            
            if (empty($originalVariants)) {
                Notification::make()
                    ->warning()
                    ->title('No variants found')
                    ->body('Could not retrieve variant data from form.')
                    ->send();
                return;
            }

            // Merge form state (new_cost) with original data (all other fields)
            $variants = [];
            foreach ($originalVariants as $index => $originalVariant) {
                $formVariant = $formVariants[$index] ?? [];
                
                // Merge: form state has new_cost, original has everything else
                $variants[] = array_merge($originalVariant, [
                    'new_cost' => $formVariant['new_cost'] ?? $originalVariant['new_cost'] ?? $originalVariant['current_cost']
                ]);
            }

            $updated = 0;
            $errors = [];


            foreach ($variants as $variant) {
                $inventoryItemId = $variant['inventory_item_id'] ?? null;
                $newCost = $variant['new_cost'] ?? null;
                $currentCost = $variant['current_cost'] ?? '0.00';
                $currencyCode = $variant['currency_code'] ?? 'USD';

                // Skip if no inventory item
                if (!$inventoryItemId) {
                    Log::warning('Skipping variant - no inventory item ID', ['variant' => $variant]);
                    continue;
                }

                // Validate new cost
                if ($newCost === null || $newCost === '') {
                    Log::warning('Skipping variant - no new cost', ['variant' => $variant]);
                    continue;
                }

                // Compare costs (handle string comparison)
                if (abs((float)$newCost - (float)$currentCost) < 0.01) {
                    Log::debug('Skipping variant - no change', [
                        'variant' => $variant['variant_title'],
                        'current' => $currentCost,
                        'new' => $newCost
                    ]);
                    continue; // No change
                }

                Log::info('Updating inventory item cost', [
                    'inventory_item_id' => $inventoryItemId,
                    'new_cost' => $newCost
                ]);

                try {
                    $this->shopify->updateInventoryItemCost(
                        $inventoryItemId,
                        (float)$newCost
                    );
                    $updated++;
                } catch (\Exception $e) {
                    Log::error('Failed to update inventory item cost', [
                        'error' => $e->getMessage(),
                        'inventory_item_id' => $inventoryItemId,
                        'cost' => $newCost
                    ]);
                    $variantTitle = $variant['variant_title'] ?? 'Unknown';
                    $errors[] = "{$variantTitle}: {$e->getMessage()}";
                }
            }

            if ($updated > 0) {
                Notification::make()
                    ->success()
                    ->title('Costs updated')
                    ->body("Successfully updated {$updated} variant cost(s).")
                    ->send();

                // Reload the product data to show updated costs
                $this->mount($this->productId);
            } elseif (empty($errors)) {
                Notification::make()
                    ->info()
                    ->title('No changes')
                    ->body('No costs were updated.')
                    ->send();
            }

            if (!empty($errors)) {
                Notification::make()
                    ->warning()
                    ->title('Some updates failed')
                    ->body(implode("\n", $errors))
                    ->send();
            }
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title('Error updating costs')
                ->body($e->getMessage())
                ->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Back to Products')
                ->icon('heroicon-o-arrow-left')
                ->url(route('filament.shopify.pages.products'))
                ->color('gray'),
            Action::make('save')
                ->label('Save Changes')
                ->icon('heroicon-o-check')
                ->action('save')
                ->color('success'),
        ];
    }

    public function getTitle(): string
    {
        $title = $this->productData['title'] ?? 'Edit Product Costs';
        return "Edit Costs: {$title}";
    }

    protected static bool $shouldRegisterNavigation = false;
}

