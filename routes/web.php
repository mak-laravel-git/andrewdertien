<?php

use App\Enums\PermissionEnum;
use App\Http\Controllers\Admin\AdvertisingInquiryController as AdminAdvertisingInquiryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\MailSettingsController as AdminMailSettingsController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\PaymentSettingsController as AdminPaymentSettingsController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\PondController as AdminPondController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WalletController as AdminWalletController;
use App\Http\Controllers\Admin\WithdrawalController as AdminWithdrawalController;
use App\Http\Controllers\AdvertisingInquiryController;
use App\Http\Controllers\BallOfferController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FileUploadDemoController;
use App\Http\Controllers\Member\CheckoutController;
use App\Http\Controllers\Member\PaymentController as MemberPaymentController;
use App\Http\Controllers\Member\PondController as MemberPondController;
use App\Http\Controllers\Member\SandboxCheckoutController;
use App\Http\Controllers\Member\WalletController as MemberWalletController;
use App\Http\Controllers\MemberDirectoryController;
use App\Http\Controllers\MemberProfileController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PondCatalogController;
use App\Http\Controllers\PostAttachmentController;
use App\Http\Controllers\SplashController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\TossController;
use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests;
use Illuminate\Support\Facades\Route;

Route::get('/', [PondCatalogController::class, 'home'])->name('home');
Route::get('ponds', [PondCatalogController::class, 'index'])->name('ponds.index');
Route::get('ponds/{pond:slug}', [PondCatalogController::class, 'show'])->name('ponds.show');

// "Toss James a Ball": sign up first if needed, then land on that person's profile.
Route::get('toss/{username}', TossController::class)->name('toss');
Route::get('farm-ball', [TossController::class, 'farmBall'])->name('farm-ball');

// "Make Me an Offer" on The Deep End.
Route::post('deep-end/offers', [BallOfferController::class, 'store'])->name('ball-offers.store')
    ->middleware('throttle:5,1');

// "Advertise on the Pond": inquiry form on the Explore page.
Route::post('advertise', [AdvertisingInquiryController::class, 'store'])->name('advertising-inquiries.store')
    ->middleware('throttle:5,1');

// Step 2 of sign-up ("Make a Splash!"): new members land here straight after registering.
Route::middleware('auth')->prefix('welcome')->name('splash.')->controller(SplashController::class)->group(function () {
    Route::get('splash', 'show')->name('show');
    Route::post('splash', 'store')->name('store');
});

