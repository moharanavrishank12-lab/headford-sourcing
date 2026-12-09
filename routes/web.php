<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\TwoFactorController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuyerController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\VendorController;
use Illuminate\Support\Facades\Route;

// One-time installer (only works while INSTALL_KEY is set in .env, and only once)
Route::get('/install', InstallController::class)->middleware('throttle:install');

// Finishing step of the GitHub deploy (secret header, no page)
Route::post('/deploy/finish', [\App\Http\Controllers\DeployController::class, 'finish'])->middleware('throttle:deploy')->name('deploy.finish');

// Autopilot tick (secret header): the teams' fixed daily work, done by the site
Route::post('/autopilot/tick', \App\Http\Controllers\AutopilotTickController::class)->middleware('throttle:autopilot')->name('autopilot.tick');

// AI teams' door into the company database (secret token; JSON)
Route::prefix('api/teams')->middleware('throttle:teamapi')->controller(\App\Http\Controllers\TeamApiController::class)->group(function () {
    Route::get('/brain', 'brain');
    Route::get('/items', 'items');
    Route::post('/items', 'saveItems');
    Route::post('/notes/{kind}', 'addNotes')->where('kind', 'learnings|suggestions');
    Route::post('/review', 'review');
    Route::post('/runs', 'logRun');
});

// Daily numbers for the AI teams (secret token, read-only)
Route::get('/team-report', \App\Http\Controllers\TeamReportController::class)->middleware('throttle:teamreport')->name('team.report');

// Public pages
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/how-it-works', [PageController::class, 'howItWorks'])->name('how');
Route::get('/landed-cost-calculator', [PageController::class, 'calculator'])->name('calculator');
Route::post('/landed-cost-calculator', [PageController::class, 'calculate'])->middleware('throttle:calculator')->name('calculator.calculate');
Route::get('/products', [PageController::class, 'products'])->name('products');
Route::get('/factories', [PageController::class, 'factories'])->name('factories');
Route::get('/us-import-rules', [PageController::class, 'importRules'])->name('rules');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [PageController::class, 'storeEnquiry'])->middleware('throttle:contact')->name('contact.store');
Route::get('/legal/{page}', [PageController::class, 'legal'])->name('legal');
Route::get('/blog', [PageController::class, 'blog'])->name('blog');
Route::get('/blog/{slug}', [PageController::class, 'post'])->where('slug', '[a-z0-9-]+')->name('blog.show');
Route::get('/pages/{slug}', [PageController::class, 'page'])->where('slug', '[a-z0-9-]+')->name('page.show');
Route::get('/blog/feed.xml', [PageController::class, 'feed'])->name('blog.feed');
Route::get('/sitemap.xml', [PageController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [PageController::class, 'robots']);

// Login / register
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::get('/supplier/register', [VendorController::class, 'showRegister'])->name('vendor.register');
    Route::post('/supplier/register', [VendorController::class, 'register'])->middleware('throttle:register');
    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:contact')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:login')->name('password.update');
    Route::get('/two-factor', [AuthController::class, 'showChallenge'])->name('2fa.challenge');
    Route::post('/two-factor', [AuthController::class, 'challenge'])->middleware('throttle:twofactor');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Email confirmation
Route::middleware('auth')->group(function () {
    Route::get('/verify-email', [AuthController::class, 'verifyNotice'])->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', [AuthController::class, 'verify'])->middleware(['signed', 'throttle:verify'])->name('verification.verify');
    Route::post('/verify-email/resend', [AuthController::class, 'resendVerification'])->middleware('throttle:resend')->name('verification.send');
});

// Buyer area (US brands)
Route::middleware(['auth', 'role:buyer', 'verified.ifneeded'])->group(function () {
    Route::get('/dashboard', [BuyerController::class, 'dashboard'])->name('dashboard');
    Route::get('/requests/new', [BuyerController::class, 'createRfq'])->name('rfqs.create');
    Route::post('/requests', [BuyerController::class, 'storeRfq'])->middleware('throttle:rfq')->name('rfqs.store');
    Route::get('/requests/{rfq}', [BuyerController::class, 'showRfq'])->name('rfqs.show');
    Route::post('/requests/{rfq}/cancel', [BuyerController::class, 'cancelRfq'])->name('rfqs.cancel');
    Route::post('/quotes/{quote}/accept', [BuyerController::class, 'acceptQuote'])->name('quotes.accept');
    Route::get('/orders/{order}', [BuyerController::class, 'showOrder'])->name('orders.show');
    Route::get('/account', [BuyerController::class, 'account'])->name('account');
    Route::post('/account', [BuyerController::class, 'updateAccount'])->name('account.update');
});

