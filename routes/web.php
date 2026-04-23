<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PostAdminController;
use App\Http\Controllers\NeighController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\EmailController;
use App\Http\Controllers\BusinessAdminController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\SponsorPostController;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\ProductionDataController;
use App\Http\Controllers\AppLimitController;
use App\Http\Controllers\InfoController;
use App\Http\Controllers\PostReportController;
use App\Http\Controllers\DirectoryController;
use App\Http\Controllers\MarketPlaceController;
use App\Http\Controllers\PollController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\DigiLockerController;
use App\Models\User;
use App\Services\PushNotiService;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileDataController;
use App\Http\Controllers\ProfessionController;
use App\Http\Controllers\ReasonController;
use App\Http\Controllers\ChatBotController;
use App\Http\Controllers\QuesController;
use App\Http\Controllers\ImportWhatsappLogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\BlogAdminController;
use App\Http\Controllers\UserNotificationController;
use App\Http\Controllers\NotiDataController;
use App\Http\Controllers\UserLogController;

// ================ NEARBY MODULE CONTROLLERS ================
use App\Http\Controllers\Admin\NearbyCategoryController;
use App\Http\Controllers\Admin\NearbySubcategoryController;
use App\Http\Controllers\Admin\NearbyBusinessApprovalController;
use App\Http\Controllers\Admin\NearbyBusinessController;
use App\Http\Controllers\Admin\NearbyMenuCategoryController;
use App\Http\Controllers\Admin\NearbyMenuItemController;
use App\Http\Controllers\Admin\NearbyRateController;
use App\Http\Controllers\Admin\NearbySpecialHourController;
use App\Http\Controllers\Admin\NearbyDocumentTypeController;
use App\Http\Controllers\Admin\NearbySponsorBannerController;
use App\Http\Controllers\Admin\RegistrationMessageController;

Route::post('/contact-form', [FormController::class, 'storeContact'])->name('contact.store');

Route::post('/delete-account', [FormController::class, 'storeDelete'])->name('delete.request');

Route::get('/', [HomeController::class, 'home'])->name('home');
Route::get('/privacy-policy', [HomeController::class, 'privacy'])->name('privacy');
Route::get('/terms-conditions', [HomeController::class, 'terms'])->name('terms');
// Route::get('/terms-conditions', [HomeController::class, 'terms'])->name('terms');

Route::get('/delete-account', [HomeController::class, 'delete'])->name('delete');

Route::get('/contact', [HomeController::class, 'contact'])->name('contact');

Route::get('/blogs', [BlogController::class, 'home'])->name('home.blog');
Route::get('/blogs/{slug}', [BlogController::class, 'single'])->name('blog.single');
Route::get('/blog/category/{id}', [BlogController::class, 'category'])->name('blog.category');

Route::get('/sitemap.xml', [SitemapController::class, 'index']);

Route::match(['GET', 'POST'], 'whatsapp-webhook', [MessageController::class, 'handle']);

// Main initiate route - handles both browser and API
// Route::get('/digilocker/initiate', [DigiLockerController::class, 'initiate']);

// Token-based initiate (for browser with token parameter)
// Route::get('/digilocker/initiate-with-token', [DigiLockerController::class, 'initiateWithToken']);

// Callback route
// Route::get('/digilocker/callback', [DigiLockerController::class, 'callback']);

// Check status API
// Route::get('/api/digilocker/check-status', [DigiLockerController::class, 'checkStatus']);

// Route::get('/digilocker/test-config', [DigiLockerController::class, 'testConfig']);

// ================ DIGILOCKER PUBLIC ROUTES ================
// These should be accessible to all authenticated users, not just admins
// Route::middleware(['auth'])->group(function () {
// Profile route
// Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
// });

// Route::get('/check-key', function () {
//     return env('GOOGLE_MAPS_API_KEY');
// });

// ================ DIGILOCKER ROUTES ================
Route::get('/digilocker/initiate', [DigiLockerController::class, 'initiate'])->name('digilocker.initiate');
Route::get('/digilocker/callback', [DigiLockerController::class, 'callback'])->name('digilocker.callback');

// Add mobile deep link handling routes
Route::get('/digilocker/mobile-redirect', [DigiLockerController::class, 'mobileRedirect'])->name('digilocker.mobile.redirect');
Route::get('/digilocker/app-redirect', [DigiLockerController::class, 'appRedirect'])->name('digilocker.app.redirect');
Route::get('/digilocker/mobile-success', [DigiLockerController::class, 'mobileSuccess'])->name('digilocker.mobile.success');

// ================ PROFILE ROUTE ================
Route::get('/profile', [ProfileController::class, 'show'])->name('profile');

// ================ LOGIN ROUTE ================
Route::get('/login', function (Request $request) {
    // Auto-login if token is provided
    if ($request->has('token')) {
        $token = $request->input('token');
        Log::info('Login page accessed with token', ['token_length' => strlen($token)]);

        // Redirect to profile with token
        return redirect('/profile?token=' . urlencode($token));
    }

    return view('login');
})->name('login');

// Debug route for testing document download
Route::get('/digilocker/test-download', [DigiLockerController::class, 'testDocumentDownload']);
Route::get('/digilocker/test-token', [DigiLockerController::class, 'testDigiLockerToken']);
Route::get('/digilocker/test-stored-token-download', [DigiLockerController::class, 'testDownloadWithStoredToken']);
Route::get('/debug/eaadhaar-xml', [DigiLockerController::class, 'debugEaadhaarXml'])->middleware('auth');

// navneet code
// Route::get('/run-permission-seeder', function () {
//   // Optional: Add some basic protection
//   if (!app()->environment('local') && request()->ip() !== '127.0.0.1') {
//     abort(403, 'Unauthorized.');
//   }

//   Artisan::call('db:seed', [
//     '--class' => 'Database\\Seeders\\RoutePermissionSeeder'
//   ]);

//   return 'Seeder executed!';
// });

