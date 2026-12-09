<?php

namespace App\Mz\Services;

use App\Mz\Auth\AuthContext;
use App\Mz\Support\ApiError;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class GuidanceService
{
    /** List guidance articles accessible to the user based on role, module access, and effective permissions. */
    public static function listForUser(?AuthContext $auth, array $filters = []): array
    {
        $q = DB::table('guidance_articles')
            ->where('status', 'published')
            ->orderBy('sort_order')
            ->orderBy('id');

        if (! empty($filters['category'])) {
            $q->where('category', $filters['category']);
        }

        if (! empty($filters['module'])) {
            $q->where('module', $filters['module']);
        }

        if (! empty($filters['screen'])) {
            $q->where('target_screen', $filters['screen']);
        }

        if (! empty($filters['tour_id'])) {
            $q->where('tour_id', $filters['tour_id']);
        }

        if (! empty($filters['search'])) {
            $term = '%' . trim($filters['search']) . '%';
            $q->where(function ($sub) use ($term) {
                $sub->where('title', 'like', $term)
                    ->orWhere('summary', 'like', $term)
                    ->orWhere('content', 'like', $term)
                    ->orWhere('category', 'like', $term);
                if (Schema::hasColumn('guidance_articles', 'title_en')) {
                    $sub->orWhere('title_en', 'like', $term)
                        ->orWhere('summary_en', 'like', $term)
                        ->orWhere('content_en', 'like', $term);
                }
            });
        }

        $rows = $q->get();
        $moduleAccess = self::resolveUserModuleAccess($auth);
        $out = [];

        foreach ($rows as $r) {
            if (! self::isAccessibleToUser($r, $auth, $moduleAccess)) {
                continue;
            }
            $out[] = self::formatArticle($r);
        }

        return $out;
    }

    /** Contextual guidance article for a specific screen, gated by caller's role/permissions/module access. */
    public static function getForScreen(?AuthContext $auth, string $screen): ?array
    {
        $articles = self::listForUser($auth, ['screen' => $screen]);
        if (! empty($articles)) {
            return $articles[0];
        }

        $normalized = explode('?', $screen)[0];
        $moduleAccess = self::resolveUserModuleAccess($auth);
        $rows = DB::table('guidance_articles')
            ->where('status', 'published')
            ->where('target_screen', $normalized)
            ->get();

        foreach ($rows as $r) {
            if (self::isAccessibleToUser($r, $auth, $moduleAccess)) {
                return self::formatArticle($r);
            }
        }

        // Hierarchical fallback: e.g. /programs/12 -> /programs, /admin/users/5 -> /admin/users
        $parts = explode('/', trim($normalized, '/'));
        while (count($parts) > 1) {
            array_pop($parts);
            $parentScreen = '/' . implode('/', $parts);
            $parentRows = DB::table('guidance_articles')
                ->where('status', 'published')
                ->where('target_screen', $parentScreen)
                ->get();

            foreach ($parentRows as $r) {
                if (self::isAccessibleToUser($r, $auth, $moduleAccess)) {
                    return self::formatArticle($r);
                }
            }
        }

        return null;
    }

    /** Get article by slug or ID with authorization check. */
    public static function getBySlugOrId(?AuthContext $auth, string|int $slugOrId): array
    {
        $q = DB::table('guidance_articles');
        if (is_numeric($slugOrId)) {
            $q->where('id', (int) $slugOrId);
        } else {
            $q->where('slug', $slugOrId);
        }

        $row = $q->first();
        if (! $row) {
            throw ApiError::notFound('ARTICLE_NOT_FOUND', 'Guidance article not found');
        }

        $canManage = $auth && ($auth->isAdmin || $auth->can('guidance.manage'));
        if ($row->status !== 'published' && ! $canManage) {
            throw ApiError::notFound('ARTICLE_NOT_FOUND', 'Guidance article not found');
        }

        if (! $canManage && ! self::isAccessibleToUser($row, $auth, self::resolveUserModuleAccess($auth))) {
            throw ApiError::forbidden('FORBIDDEN', 'You do not have permission to view this guidance');
        }

        return self::formatArticle($row);
    }

    /** Resolve module_access for authenticated user, defaulting to all enabled if unavailable. */
    private static function resolveUserModuleAccess(?AuthContext $auth): array
    {
        if (! $auth) {
            return ['mezmur' => true, 'education' => true];
        }
        try {
            if (Schema::hasTable('users')) {
                $memberGroup = DB::table('users')->where('id', $auth->id)->value('member_group');
                if (class_exists(Settings::class)) {
                    return Settings::resolveModuleAccess($auth->id, $memberGroup);
                }
            }
        } catch (\Throwable) {
        }
        return ['mezmur' => true, 'education' => true];
    }

    /** Check if article is accessible to the user based on module access, target role, and permission. */
    private static function isAccessibleToUser(object $article, ?AuthContext $auth, array $moduleAccess = ['mezmur' => true, 'education' => true]): bool
    {
        // 0. Module access check (administrators with guidance.manage or isAdmin still respect moduleAccess for member features unless admin)
        $module = $article->module ?? 'shared';
        if (! ($auth && $auth->isAdmin)) {
            if ($module === 'education' && empty($moduleAccess['education'])) {
                return false;
            }
            if (in_array($module, ['mezmur', 'choir'], true) && empty($moduleAccess['mezmur'])) {
                return false;
            }
        }

        $role = $article->target_role ?? 'all';

        // 1. Target role check
        if ($role === 'admin') {
            if (! $auth || ! $auth->isAdmin) {
                return false;
            }
        } elseif ($role === 'leader') {
            if (! $auth) {
                return false;
            }
            if (! $auth->isAdmin && empty($auth->departments)) {
                return false;
            }
        } elseif ($role === 'teacher') {
            if (! $auth) {
                return false;
            }
            if (! $auth->isAdmin && ! self::isTeacherOrAttendanceTaker($auth->id)) {
                return false;
            }
        } elseif ($role === 'student') {
            if (! $auth) {
                return false;
            }
            if (! $auth->isAdmin && ! self::isStudent($auth->id)) {
                return false;
            }
        }

        // 2. Specific permission requirement check
        if (! empty($article->required_permission)) {
            if (! $auth || ! $auth->can($article->required_permission)) {
                return false;
            }
        }

        return true;
    }

    private static function isTeacherOrAttendanceTaker(int $userId): bool
    {
        try {
            $isCourseTeacher = Schema::hasTable('edu_courses') && DB::table('edu_courses')->where('teacher_user_id', $userId)->exists();
            $isClassStaff = Schema::hasTable('edu_class_staff') && DB::table('edu_class_staff')->where('user_id', $userId)->exists();
            $isTaker = Schema::hasTable('program_attendance_takers') && DB::table('program_attendance_takers')->where('user_id', $userId)->exists();
            return $isCourseTeacher || $isClassStaff || $isTaker;
        } catch (\Throwable) {
            return false;
        }
    }

    private static function isStudent(int $userId): bool
    {
        try {
            $inClass = Schema::hasTable('edu_class_students') && DB::table('edu_class_students')->where('user_id', $userId)->exists();
            $inReg = Schema::hasTable('edu_registrations') && DB::table('edu_registrations')->where('user_id', $userId)->exists();
            return $inClass || $inReg;
        } catch (\Throwable) {
            return true;
        }
    }

    /** Tour progress persistence for signed-in user, including version & re-onboarding metadata. */
    public static function getTourProgress(AuthContext $auth): array
    {
        $hasVersionCols = Schema::hasColumn('user_guidance_progress', 'tour_version');
        $currentTourVersions = self::getCurrentTourVersions();

        $cols = ['tour_id', 'completed', 'dismissed', 'completed_at', 'updated_at'];
        if ($hasVersionCols) {
            $cols = array_merge($cols, ['tour_version', 'last_step', 'interrupted', 'completion_count', 'history']);
        }

        return DB::table('user_guidance_progress')
            ->where('user_id', $auth->id)
            ->get($cols)
            ->map(function ($r) use ($hasVersionCols, $currentTourVersions) {
                $tourVersion = $hasVersionCols ? (int) ($r->tour_version ?? 1) : 1;
                $currentVersion = $currentTourVersions[$r->tour_id] ?? 1;
                $completed = (bool) $r->completed;
                return [
                    'tour_id' => $r->tour_id,
                    'completed' => $completed,
                    'dismissed' => (bool) $r->dismissed,
                    'completed_at' => $r->completed_at,
                    'tour_version' => $tourVersion,
                    'current_tour_version' => $currentVersion,
                    'needs_re_onboarding' => $completed && $tourVersion < $currentVersion,
                    'last_step' => $hasVersionCols ? (int) ($r->last_step ?? 0) : 0,
                    'interrupted' => $hasVersionCols ? (bool) ($r->interrupted ?? false) : false,
                    'completion_count' => $hasVersionCols ? (int) ($r->completion_count ?? ($completed ? 1 : 0)) : ($completed ? 1 : 0),
                    'history' => $hasVersionCols ? self::decodeJsonList($r->history ?? null) : [],
                ];
            })
            ->all();
    }

    private static function getCurrentTourVersions(): array
    {
        if (! Schema::hasColumn('guidance_articles', 'tour_version')) {
            return [];
        }
        $rows = DB::table('guidance_articles')
            ->whereNotNull('tour_id')
            ->where('status', 'published')
            ->get(['tour_id', 'tour_version']);
        $map = [];
        foreach ($rows as $r) {
            $v = (int) ($r->tour_version ?? 1);
            if (! isset($map[$r->tour_id]) || $v > $map[$r->tour_id]) {
                $map[$r->tour_id] = $v;
            }
        }
        return $map;
    }

    public static function saveTourProgress(
        AuthContext $auth,
        string $tourId,
        bool $completed,
        bool $dismissed = false,
        ?int $tourVersion = null,
        int $lastStep = 0,
        bool $interrupted = false,
    ): array {
        $now = date('Y-m-d H:i:s');
        $hasVersionCols = Schema::hasColumn('user_guidance_progress', 'tour_version');
        $currentVersions = self::getCurrentTourVersions();
        $resolvedVersion = $tourVersion ?? ($currentVersions[$tourId] ?? 1);

        $existing = DB::table('user_guidance_progress')
            ->where(['user_id' => $auth->id, 'tour_id' => $tourId])
            ->first();

        $history = $hasVersionCols && $existing ? self::decodeJsonList($existing->history ?? null) : [];
        $completionCount = $hasVersionCols && $existing ? (int) ($existing->completion_count ?? 0) : 0;

        if ($completed) {
            $completionCount++;
            $interrupted = false;
            $history[] = ['event' => 'completed', 'tour_version' => $resolvedVersion, 'at' => $now];
        } elseif ($dismissed) {
            $interrupted = false;
            $history[] = ['event' => 'skipped', 'tour_version' => $resolvedVersion, 'step' => $lastStep, 'at' => $now];
        } elseif ($interrupted) {
            $history[] = ['event' => 'interrupted', 'tour_version' => $resolvedVersion, 'step' => $lastStep, 'at' => $now];
        }

        // Cap history to last 20 events to avoid unbounded growth
        if (count($history) > 20) {
            $history = array_slice($history, -20);
        }

        $completedAt = $completed ? $now : ($existing->completed_at ?? null);
        $payload = [
            'completed' => $completed,
            'dismissed' => $dismissed,
            'completed_at' => $completedAt,
            'updated_at' => $now,
        ];

        if ($hasVersionCols) {
            $payload['tour_version'] = $resolvedVersion;
            $payload['last_step'] = $lastStep;
            $payload['interrupted'] = $interrupted;
            $payload['completion_count'] = $completionCount;
            $payload['history'] = json_encode($history, JSON_UNESCAPED_UNICODE);
        }

        if ($existing) {
            DB::table('user_guidance_progress')
                ->where(['user_id' => $auth->id, 'tour_id' => $tourId])
                ->update($payload);
        } else {
            DB::table('user_guidance_progress')->insert(array_merge($payload, [
                'user_id' => $auth->id,
                'tour_id' => $tourId,
                'created_at' => $now,
            ]));
        }

        return [
            'tour_id' => $tourId,
            'completed' => $completed,
            'dismissed' => $dismissed,
            'completed_at' => $completedAt,
            'tour_version' => $resolvedVersion,
            'current_tour_version' => $currentVersions[$tourId] ?? $resolvedVersion,
            'needs_re_onboarding' => false,
            'last_step' => $lastStep,
            'interrupted' => $interrupted,
            'completion_count' => $completionCount,
            'history' => $history,
        ];
    }

    /** Reset tour progress while preserving historical completion records. */
    public static function resetTourProgress(AuthContext $auth, ?string $tourId = null): void
    {
        $hasVersionCols = Schema::hasColumn('user_guidance_progress', 'tour_version');
        if (! $hasVersionCols) {
            $q = DB::table('user_guidance_progress')->where('user_id', $auth->id);
            if ($tourId) {
                $q->where('tour_id', $tourId);
            }
            $q->delete();
            return;
        }

        $now = date('Y-m-d H:i:s');
        $q = DB::table('user_guidance_progress')->where('user_id', $auth->id);
        if ($tourId) {
            $q->where('tour_id', $tourId);
        }
        $rows = $q->get();
        foreach ($rows as $r) {
            $history = self::decodeJsonList($r->history ?? null);
            $history[] = ['event' => 'restarted', 'tour_version' => (int) ($r->tour_version ?? 1), 'at' => $now];
            if (count($history) > 20) {
                $history = array_slice($history, -20);
            }
            DB::table('user_guidance_progress')
                ->where('id', $r->id)
                ->update([
                    'completed' => false,
                    'dismissed' => false,
                    'last_step' => 0,
                    'interrupted' => false,
                    'history' => json_encode($history, JSON_UNESCAPED_UNICODE),
                    'updated_at' => $now,
                ]);
        }
    }

    // --- Admin Management Methods ---

    public static function adminList(AuthContext $auth, array $filters = []): array
    {
        self::assertCanManage($auth);

        $q = DB::table('guidance_articles')->orderBy('sort_order')->orderBy('id');

        if (! empty($filters['status'])) {
            $q->where('status', $filters['status']);
        }
        if (! empty($filters['category'])) {
            $q->where('category', $filters['category']);
        }
        if (! empty($filters['module'])) {
            $q->where('module', $filters['module']);
        }
        if (! empty($filters['search'])) {
            $term = '%' . trim($filters['search']) . '%';
            $q->where(function ($sub) use ($term) {
                $sub->where('title', 'like', $term)
                    ->orWhere('summary', 'like', $term)
                    ->orWhere('slug', 'like', $term);
                if (Schema::hasColumn('guidance_articles', 'title_en')) {
                    $sub->orWhere('title_en', 'like', $term);
                }
            });
        }

        return $q->get()->map(fn ($r) => self::formatArticle($r))->all();
    }

    public static function create(AuthContext $auth, array $data): array
    {
        self::assertCanManage($auth);

        $now = date('Y-m-d H:i:s');
        $slug = trim($data['slug'] ?? '');
        if (empty($slug)) {
            $slug = 'guide-' . time() . '-' . rand(100, 999);
        }

        $summary = $data['summary'] ?? $data['overview'] ?? null;
        $content = $data['content'] ?? $summary ?? '';
        $targetRole = $data['target_role'] ?? 'all';
        if ($targetRole === 'department_leader') {
            $targetRole = 'leader';
        }
        $steps = $data['steps'] ?? null;
        $tips = $data['tips'] ?? $data['quick_tips'] ?? null;
        $tipsEn = $data['tips_en'] ?? null;
        $faqItems = $data['faq_items'] ?? $data['faqs'] ?? null;

        $insert = [
            'slug' => $slug,
            'category' => $data['category'] ?? 'general',
            'title' => $data['title'],
            'summary' => $summary,
            'content' => $content,
            'target_role' => $targetRole,
            'target_screen' => $data['target_screen'] ?? null,
            'required_permission' => $data['required_permission'] ?? null,
            'steps' => isset($steps) ? (is_string($steps) ? $steps : json_encode($steps, JSON_UNESCAPED_UNICODE)) : null,
            'tips' => isset($tips) ? (is_string($tips) ? $tips : json_encode($tips, JSON_UNESCAPED_UNICODE)) : null,
            'faq_items' => isset($faqItems) ? (is_string($faqItems) ? $faqItems : json_encode($faqItems, JSON_UNESCAPED_UNICODE)) : null,
            'tour_id' => $data['tour_id'] ?? null,
            'icon' => $data['icon'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'status' => $data['status'] ?? 'draft',
            'created_by' => $auth->id,
            'updated_by' => $auth->id,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        if (Schema::hasColumn('guidance_articles', 'title_en')) {
            $insert['title_en'] = $data['title_en'] ?? null;
            $insert['summary_en'] = $data['summary_en'] ?? null;
            $insert['content_en'] = $data['content_en'] ?? null;
            $insert['tips_en'] = isset($tipsEn) ? (is_string($tipsEn) ? $tipsEn : json_encode($tipsEn, JSON_UNESCAPED_UNICODE)) : null;
            $insert['module'] = $data['module'] ?? 'shared';
            $insert['version'] = (int) ($data['version'] ?? 1);
            $insert['tour_version'] = (int) ($data['tour_version'] ?? 1);
        }

        $id = DB::table('guidance_articles')->insertGetId($insert);

        return self::getBySlugOrId($auth, $id);
    }

    public static function update(AuthContext $auth, int $id, array $data): array
    {
        self::assertCanManage($auth);

        $existing = DB::table('guidance_articles')->where('id', $id)->first();
        if (! $existing) {
            throw ApiError::notFound('ARTICLE_NOT_FOUND', 'Guidance article not found');
        }

        if (array_key_exists('overview', $data) && ! array_key_exists('summary', $data)) {
            $data['summary'] = $data['overview'];
        }
        if (array_key_exists('summary', $data) && ! array_key_exists('content', $data) && empty($existing->content)) {
            $data['content'] = $data['summary'];
        }
        if (array_key_exists('quick_tips', $data) && ! array_key_exists('tips', $data)) {
            $data['tips'] = $data['quick_tips'];
        }
        if (array_key_exists('faqs', $data) && ! array_key_exists('faq_items', $data)) {
            $data['faq_items'] = $data['faqs'];
        }
        if (($data['target_role'] ?? null) === 'department_leader') {
            $data['target_role'] = 'leader';
        }

        $updates = ['updated_by' => $auth->id, 'updated_at' => date('Y-m-d H:i:s')];

        $scalarFields = ['title', 'category', 'slug', 'summary', 'content', 'target_role', 'target_screen', 'required_permission', 'tour_id', 'icon', 'sort_order', 'status'];
        if (Schema::hasColumn('guidance_articles', 'title_en')) {
            $scalarFields = array_merge($scalarFields, ['title_en', 'summary_en', 'content_en', 'module', 'version', 'tour_version']);
        }

        foreach ($scalarFields as $f) {
            if (array_key_exists($f, $data)) {
                $updates[$f] = $data[$f];
            }
        }

        // Auto-increment content version on edit if not explicitly supplied
        if (Schema::hasColumn('guidance_articles', 'version') && ! array_key_exists('version', $data)) {
            $updates['version'] = ((int) ($existing->version ?? 1)) + 1;
        }
        if (Schema::hasColumn('guidance_articles', 'tour_version') && ! empty($data['bump_tour_version'])) {
            $updates['tour_version'] = ((int) ($existing->tour_version ?? 1)) + 1;
        }

        if (array_key_exists('steps', $data)) {
            $updates['steps'] = is_string($data['steps']) ? $data['steps'] : json_encode($data['steps'], JSON_UNESCAPED_UNICODE);
        }
        if (array_key_exists('tips', $data)) {
            $updates['tips'] = is_string($data['tips']) ? $data['tips'] : json_encode($data['tips'], JSON_UNESCAPED_UNICODE);
        }
        if (array_key_exists('tips_en', $data) && Schema::hasColumn('guidance_articles', 'tips_en')) {
            $updates['tips_en'] = is_string($data['tips_en']) ? $data['tips_en'] : json_encode($data['tips_en'], JSON_UNESCAPED_UNICODE);
        }
        if (array_key_exists('faq_items', $data)) {
            $updates['faq_items'] = is_string($data['faq_items']) ? $data['faq_items'] : json_encode($data['faq_items'], JSON_UNESCAPED_UNICODE);
        }

        DB::table('guidance_articles')->where('id', $id)->update($updates);

        return self::getBySlugOrId($auth, $id);
    }

    public static function publish(AuthContext $auth, int $id): array
    {
        return self::update($auth, $id, ['status' => 'published']);
    }

    public static function retire(AuthContext $auth, int $id): array
    {
        return self::update($auth, $id, ['status' => 'retired']);
    }

    public static function delete(AuthContext $auth, int $id): void
    {
        self::assertCanManage($auth);
        $deleted = DB::table('guidance_articles')->where('id', $id)->delete();
        if (! $deleted) {
            throw ApiError::notFound('ARTICLE_NOT_FOUND', 'Guidance article not found');
        }
    }

    public static function assertCanManage(AuthContext $auth): void
    {
        if (! $auth->isAdmin && ! $auth->can('guidance.manage') && ! $auth->can('settings.manage')) {
            throw ApiError::forbidden('FORBIDDEN', 'Guidance management permission required');
        }
    }

    private static function formatArticle(object $r): array
    {
        return [
            'id' => (int) $r->id,
            'slug' => $r->slug,
            'category' => $r->category,
            'module' => $r->module ?? 'shared',
            'title' => $r->title,
            'title_en' => $r->title_en ?? null,
            'summary' => $r->summary,
            'summary_en' => $r->summary_en ?? null,
            'content' => $r->content,
            'content_en' => $r->content_en ?? null,
            'target_role' => $r->target_role,
            'target_screen' => $r->target_screen,
            'required_permission' => $r->required_permission,
            'steps' => self::decodeJsonList($r->steps),
            'tips' => self::decodeJsonList($r->tips),
            'tips_en' => self::decodeJsonList($r->tips_en ?? null),
            'faq_items' => self::decodeJsonList($r->faq_items),
            'tour_id' => $r->tour_id,
            'icon' => $r->icon,
            'sort_order' => (int) $r->sort_order,
            'status' => $r->status,
            'version' => (int) ($r->version ?? 1),
            'tour_version' => (int) ($r->tour_version ?? 1),
            'created_at' => $r->created_at,
            'updated_at' => $r->updated_at,
        ];
    }

    private static function decodeJsonList(?string $raw): array
    {
        if (empty($raw)) {
            return [];
        }
        $val = json_decode($raw, true);
        return is_array($val) ? $val : [];
    }
}