// Supplier area (Indian factories)
Route::middleware(['auth', 'role:vendor', 'verified.ifneeded'])->prefix('supplier')->name('vendor.')->controller(VendorController::class)->group(function () {
    Route::get('/', 'dashboard')->name('dashboard');
    Route::get('/buyer-requests', 'leads')->name('leads');
    Route::get('/buyer-requests/{rfq}', 'lead')->name('lead');
    Route::post('/buyer-requests/{rfq}/quote', 'submitQuote')->middleware('throttle:rfq')->name('quote');
    Route::get('/my-quotes', 'quotes')->name('quotes');
    Route::get('/products', 'products')->name('products');
    Route::get('/products/new', 'productForm')->name('products.create');
    Route::post('/products', 'saveProduct')->name('products.store');
    Route::get('/products/{product}/edit', 'productForm')->name('products.edit');
    Route::post('/products/{product}', 'saveProduct')->name('products.update');
    Route::delete('/products/{product}', 'deleteProduct')->name('products.delete');
    Route::get('/profile', 'profile')->name('profile');
    Route::post('/profile', 'saveProfile')->name('profile.save');
});

// Admin panel
Route::middleware(['auth', 'admin', 'admin.secure'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/two-factor', [TwoFactorController::class, 'setup'])->name('2fa.setup');
    Route::get('/autopilot', [\App\Http\Controllers\Admin\AutopilotController::class, 'index'])->name('autopilot');
    Route::post('/autopilot', [\App\Http\Controllers\Admin\AutopilotController::class, 'settings'])->name('autopilot.settings');
    Route::post('/autopilot/run/{job}', [\App\Http\Controllers\Admin\AutopilotController::class, 'runNow'])->where('job', '[a-z_]+')->middleware('throttle:autopilotrun')->name('autopilot.run');
    Route::get('/autopilot/runs/{run}', [\App\Http\Controllers\Admin\AutopilotController::class, 'show'])->name('autopilot.show');
    Route::get('/teams', [\App\Http\Controllers\Admin\TeamsController::class, 'dashboard'])->name('teams');
    Route::get('/teams/work', [\App\Http\Controllers\Admin\TeamsController::class, 'items'])->name('teams.items');
    Route::get('/teams/work/{item}', [\App\Http\Controllers\Admin\TeamsController::class, 'show'])->name('teams.item');
    Route::post('/teams/work/{item}', [\App\Http\Controllers\Admin\TeamsController::class, 'decide'])->name('teams.decide');
    Route::post('/teams/work/{item}/blog', [\App\Http\Controllers\Admin\TeamsController::class, 'toBlog'])->name('teams.toblog');
    Route::get('/teams/brain', [\App\Http\Controllers\Admin\TeamsController::class, 'brain'])->name('teams.brain');
    Route::post('/teams/brain', [\App\Http\Controllers\Admin\TeamsController::class, 'saveNote'])->name('teams.note.store');
    Route::post('/teams/brain/{note}', [\App\Http\Controllers\Admin\TeamsController::class, 'saveNote'])->name('teams.note.update');
    Route::delete('/teams/brain/{note}', [\App\Http\Controllers\Admin\TeamsController::class, 'deleteNote'])->name('teams.note.delete');
    Route::get('/teams/log', [\App\Http\Controllers\Admin\TeamsController::class, 'runs'])->name('teams.runs');
    Route::get('/updates', [\App\Http\Controllers\Admin\MaintenanceController::class, 'show'])->name('maintenance');
    Route::post('/updates', [\App\Http\Controllers\Admin\MaintenanceController::class, 'update'])->middleware('throttle:maintenance')->name('maintenance.update');
    Route::post('/two-factor', [TwoFactorController::class, 'confirm'])->middleware('throttle:twofactor')->name('2fa.confirm');
    Route::post('/two-factor/codes', [TwoFactorController::class, 'regenerateCodes'])->name('2fa.codes');
});
Route::middleware(['auth', 'admin', 'admin.secure'])->prefix('admin')->name('admin.')->controller(AdminController::class)->group(function () {
    Route::get('/', 'dashboard')->name('dashboard');
    Route::get('/activity', 'activity')->name('activity');
    Route::get('/requests', 'rfqs')->name('rfqs');
    Route::get('/requests/{rfq}', 'rfq')->name('rfq');
    Route::post('/requests/{rfq}', 'updateRfq')->name('rfq.update');
    Route::post('/requests/{rfq}/quotes', 'storeQuote')->name('quotes.store');
    Route::delete('/quotes/{quote}', 'deleteQuote')->name('quotes.delete');
    Route::post('/quotes/{quote}/approve', 'approveQuote')->name('quotes.approve');
    Route::post('/quotes/{quote}/reject', 'rejectQuote')->name('quotes.reject');
    Route::get('/orders', 'orders')->name('orders');
    Route::get('/orders/{order}', 'order')->name('order');
    Route::post('/orders/{order}', 'updateOrder')->name('order.update');
    Route::get('/factories', 'suppliers')->name('suppliers');
    Route::get('/factories/new', 'supplierForm')->name('suppliers.create');
    Route::post('/factories', 'saveSupplier')->name('suppliers.store');
    Route::get('/factories/{supplier}/edit', 'supplierForm')->name('suppliers.edit');
    Route::post('/factories/{supplier}', 'saveSupplier')->name('suppliers.update');
    Route::post('/factories/{supplier}/approval', 'setSupplierApproval')->name('suppliers.approval');
    Route::delete('/factories/{supplier}', 'deleteSupplier')->name('suppliers.delete');
    Route::get('/products', 'products')->name('products');
    Route::post('/products/{product}/moderate', 'moderateProduct')->name('products.moderate');
    Route::get('/categories', 'categories')->name('categories');
    Route::post('/categories', 'saveCategory')->name('categories.store');
    Route::post('/categories/{category}', 'saveCategory')->name('categories.update');
    Route::get('/settings', 'settings')->name('settings');
    Route::post('/settings', 'saveSettings')->name('settings.save');
    Route::get('/people', 'users')->name('users');
    Route::post('/people/{user}/toggle', 'toggleUser')->name('users.toggle');
    Route::get('/enquiries', 'enquiries')->name('enquiries');
    Route::post('/enquiries/{enquiry}/toggle', 'toggleEnquiry')->name('enquiries.toggle');
    Route::get('/account', 'account')->name('account');
    Route::post('/account', 'saveAccount')->name('account.save');
});

