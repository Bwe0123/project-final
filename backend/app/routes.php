<?php
/**
 * All API addresses in one place: method + path → controller method.
 * Every path starts with /api in the browser: GET /api/adventures/5 → '/adventures/5' here.
 *
 * Who may call it:  anyone | user = logged in | owner = the user it belongs to | admin
 * (the check itself is at the top of each controller method).
 */

declare(strict_types=1);

$router = new Router();

// account
$router->get('/me', [AccountController::class, 'me']);                                        // anyone
$router->get('/csrf-token', [AccountController::class, 'csrfToken']);                         // anyone
$router->post('/register', [AccountController::class, 'register']);                           // anyone
$router->post('/login', [AccountController::class, 'logIn']);                                 // anyone
$router->post('/logout', [AccountController::class, 'logOut']);                               // user
$router->patch('/me', [AccountController::class, 'updateProfile']);                           // user
$router->put('/me/preferences', [AccountController::class, 'savePreferences']);               // user
$router->post('/password-reset', [AccountController::class, 'requestPasswordReset']);         // anyone
$router->post('/password-reset/confirm', [AccountController::class, 'resetPassword']);        // anyone

// adventures
$router->get('/home', [AdventureController::class, 'home']);                                  // anyone
$router->get('/lookups', [AdventureController::class, 'lookups']);                            // anyone
$router->get('/adventures', [AdventureController::class, 'index']);                           // anyone
$router->get('/adventures/search', [AdventureController::class, 'search']);                   // anyone
$router->get('/adventures/{id}', [AdventureController::class, 'show']);                       // anyone
$router->get('/adventures/{id}/similar', [AdventureController::class, 'similar']);                // anyone
$router->get('/adventures/{id}/availability', [AdventureController::class, 'availability']);  // anyone
$router->post('/adventures', [AdventureController::class, 'store']);                          // admin
$router->put('/adventures/{id}', [AdventureController::class, 'update']);                     // admin
$router->delete('/adventures/{id}', [AdventureController::class, 'destroy']);                 // admin

// reviews
$router->get('/adventures/{id}/reviews', [ReviewController::class, 'index']);                 // anyone
$router->post('/adventures/{id}/reviews', [ReviewController::class, 'store']);                // user who completed the trip
$router->put('/reviews/{id}', [ReviewController::class, 'update']);                           // owner
$router->delete('/reviews/{id}', [ReviewController::class, 'destroy']);                       // owner, admin

// saved trips
$router->get('/favorites', [FavoriteController::class, 'index']);                             // user
$router->post('/favorites/{id}', [FavoriteController::class, 'store']);                       // user
$router->delete('/favorites/{id}', [FavoriteController::class, 'destroy']);                   // user

// bookings
$router->post('/bookings', [BookingController::class, 'store']);                              // user
$router->get('/bookings/mine', [BookingController::class, 'mine']);                           // user
$router->get('/bookings/{id}', [BookingController::class, 'show']);                           // owner, admin
$router->post('/bookings/{id}/cancel', [BookingController::class, 'cancel']);                 // owner
$router->get('/bookings', [BookingController::class, 'index']);                               // admin
$router->patch('/bookings/{id}/status', [BookingController::class, 'updateStatus']);          // admin

// admin panel
$router->get('/admin/stats', [AdminController::class, 'stats']);                              // admin
$router->get('/admin/reports', [AdminController::class, 'reports']);                          // admin
$router->get('/admin/users', [AdminController::class, 'users']);                              // admin
$router->patch('/admin/users/{id}', [AdminController::class, 'updateUserRole']);              // admin
$router->delete('/admin/users/{id}', [AdminController::class, 'deleteUser']);                 // admin
$router->get('/admin/messages', [AdminController::class, 'messages']);                        // admin
$router->patch('/admin/messages/{id}', [AdminController::class, 'updateMessage']);            // admin
$router->delete('/admin/messages/{id}', [AdminController::class, 'deleteMessage']);           // admin
$router->post('/admin/reset', [AdminController::class, 'resetDemoData']);                     // admin

// contact form
$router->post('/messages', [MessageController::class, 'store']);                              // anyone

return $router;
