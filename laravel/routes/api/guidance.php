<?php

use App\Mz\Http\Ctx;
use App\Mz\Services\GuidanceService;
use App\Mz\Support\Http;
use App\Mz\Support\V;
use App\Mz\Support\Z;
use Illuminate\Support\Facades\Route;

// Guidance Center, Contextual Help, Interactive Tours, and Admin Management
Route::prefix('guidance')->group(function () {

    // 1. Public / Member Accessible Endpoints
    Route::get('/', function () {
        $q = Ctx::q();
        $filters = [
            'category' => $q['category'] ?? null,
            'module' => $q['module'] ?? null,
            'screen' => $q['screen'] ?? null,
            'tour_id' => $q['tour_id'] ?? null,
            'search' => $q['search'] ?? null,
        ];
        return Http::ok(GuidanceService::listForUser(Ctx::authOrNull(), array_filter($filters)));
    })->middleware('mz:optional');

    Route::get('contextual', function () {
        $screen = Ctx::q()['screen'] ?? '';
        $article = GuidanceService::getForScreen(Ctx::authOrNull(), $screen);
        return Http::ok($article);
    })->middleware('mz:optional');

    // 2. Authenticated Tour Progress Persistence
    Route::middleware('mz')->group(function () {
        Route::get('progress', function () {
            return Http::ok(GuidanceService::getTourProgress(Ctx::auth()));
        });

        Route::post('progress', function () {
            $schema = Z::object([
                'tour_id' => V::text(1, 60),
                'completed' => Z::boolean(),
                'dismissed' => Z::boolean()->optional(),
                'tour_version' => Z::number()->int()->optional(),
                'last_step' => Z::number()->int()->optional(),
                'interrupted' => Z::boolean()->optional(),
            ]);
            $body = Ctx::body($schema);
            $res = GuidanceService::saveTourProgress(
                Ctx::auth(),
                $body['tour_id'],
                $body['completed'],
                $body['dismissed'] ?? false,
                $body['tour_version'] ?? null,
                $body['last_step'] ?? 0,
                $body['interrupted'] ?? false
            );
            return Http::ok($res);
        });

        Route::post('progress/reset', function () {
            $tourId = Ctx::input()['tour_id'] ?? null;
            GuidanceService::resetTourProgress(Ctx::auth(), $tourId);
            return Http::ok(null, null, 'Tour progress reset successfully');
        });
    });

    // 3. Admin Guidance Management Endpoints
    Route::prefix('admin')->middleware(['mz'])->group(function () {
        $assertCan = function () {
            $auth = Ctx::auth();
            if (! $auth->isAdmin && ! $auth->can('guidance.manage') && ! $auth->can('settings.manage')) {
                throw \App\Mz\Support\ApiError::forbidden('FORBIDDEN', 'Guidance management permission required');
            }
        };

        $articleSchema = fn () => Z::object([
            'title' => V::text(2, 255),
            'title_en' => V::optionalText(255),
            'slug' => V::optionalText(100),
            'category' => V::text(2, 60),
            'module' => V::optionalText(40),
            'summary' => V::optionalText(1000),
            'summary_en' => V::optionalText(1000),
            'overview' => V::optionalText(1000),
            'content' => V::optionalText(65000),
            'content_en' => V::optionalText(65000),
            'target_role' => Z::enum(['all', 'member', 'student', 'leader', 'department_leader', 'teacher', 'admin'])->optional(),
            'target_screen' => V::optionalText(100),
            'required_permission' => V::optionalText(80),
            'steps' => Z::array(Z::object([
                'title' => V::text(1, 150),
                'title_en' => V::optionalText(150),
                'description' => V::optionalText(500),
                'description_en' => V::optionalText(500),
                'instruction' => V::optionalText(500),
                'tip' => V::optionalText(300),
                'tip_en' => V::optionalText(300),
                'target_key' => V::optionalText(100),
                'action_route' => V::optionalText(100),
                'step' => Z::number()->int()->optional(),
            ]))->optional(),
            'tips' => Z::array(Z::string())->optional(),
            'tips_en' => Z::array(Z::string())->optional(),
            'quick_tips' => Z::array(Z::string())->optional(),
            'faq_items' => Z::array(Z::object([
                'q' => V::optionalText(255),
                'question' => V::optionalText(255),
                'question_en' => V::optionalText(255),
                'q_en' => V::optionalText(255),
                'a' => V::optionalText(1000),
                'answer' => V::optionalText(1000),
                'answer_en' => V::optionalText(1000),
                'a_en' => V::optionalText(1000),
            ]))->optional(),
            'faqs' => Z::array(Z::object([
                'q' => V::optionalText(255),
                'question' => V::optionalText(255),
                'question_en' => V::optionalText(255),
                'a' => V::optionalText(1000),
                'answer' => V::optionalText(1000),
                'answer_en' => V::optionalText(1000),
            ]))->optional(),
            'tour_id' => V::optionalText(60),
            'icon' => V::optionalText(60),
            'sort_order' => Z::number()->int()->optional(),
            'status' => Z::enum(['draft', 'published', 'retired'])->optional(),
            'version' => Z::number()->int()->optional(),
            'tour_version' => Z::number()->int()->optional(),
            'bump_tour_version' => Z::boolean()->optional(),
        ]);

        Route::get('all', function () use ($assertCan) {
            $assertCan();
            $q = Ctx::q();
            $filters = [
                'status' => $q['status'] ?? null,
                'category' => $q['category'] ?? null,
                'module' => $q['module'] ?? null,
                'search' => $q['search'] ?? null,
            ];
            return Http::ok(GuidanceService::adminList(Ctx::auth(), array_filter($filters)));
        });

        Route::post('/', function () use ($assertCan, $articleSchema) {
            $assertCan();
            $data = Ctx::body($articleSchema());
            return Http::created(GuidanceService::create(Ctx::auth(), $data));
        });

        Route::patch('{id}', function (int $id) use ($assertCan, $articleSchema) {
            $assertCan();
            $data = Ctx::body($articleSchema()->partial());
            return Http::ok(GuidanceService::update(Ctx::auth(), $id, $data));
        });

        Route::post('{id}/publish', function (int $id) use ($assertCan) {
            $assertCan();
            return Http::ok(GuidanceService::publish(Ctx::auth(), $id));
        });

        Route::post('{id}/retire', function (int $id) use ($assertCan) {
            $assertCan();
            return Http::ok(GuidanceService::retire(Ctx::auth(), $id));
        });

        Route::delete('{id}', function (int $id) use ($assertCan) {
            $assertCan();
            GuidanceService::delete(Ctx::auth(), $id);
            return Http::ok(null, null, 'Guidance article deleted');
        });
    });

    // 3b. Official User Manuals (Member = mz, Admin = mz:admin)
    $serveManual = function (string $audience, string $format) {
        $prefix = $audience === 'admin' ? 'MESERETE_HIWOT_ADMIN_MANUAL' : 'MESERETE_HIWOT_MEMBER_MANUAL';
        $ext = $format === 'pptx' ? 'pptx' : 'html';
        $filename = "$prefix.$ext";
        $path = resource_path("manuals/$filename");
        if (! is_file($path)) {
            throw \App\Mz\Support\ApiError::notFound('MANUAL_NOT_FOUND', 'User manual not found');
        }
        $mime = $ext === 'pptx'
            ? 'application/vnd.openxmlformats-officedocument.presentationml.presentation'
            : 'text/html; charset=utf-8';
        return response()->file($path, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store',
            'Content-Disposition' => ($ext === 'pptx' ? 'attachment' : 'inline') . "; filename=\"$filename\"",
        ]);
    };

    Route::get('manuals/member/{format}', fn (string $format) => $serveManual('member', $format))
        ->whereIn('format', ['html', 'pptx'])
        ->middleware('mz');

    Route::get('manuals/admin/{format}', fn (string $format) => $serveManual('admin', $format))
        ->whereIn('format', ['html', 'pptx'])
        ->middleware(['mz', 'mz:admin']);

    // 4. Detail view by slug or ID
    Route::get('{idOrSlug}', function (string $idOrSlug) {
        $article = GuidanceService::getBySlugOrId(Ctx::authOrNull(), $idOrSlug);
        return Http::ok($article);
    })->middleware('mz:optional');
});