// Website content (no code needed)
Route::middleware(['auth', 'admin', 'admin.secure'])->prefix('admin')->name('admin.')->controller(ContentController::class)->group(function () {
    Route::get('/content', 'index')->name('content');
    Route::get('/content/history/{key}', 'history')->where('key', '[a-z0-9_.]+')->name('content.history');
    Route::post('/content/reset/{key}', 'reset')->where('key', '[a-z0-9_.]+')->name('content.reset');
    Route::post('/content/restore/{revision}', 'restore')->name('content.restore');
    Route::post('/content/preview', 'preview')->middleware('throttle:preview')->name('content.preview');
    Route::get('/content/{group}', 'edit')->where('group', '[a-z]+')->name('content.edit');
    Route::post('/content/{group}', 'update')->where('group', '[a-z]+')->name('content.update');
    Route::get('/faqs', 'faqs')->name('faqs');
    Route::post('/faqs', 'saveFaq')->name('faqs.store');
    Route::post('/faqs/{faq}', 'saveFaq')->name('faqs.update');
    Route::delete('/faqs/{faq}', 'deleteFaq')->name('faqs.delete');
    Route::get('/posts', 'posts')->name('posts');
    Route::get('/posts/new', 'postForm')->name('posts.create');
    Route::post('/posts', 'savePost')->name('posts.store');
    Route::get('/posts/{post}/edit', 'postForm')->name('posts.edit');
    Route::post('/posts/{post}', 'savePost')->name('posts.update');
    Route::delete('/posts/{post}', 'deletePost')->name('posts.delete');
    Route::get('/media', 'media')->name('media');
    Route::post('/media', 'uploadMedia')->name('media.upload');
    Route::post('/media/{media}', 'updateMedia')->name('media.update');
    Route::delete('/media/{media}', 'deleteMedia')->name('media.delete');
    Route::get('/menus', 'menus')->name('menus');
    Route::post('/menus', 'saveMenu')->name('menus.store');
    Route::post('/menus/{link}', 'saveMenu')->name('menus.update');
    Route::delete('/menus/{link}', 'deleteMenu')->name('menus.delete');
    Route::get('/appearance', 'appearance')->name('appearance');
    Route::post('/appearance', 'saveAppearance')->name('appearance.save');
});
