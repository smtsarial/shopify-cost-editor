<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Crypt;
use Osiset\ShopifyApp\Contracts\ShopModel as IShopModel;
use Osiset\ShopifyApp\Contracts\Objects\Values\AccessToken as AccessTokenValue;
use Osiset\ShopifyApp\Contracts\Objects\Values\ShopDomain as ShopDomainValue;
use Osiset\ShopifyApp\Objects\Values\AccessToken;
use Osiset\ShopifyApp\Objects\Values\ShopDomain;
use Osiset\ShopifyApp\Traits\ShopModel as ShopifyShopModel;

class Shop extends Authenticatable implements IShopModel
{
    use HasFactory;
    use SoftDeletes;
    use ShopifyShopModel;

    protected $table = 'shops';

    protected $guarded = [];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'access_token',
        'remember_token',
    ];

    /**
     * Boot the model.
     *
     * @return void
     */
    protected static function boot(): void
    {
        parent::boot();

        // Sync secure columns when shop is saved
        static::saving(function ($shop) {
            // If name is being set but shop_domain is not, sync it
            if (!empty($shop->name) && empty($shop->shop_domain)) {
                $shop->shop_domain = $shop->name;
            }
            
            // If password is being set but access_token is not encrypted, encrypt it
            if (!empty($shop->password) && empty($shop->access_token)) {
                $shop->access_token = Crypt::encryptString($shop->password);
            } elseif (!empty($shop->password) && !empty($shop->access_token)) {
                // If password changed, update encrypted access_token
                try {
                    $decrypted = Crypt::decryptString($shop->access_token);
                    // Only update if password is different
                    if ($decrypted !== $shop->password) {
                        $shop->access_token = Crypt::encryptString($shop->password);
                    }
                } catch (\Exception $e) {
                    // If decryption fails, encrypt the new password
                    $shop->access_token = Crypt::encryptString($shop->password);
                }
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Override trait method to get domain from secure shop_domain column,
     * falling back to name for backward compatibility.
     *
     * @return ShopDomainValue
     */
    public function getDomain(): ShopDomainValue
    {
        $domain = $this->shop_domain ?? $this->name;
        return ShopDomain::fromNative($domain);
    }

    /**
     * Override trait method to get access token from encrypted access_token column,
     * falling back to password for backward compatibility.
     *
     * @return AccessTokenValue
     */
    public function getAccessToken(): AccessTokenValue
    {
        $token = null;
        
        // Try to get from encrypted access_token column first
        if (!empty($this->access_token)) {
            try {
                $token = Crypt::decryptString($this->access_token);
            } catch (\Exception $e) {
                // If decryption fails, token might be stored in old format
                // Try to read as plain text (backward compatibility)
                $token = $this->access_token;
            }
        }
        
        // Fallback to password column for backward compatibility
        if (empty($token) && !empty($this->password)) {
            $token = $this->password;
        }
        
        return AccessToken::fromNative($token ?? '');
    }

    /**
     * Set the shop domain securely.
     *
     * @param string $domain
     * @return void
     */
    public function setShopDomain(string $domain): void
    {
        $this->shop_domain = $domain;
        // Also update name for backward compatibility
        $this->name = $domain;
    }

    /**
     * Set the access token securely with encryption.
     *
     * @param string $token
     * @return void
     */
    public function setAccessToken(string $token): void
    {
        $this->access_token = Crypt::encryptString($token);
        // Also update password for backward compatibility during migration
        if (empty($this->password)) {
            $this->password = $token;
        }
    }
}
