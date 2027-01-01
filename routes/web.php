<?php

use App\Actions\ModerateContent;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AnswerController;
use App\Http\Controllers\AppealController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BadgeController;
use App\Http\Controllers\BadgeFamilyController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\InteractionController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\ModerationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\StaffUserController;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', [PostController::class, 'index'])->name('home');
Route::get('/posts/{post}', [PostController::class, 'show'])
    ->where('post', '(?!create$)[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('posts.show');
Route::get('/posts/{post}/answers/{answer}', [PostController::class, 'answer'])->whereNumber('answer')->name('answers.show');
Route::get('/media/{media}', [MediaController::class, 'show'])->whereUuid('media')->name('media.show');
Route::get('/badges/{badge}/icon', [BadgeController::class, 'icon'])->whereNumber('badge')->name('badges.icon');
Route::get('/users/{user:username}', ProfileController::class)->name('users.show');
Route::get('/users/{user:username}/avatar', [ProfileController::class, 'avatar'])->name('users.avatar');

Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'auth.form', ['mode' => 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1,login');
    Route::get('/account-status', [AuthController::class, 'status'])->name('account.status');
    Route::post('/account-status/appeal', [AppealController::class, 'store'])->middleware('throttle:3,1,appeal')->name('account.appeal');
    Route::view('/register', 'auth.form', ['mode' => 'register'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1,register');
    Route::view('/forgot-password', 'auth.form', ['mode' => 'forgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1,recover')->name('password.email');
    Route::view('/reset-password/{token}', 'auth.form', ['mode' => 'reset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:5,1,reset')->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::view('/email/verify', 'auth.verify')->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verify'])->middleware(['signed', 'throttle:6,1,verify'])->name('verification.verify');
    Route::post('/email/verification-notification', [AuthController::class, 'resend'])->middleware('throttle:3,1,resend')->name('verification.send');
    Route::view('/confirm-password', 'auth.form', ['mode' => 'confirm'])->name('password.confirm');
    Route::post('/confirm-password', [AuthController::class, 'confirm'])->middleware('throttle:5,1,confirm');

    Route::get('/account/{section?}', [AccountController::class, 'edit'])
        ->whereIn('section', ['perfil', 'apariencia', 'correo', 'contrasena', 'sesiones', 'eliminar-cuenta', 'me-gusta', 'comentarios', 'siguiendo', 'seguidores'])->name('account.edit');
    Route::get('/saved', [ProfileController::class, 'saved'])->name('posts.saved');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::patch('/notifications/{notification}', [NotificationController::class, 'read'])->whereUuid('notification')->name('notifications.read');
    Route::patch('/notifications/bulk-read', [NotificationController::class, 'readSelected'])->name('notifications.bulk-read');
    Route::patch('/account/profile', [AccountController::class, 'update'])->middleware('throttle:15,1,profile')->name('account.profile');
    Route::post('/users/{user:username}/follow', [ProfileController::class, 'follow'])->name('users.follow');
    Route::delete('/users/{user:username}/follow', [ProfileController::class, 'unfollow'])->name('users.unfollow');
    Route::patch('/users/{user:username}/follow/notifications', [ProfileController::class, 'toggleFollowNotifications'])->name('users.follow-notifications');
    Route::patch('/account/avatar', [AccountController::class, 'avatar'])->middleware('throttle:15,1,avatar')->name('account.avatar');
    Route::middleware('throttle:6,1,account')->group(function (): void {
        Route::patch('/account/email', [AccountController::class, 'email'])->name('account.email');
        Route::patch('/account/password', [AccountController::class, 'password'])->name('account.password');
        Route::delete('/account/sessions', [AccountController::class, 'endOtherSessions'])->name('account.sessions');
        Route::delete('/account', [AccountController::class, 'destroy'])->name('account.destroy');
    });
});

Route::middleware(['auth', 'verified', 'active'])->group(function (): void {
    Route::resource('posts', PostController::class)->except(['index', 'show'])->middleware(['active:publish', 'throttle:30,1,posts']);
    Route::patch('/posts/{post}/participation', [PostController::class, 'toggleParticipation'])->middleware('throttle:12,1,participation')->name('posts.participation');
    Route::post('/media', [MediaController::class, 'store'])->middleware('throttle:30,1,media')->name('media.store');
    Route::post('/editor/preview', [MediaController::class, 'preview'])->middleware('throttle:40,1,preview')->name('editor.preview');
    Route::post('/reports/{kind}/{target}', [ReportController::class, 'store'])
        ->whereIn('kind', ModerateContent::TYPES)->whereNumber('target')->middleware(['active:report', 'throttle:12,1,reports'])->name('reports.store');

    Route::prefix('/posts/{post}')->middleware('throttle:40,1,participation')->group(function (): void {
        Route::post('/answers', [AnswerController::class, 'store'])->name('answers.store');
        Route::get('/answers/{answer}/edit', [AnswerController::class, 'edit'])->whereNumber('answer')->name('answers.edit');
        Route::patch('/answers/{answer}', [AnswerController::class, 'update'])->whereNumber('answer')->name('answers.update');
        Route::delete('/answers/{answer}', [AnswerController::class, 'destroy'])->whereNumber('answer')->name('answers.destroy');

        Route::post('/comments', [CommentController::class, 'store'])->name('comments.store');
        Route::post('/answers/{answer}/comments', [CommentController::class, 'store'])->whereNumber('answer')->name('answers.comments.store');
        Route::get('/comments/{comment}/edit', [CommentController::class, 'edit'])->whereNumber('comment')->name('comments.edit');
        Route::patch('/comments/{comment}', [CommentController::class, 'update'])->whereNumber('comment')->name('comments.update');
        Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->whereNumber('comment')->name('comments.destroy');

        Route::match(['PUT', 'DELETE'], '/solution', [InteractionController::class, 'solution'])->name('posts.solution');
        Route::match(['PUT', 'DELETE'], '/like', [InteractionController::class, 'like'])->middleware('active:like')->name('posts.like');
        Route::match(['PUT', 'DELETE'], '/answers/{answer}/like', [InteractionController::class, 'like'])->whereNumber('answer')->middleware('active:like')->name('answers.like');
        Route::match(['PUT', 'DELETE'], '/bookmark', [InteractionController::class, 'bookmark'])->middleware('active:bookmark')->name('posts.bookmark');
    });
});

Route::prefix('admin')->name('admin.')->middleware([
    'auth', 'verified', 'active', 'can:moderate,'.User::class, 'password.confirm:,900',
])->group(function (): void {
    Route::get('/', [ModerationController::class, 'reports'])->name('reports');
    Route::get('/reports/{report}', [ModerationController::class, 'report'])->whereNumber('report')->name('reports.show');
    Route::patch('/reports/{report}', [ReportController::class, 'review'])->whereNumber('report')->name('reports.review');
    Route::patch('/reports/bulk', [ModerationController::class, 'bulkReports'])->name('reports.bulk');
    Route::get('/posts', [ModerationController::class, 'posts'])->name('posts');
    Route::patch('/posts/bulk', [ModerationController::class, 'bulkPosts'])->name('posts.bulk');
    Route::get('/history', [ModerationController::class, 'history'])->name('history');
    Route::get('/appeals', [AppealController::class, 'index'])->name('appeals');
    Route::get('/appeals/{appeal}', [AppealController::class, 'show'])->whereNumber('appeal')->name('appeals.show');
    Route::patch('/appeals/{appeal}', [AppealController::class, 'review'])->whereNumber('appeal')->name('appeals.review');
    Route::get('/media/{media}', [MediaController::class, 'staff'])->whereUuid('media')->name('media.show');
    Route::get('/content/{kind}/{target}', [ModerationController::class, 'target'])
        ->whereIn('kind', ModerateContent::TYPES)->whereNumber('target')->name('target');
    Route::patch('/content/{kind}/{target}', [ModerationController::class, 'change'])
        ->whereIn('kind', ModerateContent::TYPES)->whereNumber('target')->name('target.change');
    Route::patch('/posts/{post}/classification', [ModerationController::class, 'classification'])
        ->name('posts.classification');
    Route::get('/users', [StaffUserController::class, 'index'])->name('users');
    Route::get('/users/{user}', [StaffUserController::class, 'edit'])->whereNumber('user')->name('users.edit');
    Route::patch('/users/{user}', [StaffUserController::class, 'update'])->whereNumber('user')->middleware('throttle:12,1,staff')->name('users.update');
    Route::patch('/users/bulk', [StaffUserController::class, 'bulkUpdate'])->middleware('throttle:12,1,staff')->name('users.bulk');

    Route::middleware('can:administer,'.User::class)->group(function (): void {
        Route::patch('/posts/{post}/pin', [ModerationController::class, 'pinPost'])->name('posts.pin');
        Route::delete('/posts/{post}/pin', [ModerationController::class, 'unpinPost'])->name('posts.unpin');
        Route::delete('/posts/{post}/permanent', [ModerationController::class, 'destroyPost'])->name('posts.destroy');
        Route::get('/roles', [RoleController::class, 'index'])->name('roles');
        Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::patch('/roles/reorder', [RoleController::class, 'reorder'])->name('roles.reorder');
        Route::get('/roles/{role}', [RoleController::class, 'edit'])->name('roles.edit');
        Route::patch('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
        Route::patch('/roles/{role}/color', [StaffUserController::class, 'updateRoleColor'])->name('roles.color.update');
        Route::get('/users/create', [StaffUserController::class, 'create'])->name('users.create');
        Route::post('/users', [StaffUserController::class, 'store'])->name('users.store');
        Route::delete('/users/{user}', [StaffUserController::class, 'destroy'])->whereNumber('user')->name('users.destroy');
        Route::get('/badges', [BadgeController::class, 'index'])->name('badges');
        Route::get('/badges/create', [BadgeController::class, 'create'])->name('badges.create');
        Route::post('/badges', [BadgeController::class, 'store'])->name('badges.store');
        Route::patch('/badges/reorder', [BadgeController::class, 'reorder'])->name('badges.reorder');
        Route::get('/badges/families', [BadgeFamilyController::class, 'index'])->name('badge-families');
        Route::get('/badges/families/create', [BadgeFamilyController::class, 'create'])->name('badge-families.create');
        Route::post('/badges/families', [BadgeFamilyController::class, 'store'])->name('badge-families.store');
        Route::get('/badges/families/{family}', [BadgeFamilyController::class, 'show'])->whereNumber('family')->name('badge-families.show');
        Route::get('/badges/families/{family}/edit', [BadgeFamilyController::class, 'edit'])->whereNumber('family')->name('badge-families.edit');
        Route::patch('/badges/families/{family}', [BadgeFamilyController::class, 'update'])->whereNumber('family')->name('badge-families.update');
        Route::delete('/badges/families/{family}', [BadgeFamilyController::class, 'destroy'])->whereNumber('family')->name('badge-families.destroy');
        Route::post('/badges/families/{family}/levels', [BadgeFamilyController::class, 'linkBadge'])->whereNumber('family')->name('badge-families.levels.link');
        Route::post('/badges/families/{family}/levels/{badge}/unlink', [BadgeFamilyController::class, 'unlinkBadge'])->whereNumber(['family', 'badge'])->name('badge-families.levels.unlink');
        Route::get('/badges/{badge}', [BadgeController::class, 'edit'])->whereNumber('badge')->name('badges.manage');
        Route::patch('/badges/{badge}', [BadgeController::class, 'update'])->whereNumber('badge')->name('badges.update');
        Route::delete('/badges/{badge}', [BadgeController::class, 'destroy'])->whereNumber('badge')->name('badges.destroy');
        Route::post('/users/{user}/badges', [StaffUserController::class, 'assignBadge'])->whereNumber('user')->name('users.badges.store');
        Route::delete('/users/{user}/badges/{badge}', [StaffUserController::class, 'removeBadge'])->whereNumber('user')->whereNumber('badge')->name('users.badges.destroy');
        Route::prefix('catalog/{catalog}')->where(['catalog' => 'categories|tags'])->group(function (): void {
            Route::get('/', [CatalogController::class, 'index'])->name('catalog.index');
            Route::get('/create', [CatalogController::class, 'create'])->name('catalog.create');
            Route::post('/', [CatalogController::class, 'store'])->name('catalog.store');
            Route::patch('/bulk', [CatalogController::class, 'bulk'])->name('catalog.bulk');
            Route::get('/{item}', [CatalogController::class, 'manage'])->whereNumber('item')->name('catalog.manage');
            Route::patch('/{item}', [CatalogController::class, 'update'])->whereNumber('item')->name('catalog.update');
            Route::delete('/{item}', [CatalogController::class, 'destroy'])->whereNumber('item')->name('catalog.destroy');
        });
    });
});

Route::get('/__diag/{secret}', function (string $secret) {
    abort_unless(hash_equals((string) config('services.cron.secret'), $secret), 404);

    try {
        $posts = Post::withTrashed()->get(['id', 'slug', 'title', 'deleted_at']);
        $columns = Schema::getColumnListing('posts');
        $view = app(PostController::class)->index();
        $html = $view->render();

        return response()->json([
            'ok' => true,
            'posts' => $posts,
            'has_slug_column' => in_array('slug', $columns, true),
            'home_html_length' => strlen($html->getContent()),
        ]);
    } catch (Throwable $e) {
        return response()->json([
            'ok' => false,
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'posts' => Post::withTrashed()->get(['id', 'slug', 'title', 'deleted_at']),
            'columns' => Schema::getColumnListing('posts'),
            'trace' => collect($e->getTrace())->take(10)->map(fn (array $frame): string => ($frame['file'] ?? '[internal]').':'.($frame['line'] ?? '?').' '.($frame['class'] ?? '').($frame['type'] ?? '').($frame['function'] ?? ''))->all(),
        ], 500);
    }
});

Route::fallback(fn () => abort(404));
