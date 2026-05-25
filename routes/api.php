<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\V1\Auth\AdminAuthController;
use App\Http\Controllers\Api\V1\Auth\BuyerAuthController;
use App\Http\Controllers\Api\V1\Auth\ProviderAuthController;
use App\Http\Controllers\Api\V1\Admin\UsersController;
use App\Http\Controllers\Api\V1\Admin\ServiceCategoriesController as AdminServiceCategoriesController;
use App\Http\Controllers\Api\V1\Admin\ServicesController as AdminServicesController;
use App\Http\Controllers\Api\V1\Public\ServiceCategoriesController;
use App\Http\Controllers\Api\V1\Public\ServicesController;
use App\Http\Controllers\Api\V1\Public\ServiceAvailabilityController as PublicServiceAvailabilityController;
use App\Http\Controllers\Api\V1\Provider\ServicesController as ProviderServicesController;
use App\Http\Controllers\Api\V1\Provider\ServiceAvailabilityController as ProviderServiceAvailabilityController;
use App\Http\Controllers\Api\V1\Chat\ConversationsController as ChatConversationsController;
use App\Http\Controllers\Api\V1\Chat\MessagesController as ChatMessagesController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\Buyer\ServiceFavoritesController;
use App\Http\Controllers\Api\V1\Buyer\AppointmentsController as BuyerAppointmentsController;
use App\Http\Controllers\Api\V1\Buyer\TransactionsController as BuyerTransactionsController;
use App\Http\Controllers\Api\V1\Buyer\ServiceReviewsController as BuyerServiceReviewsController;
use App\Http\Controllers\Api\V1\Provider\AppointmentsController as ProviderAppointmentsController;
use App\Http\Controllers\Api\V1\Provider\ServiceReviewsController as ProviderServiceReviewsController;
use App\Http\Controllers\Api\V1\Provider\WalletController as ProviderWalletController;
use App\Http\Controllers\Api\V1\Provider\WithdrawalsController as ProviderWithdrawalsController;
use App\Http\Controllers\Api\V1\Admin\WithdrawalsController as AdminWithdrawalsController;
use App\Http\Controllers\Api\V1\Auth\PasswordController;
use App\Http\Controllers\Api\V1\FaqsController;
use App\Http\Controllers\Api\V1\Admin\FaqsController as AdminFaqsController;
use App\Http\Controllers\Api\V1\NotificationsController;
use App\Http\Controllers\Api\V1\Admin\ProviderVerificationsController as AdminProviderVerificationsController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('forget-password', [PasswordController::class, 'forgetPassword']);
        Route::post('verify-otp', [PasswordController::class, 'verifyOtp']);
        Route::post('reset-password', [PasswordController::class, 'resetPassword']);

        Route::prefix('buyer')->group(function () {
            Route::post('register', [BuyerAuthController::class, 'register']);
            Route::post('login', [BuyerAuthController::class, 'login']);
            Route::middleware('auth:sanctum')->group(function () {
                Route::get('me', [BuyerAuthController::class, 'me']);
                Route::post('logout', [BuyerAuthController::class, 'logout']);
                Route::post('change-password', [PasswordController::class, 'changePassword']);
            });
        });

        Route::prefix('provider')->group(function () {
            Route::post('register', [ProviderAuthController::class, 'register']);
            Route::post('login', [ProviderAuthController::class, 'login']);
            Route::middleware('auth:sanctum')->group(function () {
                Route::get('me', [ProviderAuthController::class, 'me']);
                Route::post('logout', [ProviderAuthController::class, 'logout']);
                Route::post('change-password', [PasswordController::class, 'changePassword']);
            });
        });

        Route::prefix('admin')->group(function () {
            Route::post('create', [AdminAuthController::class, 'create']);
            Route::post('login', [AdminAuthController::class, 'login']);
            Route::middleware('auth:sanctum')->group(function () {
                Route::get('me', [AdminAuthController::class, 'me']);
                Route::post('logout', [AdminAuthController::class, 'logout']);
            });
        });
    });

    Route::prefix('public')->group(function () {
        Route::get('service-categories', [ServiceCategoriesController::class, 'index']);
        Route::get('service-categories-with-counts', [ServicesController::class, 'categoriesWithCounts']);
        Route::get('services', [ServicesController::class, 'index']);
        Route::get('services/{service}', [ServicesController::class, 'show']);
        Route::get('services/{service}/availability', [PublicServiceAvailabilityController::class, 'index']);
    });

    Route::prefix('provider')
        ->middleware(['auth:sanctum', 'role:service_provider'])
        ->group(function () {
            Route::get('services', [ProviderServicesController::class, 'index']);
            Route::post('services', [ProviderServicesController::class, 'store']);
            Route::get('services/{service}', [ProviderServicesController::class, 'show']);
            Route::post('services/{service}', [ProviderServicesController::class, 'update']);
            Route::delete('services/{service}', [ProviderServicesController::class, 'destroy']);

            Route::get('services/{service}/availability', [ProviderServiceAvailabilityController::class, 'index']);
            Route::post('services/{service}/availability', [ProviderServiceAvailabilityController::class, 'store']);

            Route::get('appointments', [ProviderAppointmentsController::class, 'index']);
            Route::post('appointments/{appointment}/accept', [ProviderAppointmentsController::class, 'accept']);
            Route::post('appointments/{appointment}/reject', [ProviderAppointmentsController::class, 'reject']);

            Route::get('service-reviews', [ProviderServiceReviewsController::class, 'index']);
            Route::post('service-reviews/{serviceReview}/reply', [ProviderServiceReviewsController::class, 'reply']);

            Route::get('wallet', [ProviderWalletController::class, 'show']);

            Route::get('withdrawals', [ProviderWithdrawalsController::class, 'index']);
            Route::post('withdrawals', [ProviderWithdrawalsController::class, 'store']);
        });

    Route::prefix('chat')
        ->middleware(['auth:sanctum'])
        ->group(function () {
            Route::get('conversations', [ChatConversationsController::class, 'index']);
            Route::post('conversations/open', [ChatConversationsController::class, 'open']);
            Route::post('conversations/{conversation}/read', [ChatConversationsController::class, 'markRead']);

            Route::get('conversations/{conversation}/messages', [ChatMessagesController::class, 'index']);
            Route::post('conversations/{conversation}/messages', [ChatMessagesController::class, 'store']);
        });

    Route::middleware(['auth:sanctum'])->group(function () {
        Route::get('profile/me', [ProfileController::class, 'me']);
        Route::post('profile', [ProfileController::class, 'update']);

        Route::get('faqs', [FaqsController::class, 'index']);

        Route::get('notifications', [NotificationsController::class, 'index']);
        Route::post('notifications/mark-as-read/{notification}', [NotificationsController::class, 'markAsRead']);
    });

    Route::prefix('buyer')
        ->middleware(['auth:sanctum', 'role:buyer'])
        ->group(function () {
            Route::get('favorites/services', [ServiceFavoritesController::class, 'index']);
            Route::post('favorites/services/{service}/toggle', [ServiceFavoritesController::class, 'toggle']);

            Route::get('appointments', [BuyerAppointmentsController::class, 'index']);
            Route::post('appointments/checkout', [BuyerAppointmentsController::class, 'checkout']);
            Route::get('service-reviews', [BuyerServiceReviewsController::class, 'index']);
            Route::post('service-reviews', [BuyerServiceReviewsController::class, 'store']);
            Route::get('transactions', [BuyerTransactionsController::class, 'index']);
        });

    Route::prefix('admin')
        ->middleware(['auth:sanctum', 'role:admin'])
        ->group(function () {
            Route::get('users', [UsersController::class, 'index']);
            Route::get('users/{user}', [UsersController::class, 'show']);
            Route::delete('users/{user}', [UsersController::class, 'delete']);

            Route::get('service-categories', [AdminServiceCategoriesController::class, 'index']);
            Route::post('service-categories', [AdminServiceCategoriesController::class, 'store']);
            Route::get('service-categories/{serviceCategory}', [AdminServiceCategoriesController::class, 'show']);
            Route::put('service-categories/{serviceCategory}', [AdminServiceCategoriesController::class, 'update']);
            Route::delete('service-categories/{serviceCategory}', [AdminServiceCategoriesController::class, 'destroy']);

            Route::get('services', [AdminServicesController::class, 'index']);
            Route::get('services/{service}', [AdminServicesController::class, 'show']);
            Route::put('services/{service}', [AdminServicesController::class, 'update']);
            Route::delete('services/{service}', [AdminServicesController::class, 'destroy']);

            Route::get('faqs', [AdminFaqsController::class, 'index']);
            Route::post('faqs', [AdminFaqsController::class, 'store']);
            Route::get('faqs/{faq}', [AdminFaqsController::class, 'show']);
            Route::put('faqs/{faq}', [AdminFaqsController::class, 'update']);
            Route::delete('faqs/{faq}', [AdminFaqsController::class, 'destroy']);

            Route::get('withdrawals', [AdminWithdrawalsController::class, 'index']);
            Route::post('withdrawals/{withdrawal}/approve', [AdminWithdrawalsController::class, 'approve']);
            Route::post('withdrawals/{withdrawal}/reject', [AdminWithdrawalsController::class, 'reject']);

            Route::get('provider-verifications', [AdminProviderVerificationsController::class, 'index']);
            Route::get('provider-verifications/{providerProfile}', [AdminProviderVerificationsController::class, 'show']);
            Route::post('provider-verifications/{providerProfile}/approve', [AdminProviderVerificationsController::class, 'approve']);
            Route::post('provider-verifications/{providerProfile}/reject', [AdminProviderVerificationsController::class, 'reject']);
        });
});
