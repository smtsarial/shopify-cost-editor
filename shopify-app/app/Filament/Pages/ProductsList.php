<?php

namespace App\Filament\Pages;

use App\Models\ShopifyProduct;
use App\Services\ShopifyService;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Actions\Action;
use Filament\Actions\Action as TableAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Table;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Osiset\ShopifyApp\Contracts\ShopModel as IShopModel;

class ProductsList extends Page implements HasTable
{
    use InteractsWithTable;

    public static function getNavigationIcon(): \BackedEnum|\Illuminate\Contracts\Support\Htmlable|string|null
    {
        return Heroicon::OutlinedRectangleStack;
    }

    protected static ?string $navigationLabel = 'Products';

    protected static ?string $slug = 'products';
    protected string $view = 'filament.pages.products-page';

    public ?string $after = null;

    private ShopifyService $shopify;
    
    public $tableRecords = null;
    
    public $pageInfo = null;
    
    private $eloquentCollection = null;

    public function mount(): void
    {
        $this->shopify = app(ShopifyService::class);
        $this->after = request()->query('after');
        
        $this->loadProducts();
    }

    protected function loadProducts(): void
    {
        $shop = Auth::user();
        \assert($shop instanceof IShopModel);

        $result = $this->shopify->paginateProducts(afterCursor: $this->after, limit: 20);
        
        $nodes = $result['nodes'];
        $this->pageInfo = $result['pageInfo'];

        $records = array_map(function ($node) {
            return new ShopifyProduct([
                'id' => $node['id'],
                'title' => $node['title'],
                'status' => $node['status'],
                'variantsCount' => $node['totalVariants'] ?? 0,
                'totalInventory' => $node['totalInventory'] ?? 0,
            ]);
        }, $nodes);
        
        $this->tableRecords = Collection::make($records);
    }

    public function table(Table $table): Table
    {
        $records = $this->tableRecords ?? Collection::make();
        $this->eloquentCollection = new \Illuminate\Database\Eloquent\Collection($records->all());
        
        return $table
            ->query(ShopifyProduct::query())
            ->modifyQueryUsing(function ($query) {
                // Wrap the query to return our collection when get() is called
                $collection = $this->eloquentCollection;
                return new class($query, $collection) extends EloquentBuilder {
                    private $collection;
                    
                    public function __construct($baseQuery, $collection)
                    {
                        $this->collection = $collection;
                        parent::__construct($baseQuery->getQuery());
                        $this->setModel($baseQuery->getModel());
                    }
                    
                    public function get($columns = ['*'])
                    {
                        return $this->collection;
                    }
                    
                    public function paginate($perPage = null, $columns = ['*'], $pageName = 'page', $page = null, $total = null)
                    {
                        return $this->collection;
                    }
                };
            })
            ->columns([
                TextColumn::make('title')
                    ->label('Title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ACTIVE' => 'success',
                        'DRAFT' => 'warning',
                        'ARCHIVED' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('variantsCount')
                    ->label('# Variants')
                    ->sortable(),
                TextColumn::make('totalInventory')
                    ->label('Total Inventory')
                    ->sortable(),
            ])
            ->paginated(false)
            ->actions([
                TableAction::make('edit')
                    ->label('Edit')
                    ->icon('heroicon-o-pencil')
                    ->url(function (ShopifyProduct $record): string {
                        // Extract numeric ID from Shopify GID format (gid://shopify/Product/7895813292111)
                        $productId = $record->id;
                        if (str_starts_with($productId, 'gid://')) {
                            $productId = basename($productId); // Extract just the number part
                        }
                        return ProductCostEditor::getUrl(['productId' => $productId]);
                    })
                    ->color('primary'),
            ])
            ->headerActions([
                Action::make('prev')
                    ->label('Previous')
                    ->disabled(!($this->after))
                    ->url(fn () => url('/shopify/products'))
                    ->color('gray'),
                Action::make('next')
                    ->label('Next')
                    ->disabled(!($this->pageInfo['hasNextPage'] ?? false))
                    ->url(fn () => url('/shopify/products?after=' . urlencode($this->pageInfo['endCursor'] ?? ''))),
            ]);
    }

    public function getTableRecords(): \Illuminate\Database\Eloquent\Collection|\Illuminate\Contracts\Pagination\Paginator|\Illuminate\Contracts\Pagination\CursorPaginator
    {
        if ($this->tableRecords === null) {
            return new \Illuminate\Database\Eloquent\Collection();
        }
        return new \Illuminate\Database\Eloquent\Collection($this->tableRecords->all());
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Shopify';
    }
}

