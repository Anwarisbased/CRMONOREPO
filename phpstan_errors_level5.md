# PHPStan Level 5 Error Log

This is the output from running PHPStan at level 5 on the backend application.

**Total Errors Found: 142**

## Error Details

```
/var/www/html/app/Data/CartItemData.php:46:Left side of && is always true.
/var/www/html/app/Data/CartItemData.php:56:Ternary operator condition is always true.
/var/www/html/app/Data/Wishlist/WishlistItemData.php:43:Using nullsafe property access "?->id" on left side of ?? is unnecessary. Use -> instead.
/var/www/html/app/Data/Wishlist/WishlistItemData.php:44:Using nullsafe property access "?->name" on left side of ?? is unnecessary. Use -> instead.
/var/www/html/app/Data/Wishlist/WishlistItemData.php:45:Using nullsafe property access "?->display_name" on left side of ?? is unnecessary. Use -> instead.
/var/www/html/app/Data/Wishlist/WishlistItemData.php:47:Using nullsafe property access "?->points_cost" on left side of ?? is unnecessary. Use -> instead.
/var/www/html/app/Filament/Pages/GlobalOrderExport.php:72:Relation 'items' is not found in App\Models\Order model.
/var/www/html/app/Filament/Pages/GlobalOrderExport.php:72:Relation 'user' is not found in App\Models\Order model.
/var/www/html/app/Filament/Pages/GlobalOrderExport.php:79:Access to an undefined property Illuminate\Database\Eloquent\Model::$id.
/var/www/html/app/Filament/Pages/GlobalOrderExport.php:99:Access to an undefined property Illuminate\Database\Eloquent\Model::$id.
/var/www/html/app/Filament/Pages/GlobalOrderExport.php:100:Call to an undefined static method Stancl\Tenancy\Facades\Tenancy::getTenant().
/var/www/html/app/Filament/Resources/RewardItemResource/Pages/GenerateQrCodes.php:69:Access to an undefined property App\Filament\Resources\RewardItemResource\Pages\GenerateQrCodes::$form.
/var/www/html/app/Filament/Resources/UserResource/Pages/EditUser.php:23:Parameter #1 $user of method App\Services\ReferralService::generateReferralCodeForUser() expects App\Models\User, Illuminate\Database\Eloquent\Model|int|string|null given.
/var/www/html/app/Http/Controllers/Api/AuthController.php:88:Instanceof between Laravel\Sanctum\PersonalAccessToken and Laravel\Sanctum\TransientToken will always evaluate to false.
/var/www/html/app/Http/Controllers/Api/AuthController.php:88:Left side of && is always true.
/var/www/html/app/Http/Controllers/Api/NotificationController.php:60:Call to an undefined method Illuminate\Http\Request::validated().
/var/www/html/app/Http/Controllers/Api/OrderController.php:19:Relation 'items' is not found in App\Models\Order model.
/var/www/html/app/Http/Controllers/Api/RankController.php:48:Property Illuminate\Database\Eloquent\Model::$exists (bool) on left side of ?? is not nullable.
/var/www/html/app/Http/Controllers/Api/RankController.php:51:Negated boolean expression is always false.
/var/www/html/app/Http/Controllers/Api/RankController.php:68:Negated boolean expression is always true.
/var/www/html/app/Http/Controllers/Api/RankController.php:88:Negated boolean expression is always true.
/var/www/html/app/Jobs/AggregateTenantAnalytics.php:72:Access to an undefined property Illuminate\Database\Eloquent\Model::$id.
/var/www/html/app/Jobs/AggregateTenantAnalytics.php:83:Access to an undefined property Illuminate\Database\Eloquent\Model::$id.
/var/www/html/app/Jobs/AggregateTenantAnalytics.php:86:Access to an undefined property Illuminate\Database\Eloquent\Model::$id.
/var/www/html/app/Jobs/AggregateTenantAnalytics.php:88:Call to an undefined static method Stancl\Tenancy\Facades\Tenancy::getTenant().
/var/www/html/app/Jobs/CalculateUserRank.php:32:Call to an undefined method App\Services\RankService::recalculateUserRank().
/var/www/html/app/Listeners/ProcessReferralConversionListener.php:26:If condition is always true.
/var/www/html/app/Listeners/SendShippingNotification.php:29:Strict comparison using === between string and App\Enums\OrderStatus::SHIPPED will always evaluate to false.
/var/www/html/app/Models/NotificationPreference.php:30:PHPDoc tag @var above a method has no effect.
/var/www/html/app/Models/NotificationPreference.php:30:PHPDoc tag @var does not specify variable name.
/var/www/html/app/Models/Order.php:108:Parameter #1 $string of function str_pad expects string, int given.
/var/www/html/app/Models/Order.php:148:Call to function in_array() with App\Enums\OrderStatus and array{'pending', 'processing'} will always evaluate to false.
/var/www/html/app/Models/Order.php:151:Deprecated in PHP 8.4: Parameter #1 $trackingNumber (string) is implicitly nullable via default value null.
/var/www/html/app/Models/Rule.php:33:PHPDoc tag @var above a method has no effect.
/var/www/html/app/Models/Rule.php:33:PHPDoc tag @var does not specify variable name.
/var/www/html/app/Models/RuleAction.php:29:PHPDoc tag @var above a method has no effect.
/var/www/html/app/Models/RuleAction.php:29:PHPDoc tag @var does not specify variable name.
/var/www/html/app/Notifications/OrderShippedNotification.php:49:Binary operation "." between 'Status: ' and App\Enums\OrderStatus results in an error.
/var/www/html/app/Notifications/OrderStatusUpdateNotification.php:34:Binary operation "." between 'New Status: ' and App\Enums\OrderStatus results in an error.
/var/www/html/app/Notifications/OrderStatusUpdateNotification.php:35:Parameter #1 $value of static method App\Enums\OrderStatus::from() expects int|string, App\Enums\OrderStatus given.
/var/www/html/app/Notifications/OrderStatusUpdateNotification.php:46:Parameter #1 $value of static method App\Enums\OrderStatus::from() expects int|string, App\Enums\OrderStatus given.
/var/www/html/app/Policies/EmailAddressMustBeUniquePolicy.php:16:Instanceof between App\Domain\ValueObjects\EmailAddress and App\Domain\ValueObjects\EmailAddress will always evaluate to true.
/var/www/html/app/Policies/ProductMustExistForSkuPolicy.php:19:Instanceof between App\Domain\ValueObjects\Sku and App\Domain\ValueObjects\Sku will always evaluate to true.
/var/www/html/app/Policies/RewardCodeMustBeValidPolicy.php:20:Instanceof between App\Domain\ValueObjects\RewardCode and App\Domain\ValueObjects\RewardCode will always evaluate to true.
/var/www/html/app/Policies/UserMeetsRankRequirementPolicy.php:16:Call to an undefined method App\Models\User::getCurrentRankAttribute().
/var/www/html/app/Policies/UserMeetsRankRequirementPolicy.php:42:Call to an undefined method App\Models\User::getCurrentRankAttribute().
/var/www/html/app/Providers/AppServiceProvider.php:26:Class App\Services\UserService constructor invoked with 10 parameters, 7 required.
/var/www/html/app/Providers/AppServiceProvider.php:27:Parameter #1 $dataCachingService of class App\Services\UserService constructor expects App\Services\DataCachingService, array given.
/var/www/html/app/Providers/TelescopeServiceProvider.php:40:Call to an undefined static method Illuminate\Support\ServiceProvider::boot().
/var/www/html/app/Services/ActionLogService.php:32:Strict comparison using !== between App\Models\ActionLog and null will always evaluate to true.
/var/www/html/app/Services/AddressService.php:28:Method App\Services\AddressService::createAddress() should return App\Models\UserAddress but returns Illuminate\Database\Eloquent\Model.
/var/www/html/app/Services/AddressService.php:99:Method App\Services\AddressService::updateOrCreateDefaultAddress() should return App\Models\UserAddress but returns Illuminate\Database\Eloquent\Model.
/var/www/html/app/Services/CampaignService.php:48:Access to an undefined property Illuminate\Database\Eloquent\Model::$trigger_count_threshold.
/var/www/html/app/Services/CampaignService.php:54:Access to an undefined property Illuminate\Database\Eloquent\Model::$trigger_count_threshold.
/var/www/html/app/Services/CampaignService.php:69:Parameter #1 $campaignStep of static method App\Data\Campaign\CampaignStepData::fromModel() expects App\Models\CampaignStep, Illuminate\Database\Eloquent\Model given.
/var/www/html/app/Services/CartService.php:59:Access to an undefined property Illuminate\Database\Eloquent\Model::$quantity.
/var/www/html/app/Services/EconomyService.php:16:Property App\Services\EconomyService::$contextBuilder is never read, only written.
/var/www/html/app/Services/EconomyService.php:88:Method App\Services\EconomyService::calculateAwardedPoints() should return int but returns float.
/var/www/html/app/Services/EventFactory.php:12:Property App\Services\EventFactory::$validator has unknown class JsonSchema\Validator as its type.
/var/www/html/app/Services/EventFactory.php:19:Instantiated class JsonSchema\Validator not found.
/var/www/html/app/Services/EventFactory.php:20:Constant CANNA_PLUGIN_DIR not found.
/var/www/html/app/Services/EventFactory.php:26:Parameter $productPost of method App\Services\EventFactory::createProductScannedEvent() has invalid type WP_Post.
/var/www/html/app/Services/EventFactory.php:50:Call to method validate() on an unknown class JsonSchema\Validator.
/var/www/html/app/Services/EventFactory.php:52:Call to method isValid() on an unknown class JsonSchema\Validator.
/var/www/html/app/Services/EventFactory.php:54:Call to method getErrors() on an unknown class JsonSchema\Validator.
/var/www/html/app/Services/FirstScanBonusService.php:11:Property App\Services\FirstScanBonusService::$settings is never read, only written.
/var/www/html/app/Services/HistoryService.php:32:Call to function is_string() with array|null will always evaluate to false.
/var/www/html/app/Services/HistoryService.php:71:Call to function is_string() with array|null will always evaluate to false.
/var/www/html/app/Services/NotificationManagerService.php:38:Parameter #1 $callback of method Illuminate\Support\Collection<(int|string),mixed>::map() contains unresolvable type.
/var/www/html/app/Services/NotificationManagerService.php:43:Access to an undefined property Illuminate\Database\Eloquent\Model::$email_enabled.
/var/www/html/app/Services/NotificationManagerService.php:44:Access to an undefined property Illuminate\Database\Eloquent\Model::$push_enabled.
/var/www/html/app/Services/OrderService.php:41:Using nullsafe property access "?->first_name" on left side of ?? is unnecessary. Use -> instead.
/var/www/html/app/Services/OrderService.php:42:Using nullsafe property access "?->last_name" on left side of ?? is unnecessary. Use -> instead.
/var/www/html/app/Services/OrderService.php:43:Using nullsafe property access "?->address_1" on left side of ?? is unnecessary. Use -> instead.
/var/www/html/app/Services/OrderService.php:44:Using nullsafe property access "?->address_2" on left side of ?? is unnecessary. Use -> instead.
/var/www/html/app/Services/OrderService.php:45:Using nullsafe property access "?->city" on left side of ?? is unnecessary. Use -> instead.
/var/www/html/app/Services/OrderService.php:46:Using nullsafe property access "?->state" on left side of ?? is unnecessary. Use -> instead.
/var/www/html/app/Services/OrderService.php:47:Using nullsafe property access "?->postal_code" on left side of ?? is unnecessary. Use -> instead.
/var/www/html/app/Services/OrderService.php:48:Using nullsafe property access "?->country" on left side of ?? is unnecessary. Use -> instead.
/var/www/html/app/Services/OrderService.php:49:Using nullsafe property access "?->phone" on left side of ?? is unnecessary. Use -> instead.
/var/www/html/app/Services/OrderService.php:118:Right side of && is always true.
/var/www/html/app/Services/OrderService.php:144:Parameter #2 $oldStatus of class App\Events\OrderStatusChanged constructor expects string, App\Enums\OrderStatus given.
/var/www/html/app/Services/OrderService.php:165:Relation 'items' is not found in App\Models\Order model.
/var/www/html/app/Services/OrderService.php:174:Relation 'items' is not found in App\Models\Order model.
/var/www/html/app/Services/OrderService.php:207:Relation 'items' is not found in App\Models\Order model.
/var/www/html/app/Services/OrderService.php:218:Access to an undefined property App\Models\OrderItem::$product.
/var/www/html/app/Services/OrderService.php:226:Parameter $status of class App\Data\OrderData constructor expects string, App\Enums\OrderStatus given.
/var/www/html/app/Services/OrderService.php:227:Parameter #1 $string of function ucfirst expects string, App\Enums\OrderStatus given.
/var/www/html/app/Services/ProductEligibilityService.php:69:Strict comparison using === between int and null will always evaluate to false.
/var/www/html/app/Services/ProductEligibilityService.php:103:Right side of && is always true.
/var/www/html/app/Services/ProductMetadataService.php:7:Parameter $product of method App\Services\ProductMetadataService::getFormattedProductData() has invalid type App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:10:Access to property $id on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:11:Access to property $name on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:12:Access to property $sku on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:13:Access to property $description on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:14:Access to property $short_description on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:15:Access to property $points_award on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:16:Access to property $points_cost on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:17:Access to property $required_rank_key on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:18:Access to property $category on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:19:Access to property $category on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:20:Access to property $category on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:21:Access to property $category on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:23:Access to property $brand on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:24:Access to property $strain_type on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:25:Access to property $thc_content on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:26:Access to property $cbd_content on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:27:Access to property $product_form on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:28:Access to property $marketing_snippet on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:29:Access to property $image_urls on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:30:Access to property $tags on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:31:Access to property $is_featured on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:32:Access to property $is_new on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:34:Access to property $available_from on an unknown class App\Services\Product.
/var/www/html/app/Services/ProductMetadataService.php:35:Access to property $available_until on an unknown class App\Services\Product.
/var/www/html/app/Services/RankService.php:160:Method App\Services\RankService::getDefaultRank() never returns null so it can be removed from the return type.
/var/www/html/app/Services/RankService.php:191:Left side of && is always true.
/var/www/html/app/Services/RedemptionService.php:51:PHPDoc tag @param references unknown parameter: $productId
/var/www/html/app/Services/RedemptionService.php:117:Negated boolean expression is always false.
/var/www/html/app/Services/ReferralBonusService.php:19:Parameter #1 $referrer of job class App\Jobs\AwardReferralBonus constructor expects App\Models\User in App\Jobs\AwardReferralBonus::dispatch(), int given.
/var/www/html/app/Services/ReferralBonusService.php:19:Parameter #3 $points of job class App\Jobs\AwardReferralBonus constructor expects int in App\Jobs\AwardReferralBonus::dispatch(), string given.
/var/www/html/app/Services/ReferralNudgeService.php:22:Access to an undefined property App\Models\Referral::$referrer.
/var/www/html/app/Services/ReferralService.php:14:Property App\Services\ReferralService::$economyService is never read, only written.
/var/www/html/app/Services/ReferralService.php:108:Access to an undefined property App\Models\Referral::$referrer.
/var/www/html/app/Services/ReferralService.php:116:Access to an undefined property App\Models\Referral::$referrer.
/var/www/html/app/Services/RuleActionService.php:11:Property App\Services\RuleActionService::$economyService is never read, only written.
/var/www/html/app/Services/RuleActionService.php:40:Method App\Services\RuleActionService::executeGrantPoints() returns void but does not have any side effects.
/var/www/html/app/Services/RuleActionService.php:43:Offset 'amount' on array{}|array{string} on left side of ?? does not exist.
/var/www/html/app/Services/RuleActionService.php:44:Offset 'description' on array{}|array{string} on left side of ?? does not exist.
/var/www/html/app/Services/RuleActionService.php:49:Comparison operation "<=" between 0 and 0 is always true.
/var/www/html/app/Services/RuleActionService.php:49:Result of || is always true.
/var/www/html/app/Services/RuleActionService.php:54:Unreachable statement - code above always terminates.
/var/www/html/app/Services/RuleActionService.php:60:Method App\Services\RuleActionService::executeUnlockAchievement() returns void but does not have any side effects.
/var/www/html/app/Services/RuleActionService.php:63:Offset 'achievement_key' on array{}|array{string} on left side of ?? does not exist.
/var/www/html/app/Services/RuleActionService.php:68:Negated boolean expression is always true.
/var/www/html/app/Services/RuleActionService.php:68:Result of || is always true.
/var/www/html/app/Services/RuleActionService.php:73:Unreachable statement - code above always terminates.
/var/www/html/app/Services/RuleActionService.php:82:Offset 'multiplier' on array{}|array{string} on left side of ?? does not exist.
/var/www/html/app/Services/RuleActionService.php:83:Offset 'duration_seconds' on array{}|array{string} on left side of ?? does not exist.
/var/www/html/app/Services/RuleActionService.php:88:Comparison operation "<=" between 1 and 0 is always false.
/var/www/html/app/Services/RulesEngineService.php:60:Parameter #1 $condition of method App\Services\RulesEngineService::evaluateCondition() expects App\Models\RuleCondition, Illuminate\Database\Eloquent\Model given.
/var/www/html/app/Services/UserService.php:598:Parameter #2 $commercialGood of event class App\Events\FirstProductScanned constructor expects App\Models\CommercialGood in App\Events\FirstProductScanned::dispatch(), App\Models\RewardItem|Illuminate\Database\Eloquent\Collection<int, App\Models\RewardItem>|null given.
```

## Summary

- **Total errors**: 142
- **Main categories**: 
  - Undefined property access on generic Eloquent models
  - Type mismatches between RewardItem and CommercialGood
  - Invalid method calls on Request objects
  - Issues with parameters passed to events and constructors
  - Logic issues like always true/false conditions
  - Missing methods in services and models
  - PHPDoc issues

## Note

This represents a significant improvement from the original ~150+ errors after implementing the fixes for Sprint 3.96. The remaining errors are more complex and may require architectural changes or more in-depth analysis to resolve.