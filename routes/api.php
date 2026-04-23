<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Models\User;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DigiLockerController;
use App\Http\Controllers\NeighborhoodController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\WallController;
use App\Http\Controllers\WallControllerUpgraded;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\EmailController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\MarketPlaceController;
use App\Http\Controllers\PollController;
use App\Http\Controllers\DirectoryController;
use App\Http\Controllers\AppLimitController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\DirectMessageController;
use App\Http\Controllers\InfoController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\QuesController;
use App\Http\Controllers\ImportWhatsappLogController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\OtpController;
use App\Http\Controllers\UserNotificationController;
use App\Http\Controllers\ChatBotController;

// ================ NEARBY API CONTROLLERS ================
use App\Http\Controllers\Api\NearbyController;

Route::middleware(['api.key'])->group(function () {
    Route::post('/encryptdata', [AuthController::class, 'encryptDataPost'])->name('encrypt');

    // Route::post('/otp/send', [OtpController::class, 'sendOtp']);
    // Route::post('/otp/verify', [OtpController::class, 'verifyOtp']);

    Route::middleware(['decrypt.request'])->group(function () {
        Route::get('/import-whatsapp-log', [ImportWhatsappLogController::class, 'importFromLog']);
        Route::get('/wa_failed_numbers', [MessageController::class, 'WaFailedNumbers']);

        Route::middleware(['null.to.empty'])->group(function (): void {

            // Chat Bot Routes
            Route::get('/ChatBot', [ChatBotController::class, 'index'])->name('chatbotstart');

            Route::post('/ChatFlow', [ChatBotController::class, 'ChatFlow'])->name('ChatFlow');


            // Chat Bot Routes end here



            Route::post('/decrypt', [AuthController::class, 'decrypt'])->name('decrypt');
            Route::post('/appVersionCheck', [AuthController::class, 'appVersionCheck'])->name('appVersionCheck');
            // Public Auth Routes (No authentication required)
            Route::post('/login', [AuthController::class, 'login'])->name('login_api');
            Route::post('/register', [AuthController::class, 'register'])->name('register');

            // New Registration

            Route::post('/RegisterInit', [AuthController::class, 'RegisterInit'])->name('register');



            Route::post('unauth/password/reset', [AuthController::class, 'UnAuthpassReset'])->name('UnAuthPassReset');
            // Route::post('/send-otp', [AuthController::class, 'send_otp'])->name('send_otp');
            // Route::post('/otp_verify', [AuthController::class, 'otp_verify'])->name('otp_verify');
            Route::post('/send-otp', [OtpController::class, 'sendOtp'])->name('send_otp');
            Route::post('/otp_verify', [OtpController::class, 'verifyOtp'])->name('otp_verify');

            // Route::post('/send-otp_forgot', [AuthController::class, 'send_otp_forgot'])->name('send_otp_forgot');
            // Route::post('/otp_verify_forgot', [AuthController::class, 'otp_verify_forgot'])->name('otp_verify_forgot');

            // Forgot password OTP routes (using new Fast2SMS logic)
            Route::post('/send-otp_forgot', [OtpController::class, 'sendForgotOtp'])->name('send_otp_forgot');
            Route::post('/otp_verify_forgot', [OtpController::class, 'verifyForgotOtp'])->name('otp_verify_forgot');

            Route::post('/email_verify', [EmailController::class, 'verifyEmail'])->name('verifyEmail');

            Route::post('/changeContact', [AuthController::class, 'changeContact']);
            Route::post('/updateUserpic', [AuthController::class, 'updateUserpic']);
            Route::get('/runverifiedUsersJob', [QuesController::class, 'index']);
            Route::get('/whatsappmessages', [QuesController::class, 'whatsapp']);
            Route::get('/numbersfilter', [QuesController::class, 'numbersfilter']);
            Route::get('/diwaliverfied', [QuesController::class, 'diwaliverfied']);
            Route::get('/diwaliunverfied', [QuesController::class, 'diwaliunverfied']);

            // ================ NEARBY MODULE PUBLIC API ROUTES ================
            // These are public routes that don't require authentication
            Route::prefix('nearby')->name('api.nearby.')->group(function () {
                Route::get('categories', [NearbyController::class, 'getCategories']);
                Route::post('businesses', [NearbyController::class, 'getBusinesses']);
                Route::post('businesses/search', [NearbyController::class, 'searchBusinesses']);
                Route::post('businesses/details', [NearbyController::class, 'getBusinessDetails']);
                Route::post('businesses/reviews', [NearbyController::class, 'getBusinessReviews']);
                Route::post('businesses/menu', [NearbyController::class, 'getBusinessMenu']);
                Route::post('businesses/offers', [NearbyController::class, 'getBusinessOffers']);
                Route::post('businesses/hours', [NearbyController::class, 'getBusinessHours']);
                Route::post('businesses/rates', [NearbyController::class, 'getBusinessRates']);
                Route::get('document-types', [NearbyController::class, 'getDocumentTypes']);
            });

            /**
             * ========================================
             * PUBLIC REFERRAL ROUTES (No Auth Required)
             * Used during user registration/onboarding
             * ========================================
             */
            Route::prefix('referrals')->group(function () {

                // Get user's referrals code by phone number (with optional status filter)
                Route::post('/user-referral-code', [ReferralController::class, 'getReferralByPhone']);

                /**
                 * Validate referral code during registration
                 * POST /api/referrals/validate-code
                 */
                Route::post('/validate-code', [ReferralController::class, 'validateCode']);

                /**
                 * Complete referral after user registration
                 * POST /api/referrals/complete
                 */
                Route::post('/complete', [ReferralController::class, 'complete']);
            });

            // Protected Routes (Require API Token Authentication)
            Route::middleware(['auth:api', 'check.user.status'])->group(function () {
                // New Registration
                Route::post('/RegisterFinalize', [AuthController::class, 'RegisterFinalize'])->name('registerfinalise');

                Route::post('/RegisterInProcess', [AuthController::class, 'RegisterInProcess'])->name('RegisterInProcess');

                Route::post('/RegisterInitDoc', [AuthController::class, 'RegisterInitDoc'])->name('RegisterInitDoc');

                Route::post('/RegisterReferalDocinit', [AuthController::class, 'RegisterReferalDocinit'])->name('RegisterReferalDocinit');


                Route::post('/MyNeighborhoodAll', [NeighborhoodController::class, 'myneighborhoodNew'])->name('myneighborhoodNew');


                 Route::post('/AuthNeighbourhood', [AuthController::class, 'AuthNeighbourhood'])->name('AuthNeighbourhood');


                // New Registraion ends here


                Route::post('/register_2', [AuthController::class, 'register_2'])->name('register_2');


                Route::post('auth/password/reset', [AuthController::class, 'AuthPassReset'])->name('AuthPassReset');
                Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
                Route::post('/DeviceRegister', [AuthController::class, 'DeviceRegister'])->name('DeviceRegister');
                Route::post('/DeviceUnRegister', [AuthController::class, 'DeviceUnRegister'])->name('DeviceUnRegister');
                Route::post('/DeviceList', [AuthController::class, 'DeviceList'])->name('DeviceList');
                Route::post('/country', [AuthController::class, 'countries'])->name('contries');
                Route::post('/state', [AuthController::class, 'states'])->name('states');
                Route::post('/city', [AuthController::class, 'cities'])->name('cities');
                Route::get('/neighborhoodAll', [AuthController::class, 'NeighborhoodAll'])->name('NeighborhoodAll');





                Route::post('/register_2', [AuthController::class, 'register_2'])->name('register_2');
                Route::post('/ReachOutCase', [AuthController::class, 'ReachOutCase'])->name('ReachOutCase');
                // Verification status (already exists)
                Route::get('/digilocker/verification-status', [DigiLockerController::class, 'verificationStatus']);

                // Generate mobile deep link
                Route::post('/digilocker/generate-deeplink', [DigiLockerController::class, 'initiate']);

                // Check verification status with details
                Route::get('/digilocker/verification-details', [DigiLockerController::class, 'verificationStatusWithFetchDetails']);
                // Debug documents endpoint
                Route::get('/digilocker/debug-documents', [DigiLockerController::class, 'debugDocuments']);
                Route::get('profession', [AuthController::class, 'profession'])->name('profession');
                Route::get('reason', [AuthController::class, 'reason'])->name('reason');
                Route::get('interest', [AuthController::class, 'interest'])->name('interest');
                Route::post('/profile_update', [AuthController::class, 'profile_update'])->name('profile_update');
                Route::post('/register_3', [AuthController::class, 'register_3_old'])->name('register_3_old');
                Route::post('/register_3_steps', [AuthController::class, 'register_3_new'])->name('register_3');
                Route::post('/register_3_referal', [AuthController::class, 'register_3_referal'])->name('register_3_ref');
                Route::get('/user', [AuthController::class, 'AuthCheck'])->name('AuthCheck');
                Route::post('/user_profile', [AuthController::class, 'UserData'])->name('UserData');

                Route::post('/AuthProfile', [AuthController::class, 'AuthProfile'])->name('AuthProfile');

                Route::get('/private-image/{path}', [AuthController::class, 'privateImage'])->where('path', '.*')->name('jwtauth.image');
                Route::post('/firebase_token', [NotificationController::class, 'notification_update']);
                Route::post('/myneighborhood', [NeighborhoodController::class, 'myneighborhood'])->name('myneighborhood');




                Route::post('/user/default-settings/update', [AuthController::class, 'updateUserDefaultSettings']);
                Route::post('/user/default-settings', [AuthController::class, 'getUserDefaultSettings']);
                Route::post('/searchneighborhood', [NeighborhoodController::class, 'SearchNeighbourhood'])->name('SearchNeighbourhood');
                Route::post('/searchneighborhoodcheck', [NeighborhoodController::class, 'SearchNeighbourhoodnew'])->name('SearchNeighbourhoodnew');
                Route::post('/googlePlaceSuggestions', [NeighborhoodController::class, 'googlePlaceSuggestions'])->name('googlePlaceSuggestions');
                Route::post('/googlePlaceSuggestions2', [NeighborhoodController::class, 'googlePlaceSuggestions2'])->name('googlePlaceSuggestions2');
                Route::post('/CurrentLocation', [NeighborhoodController::class, 'CurrentLocation'])->name('CurrentLocation_neigh');
                Route::post('/CurrentLocationManual', [NeighborhoodController::class, 'CurrentLocationManual'])->name('CurrentLocation_neigh_m');
                Route::post('/CurrentLocationManualUpgraded', [NeighborhoodController::class, 'CurrentLocationManualUpgraded'])->name('CurrentLocation_neigh_m_upgraded');
                Route::post('/CurrentLocationManualUpgradeds', [NeighborhoodController::class, 'CurrentLocationManualUpgradedchanges'])->name('CurrentLocation_neigh_m_upgraded');
                Route::post('/CurrentLocationManualUpgradedschanges', [NeighborhoodController::class, 'CurrentLocationManualUpgradedchanges'])->name('CurrentLocation_neigh_m_upgraded');
                Route::post('/CurrentLocationold', [NeighborhoodController::class, 'CurrentLocationinmaking'])->name('CurrentLocationinmaking');
                Route::post('/user/clear-await-status', [AuthController::class, 'clearAwaitStatus']);
                Route::post('/user/deactivateAccount', [AuthController::class, 'deactivateAccount']);
                Route::post('/user/requestDelete', [AuthController::class, 'requestDelete']);
                Route::post('home_wall', [WallController::class, 'index'])->name('home.wall');
                Route::post('home_wall_2', [WallControllerUpgraded::class, 'index'])->name('home.wall');
                Route::post('home_wall_search_2', [WallControllerUpgraded::class, 'homeSearch'])->name('home.wall.search');
                Route::post('home_wall_search', [WallController::class, 'homeSearch'])->name('home.wall.search');
                Route::post('post_fetch/', [PostController::class, 'post_fetch'])->name('post.fetch');
                Route::post('/poll/list', [PollController::class, 'listPolls']);
                Route::post('group_fetch', [GroupController::class, 'fetch'])->name('group.fetch');
                Route::post('business_fetch', [BusinessController::class, 'business_fetch'])->name('business.fetch');
                Route::post('event_fetch', [EventController::class, 'fetch'])->name('event.fetch');
                Route::post('/contact-us', [InfoController::class, 'contactUsSubmit']);
                Route::get('/faqs', [InfoController::class, 'getFaqList']);
                Route::get('/about-us', [InfoController::class, 'getAboutUs']);
                Route::get('/CurrentLocation', [NeighborhoodController::class, 'CurrentLocation'])->name('CurrentLocation');
                Route::get('/directories', [DirectoryController::class, 'index']);
                Route::get('/AppLimit', [AppLimitController::class, 'Applimit']);
                Route::get('/AppSettings', [AppLimitController::class, 'AppSettings']);
                Route::post('/marketplace/HomePageWall', [MarketPlaceController::class, 'ProductHomePageWall']);
                Route::post('/marketplace/TodayProductList', [MarketPlaceController::class, 'TodayProductList']);
                Route::post('/marketplace/ProductHomePageRedirect', [MarketPlaceController::class, 'ProductHomePageRedirect']);

                // ================ NEARBY MODULE PROTECTED API ROUTES ================
                // These routes require authentication
                Route::prefix('nearby')->name('api.nearby.')->group(function () {
                    Route::post('businesses/submit', [NearbyController::class, 'submitBusiness']);
                    Route::post('businesses/rating-review', [NearbyController::class, 'submitRatingAndReview']);
                    Route::post('businesses/reviews-details', [NearbyController::class, 'getReviewsWithDetails']);
                    Route::post('reviews/toggle-like', [NearbyController::class, 'toggleReviewLike']);
                    Route::post('reviews/reply', [NearbyController::class, 'replyToReview']);
                    Route::post('businesses/save', [NearbyController::class, 'saveBusiness']);
                    Route::post('businesses/unsave', [NearbyController::class, 'unsaveBusiness']);
                    Route::post('businesses/bookmarks', [NearbyController::class, 'getBookmarkedBusinesses']);
                });

                /**
                 * ==========================================
                 * PROTECTED REFERRAL ROUTES (Auth Required)
                 * JWT Bearer Token required in header
                 * ==========================================
                 */
                Route::prefix('referrals')->group(function () {
                    /**
                     * Create a new referral
                     * POST /api/referrals/create
                     * Headers: Authorization: Bearer {token}
                     */
                    Route::post('/create', [ReferralController::class, 'create']);

                    /**
                     * Get user's referrals
                     * POST /api/referrals/user-referrals
                     * Headers: Authorization: Bearer {token}
                     * Body: {
                     *   "status": "pending",
                     *   "page": 1,
                     *   "per_page": 10
                     * }
                     */
                    Route::post('/user-referrals', [ReferralController::class, 'getUserReferrals']);

                    // Get search neighbourhood for a user
                    Route::post('/search-neighbourhood', [ReferralController::class, 'getSearchNeighbourhood']);

                    // Validate user neighbourhood against referrer's selections
                    Route::post('/validate-referrer-neighbourhood', [ReferralController::class, 'validateReferrerNeighbourhood']);

                    /**
                     * Get referral statistics
                     * POST /api/referrals/stats
                     * Headers: Authorization: Bearer {token}
                     * Body: {} (empty or can add optional parameters)
                     */
                    Route::post('/stats', [ReferralController::class, 'getStats']);

                    /**
                     * Reject referral (Admin only)
                     * POST /api/referrals/reject
                     * Headers: Authorization: Bearer {token}
                     */
                    Route::post('/reject', [ReferralController::class, 'rejectReferral']);
                });

                Route::prefix('notifications')->group(function () {
                    Route::get('/', [UserNotificationController::class, 'index']);
                    Route::post('/mark-read', [UserNotificationController::class, 'markAsRead']);
                    Route::post('/mark-all-read', [UserNotificationController::class, 'markAllAsRead']);
                    Route::get('/unread-count', [UserNotificationController::class, 'unreadCount']);
                    Route::delete('/clear-all', [UserNotificationController::class, 'clearAll']);
                    Route::delete('/{id}', [UserNotificationController::class, 'destroy']);
                    Route::get('/stats', [UserNotificationController::class, 'stats']);
                    Route::get('/preferences', [UserNotificationController::class, 'getPreferences']);
                    Route::post('/preferences/update', [UserNotificationController::class, 'updatePreferences']);
                });

                // for views non registration modules

                Route::Post('post', [PostController::class, 'index'])->name('post.index');

                Route::post('/post/comments/like/fetch', [PostController::class, 'comment_like_fetch']);
                Route::post('post_favorite_fetch', [PostController::class, 'post_favorite_fetch'])->name('post_favorite.fetch');
                Route::post('/post/emoji/fetch', [PostController::class, 'post_emoji_fetch']);


                Route::post('business_fetchbyid', [BusinessController::class, 'business_fetch_by_id'])->name('business.fetchby');
                Route::post('business_rating/details', [BusinessController::class, 'BusinessRatingDetails'])->name('business.rating.details');
                Route::post('business_review/details', [BusinessController::class, 'BusinessReviewDetails'])->name('business.review.details');
                Route::post('/business/favourite/fetch', [BusinessController::class, 'BusinessFavouriteFetch']);

                Route::post('/members_list_all', [DirectMessageController::class, 'membersInNeighborhoodAll']);
                Route::middleware('check.verified')->group(function () {

                    Route::post('/user/popup-verify-status', [AuthController::class, 'PopupVerifiedStatusChange']);
                    Route::post('/change-nearbystatus', [NeighborhoodController::class, 'change_nearbystatus'])->name('change_nearbystatus');
                    Route::post('Favorite_listing', [FavoriteController::class, 'index'])->name('favorite.wall');
                    Route::get('post_type', [PostController::class, 'post_type'])->name('post.type');



                    Route::post('post_active_inactive', [PostController::class, 'post_delete'])->name('post_delete');
                    Route::post('/post/delete', [PostController::class, 'delete_post'])->middleware('auth:api');
                    Route::post('post_favorite', [PostController::class, 'toggle_post_favorite'])->name('post_favorite');
                    Route::post('post_comment', [PostController::class, 'post_comment'])->name('post_comment');
                    Route::post('post_comment_delete', [PostController::class, 'post_comment_delete'])->name('post_comment_delete');
                    Route::post('/post/update', [PostController::class, 'updatePost']);
                    Route::post('/post/comments', [PostController::class, 'post_comment_fetch']);
                    Route::post('/post/comments/like', [PostController::class, 'toggle_comment_like']);

                    

                    Route::post('/post/toggle_post_reaction', [PostController::class, 'toggle_post_reaction']);

                    Route::post('/report_cat_fetch', [PostController::class, 'report_cat_fetch']);

                    Route::post('/post/report-post', [PostController::class, 'reportAny']);
                    Route::post('/post/getPostById', [PostController::class, 'getPostById']);

                    // Business Module
                    Route::get('business_cat', [BusinessController::class, 'BusinessCat'])->name('business.cat');
                    Route::post('business_store', [BusinessController::class, 'BusinessStore'])->name('BusinessStore');
                    Route::post('business_update', [BusinessController::class, 'BusinessUpdate'])->name('business.update');
                    Route::post('business_rating', [BusinessController::class, 'BusinessRating'])->name('business.rating');
                    Route::post('business_review', [BusinessController::class, 'BusinessReview'])->name('business.review');
                    Route::post('business_review/delete', [BusinessController::class, 'business_review_delete'])->name('business.review.delete');
                    Route::Post('business_status', [BusinessController::class, 'biz_status'])->name('business.status');
                    Route::Post('business_permanent_delete', [BusinessController::class, 'business_delete'])->name('business.delete');
                    Route::post('/business/favourite/add', [BusinessController::class, 'BusinessFavouriteToggele']);

                    Route::post('/business/toggle-business-status', [BusinessController::class, 'UserActiveInactiveToggle']);

                    // Group Module
                    Route::post('group_store', [GroupController::class, 'store'])->name('group.store');
                    Route::post('getGroupById', [GroupController::class, 'getGroupById'])->name('group.id');
                    Route::post('group_edit', [GroupController::class, 'edit'])->name('group.edit');
                    Route::post('group_delete', [GroupController::class, 'delete'])->name('group_delete');
                    Route::post('group_join', [GroupController::class, 'JoinGroup'])->name('join.group');
                    Route::post('group_members', [GroupController::class, 'fetchmember'])->name('join.group_fetch');
                    Route::post('group_chat_store', [GroupController::class, 'StoreChat'])->name('chat.store');
                    Route::post('group_chat_fetch', [GroupController::class, 'FetchChat'])->name('chat.fetch');
                    Route::post('group_chat_edit', [GroupController::class, 'ChatEdit'])->name('chat.edit');
                    Route::post('group_favorite_fetch', [GroupController::class, 'group_favorite_fetch'])->name('group_favorite.fetch');
                    Route::post('group_favorite', [GroupController::class, 'group_favorite_toggele'])->name('group_favorite');
                    Route::post('group_admin_remove_members', [GroupController::class, 'Group_Member_Remove_Admin'])->name('Group_Member_Remove_Admin');
                    Route::post('approveJoinRequest', [GroupController::class, 'approveJoinRequest']);
                    Route::post('group_exit', [GroupController::class, 'GroupExit'])->name('group.exit');

                    // Event Module
                    Route::Post('event_store', [EventController::class, 'store'])->name('event.store');
                    Route::post('Attender', [EventController::class, 'ToggleJoin'])->name('event.attender');
                    Route::post('ToggleLike', [EventController::class, 'ToggleLike'])->name('event.like');
                    Route::post('StoreComment', [EventController::class, 'StoreComment'])->name('event.comment');
                    Route::post('CommentEdit', [EventController::class, 'CommentEdit'])->name('event.comment.edit');
                    Route::post('CommentDelete', [EventController::class, 'CommentDelete'])->name('event.comment.delete');
                    Route::post('StoreImage', [EventController::class, 'StoreImage'])->name('event.image');
                    Route::post('StoreImages', [EventController::class, 'StoreImage'])->name('event.image');
                    Route::post('EditImage', [EventController::class, 'EditImage'])->name('event.image.edit');
                    Route::post('DeleteImage', [EventController::class, 'DeleteImage'])->name('event.image.delete');
                    Route::post('Findbyid', [EventController::class, 'findById'])->name('event.Findbyid');
                    Route::post('UpdateEvent', [EventController::class, 'update'])->name('event.UpdateEvent');
                    Route::post('/event/favorite', [EventController::class, 'event_favorite_toggele']);
                    Route::post('/event/favorite/fetch', [EventController::class, 'event_favorite_fetch']);
                    Route::post('/event/join/fetch', [EventController::class, 'FetchJoin']);
                    Route::post('/event/likes/fetch', [EventController::class, 'FetchLikes']);
                    Route::post('/event/Comment/fetch', [EventController::class, 'FetchComment']);
                    Route::post('/event/Image/fetch', [EventController::class, 'FetchImages']);
                    Route::post('/event/delete', [EventController::class, 'destroy']);
                    Route::post('/fetch-members-and-groups-list', [EventController::class, 'fetchMembersAndGroupsList']);

                    // Market Place Module
                    Route::post('/marketplace/FetchCategory', [MarketPlaceController::class, 'FetchMarketPlaceCategory']);
                    Route::post('/marketplace/StoreProduct', [MarketPlaceController::class, 'storeProduct']);
                    Route::post('/marketplace/UpdateProduct', [MarketPlaceController::class, 'updateProduct']);
                    Route::post('/marketplace/FetchByID', [MarketPlaceController::class, 'ProductById']);
                    Route::post('/marketplace/AuthProducts', [MarketPlaceController::class, 'myAllProducts']);
                    Route::post('/marketplace/toggleProductStatus', [MarketPlaceController::class, 'toggleProductStatus']);
                    Route::post('/marketplace/toggleWishlist', [MarketPlaceController::class, 'toggleWishlist']);
                    Route::post('/marketplace/FetchWishlist', [MarketPlaceController::class, 'FetchWishlist']);
                    Route::post('/marketplace/toggleSellStatus', [MarketPlaceController::class, 'toggleSellStatus']);
                    Route::post('/marketplace/chat/create', [MarketPlaceController::class, 'createChat']);
                    Route::post('/marketplace/product/chat', [MarketPlaceController::class, 'getChat']);
                    Route::post('/marketplace/seller/chat-list', [MarketPlaceController::class, 'sellerChatList']);
                    Route::post('/marketplace/chat/mark-read', [MarketPlaceController::class, 'markChatAsRead']);
                    Route::post('/marketplace/chat/mark-reads', [MarketPlaceController::class, 'markChatAsReadnew']);

                    Route::post('/marketplace/SearchProducts', [MarketPlaceController::class, 'SearchProducts']);
                    Route::post('/marketplace/SearchFilter', [MarketPlaceController::class, 'SearchFilter']);
                    Route::post('/marketplace/delete_product', [MarketplaceController::class, 'delete_product']);

                    // Poll Module
                    Route::post('/poll/create', [PollController::class, 'createPoll']);
                    Route::put('/poll/{id}/edit', [PollController::class, 'updatePoll']);
                    Route::post('/poll/delete', [PollController::class, 'deletePoll']);
                    Route::post('/poll/FetchbyId', [PollController::class, 'showPoll']);
                    Route::post('poll/favourite/add', [PollController::class, 'PollFavouriteToggele']);
                    Route::post('poll/favourite/fetch', [PollController::class, 'PollFavouriteFetch']);
                    Route::post('/poll/vote', [PollController::class, 'vote']);

                    // Directories Module


                    // Direct Message Module
                    Route::post('/direct-message/send', [DirectMessageController::class, 'sendMessage']);
                    Route::post('/direct-message/messages', [DirectMessageController::class, 'getConversation']);
                    Route::post('/direct-message/chats', [DirectMessageController::class, 'chatList']);
                    Route::post('/direct-message/delete', [DirectMessageController::class, 'deleteMessage']);
                    Route::post('/members_list', [DirectMessageController::class, 'membersInNeighborhood']);


                    // Block User Module
                    Route::post('/block-user', [BlockController::class, 'block']);
                    Route::post('/unblock-user', [BlockController::class, 'unblock']);
                    Route::get('/blocked-users', [BlockController::class, 'blockedList']);

                    // User Deactivation
                    Route::post('/user/deactivate', [AuthController::class, 'deactivate']);

                    Route::post('WelcomeAction', [WelcomeController::class, 'WelcomeAction']);
                    Route::post('WelcomeActionFetch', [WelcomeController::class, 'WelcomeActionFetch']);
                    Route::post('/HideNotiToggele', [NotificationController::class, 'hidenoti']);
                    Route::post('/AppNotification', [NotificationController::class, 'AppNotification']);
                    Route::post('/DeleteAllNoti', [NotificationController::class, 'DeleteAllNoti']);
                    Route::post('/DeleteOneNoti', [NotificationController::class, 'DeleteOneNoti']);
                    Route::post('/ReadNoti', [NotificationController::class, 'ReadNoti']);
                    Route::post('/CountAppNotification', [NotificationController::class, 'CountAppNotification']);
                });

                // DigiLocker Routes
                Route::middleware('auth:sanctum')->get('/user/status', function (Request $request) {
                    return response()->json([
                        'verified' => $request->user()->digilocker_verified,
                    ]);
                });
            });
        });
    });
});