// Authenticated by its signature, not a session.
Route::post('webhooks/stripe', StripeWebhookController::class)->name('webhooks.stripe');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // ── Member: browsing balls and tossing them ────────────────────────────────────
    Route::prefix('dashboard')->name('member.')->group(function () {
        Route::get('ponds', [MemberPondController::class, 'index'])->name('ponds.index')
            ->middleware('permission:'.PermissionEnum::MEMBER_PONDS_VIEW->value);
        Route::get('my-ponds', [MemberPondController::class, 'owned'])->name('ponds.owned')
            ->middleware('permission:'.PermissionEnum::MEMBER_PONDS_VIEW->value);
        Route::post('ponds/{pond:slug}/checkout', [CheckoutController::class, 'store'])->name('checkout.store')
            ->middleware(['permission:'.PermissionEnum::MEMBER_PONDS_PURCHASE->value, 'throttle:20,1']);
        Route::get('payments', [MemberPaymentController::class, 'index'])->name('payments.index')
            ->middleware('permission:'.PermissionEnum::MEMBER_PAYMENTS_VIEW->value);

        // The wallet: what balls tossed to the member have earned, and asking for it to be paid out.
        Route::prefix('wallet')->name('wallet.')->controller(MemberWalletController::class)
            ->middleware('permission:'.PermissionEnum::MEMBER_WALLET_VIEW->value)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('withdrawals', 'withdraw')->name('withdraw')->middleware('throttle:10,1');
                Route::post('withdrawals/{withdrawal}/cancel', 'cancel')->name('withdrawals.cancel')->middleware('throttle:20,1');
            });
    });

    // Where the payment provider sends the buyer back to.
    Route::prefix('payments/{purchase}')->name('payments.')->group(function () {
        Route::get('return', [CheckoutController::class, 'returned'])->name('return');
        Route::get('cancel', [CheckoutController::class, 'cancelled'])->name('cancel');
        Route::get('sandbox', [SandboxCheckoutController::class, 'show'])->name('sandbox.show');
        Route::post('sandbox', [SandboxCheckoutController::class, 'complete'])->name('sandbox.complete');
    });

    // The bell: mark what is in it as read.
    Route::post('notifications/read', [NotificationController::class, 'read'])->name('notifications.read');

    // ── Community: what members share, celebrate and comment on ───────────────
    Route::prefix('community')->name('community.')->controller(CommunityController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('posts', 'store')->name('posts.store')->middleware('throttle:20,1');
        Route::get('posts/{post}', 'show')->name('posts.show');
        Route::delete('posts/{post}', 'destroy')->name('posts.destroy');
        Route::post('posts/{post}/react', 'react')->name('posts.react')->middleware('throttle:60,1');
        Route::post('posts/{post}/comments', 'comment')->name('posts.comment')->middleware('throttle:30,1');
    });

    // ── Messages: private conversations between members ───────────────────────
    Route::prefix('messages')->name('messages.')->controller(MessageController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('{user:username}', 'index')->name('show');
        Route::post('{user:username}', 'store')->name('store')->middleware('throttle:30,1');
    });

    // Member app UI (sample-data design). Guests are redirected to login first.
    foreach (['dashboard', 'feed', 'explore', 'profile', 'balls', 'connections', 'messages', 'history'] as $screen) {
        Route::inertia("preview/{$screen}", 'pond/preview', ['view' => $screen])->name("preview.{$screen}");
    }

    // ── Member profiles ───────────────────────────────────────────────────────
    Route::get('explore', [MemberDirectoryController::class, 'index'])->name('members.index');
    Route::get('members/{user:username}', [MemberProfileController::class, 'show'])->name('members.show');

    // ── My Account: private details, password, security ───────────────────────
    Route::get('my-account', [MemberProfileController::class, 'account'])->name('member-account.edit');
    Route::patch('my-account', [MemberProfileController::class, 'updateAccount'])->name('member-account.update')
        ->middleware('throttle:20,1');

    Route::controller(MemberProfileController::class)->prefix('my-profile')->name('member-profile.')->group(function () {
        Route::get('/', 'edit')->name('edit');
        Route::patch('/', 'update')->name('update');
        Route::post('avatar', 'updateAvatar')->name('avatar.update');
        Route::delete('avatar', 'destroyAvatar')->name('avatar.destroy');
    });

    // ── Demo landing page ─────────────────────────────────────────────────────
    Route::get('/file-upload-demo', [FileUploadDemoController::class, 'index'])
        ->name('file-upload-demo.index')->middleware('permission:'.PermissionEnum::FILE_UPLOAD_INDEX->value);

    // ── Single / multiple file upload (used by demos 1 & 2) ──────────────────
    Route::post('/upload', [FileUploadDemoController::class, 'store'])
        ->name('upload.store')->middleware('permission:'.PermissionEnum::FILE_UPLOAD_STORE->value);

    // ── Edit-mode endpoint (demo 3) ───────────────────────────────────────────
    Route::post('/posts/{post}', [PostAttachmentController::class, 'update'])
        ->name('posts.update')->middleware('permission:'.PermissionEnum::POSTS_EDIT->value);

    // ── Admin: access management ──────────────────────────────────────────────
    Route::prefix('admin')->name('admin.')->group(function () {
        // Users — full CRUD with Precognition on write routes.
        Route::controller(UserController::class)->group(function () {
            Route::get('users', 'index')->name('users.index')
                ->middleware('permission:'.PermissionEnum::USERS_INDEX->value);
            Route::get('users/create', 'create')->name('users.create')
                ->middleware('permission:'.PermissionEnum::USERS_CREATE->value);
            Route::post('users', 'store')->name('users.store')
                ->middleware(['permission:'.PermissionEnum::USERS_CREATE->value, HandlePrecognitiveRequests::class]);
            Route::get('users/{user}', 'show')->name('users.show')
                ->middleware('permission:'.PermissionEnum::USERS_VIEW->value);
            Route::get('users/{user}/edit', 'edit')->name('users.edit')
                ->middleware('permission:'.PermissionEnum::USERS_EDIT->value);
            Route::put('users/{user}', 'update')->name('users.update')
                ->middleware(['permission:'.PermissionEnum::USERS_EDIT->value, HandlePrecognitiveRequests::class]);
            Route::delete('users/{user}', 'destroy')->name('users.destroy')
                ->middleware('permission:'.PermissionEnum::USERS_DELETE->value);
        });

        // Overview of ponds, members and revenue.
        Route::get('dashboard', AdminDashboardController::class)->name('dashboard')
            ->middleware('permission:'.PermissionEnum::ADMIN_DASHBOARD_VIEW->value);

        // Ponds — what exists, and where each one appears.
        Route::controller(AdminPondController::class)->group(function () {
            Route::get('ponds', 'index')->name('ponds.index')
                ->middleware('permission:'.PermissionEnum::PONDS_INDEX->value);
            Route::get('ponds/create', 'create')->name('ponds.create')
                ->middleware('permission:'.PermissionEnum::PONDS_CREATE->value);
            Route::post('ponds', 'store')->name('ponds.store')
                ->middleware('permission:'.PermissionEnum::PONDS_CREATE->value);
            Route::get('ponds/{pond}/edit', 'edit')->name('ponds.edit')
                ->middleware('permission:'.PermissionEnum::PONDS_EDIT->value);
            Route::post('ponds/{pond}', 'update')->name('ponds.update')
                ->middleware('permission:'.PermissionEnum::PONDS_EDIT->value);
            Route::patch('ponds/{pond}/visibility', 'updateVisibility')->name('ponds.visibility')
                ->middleware('permission:'.PermissionEnum::PONDS_EDIT->value);
            Route::delete('ponds/{pond}', 'destroy')->name('ponds.destroy')
                ->middleware('permission:'.PermissionEnum::PONDS_DELETE->value);
        });

        // Who bought which pond, and every payment.
        Route::controller(AdminPaymentController::class)->group(function () {
            Route::get('payments', 'index')->name('payments.index')
                ->middleware('permission:'.PermissionEnum::PAYMENTS_INDEX->value);
            Route::get('payments/export', 'export')->name('payments.export')
                ->middleware('permission:'.PermissionEnum::PAYMENTS_INDEX->value);
            Route::post('payments/{purchase}/refund', 'refund')->name('payments.refund')
                ->middleware('permission:'.PermissionEnum::PAYMENTS_REFUND->value);
            Route::delete('payments/test', 'destroyAllTests')->name('payments.destroy-tests')
                ->middleware('permission:'.PermissionEnum::PAYMENTS_DELETE->value);
            Route::delete('payments/{purchase}', 'destroy')->name('payments.destroy')
                ->middleware('permission:'.PermissionEnum::PAYMENTS_DELETE->value);
        });

        // Withdrawals: members ask for money in their wallet, and an admin pays it out by hand.
        Route::controller(AdminWithdrawalController::class)->prefix('withdrawals')->name('withdrawals.')->group(function () {
            Route::get('/', 'index')->name('index')
                ->middleware('permission:'.PermissionEnum::WITHDRAWALS_INDEX->value);
            Route::get('export', 'export')->name('export')
                ->middleware('permission:'.PermissionEnum::WITHDRAWALS_INDEX->value);
            Route::post('{withdrawal}/pay', 'pay')->name('pay')
                ->middleware(['permission:'.PermissionEnum::WITHDRAWALS_PROCESS->value, 'throttle:60,1']);
            Route::post('{withdrawal}/reject', 'reject')->name('reject')
                ->middleware(['permission:'.PermissionEnum::WITHDRAWALS_PROCESS->value, 'throttle:60,1']);
        });

        // Wallets: every member's balance, with a ledger and a way to put a balance right by hand.
        Route::controller(AdminWalletController::class)->prefix('wallets')->name('wallets.')->group(function () {
            Route::get('/', 'index')->name('index')
                ->middleware('permission:'.PermissionEnum::WALLETS_INDEX->value);
            Route::get('{user}', 'show')->name('show')
                ->middleware('permission:'.PermissionEnum::WALLETS_INDEX->value);
            Route::post('{user}/adjust', 'adjust')->name('adjust')
                ->middleware(['permission:'.PermissionEnum::WALLETS_ADJUST->value, 'throttle:30,1']);
        });

        // Enquiries from the "Advertise on the Pond" card on Explore: read them, reply by email, mark them handled.
        Route::controller(AdminAdvertisingInquiryController::class)->prefix('inquiries')->name('inquiries.')->group(function () {
            Route::get('/', 'index')->name('index')
                ->middleware('permission:'.PermissionEnum::INQUIRIES_INDEX->value);
            Route::patch('{inquiry}', 'update')->name('update')
                ->middleware(['permission:'.PermissionEnum::INQUIRIES_MANAGE->value, 'throttle:60,1']);
        });

        // Stripe connection: keys, on/off and a connection check.
        Route::controller(AdminPaymentSettingsController::class)->prefix('settings/stripe')->name('stripe.')->group(function () {
            Route::get('/', 'edit')->name('edit')
                ->middleware('permission:'.PermissionEnum::PAYMENT_SETTINGS_VIEW->value);
            Route::put('/', 'update')->name('update')
                ->middleware(['permission:'.PermissionEnum::PAYMENT_SETTINGS_EDIT->value, 'throttle:20,1']);
            Route::put('fees', 'updateFees')->name('fees.update')
                ->middleware(['permission:'.PermissionEnum::PAYMENT_SETTINGS_EDIT->value, 'throttle:20,1']);
            Route::put('farm-ball', 'updateFarmBall')->name('farm-ball.update')
                ->middleware(['permission:'.PermissionEnum::PAYMENT_SETTINGS_EDIT->value, 'throttle:20,1']);
            Route::post('test', 'test')->name('test')
                ->middleware(['permission:'.PermissionEnum::PAYMENT_SETTINGS_EDIT->value, 'throttle:20,1']);
            Route::delete('/', 'destroy')->name('destroy')
                ->middleware('permission:'.PermissionEnum::PAYMENT_SETTINGS_EDIT->value);
        });

        // Email: the mailbox the site sends from, and a test email.
        Route::controller(AdminMailSettingsController::class)->prefix('settings/email')->name('mail.')->group(function () {
            Route::get('/', 'edit')->name('edit')
                ->middleware('permission:'.PermissionEnum::MAIL_SETTINGS_VIEW->value);
            Route::put('/', 'update')->name('update')
                ->middleware(['permission:'.PermissionEnum::MAIL_SETTINGS_EDIT->value, 'throttle:20,1']);
            Route::post('test', 'test')->name('test')
                ->middleware(['permission:'.PermissionEnum::MAIL_SETTINGS_EDIT->value, 'throttle:10,1']);
            Route::delete('/', 'destroy')->name('destroy')
                ->middleware('permission:'.PermissionEnum::MAIL_SETTINGS_EDIT->value);
        });

        // Roles — the two fixed roles and what each can do (read-only).
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index')
            ->middleware('permission:'.PermissionEnum::ROLES_INDEX->value);

        // Permissions — read-only listing + CSV / Excel export.
        Route::controller(PermissionController::class)->group(function () {
            Route::get('permissions', 'index')->name('permissions.index')
                ->middleware('permission:'.PermissionEnum::PERMISSIONS_INDEX->value);
            Route::get('permissions/export', 'export')->name('permissions.export')
                ->middleware('permission:'.PermissionEnum::PERMISSIONS_EXPORT->value);
        });
    });
});

require __DIR__.'/settings.php';