// Route::get('/clear-all-cache', function () {
//   Artisan::call('cache:clear');
//   Artisan::call('route:clear');
//   Artisan::call('config:clear');
//   Artisan::call('view:clear');
//   Artisan::call('optimize:clear');
//   return '✅ All cache cleared successfully!';
// });

// Route::get('/test-push', function (PushNotiService $pushNotiService) {
//   // Suppose user is already logged in
//   $user = User::find(60); // Make sure you're authenticated when testing
//   // dd($user);
//   if (!$user || !$user->firebase_token) {
//     return 'User not logged in or Firebase token missing.';
//   }

//   $title = "Test Notification";
//   $body = "This is a test message from PushNotiService.";

//   $response = $pushNotiService->send($user->firebase_token, $title, $body);

//   return $response ? "Push sent successfully!" : "Push failed. Check logs.";
// });

// Route::get('/clear-all-cache', function () {
//   if (!app()->environment('local')) {
//     abort(403, 'Unauthorized.');
//   }
//   Artisan::call('cache:clear');
//   Artisan::call('route:clear');
//   Artisan::call('config:clear');
//   Artisan::call('view:clear');
//   Artisan::call('optimize:clear');
//   return 'All cache cleared successfully!';
// });
// // Move these INSIDE a middleware-protected group
// Route::middleware(['admin.local-only'])->group(function () {
//   Route::get('/run-permission-seeder', function () {
//     if (!app()->environment('local')) {
//       abort(403, 'Unauthorized.');
//     }
//     Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\RoutePermissionSeeder']);
//     return 'Seeder executed!';
//   });
// });


