# Laravel Shopify Cost Editor

A Shopify embedded app built with Laravel and Filament that allows you to manage product costs (InventoryItem.unitCost) via Shopify GraphQL API.

## What This App Does

- Lists all products from your Shopify store
- Allows you to edit variant costs (unit cost) for inventory items
- Provides a modern admin interface embedded directly in Shopify Admin
- Uses Shopify GraphQL API for efficient data operations

## Requirements

Before you begin, make sure you have:

- PHP 8.2 or higher
- Composer
- Node.js 18+ and npm
- Remote database (MySQL/PostgreSQL) - This project uses a remote database connection
- Shopify Partner account with a development store
- HTTPS-enabled host (required for Shopify embedded apps)

## Quick Setup

### 1. Install Dependencies

```bash
cd shopify-app
composer install
npm install
```

### 2. Configure Environment

Create a `.env` file in the `shopify-app` directory:

```bash
cp .env.example .env  # If .env.example exists
php artisan key:generate
```

### 3. Configure Database

Since this project uses a **remote database**, configure your database connection in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=your_remote_host
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

### 4. Run Migrations

```bash
php artisan migrate
```

### 5. Build Frontend Assets

```bash
npm run build
```

For development with hot reloading:

```bash
npm run dev
```

### 6. Start Development Server

You can use Laravel's built-in server:

```bash
php artisan serve
```

**Or use Docker** (if you prefer containerized development):

```bash
./vendor/bin/sail up
```

The project includes Docker configuration files (`compose.yaml`) for easy setup with Laravel Sail.

## Shopify Setup

### Required API Scopes

Your app needs these Shopify API scopes to function:

- `read_products` - To list products and variants
- `write_products` - For future product updates
- `read_inventory` - To fetch current inventory item costs
- `write_inventory` - To update the unitCost field on inventory items

Configure these in your `.env` file:

```env
SHOPIFY_API_SCOPES=read_products,write_products,read_inventory,write_inventory
```

### Environment Variables for Shopify

Add these required variables to your `.env` file:

```env
# Shopify App Credentials (get these from Partner Dashboard)
SHOPIFY_API_KEY=your_api_key_here
SHOPIFY_API_SECRET=your_api_secret_here

# Shopify API Configuration
SHOPIFY_API_SCOPES=read_products,write_products,read_inventory,write_inventory
SHOPIFY_API_VERSION=2024-04
SHOPIFY_API_GRANT_MODE=OFFLINE

# Your app URL (must be HTTPS)
APP_URL=https://your-domain.com

# Session settings for embedded apps
SESSION_SAME_SITE=none
SESSION_SECURE_COOKIE=true
```

## Installing on a Shopify Development Store

### Step 1: Create Your App in Shopify Partner Dashboard

1. Go to [Shopify Partner Dashboard](https://partners.shopify.com/)
2. Navigate to **Apps** → **Create app**
3. Choose **Create app manually**
4. Enter your app name and click **Create app**

### Step 2: Configure App Settings

#### App URL Configuration

In your app settings under **App setup**:

1. **App URL**: Set to your app's root URL
   ```
   https://your-domain.com/
   ```

2. **Allowed redirection URL(s)**: Add your authentication callback
   ```
   https://your-domain.com/authenticate
   ```

#### Get Your API Credentials

1. In your app settings, find **API credentials**
2. Copy your **API key** and **API secret key**
3. Add them to your `.env` file:
   ```env
   SHOPIFY_API_KEY=paste_your_api_key_here
   SHOPIFY_API_SECRET=paste_your_api_secret_here
   ```

#### Configure Scopes

1. Go to **Configuration** → **Scopes**
2. Request these scopes:
   - `read_products`
   - `write_products`
   - `read_inventory`
   - `write_inventory`

### Step 3: Install on Your Development Store

1. In your Shopify Partner Dashboard, go to your app
2. Click **Test on development store**
3. Select your development store
4. Click **Install app**
5. Review and accept the permissions
6. You'll be redirected to your app

### Step 4: Verify Everything Works

After installation, check:

1. **Database**: Verify a shop record was created
   ```bash
   php artisan tinker
   >>> \App\Models\Shop::all()
   ```

2. **Access the app**: Open the app from Shopify Admin - you should see the Filament panel at `/shopify`

3. **Test functionality**: Try viewing products and editing a cost to ensure everything works

## Troubleshooting

### Common Issues

**"Invalid redirect_uri" error**
- Make sure your `APP_URL` in `.env` matches exactly what you configured in Shopify Partner Dashboard
- Check that you're using HTTPS (required for embedded apps)

**"Invalid API key" error**
- Double-check your `SHOPIFY_API_KEY` and `SHOPIFY_API_SECRET` in `.env`
- Make sure there are no extra spaces or quotes

**Session/Cookie issues**
- Ensure `SESSION_SAME_SITE=none` and `SESSION_SECURE_COOKIE=true` are set
- These are required for embedded apps to work in iframes

**Database connection issues**
- Verify your remote database credentials in `.env`
- Make sure your database server allows connections from your application server
- Check firewall rules if needed

## Development

### Running the Development Server

```bash
# Start both Laravel server and Vite dev server
composer run dev

# Or run individually:
php artisan serve
npm run dev
```

### Running Tests

```bash
php artisan test
```

## Project Structure

- **Configuration**: `shopify-app/config/shopify-app.php` - All Shopify settings
- **Panel Provider**: `shopify-app/app/Providers/Filament/ShopifyPanelProvider.php` - Filament admin panel
- **Service**: `shopify-app/app/Services/ShopifyService.php` - Shopify GraphQL API interactions
- **Pages**:
  - `shopify-app/app/Filament/Pages/ProductsList.php` - Products listing
  - `shopify-app/app/Filament/Pages/ProductCostEditor.php` - Cost editing interface

## Production Deployment

Before going live:

- [ ] Set `APP_DEBUG=false` and `SHOPIFY_DEBUG=false`
- [ ] Update `APP_URL` to your production domain
- [ ] Update Shopify Partner Dashboard with production URLs
- [ ] Ensure your remote database is properly secured
- [ ] Set up queue workers for background jobs
- [ ] Configure proper session storage
- [ ] Set up SSL/HTTPS certificate
- [ ] Configure webhook endpoints in Shopify

## Additional Resources

- [Shopify App Development Docs](https://shopify.dev/docs/apps)
- [Laravel Shopify Package](https://github.com/kyon147/laravel-shopify)
- [Filament Documentation](https://filamentphp.com/docs)
- [Shopify GraphQL API Reference](https://shopify.dev/api/admin-graphql)

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
