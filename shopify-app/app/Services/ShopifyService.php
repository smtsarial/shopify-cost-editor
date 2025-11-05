<?php

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Config;
use Osiset\ShopifyApp\Contracts\ShopModel as IShopModel;
use Osiset\ShopifyApp\Contracts\Objects\Values\AccessToken as AccessTokenValue;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Exception;


class ShopifyService
{
    protected $shop;
    protected $shopDomain;
    protected $accessToken;
    protected $apiVersion;
    protected $baseUrl;

    /**
     * Initialize the service with shop credentials
     */
    public function __construct()
    {
        $this->shop = Auth::user();
        
        if (!$this->shop) {
            throw new Exception('No authenticated shop found');
        }

        $this->shopDomain = $this->shop->name ?? $this->shop->domain->toNative();
        $this->accessToken = $this->shop->password;
        $this->apiVersion = Config::get('shopify-app.api_version', '2025-10');
        $this->baseUrl = "https://{$this->shopDomain}/admin/api/{$this->apiVersion}/graphql.json";

        // Validate required properties
        if (empty($this->shopDomain) || empty($this->accessToken)) {
            throw new Exception('Shop domain or access token is missing');
        }
    }

    /**
     * Execute a GraphQL query with retry logic and error handling
     *
     * @param string $query The GraphQL query string
     * @param array $variables The variables for the query
     * @param int $maxRetries Maximum number of retry attempts
     * @return array The response data
     * @throws Exception
     */
    protected function executeGraphQL(string $query, array $variables = [], int $maxRetries = 3): array
    {
        $attempt = 0;
        $lastException = null;

        while ($attempt < $maxRetries) {
            try {
                $response = Http::timeout(30)
                    ->retry(2, 1000) // Retry 2 times with 1 second delay
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                        'X-Shopify-Access-Token' => $this->accessToken,
                    ])
                    ->post($this->baseUrl, [
                        'query' => $query,
                        'variables' => $variables,
                    ]);

                // Check HTTP errors
                if ($response->failed()) {
                    $statusCode = $response->status();
                    $errorMessage = $response->body();
                    
                    // Handle rate limiting (429)
                    if ($statusCode === 429) {
                        $retryAfter = $response->header('Retry-After') ?? 2;
                        sleep((int)$retryAfter);
                        $attempt++;
                        continue;
                    }

                    throw new Exception("HTTP Error {$statusCode}: {$errorMessage}");
                }

                $body = $response->json();

                if (!$body) {
                    throw new Exception('Invalid JSON response from Shopify API');
                }

                // Check for GraphQL errors
                if (isset($body['errors']) && !empty($body['errors'])) {
                    $errorDetails = is_array($body['errors']) 
                        ? json_encode($body['errors'], JSON_PRETTY_PRINT)
                        : $body['errors'];
                    throw new Exception("GraphQL Error: {$errorDetails}");
                }

                // Validate response structure
                if (!isset($body['data'])) {
                    throw new Exception('Invalid response structure: missing data field');
                }

                return $body;

            } catch (RequestException $e) {
                $lastException = $e;
                $attempt++;
                
                // Exponential backoff: wait longer between retries
                if ($attempt < $maxRetries) {
                    sleep(pow(2, $attempt)); // 2s, 4s, 8s
                }
            } catch (Exception $e) {
                // Non-retryable errors (GraphQL errors, validation errors)
                throw $e;
            }
        }

        // If we've exhausted retries, throw the last exception
        throw new Exception(
            "Failed to execute GraphQL query after {$maxRetries} attempts: " . 
            ($lastException ? $lastException->getMessage() : 'Unknown error')
        );
    }

    /**
     * Paginate products from Shopify
     *
     * @param string|null $afterCursor Cursor for pagination
     * @param int $limit Number of products per page (max 250)
     * @return array Products data with pagination info
     * @throws Exception
     */
    public function paginateProducts(?string $afterCursor = null, int $limit = 20): array
    {
        // Validate limit
        $limit = min(max($limit, 1), 250); // Shopify max is 250

        $query = <<<'GQL'
        query Products($first: Int!, $after: String) {
          products(first: $first, after: $after) {
            nodes {
              id
              title
              status
              totalInventory
              description
              onlineStoreUrl
              totalVariants
            }
            pageInfo {
              hasNextPage
              endCursor
            }
          }
        }
        GQL;

        $variables = [
            'first' => $limit,
            'after' => $afterCursor,
        ];

        $body = $this->executeGraphQL($query, $variables);

        return [
            'nodes' => Arr::get($body, 'data.products.nodes', []),
            'pageInfo' => Arr::get($body, 'data.products.pageInfo', []),
        ];
    }

    /**
     * Get a single product with all variants and inventory item costs
     *
     * @param string $productId The Shopify product ID (GID format)
     * @return array Product data with variants
     * @throws Exception
     */
    public function getProductWithVariants(string $productId): array
    {
        $query = <<<'GQL'
        query GetProduct($id: ID!) {
          product(id: $id) {
            id
            title
            variants(first: 250) {
              nodes {
                id
                sku
                title
                inventoryItem {
                  id
                  unitCost {
                    amount
                    currencyCode
                  }
                }
              }
            }
          }
        }
        GQL;

        $variables = [
            'id' => $productId,
        ];

        $body = $this->executeGraphQL($query, $variables);

        $product = Arr::get($body, 'data.product');
        
        if (!$product) {
            throw new Exception('Product not found');
        }

        return $product;
    }

    /**
     * Update inventory item cost
     *
     * @param string $inventoryItemId The Shopify inventory item ID (GID format)
     * @param float $cost The cost amount as a decimal number (e.g., 145.89)
     * @return array Updated inventory item data
     * @throws Exception
     */
    public function updateInventoryItemCost(string $inventoryItemId, float $cost): array
    {
        // Validate cost is non-negative
        if ($cost < 0) {
            throw new Exception('Invalid cost amount. Must be a non-negative number.');
        }

        $query = <<<'GQL'
        mutation UpdateInventoryItemCost($id: ID!, $input: InventoryItemInput!) {
          inventoryItemUpdate(id: $id, input: $input) {
            inventoryItem {
              id
              unitCost {
                amount
              }
            }
            userErrors {
              field
              message
            }
          }
        }
        GQL;

        $variables = [
            'id' => $inventoryItemId,
            'input' => [
                'cost' => $cost,
            ],
        ];

        $body = $this->executeGraphQL($query, $variables);

        $result = Arr::get($body, 'data.inventoryItemUpdate');
        
        if (!$result) {
            throw new Exception('Failed to update inventory item cost');
        }

        // Check for user errors
        $userErrors = Arr::get($result, 'userErrors', []);
        if (!empty($userErrors)) {
            $errorMessages = array_map(fn($error) => $error['message'] ?? 'Unknown error', $userErrors);
            throw new Exception('GraphQL user errors: ' . implode(', ', $errorMessages));
        }

        return Arr::get($result, 'inventoryItem', []);
    }
}