Route::get('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login');
Route::match(['GET', 'POST'], '/whatsapp-webhook', [MessageController::class, 'handle']);
Route::post('/admin/auth_login', [AdminAuthController::class, 'auth_login'])->name('admin.auth.login');
Route::prefix('admin')->group(function () {
    Route::post('/notifications/count-users', [UserNotificationController::class, 'countUsersByNeighborhood'])->name('admin.notifications.count-users');
    Route::get('/members-reachout-export', [AdminAuthController::class, 'exportMembersReachoutnow'])
        ->name('admin.members.reachout.export');
    Route::middleware(['admin', 'check.admin.permission'])->group(function () {

        // Method	URL	Route Name
        // GET	/blog-panel	blog.panel.index
        // GET	/blog-panel/create	blog.panel.create
        // POST	/blog-panel	blog.panel.store
        // GET	/blog-panel/{blog_panel}	blog.panel.show
        // GET	/blog-panel/{blog_panel}/edit	blog.panel.edit
        // PUT/PATCH	/blog-panel/{blog_panel}	blog.panel.update
        // DELETE	/blog-panel/{blog_panel}	blog.panel.destroy

        Route::resource('blog-panel', BlogAdminController::class)->names('blog.panel');


        // festive message

        Route::get('/festive_form', [QuesController::class, 'festive'])->name('festive.form');
        Route::post('/festive_form_post', [QuesController::class, 'festive_operation'])->name('festive.operation');

        Route::get('whatsapp/non-registereds', [ImportWhatsappLogController::class, 'index'])
            ->name('admin.whatsapp.non_registereds');


        Route::get('/export-nonreg', [ImportWhatsappLogController::class, 'exportUsers'])->name('admin.exportUsers');

        // Dashboard and Members
        Route::get('/dashboard', [AdminAuthController::class, 'dashboard'])->name('admin.dashboard');
        Route::get('/dashboard_blog', [AdminAuthController::class, 'dashboardblog'])->name('admin.blog.dashboard');
        Route::get('/check', [AdminAuthController::class, 'check'])->name('admin.check');
        Route::get('/members', [AdminAuthController::class, 'members'])->name('admin.members');
        Route::post('/DeleteMembers', [AdminAuthController::class, 'DeleteMembers'])->name('admin.DeleteMembers');
        Route::post('/MemberEdit', [AdminAuthController::class, 'MemberEdit'])->name('admin.memberedit');



        Route::get('/pro_members', [MessageController::class, 'whatsappproduction'])->name('pro_data');


        Route::get('/templates_message', [NotificationController::class, 'templatesView'])->name('templatesView');
        Route::post('/update_messages', [NotificationController::class, 'updatetemplates'])->name('updatetemplatesView');


        Route::get('/FirebaseNotiData', [NotiDataController::class, 'index'])->name('FirebaseNotiData.index');
        Route::get('/admin/noti/user/{id}', [NotiDataController::class, 'userNotifications'])->name('admin.noti.user');

        Route::get('/interests', [ProfileDataController::class, 'index'])->name('admin.interests.index');
        Route::get('/interests/create', [ProfileDataController::class, 'create'])->name('interests.create');
        Route::post('/interests/store', [ProfileDataController::class, 'store'])->name('interests.store');

        Route::get('/admin/interests/edit/{id}', [ProfileDataController::class, 'edit'])->name('interests.edit');
        Route::post('/interests/update/{id}', [ProfileDataController::class, 'update'])->name('interests.update');
        Route::delete('/interests/delete/{id}', [ProfileDataController::class, 'destroy'])->name('interests.destroy');


        // Email Notification Templates
        Route::get('/email-templates', [NotificationController::class, 'emailTemplatesView'])->name('email.templates.view');
        Route::post('/email-templates/update', [NotificationController::class, 'emailUpdate'])->name('email.update');


        Route::get('/members_info', [AdminAuthController::class, 'MembersInfo'])->name('members.info.index');
        Route::get('/members_info_profile/{id}', [AdminAuthController::class, 'MembersInfoProfile'])->name('members.info.profile');

        Route::get('/members_request', [AdminAuthController::class, 'members_request'])->name('admin.members_request');
        Route::get('/members_reachout', [AdminAuthController::class, 'members_reachout'])->name('admin.members_reachout');
        Route::get('/members/{id}', [AdminAuthController::class, 'member_details'])->name('admin.member_details');
        Route::post('/neighbouhood_ajax', [AdminAuthController::class, 'neighbouhood_ajax'])->name('admin.neighbouhood_ajax');
        Route::post('/neighbouhood_ajax_store', [AdminAuthController::class, 'neighbouhood_ajax_store'])->name('admin.neighbouhood_ajax.store');
        Route::get('/referred-list', [ReferralController::class, 'getAllReferrals'])->name('admin.referrals.referred-list');
        Route::get('/referrals/user/{id}', [ReferralController::class, 'getReferralsByUserAjax'])->name('admin.referrals.get-by-user');

        // routes/web.php
        Route::post('/reachout/{id}/process', [AdminAuthController::class, 'process'])->name('admin.reachout.process');
        Route::post('/reachout/{id}/reject', [AdminAuthController::class, 'reject'])->name('admin.reachout.reject');
        Route::post('/holding', [AdminAuthController::class, 'hold'])->name('admin.hold');
        // routes/web.php
        Route::get('/neighbourhoods/search', [AdminAuthController::class, 'searchneighbourhoods'])
            ->name('admin.neighbourhoods.search');

        Route::get('/members_reachout/{id}', [AdminAuthController::class, 'showReachout'])->name('admin.showReachout');

        Route::get('/export-members', [AdminAuthController::class, 'exportMembers'])->name('admin.export_members');
        Route::get('/export-members-request', [AdminAuthController::class, 'exportMembersRequest'])->name('admin.export_members_request');
        Route::get('/export-members-reachout', [AdminAuthController::class, 'exportMembersReachout'])->name('admin.export_members_reachout');

        Route::get('/export-members-pdf', [AdminAuthController::class, 'exportMembersPdf'])->name('admin.export_members_pdf');
        Route::get('/export-members-request-pdf', [AdminAuthController::class, 'exportMembersRequestPdf'])->name('admin.export_members_request_pdf');
        Route::get('/export-members-reachout-pdf', [AdminAuthController::class, 'exportMembersReachoutPdf'])->name('admin.export_members_reachout_pdf');
        Route::get('interests/export/excel', [ProfileDataController::class, 'exportExcel'])
            ->name('interests.export.excel');

        Route::get('interests/export/pdf', [ProfileDataController::class, 'exportPdf'])
            ->name('interests.export.pdf');

        Route::get('user_logs/{id}', [UserLogController::class, 'index'])
            ->name('admin.user.logs');



        Route::get('/profession', [ProfessionController::class, 'index'])->name('profession.index');
        Route::get('/profession/create', [ProfessionController::class, 'create'])->name('profession.create');
        Route::post('/profession/store', [ProfessionController::class, 'store'])->name('profession.store');
        Route::get('/profession/edit/{id}', [ProfessionController::class, 'edit'])->name('profession.edit');
        Route::post('/profession/update/{id}', [ProfessionController::class, 'update'])->name('profession.update');
        Route::delete('/profession/delete/{id}', [ProfessionController::class, 'destroy'])->name('profession.destroy');
        Route::get('/profession/export/excel', [ProfessionController::class, 'exportExcel'])->name('profession.export.excel');
        Route::get('/profession/export/pdf', [ProfessionController::class, 'exportPdf'])->name('profession.export.pdf');
        Route::get('/reason', [ReasonController::class, 'index'])->name('reason.index');
        Route::get('/reason/create', [ReasonController::class, 'create'])->name('reason.create');
        Route::post('/reason/store', [ReasonController::class, 'store'])->name('reason.store');
        Route::get('/reason/edit/{id}', [ReasonController::class, 'edit'])->name('reason.edit');
        Route::post('/reason/update/{id}', [ReasonController::class, 'update'])->name('reason.update');
        Route::delete('/reason/delete/{id}', [ReasonController::class, 'destroy'])->name('reason.destroy');
        Route::get('/reason/export/excel', [ReasonController::class, 'exportExcel'])->name('reason.export.excel');
        Route::get('/reason/export/pdf', [ReasonController::class, 'exportPdf'])->name('reason.export.pdf');

        Route::get('/chatbot/question', [ChatBotController::class, 'getAllQuestion'])->name('admin.question.index');
        Route::post('/question/store', [ChatBotController::class, 'store'])->name('question.store');
        Route::get('/questions', [ChatBotController::class, 'getAllQuestion'])->name('question.index');
        Route::get('/question/{id}', [ChatBotController::class, 'getQuestionAnswers'])->name('question.view');
        // Route::get('/question/{id}', [ChatBotController::class, 'getQuestionAnswers'])->name('admin.question');
        Route::get('/question_ad/{id}', [ChatBotController::class, 'QuestionDetails'])->name('admin.questions');
        Route::delete('/chatbot/question/{id}', [ChatBotController::class, 'questionDelete'])->name('question.destroy');
        Route::get('/chatbot/question/view', [ChatBotController::class, 'questionView'])->name('question.view');
        Route::get('/chatbot/questionFlow', [ChatBotController::class, 'AdminIndex'])->name('admin.question');
        Route::get('/chatbot/question/create', [ChatBotController::class, 'create'])->name('question.create');

        //    Route::put('/chatbot/get-question-answers/{id}', [ChatBotController::class, 'getQuestionAnswers'])->name('admin.update.question');
        Route::put('/chatbot/update-question/{id}', [ChatBotController::class, 'updateQuestion'])->name('question.update');
        Route::get('/chatbot/answer', [ChatBotController::class, 'index'])->name('admin.answer');
        Route::get('/chatbot/flow', [ChatBotController::class, 'chatFlow'])->name('admin.flow');
        Route::get('/chatbot/start', [ChatBotController::class, 'getStartQuestions'])->name('admin.start');
        Route::post('/chatbot/save-conversation', [ChatBotController::class, 'saveConversation'])->name('admin.save.conversation');
        Route::get('/chatbot/question/show/{id}', [ChatBotController::class, 'showQuestion'])->name('question.show');
        Route::post('/chatbot/next-question', [ChatBotController::class, 'getNextQuestion'])->name('admin.next-question');
        Route::get('/chatbot/questions/list', [ChatBotController::class, 'getQuestionsList'])->name('question.list');
        Route::post('/chatbot/question/flows/store', [ChatBotController::class, 'storeFlows'])->name('question.flows.store');



        Route::get('/list', [AdminAuthController::class, 'AdminList'])->name('admin.list');
        Route::get('/create', [AdminAuthController::class, 'AdminCreateForm'])->name('admin.create.form');
        Route::post('/store', [AdminAuthController::class, 'AdminStore'])->name('admin.store');
        Route::get('/update/{id}', [AdminAuthController::class, 'AdminUpdateForm'])->name('admin.update.form');
        Route::post('/update_data/{id}', [AdminAuthController::class, 'AdminUpdate'])->name('admin.update.data');
        Route::get('/members_new/{id}', [AdminAuthController::class, 'member_details_new'])->name('admin.member_details_new');
        Route::get('auth_logout', [AdminAuthController::class, 'auth_logout'])->name('admin.auth.logout');

        Route::get('roles', [AdminAuthController::class, 'indexRoles'])->name('roles.index');
        Route::get('roles/create', [AdminAuthController::class, 'createRole'])->name('roles.create');
        Route::post('roles', [AdminAuthController::class, 'storeRole'])->name('roles.store');
        Route::get('roles/{id}/edit', [AdminAuthController::class, 'editRole'])->name('roles.edit');
        Route::put('roles/{id}', [AdminAuthController::class, 'updateRole'])->name('roles.update');
        Route::delete('roles/{id}/delete', [AdminAuthController::class, 'deleteRole'])->name('roles.delete');

        // Permission Routes
        Route::get('permissions', [AdminAuthController::class, 'indexPermissions'])->name('permissions.index');
        Route::get('permissions/create', [AdminAuthController::class, 'createPermission'])->name('permissions.create');
        Route::post('permissions', [AdminAuthController::class, 'storePermission'])->name('permissions.store');
        Route::get('permissions/{id}/edit', [AdminAuthController::class, 'editPermission'])->name('permissions.edit');
        Route::post('permissions/{id}', [AdminAuthController::class, 'updatePermission'])->name('permissions.update');
        Route::delete('permissions/{id}/delete', [AdminAuthController::class, 'deletePermission'])->name('permissions.delete');

        Route::get('/delete/{id}', [AdminAuthController::class, 'AdminDelete'])->name('admin.delete');

        // User Approvals and Deactivation
        Route::post('/members/{id}/edit', [AdminAuthController::class, 'approval'])->name('admin.approve.user');
        Route::post('/members/toggle-status/{id}', [AdminAuthController::class, 'toggleRestrictedStatus'])->name('admin.toggle.user.status');

        // Update Nearby Neighborhoods
        Route::post('/update/near_neb/{id}/edit', [AdminAuthController::class, 'update_near_neighborhoods'])->name('admin.update.neighborhoods');

        // Private Images
        Route::get('/private-image/{path}', [AdminAuthController::class, 'privateImage'])->where('path', '.*')->name('admin.image');

        // Posts Management
        Route::get('/posts', [PostAdminController::class, 'index'])->name('posts.index');
        Route::get('/posts/{id}', [PostAdminController::class, 'getpostsDetails'])->name('getpostsDetails');
        Route::get('/posts-inactive/{id}', [PostAdminController::class, 'post_inactive'])->name('post.inactive');
        Route::get('/posts-active/{id}', [PostAdminController::class, 'post_active'])->name('post.active');



        Route::get('/check', [PostAdminController::class, 'exportExcel'])->name('posts.export.excel');
        Route::get('/check2', [PostAdminController::class, 'exportPDF'])->name('posts.export.pdf');
        // Neighborhood Management
        Route::get('/neighborhood', [NeighController::class, 'index'])->name('neighborhood.index');
        Route::get('/neighborhood_create', [NeighController::class, 'create'])->name('neighborhood.create');
        Route::post('/neighborhood_create', [NeighController::class, 'store'])->name('neighborhood.store');

        Route::get('neighborhood/export-excel', [NeighController::class, 'exportNeighborhoodExcel'])->name('neighborhood.export.excel');
        Route::get('neighborhood/export-pdf', [NeighController::class, 'exportNeighborhoodPdf'])->name('neighborhood.export.pdf');


        Route::get('/neighborhood_delete/{id}', [NeighController::class, 'delete'])->name('neighborhood.delete');

        Route::get('/neighborhood_update/{id}', [NeighController::class, 'updateView'])->name('neighborhood.edit');
        Route::post('/neighborhood/deactivate/{id}', [NeighController::class, 'deactivate'])->name('neighborhood.deactivate');
        Route::get('/neighborhood-search', [NeighController::class, 'indexNeighSearch'])->name('neighborhood.search');
        Route::get('/neighborhood_search', [NeighController::class, 'searchNeighborhood'])->name('neighborhood.data');
        Route::post('/neighborhood_update', [NeighController::class, 'updateStore'])->name('neighborhood.update.store');

        Route::get('/get-states/{id}', [NeighController::class, 'getstates'])->name('neighborhood.getstates');
        Route::get('/get-cities/{id}', [NeighController::class, 'getcity'])->name('neighborhood.getcity');

        // Google Places API
        Route::post('/search-place', [NeighController::class, 'searchPlace'])->name('neighborhood.searchPlace');
        Route::post('/get-places', [NeighController::class, 'getPlaces'])->name('neighborhood.getPlaces');

        Route::get('/get-nearby', [NeighController::class, 'getnearybydata'])->name('nearby.radius');
        Route::get('/get-nearby-update', [NeighController::class, 'getnearybydataupdate'])->name('nearby.radius.update');

        Route::get('/auto_form', [NeighController::class, 'auto_form'])->name('auto.form');
        Route::post('/auto_store', [NeighController::class, 'auto_store'])->name('auto_creation');

        Route::post('/auto_store_excel', [NeighController::class, 'auto_store_excel'])->name('auto.creation.excel');

        Route::get('/verify-email', [EmailVerificationController::class, 'index'])->name('mail');
        Route::post('/verify-email', [EmailVerificationController::class, 'verifyEmail'])->name('post.mail');

        Route::get('/message_form', [MessageController::class, 'index'])->name('message.form');


        Route::post('/message_form_post', [MessageController::class, 'message_operation'])->name('message.operation');



        Route::get('/message_status_2ndstep', [MessageController::class, 'message_status_2nd'])->name('message.status.2nd');
        Route::get('/message_status_marketing', [MessageController::class, 'message_status_mark'])->name('message.status.mark');
        Route::get('/message_status_production', [MessageController::class, 'message_status_pro'])->name('message.status.pro');
        Route::get('/marketing_form', [MessageController::class, 'marketing'])->name('market.form');
        Route::post('/marketing_form_post', [MessageController::class, 'market_operation'])->name('market.operation');

        Route::get('/whatsappStatus', [MessageController::class, 'whatsappStatus'])->name('whatsappStatus.data');
        Route::get('/map_boundries', [AdminAuthController::class, 'map'])->name('map.form');

        Route::get('/sendTestMail', [AuthController::class, 'sendTestMail'])->name('sendTestMail.data');

        Route::get('/whats_app_exclusion', [MessageController::class, 'whats_app_exclusion'])->name('whats_app.exclusion');
        Route::post('/whats_app_exclusion', [MessageController::class, 'whats_app_exclusion_post'])->name('whats_app_exclusion.form');
        Route::post('/whats_app_exclusion_delete', [MessageController::class, 'whats_app_exclusion_delete'])->name('whats_app_exclusion_delete.form');


        // Business Routes

        Route::get('business/list', [BusinessAdminController::class, 'index'])->name('approved.business');
        Route::get('business/request', [BusinessAdminController::class, 'member_request'])->name('request.business');
        Route::get('business/view/{id}', [BusinessAdminController::class, 'view'])->name('business.view');
        Route::post('/business/activate', [BusinessAdminController::class, 'active'])->name('business.activate');
        Route::post('/business/deactivate', [BusinessAdminController::class, 'inactive'])->name('business.deactivate');
        Route::post('/business/reject', [BusinessAdminController::class, 'reject'])->name('business.reject');

        Route::get('admin/business/export/excel', [BusinessAdminController::class, 'exportExcel'])->name('business.export.excel');
        Route::get('admin/business/export/pdf', [BusinessAdminController::class, 'exportPDF'])->name('business.export.pdf');

        Route::get('admin/business/export/excel/request', [BusinessAdminController::class, 'exportExcelrequest'])->name('business.export.excel.request');
        Route::get('admin/business/export/pdf/request', [BusinessAdminController::class, 'exportPDFrequest'])->name('business.export.pdf.request');


        // Polls Routes
        Route::get('/polls', [PollController::class, 'adminPollList'])->name('admin.poll.list');
        Route::get('/polls/{id}', [PollController::class, 'adminPollView'])->name('admin.poll.view');
        Route::delete('/polls/{id}', [PollController::class, 'adminPollDelete'])->name('admin.poll.delete');

        Route::get('/polls_export_excel', [PollController::class, 'exportExcel'])->name('polls.export.excel');
        Route::get('/polls_export_pdf', [PollController::class, 'exportPDF'])->name('polls.export.pdf');

        // Event Routes
        Route::get('/events', [EventController::class, 'adminIndex'])->name('admin.events.index');
        Route::get('/events/{id}', [EventController::class, 'adminShow'])->name('admin.events.show');
        Route::delete('/events/{id}', [EventController::class, 'adminDestroy'])->name('admin.events.destroy');

        Route::get('/events_export_excel', [EventController::class, 'exportExcel'])->name('events.export.excel');
        Route::get('/events_export_pdf', [EventController::class, 'exportPDF'])->name('events.export.pdf');


        // groups Routes
        Route::get('groups/list', [GroupController::class, 'GroupsIndex'])->name('Index.groups');
        Route::get('groups/view/{id}', [GroupController::class, 'GroupView'])->name('group.view');
        Route::post('/goups/status', [GroupController::class, 'GroupStatus'])->name('group.status');
        // groups Routes End

        Route::get('/groups_export_excel', [GroupController::class, 'exportExcel'])->name('groups.export.excel');
        Route::get('/groups_export_pdf', [GroupController::class, 'exportPDF'])->name('groups.export.pdf');

        // Announcement Routes
        Route::get('/announcements', [AnnouncementController::class, 'index'])->name('admin.announcements.index');
        Route::get('/announcements/create', [AnnouncementController::class, 'create'])->name('admin.announcements.create');
        Route::post('/announcements', [AnnouncementController::class, 'store'])->name('admin.announcements.store');
        Route::get('/announcements/{announcement}/edit', [AnnouncementController::class, 'edit'])->name('admin.announcements.edit');
        Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])->name('admin.announcements.update');
        Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('admin.announcements.destroy');
        Route::post('announcements/{id}/toggle-status', [AnnouncementController::class, 'toggleStatus'])->name('admin.announcements.toggleStatus');
        Route::get('getStates', [AnnouncementController::class, 'getStates'])->name('admin.getStates');
        Route::get('getCities', [AnnouncementController::class, 'getCities'])->name('admin.getCities');
        Route::get('getNeighborhoods', [AnnouncementController::class, 'getNeighborhoods'])->name('admin.getNeighborhoods');
        // Announcement Routes End

        // Sponsor Posts Routes
        Route::get('/sponsor-posts', [SponsorPostController::class, 'index'])->name('admin.sponsor-posts.index');
        Route::get('/sponsor-posts/create', [SponsorPostController::class, 'create'])->name('admin.sponsor-posts.create');
        Route::post('/sponsor-posts/store', [SponsorPostController::class, 'store'])->name('admin.sponsor-posts.store');

        // Location Routes
        Route::get('/admin/location/states', [SponsorPostController::class, 'getStates'])->name('admin.location.states');
        Route::get('/admin/location/cities', [SponsorPostController::class, 'getCities'])->name('admin.location.cities');
        Route::get('/admin/location/neighborhoods', [SponsorPostController::class, 'getNeighborhoods'])->name('admin.location.neighborhoods');
        Route::get('/sponsor-posts/{id}/edit', [SponsorPostController::class, 'edit'])->name('admin.sponsor-posts.edit');
        Route::put('/sponsor-posts/{id}', [SponsorPostController::class, 'update'])->name('admin.sponsor-posts.update');
        Route::delete('/sponsor-posts/{id}', [SponsorPostController::class, 'destroy'])->name('admin.sponsor-posts.destroy');
        Route::post('/sponsor-posts/{id}/toggle-status', [SponsorPostController::class, 'toggleStatus'])->name('admin.sponsor-posts.toggleStatus');
        // Sponsor Posts Routes End



        Route::get('/MergeUserData', [ProductionDataController::class, 'mergingdata'])->name('User.mergingdata');
        Route::get('/ProductionUserData', [ProductionDataController::class, 'index'])->name('User.Data');

        Route::get('/ProductionUserDataall', [ProductionDataController::class, 'alluserdata'])->name('User.Data.all');

        Route::get('/AppLimit', [AppLimitController::class, 'AppLimitView'])->name('App.Limit');
        Route::post('/AppLimit-update', [AppLimitController::class, 'AppLimitUpdate'])->name('App.Limit.update');


        Route::get('/AppSetting', [AppLimitController::class, 'AppSettingView'])->name('App.Settings');
        Route::post('/AppSetting-update', [AppLimitController::class, 'AppSettingUpdate'])->name('App.Settings.update');


        Route::get('/settings/faqs', [InfoController::class, 'FaqAdminList'])->name('admin.faq.index');
        Route::get('/settings/faqs/form/{id?}', [InfoController::class, 'FaqForm'])->name('admin.faq.form');
        Route::post('/settings/faqs/save', [InfoController::class, 'FaqSave'])->name('admin.faq.save');

        Route::get('/post-reports', [PostReportController::class, 'index'])->name('admin.post_reports.index');
        Route::post('/post-reports/approve/{id}', [PostReportController::class, 'approve'])->name('admin.post_reports.approve');

        Route::get('/directory/index', [DirectoryController::class, 'adminIndex'])->name('admin.directory.index');

        Route::get('/get-neighborhoods/{city_id}', [DirectoryController::class, 'getNeighborhoodsByCity'])->name('get.neighbours.directory');


        Route::get('admin/directory/export/excel', [DirectoryController::class, 'exportExcel'])->name('directory.export.excel');
        Route::get('admin/directory/export/pdf', [DirectoryController::class, 'exportPdf'])->name('directory.export.pdf');


        Route::get('/directory/create', [DirectoryController::class, 'create'])->name('admin.directory.create');
        Route::post('/directory/store', [DirectoryController::class, 'store'])->name('admin.directory.store');
        Route::get('/directory/edit/{id}', [DirectoryController::class, 'edit'])->name('admin.directory.edit');
        Route::post('/directory/update/{id}', [DirectoryController::class, 'update'])->name('admin.directory.update');

        Route::delete('/directory/delete/{id}', [DirectoryController::class, 'destroy'])->name('admin.directory.destroy');

        // Directory Category CRUD
        Route::get('/directory/categories', [DirectoryController::class, 'categoriesIndex'])->name('admin.directory.categories.index');
        Route::get('/directory/categories/form/{id?}', [DirectoryController::class, 'categoriesForm'])->name('admin.directory.categories.form');
        Route::post('/directory/categories/save', [DirectoryController::class, 'categoriesSave'])->name('admin.directory.categories.save');
        Route::delete('/directory/categories/delete/{id}', [DirectoryController::class, 'categoriesDelete'])->name('admin.directory.categories.delete');

        Route::get('categories/posts', [PostAdminController::class, 'postview'])->name('categories.post.index');
        Route::get('categories/posts/edit-form/{id}', [PostAdminController::class, 'postcatedit'])->name('categories.post.edit');
        Route::post('categories/posts/update', [PostAdminController::class, 'postupdate'])->name('categories.post.update');
        Route::get('categories/posts/create', [PostAdminController::class, 'postcatcreate'])->name('categories.post.create');
        Route::post('categories/posts/store', [PostAdminController::class, 'postcatstore'])->name('categories.post.store');
        Route::post('categories/posts/delete/{id}', [PostAdminController::class, 'postcatdelete'])->name('categories.post.delete');


        Route::get('categories/business', [BusinessAdminController::class, 'bizcatview'])->name('categories.business.index');
        Route::get('categories/business/edit-form/{id}', [BusinessAdminController::class, 'bizcatedit'])->name('categories.business.edit');
        Route::post('categories/business/update', [BusinessAdminController::class, 'bizcatupdate'])->name('categories.business.update');
        Route::get('categories/business/create', [BusinessAdminController::class, 'bizcatcreate'])->name('categories.business.create');
        Route::post('categories/business/store', [BusinessAdminController::class, 'bizcatstore'])->name('categories.business.store');
        Route::post('categories/business/delete/{id}', [BusinessAdminController::class, 'bizcatdelete'])->name('categories.business.delete');

        Route::get('contact/index', [InfoController::class, 'AdminIndex'])->name('admin.index');
        Route::get('contact/view/{id}', [InfoController::class, 'AdminView'])->name('admin.view');
        Route::post('contact/process/update', [InfoController::class, 'AdminProcessUpdate'])->name('contact.process.update');

        Route::get('/marketplace/category', [MarketplaceController::class, 'marketadmincatindex'])->name('admin.marketplace.category.index');

        Route::get('/products_export_excel', [MarketplaceController::class, 'exportExcel'])->name('products.export.excel');
        Route::get('/products_export_pdf', [MarketplaceController::class, 'exportPDF'])->name('products.export.pdf');


        Route::get('/form/{id?}', [MarketplaceController::class, 'form'])->name('admin.marketplace.category.form');
        Route::post('/save/{id?}', [MarketplaceController::class, 'save'])->name('admin.marketplace.category.save');
        Route::get('marketplace/category/delete/{id}', [MarketplaceController::class, 'delete'])
            ->name('admin.marketplace.category.delete');
        Route::get('marketplace/products', [MarketplaceController::class, 'adminIndex'])->name('admin.marketplace.products.index');
        Route::get('marketplace/productsview/{id}', [MarketplaceController::class, 'productview'])->name('admin.marketplace.products.view');
        Route::get('marketplace/productsdelete/{id}', [MarketplaceController::class, 'deleteproduct'])->name('admin.marketplace.products.delete');


        Route::get('/user-deletions', [AdminAuthController::class, 'userDeletionList'])->name('admin.user_deletions');
        Route::get('/user-deletions/partial', [AdminAuthController::class, 'userDeletionPartial'])->name('admin.user_deletions_partial');

        // User Deactivations
        Route::get('/user-deactivations', [AdminAuthController::class, 'userDeactivationList'])->name('admin.user_deactivations');
        Route::get('/user-deactivations/partial', [AdminAuthController::class, 'userDeactivationPartial'])->name('admin.user_deactivations_partial');

        // User Notification Routes - Add these inside the middleware group
        Route::get('/notifications', [UserNotificationController::class, 'indexadmin'])->name('admin.notifications.index');
        Route::get('/notifications/create', [UserNotificationController::class, 'create'])->name('admin.notifications.create');
        Route::post('/notifications/send', [UserNotificationController::class, 'send'])->name('admin.notifications.send');
        Route::get('/notifications/verified-reminder', [UserNotificationController::class, 'sendVerifiedUserReminder'])->name('admin.notifications.verified-reminder');
        Route::get('/notifications/stats', [UserNotificationController::class, 'getStats'])->name('admin.notifications.stats');
        Route::get('/notifications/get-content', [UserNotificationController::class, 'getContentByAction'])->name('admin.notifications.get-content');
        Route::get('/notifications/scheduled', [UserNotificationController::class, 'scheduledIndex'])->name('admin.notifications.scheduled');
        Route::get('/notifications/scheduled/{id}/cancel', [UserNotificationController::class, 'cancelScheduled'])->name('admin.notifications.scheduled.cancel');

        // This must be LAST because it's a catch-all for any notification ID
        Route::post('/notifications/{id}/send-now', [UserNotificationController::class, 'sendNow'])->name('admin.notifications.send-now');
        Route::post('/notifications/{id}/cancel', [UserNotificationController::class, 'cancelScheduled'])->name('admin.notifications.cancel');
        Route::post('/notifications/{id}/reschedule', [UserNotificationController::class, 'reschedule'])->name('admin.notifications.reschedule');
        Route::post('/notifications/{id}/retry', [UserNotificationController::class, 'retry'])->name('admin.notifications.retry');
        Route::post('/notifications/{id}/send-again', [UserNotificationController::class, 'sendAgain'])->name('admin.notifications.send-again');
        Route::get('/notifications/{id}', [UserNotificationController::class, 'show'])->name('admin.notifications.show');

        // Member Conversation Routes (using the new method names)
        Route::get('/member-conversations/{userId}', [AdminAuthController::class, 'getMemberConversations'])->name('admin.member-conversations.index');
        Route::post('/member-conversations', [AdminAuthController::class, 'saveMemberConversation'])->name('admin.member-conversations.store');
        Route::post('/member-conversations/latest', [AdminAuthController::class, 'fetchLatestMemberConversations'])->name('admin.member-conversations.latest');
        Route::delete('/member-conversations/{id}', [AdminAuthController::class, 'deleteMemberConversation'])->name('admin.member-conversations.delete');
        Route::get('/conversations/stats', [AdminAuthController::class, 'getConversationStats'])->name('admin.conversations.stats');
        Route::post('/check-address-match', [AdminAuthController::class, 'checkAddressMatch'])->name('admin.check.address.match');
        Route::post('/circle-neighborhoods', [AdminAuthController::class, 'loadCircleNeighborhoods'])->name('admin.circle.neighborhoods');
        Route::post('/nearby-from-coordinates', [AdminAuthController::class, 'getNearbyFromCoordinates'])->name('admin.nearby.from.coordinates');

        // ================ NEARBY MODULE ROUTES ================
        Route::prefix('nearby')->name('nearby.')->group(function () {
            // Categories
            Route::get('categories', [NearbyCategoryController::class, 'index'])->name('categories.index');
            Route::get('categories/create', [NearbyCategoryController::class, 'create'])->name('categories.create');
            Route::post('categories', [NearbyCategoryController::class, 'store'])->name('categories.store');
            Route::get('categories/{id}/edit', [NearbyCategoryController::class, 'edit'])->name('categories.edit');
            Route::put('categories/{id}', [NearbyCategoryController::class, 'update'])->name('categories.update');
            Route::delete('categories/{id}', [NearbyCategoryController::class, 'destroy'])->name('categories.destroy');
            Route::post('categories/{id}/toggle-status', [NearbyCategoryController::class, 'toggleStatus'])->name('categories.toggle');

            // Subcategories
            Route::get('subcategories', [NearbySubcategoryController::class, 'index'])->name('subcategories.index');
            Route::get('subcategories/create', [NearbySubcategoryController::class, 'create'])->name('subcategories.create');
            Route::post('subcategories', [NearbySubcategoryController::class, 'store'])->name('subcategories.store');
            Route::get('subcategories/{id}/edit', [NearbySubcategoryController::class, 'edit'])->name('subcategories.edit');
            Route::put('subcategories/{id}', [NearbySubcategoryController::class, 'update'])->name('subcategories.update');
            Route::delete('subcategories/{id}', [NearbySubcategoryController::class, 'destroy'])->name('subcategories.destroy');
            Route::post('subcategories/{id}/toggle-status', [NearbySubcategoryController::class, 'toggleStatus'])->name('subcategories.toggle');
            Route::get('get-subcategories-by-category', [NearbySubcategoryController::class, 'getByCategory'])->name('subcategories.by-category');

            // Document Types
            Route::get('document-types', [NearbyDocumentTypeController::class, 'index'])->name('document-types.index');
            Route::get('document-types/create', [NearbyDocumentTypeController::class, 'create'])->name('document-types.create');
            Route::post('document-types', [NearbyDocumentTypeController::class, 'store'])->name('document-types.store');
            Route::get('document-types/{id}/edit', [NearbyDocumentTypeController::class, 'edit'])->name('document-types.edit');
            Route::put('document-types/{id}', [NearbyDocumentTypeController::class, 'update'])->name('document-types.update');
            Route::delete('document-types/{id}', [NearbyDocumentTypeController::class, 'destroy'])->name('document-types.destroy');

            // Business Approvals
            Route::prefix('approvals')->name('approvals.')->group(function () {
                Route::get('/', [NearbyBusinessApprovalController::class, 'index'])->name('index');
                Route::get('{id}', [NearbyBusinessApprovalController::class, 'show'])->name('show');
                Route::post('{id}/approve', [NearbyBusinessApprovalController::class, 'approve'])->name('approve');
                Route::post('{id}/reject', [NearbyBusinessApprovalController::class, 'reject'])->name('reject');
                Route::post('bulk-approve', [NearbyBusinessApprovalController::class, 'bulkApprove'])->name('bulk-approve');
                Route::post('bulk-reject', [NearbyBusinessApprovalController::class, 'bulkReject'])->name('bulk-reject');
            });

            // Businesses Management
            Route::get('businesses', [NearbyBusinessController::class, 'index'])->name('businesses.index');
            Route::get('businesses/create', [NearbyBusinessController::class, 'create'])->name('businesses.create');
            Route::post('businesses', [NearbyBusinessController::class, 'store'])->name('businesses.store');
            Route::get('businesses/{id}', [NearbyBusinessController::class, 'show'])->name('businesses.show');
            Route::get('businesses/{id}/edit', [NearbyBusinessController::class, 'edit'])->name('businesses.edit');
            Route::put('businesses/{id}', [NearbyBusinessController::class, 'update'])->name('businesses.update');
            Route::delete('businesses/{id}', [NearbyBusinessController::class, 'destroy'])->name('businesses.destroy');
            Route::post('businesses/{id}/toggle-active', [NearbyBusinessController::class, 'toggleActive'])->name('businesses.toggle');
            Route::post('businesses/bulk-delete', [NearbyBusinessController::class, 'bulkDelete'])->name('businesses.bulk-delete');

            // Business Documents
            Route::get('businesses/{id}/documents', [NearbyBusinessController::class, 'documents'])->name('businesses.documents');
            Route::post('businesses/{id}/documents/upload', [NearbyBusinessController::class, 'uploadDocument'])->name('businesses.documents.upload');
            Route::post('businesses/{id}/documents/{documentId}/verify', [NearbyBusinessController::class, 'verifyDocument'])->name('businesses.documents.verify');
            Route::delete('businesses/{id}/documents/{documentId}', [NearbyBusinessController::class, 'deleteDocument'])->name('businesses.documents.delete');

            // Business Menu
            Route::get('businesses/{id}/menu', [NearbyBusinessController::class, 'menu'])->name('businesses.menu');
            Route::post('businesses/{id}/menu/categories', [NearbyMenuCategoryController::class, 'store'])->name('businesses.menu.categories.store');
            Route::post('businesses/{id}/menu/items', [NearbyMenuItemController::class, 'store'])->name('businesses.menu.items.store');

            // Business Rates
            Route::get('businesses/{id}/rates', [NearbyBusinessController::class, 'rates'])->name('businesses.rates');
            Route::post('businesses/{id}/rates', [NearbyRateController::class, 'store'])->name('businesses.rates.store');

            // Business Hours
            Route::get('businesses/{id}/hours', [NearbyBusinessController::class, 'hours'])->name('businesses.hours');
            Route::post('businesses/{id}/hours/special', [NearbySpecialHourController::class, 'store'])->name('businesses.hours.special.store');

            Route::get('/sponsor-banners', [NearbySponsorBannerController::class, 'index'])->name('sponsor-banners.index');
            Route::get('/sponsor-banners/create', [NearbySponsorBannerController::class, 'create'])->name('sponsor-banners.create');
            Route::post('/sponsor-banners', [NearbySponsorBannerController::class, 'store'])->name('sponsor-banners.store');
            Route::get('/sponsor-banners/{id}/edit', [NearbySponsorBannerController::class, 'edit'])->name('sponsor-banners.edit');
            Route::put('/sponsor-banners/{id}', [NearbySponsorBannerController::class, 'update'])->name('sponsor-banners.update');
            Route::delete('/sponsor-banners/{id}', [NearbySponsorBannerController::class, 'destroy'])->name('sponsor-banners.destroy');
            Route::post('/sponsor-banners/{id}/toggle-status', [NearbySponsorBannerController::class, 'toggleStatus'])->name('sponsor-banners.toggle-status');
            Route::delete('/sponsor-banners/image/{id}', [NearbySponsorBannerController::class, 'deleteImage'])->name('sponsor-banners.image.delete');

            // Offers
            Route::post('/offers', [NearbyBusinessController::class, 'storeOffer'])->name('offers.store');
        });

        // Registration Messages
        Route::get('registration-messages', [RegistrationMessageController::class, 'index'])->name('admin.registration-messages.index');
        Route::post('registration-messages', [RegistrationMessageController::class, 'store'])->name('admin.registration-messages.store');
        Route::put('registration-messages/{id}', [RegistrationMessageController::class, 'update'])->name('admin.registration-messages.update');
        Route::delete('registration-messages/{id}', [RegistrationMessageController::class, 'destroy'])->name('admin.registration-messages.destroy');
    });
});
