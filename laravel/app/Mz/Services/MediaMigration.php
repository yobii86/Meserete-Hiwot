<?php

namespace App\Mz\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent media migration engine for audio (M4A/MP3), images (WebP), and PDF documents (WebP pages).
 *
 * Guarantees one compression per (source identity, compression profile):
 *  - Tracks immutable source_hash (SHA-256), output_hash, and compression_profile.
 *  - Excludes completed conversions and known compressed outputs from source discovery.
 *  - Uses atomic claim tokens (worker_token) to prevent concurrent workers from double-processing.
 *  - Writes outputs atomically via temporary files and verifies non-empty output before marking completed.
 */
class MediaMigration
{
    public static function profileFor(string $mediaType, string $convertedFormat, int $bitrate = 128): string
    {
        return match ($mediaType) {
            'image' => 'webp_q85_v1',
            'pdf' => 'webp_pages_150dpi_q85_v1',
            'audio' => $convertedFormat . '_' . $bitrate . 'k_v1',
            default => $convertedFormat . '_v1',
        };
    }

    /**
     * Discover unconverted media items into `media_conversions`.
     * Never resets completed, skipped, or active-processing items back to pending.
     */
    public static function scan(array $options = []): array
    {
        $discovered = ['audio' => 0, 'image' => 0, 'pdf' => 0];
        $targetAudioFormat = strtolower($options['audio_format'] ?? 'm4a');
        if ($targetAudioFormat !== 'mp3' && $targetAudioFormat !== 'm4a') {
            $targetAudioFormat = 'm4a';
        }
        $audioBitrate = (int) ($options['audio_bitrate'] ?? 128);
        if ($audioBitrate < 64 || $audioBitrate > 320) {
            $audioBitrate = 128;
        }
        $force = ! empty($options['force']) || ! empty($options['rescan']);

        // 1. Scan Audio: mezmurs (audio_path)
        $mezmurs = DB::table('mezmurs')
            ->whereNull('deleted_at')
            ->whereNotNull('audio_path')
            ->where('audio_path', '!=', '')
            ->get(['id', 'audio_path']);

        $audioProfile = self::profileFor('audio', $targetAudioFormat, $audioBitrate);
        foreach ($mezmurs as $m) {
            $path = $m->audio_path;
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if ($ext === $targetAudioFormat && ! $force) {
                continue;
            }
            if (self::discoverSource([
                'media_type' => 'audio',
                'entity_type' => 'mezmur',
                'entity_id' => $m->id,
                'source_column' => 'audio_path',
                'original_path' => $path,
                'original_format' => $ext ?: 'audio',
                'converted_format' => $targetAudioFormat,
                'compression_profile' => $audioProfile,
            ], $force)) {
                $discovered['audio']++;
            }
        }

        // 2. Scan Images across all relevant tables
        $imageProfile = self::profileFor('image', 'webp');
        $imageSources = [
            ['table' => 'mezmurs', 'entity_type' => 'mezmur', 'col' => 'cover_image', 'soft_delete' => true],
            ['table' => 'items', 'entity_type' => 'item', 'col' => 'image', 'soft_delete' => true],
            ['table' => 'edu_magazines', 'entity_type' => 'edu_magazine', 'col' => 'cover_image', 'soft_delete' => true],
            ['table' => 'users', 'entity_type' => 'user', 'col' => 'profile_image', 'soft_delete' => true],
            ['table' => 'categories', 'entity_type' => 'category', 'col' => 'image', 'soft_delete' => false],
        ];
        if (Schema::hasTable('books')) {
            $imageSources[] = ['table' => 'books', 'entity_type' => 'book', 'col' => 'image', 'soft_delete' => true];
        }

        foreach ($imageSources as $src) {
            if (! Schema::hasTable($src['table'])) {
                continue;
            }
            $q = DB::table($src['table'])->whereNotNull($src['col'])->where($src['col'], '!=', '');
            if ($src['soft_delete']) {
                $q->whereNull('deleted_at');
            }
            foreach ($q->get(['id', $src['col']]) as $row) {
                $path = $row->{$src['col']};
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                if (! in_array($ext, ['jpg', 'jpeg', 'png', 'gif'], true)) {
                    continue;
                }
                if (self::discoverSource([
                    'media_type' => 'image',
                    'entity_type' => $src['entity_type'],
                    'entity_id' => $row->id,
                    'source_column' => $src['col'],
                    'original_path' => $path,
                    'original_format' => $ext,
                    'converted_format' => 'webp',
                    'compression_profile' => $imageProfile,
                ], $force)) {
                    $discovered['image']++;
                }
            }
        }

        // 3. Scan PDFs: items / books / edu_magazines
        $pdfProfile = self::profileFor('pdf', 'webp_pages');
        $pdfSources = [
            ['table' => 'items', 'entity_type' => 'item', 'col' => 'file_path', 'size_col' => 'file_size', 'where' => ['kind' => 'digital']],
            ['table' => 'edu_magazines', 'entity_type' => 'edu_magazine', 'col' => 'pdf_path', 'size_col' => 'pdf_size', 'where' => []],
        ];
        if (Schema::hasTable('books')) {
            $pdfSources[] = ['table' => 'books', 'entity_type' => 'book', 'col' => 'file_path', 'size_col' => 'file_size', 'where' => ['kind' => 'digital']];
        }

        foreach ($pdfSources as $src) {
            if (! Schema::hasTable($src['table'])) {
                continue;
            }
            $q = DB::table($src['table'])
                ->whereNull('deleted_at')
                ->whereNotNull($src['col'])
                ->where($src['col'], '!=', '');
            foreach ($src['where'] as $k => $v) {
                $q->where($k, $v);
            }
            foreach ($q->get(['id', $src['col'], $src['size_col']]) as $row) {
                $path = $row->{$src['col']};
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                if ($ext !== 'pdf') {
                    continue;
                }
                if (self::discoverSource([
                    'media_type' => 'pdf',
                    'entity_type' => $src['entity_type'],
                    'entity_id' => $row->id,
                    'source_column' => $src['col'],
                    'original_path' => $path,
                    'original_format' => 'pdf',
                    'converted_format' => 'webp_pages',
                    'compression_profile' => $pdfProfile,
                    'fallback_size' => (int) ($row->{$src['size_col']} ?? 0),
                ], $force)) {
                    $discovered['pdf']++;
                }
            }
        }

        return [
            'audio' => $discovered['audio'],
            'image' => $discovered['image'],
            'pdf' => $discovered['pdf'],
            'total' => array_sum($discovered),
        ];
    }

    /**
     * Idempotently register a source file for conversion if not already completed/output.
     * Returns true if a pending item was newly inserted or re-queued due to missing output.
     */
    private static function discoverSource(array $meta, bool $force): bool
    {
        $path = $meta['original_path'];
        $format = $meta['converted_format'];
        $profile = $meta['compression_profile'];

        // 1. Never treat a known compressed output as a new original source file
        $isKnownOutput = DB::table('media_conversions')
            ->where('converted_path', $path)
            ->where('status', 'completed')
            ->where('original_path', '!=', $path)
            ->exists();
        if ($isKnownOutput) {
            return false;
        }

        $abs = self::resolveSafe($path);
        if (! $abs || ! is_file($abs)) {
            return false;
        }

        $size = (int) (filesize($abs) ?: ($meta['fallback_size'] ?? 0));
        $sourceHash = @hash_file('sha256', $abs) ?: null;
        $hasHashCols = Schema::hasColumn('media_conversions', 'source_hash');

        // 2. Check existing record by unique key (original_path, converted_format)
        $existing = DB::table('media_conversions')
            ->where('original_path', $path)
            ->where('converted_format', $format)
            ->first();

        // 3. Also check by (source_hash, compression_profile) to prevent duplicate work across moved/copied paths
        if (! $existing && $sourceHash && $hasHashCols) {
            $existingByHash = DB::table('media_conversions')
                ->where('source_hash', $sourceHash)
                ->where('compression_profile', $profile)
                ->where('status', 'completed')
                ->first();
            if ($existingByHash && self::isOutputValid($existingByHash)) {
                return false;
            }
        }

        if ($existing) {
            if ($existing->status === 'completed') {
                // Only re-queue if output is genuinely missing/corrupted or explicit force_reencode with changed profile
                if (self::isOutputValid($existing)) {
                    if ($hasHashCols && empty($existing->source_hash) && $sourceHash) {
                        DB::table('media_conversions')->where('id', $existing->id)->update([
                            'source_hash' => $sourceHash,
                            'compression_profile' => $profile,
                            'updated_at' => now(),
                        ]);
                    }
                    return false;
                }
                // Output is missing or corrupted on disk: allow safe recovery
                DB::table('media_conversions')->where('id', $existing->id)->update([
                    'status' => 'pending',
                    'error_message' => 'Previously completed output missing/corrupted; queued for recovery',
                    'updated_at' => now(),
                ]);
                return true;
            }

            if (in_array($existing->status, ['pending', 'processing', 'skipped'], true)) {
                // Do not clobber pending/processing/skipped items on scan
                return false;
            }

            if ($existing->status === 'failed') {
                if (! $force) {
                    return false;
                }
                DB::table('media_conversions')->where('id', $existing->id)->update([
                    'status' => 'pending',
                    'updated_at' => now(),
                ]);
                return true;
            }
        }

        $now = now();
        $row = [
            'media_type' => $meta['media_type'],
            'entity_type' => $meta['entity_type'],
            'entity_id' => $meta['entity_id'],
            'source_column' => $meta['source_column'],
            'original_path' => $path,
            'original_format' => $meta['original_format'],
            'original_size' => $size,
            'converted_format' => $format,
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ];
        if ($hasHashCols) {
            $row['source_hash'] = $sourceHash;
            $row['compression_profile'] = $profile;
        }

        DB::table('media_conversions')->insertOrIgnore($row);
        return true;
    }

    /**
     * Verify that a completed conversion's output still exists and is non-empty.
     */
    private static function isOutputValid(object $row): bool
    {
        if (empty($row->converted_path)) {
            return false;
        }
        if ($row->media_type === 'pdf') {
            if (Schema::hasTable('pdf_document_pages')) {
                $pageCount = DB::table('pdf_document_pages')
                    ->where('original_pdf_path', $row->original_path)
                    ->where('status', 'completed')
                    ->count();
                if ($pageCount > 0) {
                    return true;
                }
            }
            $dir = self::resolveSafe($row->converted_path);
            return $dir && is_dir($dir) && count(glob($dir . '/*.webp') ?: []) > 0;
        }
        $outAbs = self::resolveSafe($row->converted_path);
        return $outAbs && is_file($outAbs) && filesize($outAbs) > 0;
    }

    /**
     * Get aggregate statistics on media conversions and storage savings.
     */
    public static function summary(): array
    {
        $statusCounts = DB::table('media_conversions')
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $typeCounts = DB::table('media_conversions')
            ->select('media_type', 'status', DB::raw('count(*) as count'))
            ->groupBy('media_type', 'status')
            ->get();

        $totals = DB::table('media_conversions')
            ->where('status', 'completed')
            ->selectRaw('COALESCE(SUM(original_size), 0) as orig_sum, COALESCE(SUM(converted_size), 0) as conv_sum')
            ->first();

        $origBytes = (int) ($totals->orig_sum ?? 0);
        $convBytes = (int) ($totals->conv_sum ?? 0);
        $savedBytes = max(0, $origBytes - $convBytes);
        $savingsPct = $origBytes > 0 ? round(($savedBytes / $origBytes) * 100, 1) : 0.0;

        return [
            'total_items' => array_sum($statusCounts),
            'pending' => (int) ($statusCounts['pending'] ?? 0),
            'processing' => (int) ($statusCounts['processing'] ?? 0),
            'completed' => (int) ($statusCounts['completed'] ?? 0),
            'failed' => (int) ($statusCounts['failed'] ?? 0),
            'skipped' => (int) ($statusCounts['skipped'] ?? 0),
            'counts' => [
                'pending' => (int) ($statusCounts['pending'] ?? 0),
                'processing' => (int) ($statusCounts['processing'] ?? 0),
                'completed' => (int) ($statusCounts['completed'] ?? 0),
                'failed' => (int) ($statusCounts['failed'] ?? 0),
                'skipped' => (int) ($statusCounts['skipped'] ?? 0),
                'total' => array_sum($statusCounts),
            ],
            'types' => $typeCounts->groupBy('media_type')->map(fn ($g) => $g->pluck('count', 'status'))->toArray(),
            'by_type' => $typeCounts->groupBy('media_type')->map(fn ($g) => $g->pluck('count', 'status')),
            'storage' => [
                'original_bytes' => $origBytes,
                'converted_bytes' => $convBytes,
                'saved_bytes' => $savedBytes,
                'bytes_saved' => $savedBytes,
                'savings_percent' => $savingsPct,
            ],
        ];
    }

    /**
     * Run a batch of conversions with atomic concurrency claiming.
     */
    public static function runBatch(array $options = []): array
    {
        $type = $options['type'] ?? 'all';
        $dryRun = ! empty($options['dry_run']);
        $limit = min(50, max(1, (int) ($options['limit'] ?? 10)));
        if ($type === 'audio' && ! $dryRun && $limit > 2) {
            $limit = 2;
        }
        $force = ! empty($options['force']);
        $targetAudioFormat = strtolower($options['audio_format'] ?? 'm4a');
        if ($targetAudioFormat !== 'mp3' && $targetAudioFormat !== 'm4a') {
            $targetAudioFormat = 'm4a';
        }
        $audioBitrate = (int) ($options['audio_bitrate'] ?? 128);
        if ($audioBitrate < 64 || $audioBitrate > 320) {
            $audioBitrate = 128;
        }

        $query = DB::table('media_conversions')
            ->where(function ($q) use ($force) {
                $q->where('status', 'pending');
                if ($force) {
                    $q->orWhere('status', 'failed');
                }
            });

        if ($type !== 'all' && in_array($type, ['audio', 'image', 'pdf'], true)) {
            $query->where('media_type', $type);
        }

        $items = $query->orderBy('id', 'asc')->limit($limit)->get();
        $results = [];

        foreach ($items as $item) {
            $results[] = self::processItem($item, $dryRun, [
                'audio_format' => $targetAudioFormat,
                'audio_bitrate' => $audioBitrate,
                'force' => $force,
            ]);
        }

        return [
            'processed' => count($results),
            'dry_run' => $dryRun,
            'items' => $results,
            'summary' => self::summary(),
        ];
    }

    /**
     * Process a single media conversion record with atomic worker claiming.
     */
    private static function processItem(object $item, bool $dryRun, array $options = []): array
    {
        $sourceAbs = self::resolveSafe($item->original_path);
        if (! $sourceAbs || ! is_file($sourceAbs)) {
            if (! $dryRun) {
                DB::table('media_conversions')->where('id', $item->id)->update([
                    'status' => 'skipped',
                    'error_message' => 'Source file not found on disk: ' . $item->original_path,
                    'updated_at' => now(),
                ]);
            }
            return [
                'id' => $item->id,
                'path' => $item->original_path,
                'status' => 'skipped',
                'error' => 'Source file not found on disk',
            ];
        }

        if ($dryRun) {
            $origSize = filesize($sourceAbs);
            $estSize = match ($item->media_type) {
                'image' => (int) ($origSize * 0.65),
                'audio' => min($origSize, (int) ($origSize * 0.6)),
                'pdf' => $origSize,
                default => $origSize,
            };
            return [
                'id' => $item->id,
                'media_type' => $item->media_type,
                'path' => $item->original_path,
                'status' => 'simulated',
                'original_size' => $origSize,
                'estimated_size' => $estSize,
            ];
        }

        // Atomic worker claim: prevent two concurrent workers from processing the same row
        $allowedStatuses = ! empty($options['force']) ? ['pending', 'failed'] : ['pending'];
        $token = bin2hex(random_bytes(16));
        $claimUpdate = [
            'status' => 'processing',
            'started_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('media_conversions', 'worker_token')) {
            $claimUpdate['worker_token'] = $token;
        }
        $claimed = DB::table('media_conversions')
            ->where('id', $item->id)
            ->whereIn('status', $allowedStatuses)
            ->update($claimUpdate);

        if ($claimed === 0) {
            return [
                'id' => $item->id,
                'path' => $item->original_path,
                'status' => 'already_claimed',
            ];
        }

        try {
            return match ($item->media_type) {
                'image' => self::processImage($item, $sourceAbs),
                'audio' => self::processAudio($item, $sourceAbs, $options),
                'pdf' => self::processPdf($item, $sourceAbs),
                default => throw new \RuntimeException('Unsupported media type: ' . $item->media_type),
            };
        } catch (\Throwable $e) {
            Log::error('Media conversion failed for item ' . $item->id, ['error' => $e->getMessage()]);
            $failUp = [
                'status' => 'failed',
                'error_message' => substr($e->getMessage(), 0, 500),
                'retry_count' => DB::raw('retry_count + 1'),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('media_conversions', 'worker_token')) {
                $failUp['worker_token'] = null;
            }
            DB::table('media_conversions')->where('id', $item->id)->update($failUp);
            return [
                'id' => $item->id,
                'path' => $item->original_path,
                'status' => 'failed',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Process image -> WebP conversion atomically and update DB.
     */
    private static function processImage(object $item, string $sourceAbs): array
    {
        $pathInfo = pathinfo($item->original_path);
        $newRel = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '.webp';
        $newAbs = Storage::resolveInside($newRel);
        $tmpAbs = dirname($newAbs) . DIRECTORY_SEPARATOR . $pathInfo['filename'] . '.tmp.' . str_replace('.', '', uniqid('', true)) . '.webp';

        $res = MediaProcessing::convertToWebp($sourceAbs, $tmpAbs, 85);
        if (! $res['success'] || ! is_file($tmpAbs) || filesize($tmpAbs) === 0) {
            if (is_file($tmpAbs)) {
                @unlink($tmpAbs);
            }
            throw new \RuntimeException($res['error'] ?? 'WebP conversion failed');
        }
        if (! @rename($tmpAbs, $newAbs)) {
            @unlink($tmpAbs);
            throw new \RuntimeException('Failed to atomically move converted WebP file into place');
        }

        $now = now();
        $origSize = (int) filesize($sourceAbs);
        $convSize = (int) filesize($newAbs);
        $sourceHash = @hash_file('sha256', $sourceAbs) ?: null;
        $outputHash = @hash_file('sha256', $newAbs) ?: null;

        $table = match ($item->entity_type) {
            'mezmur' => 'mezmurs',
            'item' => 'items',
            'book' => 'books',
            'edu_magazine' => 'edu_magazines',
            'user' => 'users',
            'category' => 'categories',
            default => null,
        };

        DB::transaction(function () use ($item, $table, $newRel, $origSize, $convSize, $sourceHash, $outputHash, $now) {
            if ($table && $item->source_column && $item->entity_id && Schema::hasTable($table)) {
                DB::table($table)->where('id', $item->entity_id)->update([
                    $item->source_column => $newRel,
                    'updated_at' => $now,
                ]);
            }

            $up = [
                'converted_path' => $newRel,
                'converted_format' => 'webp',
                'original_size' => $origSize,
                'converted_size' => $convSize,
                'status' => 'completed',
                'error_message' => null,
                'completed_at' => $now,
                'updated_at' => $now,
            ];
            if (Schema::hasColumn('media_conversions', 'source_hash')) {
                $up['source_hash'] = $sourceHash;
                $up['output_hash'] = $outputHash;
                $up['compression_profile'] = self::profileFor('image', 'webp');
                $up['worker_token'] = null;
            }
            DB::table('media_conversions')->where('id', $item->id)->update($up);
        });

        return [
            'id' => $item->id,
            'media_type' => 'image',
            'original_path' => $item->original_path,
            'converted_path' => $newRel,
            'original_size' => $origSize,
            'converted_size' => $convSize,
            'status' => 'completed',
        ];
    }

    /**
     * Process audio -> AAC (.m4a) or MP3 conversion atomically and update DB.
     */
    private static function processAudio(object $item, string $sourceAbs, array $options = []): array
    {
        $rowTargetFormat = strtolower((string) ($item->converted_format ?? ''));
        $targetFormat = in_array($rowTargetFormat, ['mp3', 'm4a'], true)
            ? $rowTargetFormat
            : strtolower($options['audio_format'] ?? 'm4a');
        if ($targetFormat !== 'mp3' && $targetFormat !== 'm4a') {
            $targetFormat = 'm4a';
        }
        $bitrate = (int) ($options['audio_bitrate'] ?? 128);
        if ($bitrate < 64 || $bitrate > 320) {
            $bitrate = 128;
        }

        $pathInfo = pathinfo($item->original_path);
        $ext = strtolower($pathInfo['extension'] ?? '');
        $baseRel = $pathInfo['dirname'] . '/' . $pathInfo['filename'];
        $now = now();
        $origSize = (int) filesize($sourceAbs);
        $sourceHash = @hash_file('sha256', $sourceAbs) ?: null;
        $profile = self::profileFor('audio', $targetFormat, $bitrate);

        if ($ext === $targetFormat && empty($options['force_reencode'])) {
            $up = [
                'converted_path' => $item->original_path,
                'converted_format' => $targetFormat,
                'original_size' => $origSize,
                'converted_size' => $origSize,
                'status' => 'completed',
                'error_message' => null,
                'completed_at' => $now,
                'updated_at' => $now,
            ];
            if (Schema::hasColumn('media_conversions', 'source_hash')) {
                $up['source_hash'] = $sourceHash;
                $up['output_hash'] = $sourceHash;
                $up['compression_profile'] = $profile;
                $up['worker_token'] = null;
            }
            DB::table('media_conversions')->where('id', $item->id)->update($up);

            return [
                'id' => $item->id,
                'media_type' => 'audio',
                'original_path' => $item->original_path,
                'converted_path' => $item->original_path,
                'original_size' => $origSize,
                'converted_size' => $origSize,
                'status' => 'completed',
            ];
        }

        $newRel = $baseRel . '.' . $targetFormat;
        $newAbs = Storage::resolveInside($newRel);

        $backupDir = storage_path('app/backups/audio');
        if (! is_dir($backupDir)) {
            @mkdir($backupDir, 0775, true);
        }
        $backupPath = $backupDir . '/' . basename($item->original_path);
        if (! file_exists($backupPath)) {
            @copy($sourceAbs, $backupPath);
        }

        if (is_file($newAbs) && filesize($newAbs) > 0 && empty($options['force_reencode'])) {
            $convSize = (int) filesize($newAbs);
        } else {
            $tmpAbs = dirname($newAbs) . DIRECTORY_SEPARATOR . $pathInfo['filename'] . '.tmp.' . str_replace('.', '', uniqid('', true)) . '.' . $targetFormat;
            $res = MediaProcessing::convertAudio($sourceAbs, $tmpAbs, $targetFormat, $bitrate);
            if (! $res['success'] || ! is_file($tmpAbs) || filesize($tmpAbs) === 0) {
                if (is_file($tmpAbs)) {
                    @unlink($tmpAbs);
                }
                throw new \RuntimeException($res['error'] ?? 'Audio conversion failed or output is empty');
            }
            @rename($tmpAbs, $newAbs);
            $convSize = (int) filesize($newAbs);
        }

        $effectiveFormat = $targetFormat;
        // If conversion created a larger file for voice/amr, keep original file on disk,
        // BUT preserve converted_format = $targetFormat in media_conversions so scan() never loops!
        if ($convSize >= $origSize && in_array($ext, ['3gp', 'amr'], true)) {
            @unlink($newAbs);
            $newRel = $item->original_path;
            $convSize = $origSize;
            $effectiveFormat = $ext;
        }

        $finalAbs = Storage::resolveInside($newRel);
        if (! $finalAbs || ! is_file($finalAbs) || filesize($finalAbs) === 0) {
            throw new \RuntimeException("Final audio file does not exist on disk at {$newRel}");
        }
        $outputHash = @hash_file('sha256', $finalAbs) ?: null;

        DB::transaction(function () use ($item, $newRel, $targetFormat, $effectiveFormat, $convSize, $origSize, $sourceHash, $outputHash, $profile, $now) {
            if ($item->entity_type === 'mezmur' && $item->entity_id) {
                $mime = match ($effectiveFormat) {
                    'm4a' => 'audio/mp4',
                    'mp3' => 'audio/mpeg',
                    '3gp' => 'audio/3gpp',
                    'amr' => 'audio/amr',
                    default => 'audio/mpeg',
                };
                DB::table('mezmurs')->where('id', $item->entity_id)->update([
                    'audio_path' => $newRel,
                    'audio_mime' => $mime,
                    'audio_size' => $convSize,
                    'content_version' => DB::raw('content_version + 1'),
                    'updated_at' => $now,
                ]);
            }

            $up = [
                'converted_path' => $newRel,
                'converted_format' => $targetFormat,
                'original_size' => $origSize,
                'converted_size' => $convSize,
                'status' => 'completed',
                'error_message' => null,
                'completed_at' => $now,
                'updated_at' => $now,
            ];
            if (Schema::hasColumn('media_conversions', 'source_hash')) {
                $up['source_hash'] = $sourceHash;
                $up['output_hash'] = $outputHash;
                $up['compression_profile'] = $profile;
                $up['worker_token'] = null;
            }
            DB::table('media_conversions')->where('id', $item->id)->update($up);
        });

        return [
            'id' => $item->id,
            'media_type' => 'audio',
            'original_path' => $item->original_path,
            'converted_path' => $newRel,
            'original_size' => $origSize,
            'converted_size' => $convSize,
            'status' => 'completed',
        ];
    }

    /**
     * Process PDF -> multi-page WebP rendering.
     */
    private static function processPdf(object $item, string $sourceAbs): array
    {
        $folder = match ($item->entity_type) {
            'item', 'book' => 'pdf_pages/book_' . $item->entity_id,
            'edu_magazine' => 'images/magazines/pages_' . $item->entity_id,
            default => 'pdf_pages/doc_' . $item->id,
        };

        $visibility = ($item->entity_type === 'edu_magazine') ? 'public' : 'private';

        $pages = MediaProcessing::renderPdfPagesToWebp(
            $sourceAbs,
            $folder,
            $visibility,
            150,
            85,
            $item->entity_type,
            $item->entity_id
        );
        if (empty($pages)) {
            throw new \RuntimeException('PDF rendering produced 0 pages');
        }

        $now = now();
        $origSize = (int) filesize($sourceAbs);
        $convSize = array_sum(array_column($pages, 'file_size'));
        $sourceHash = @hash_file('sha256', $sourceAbs) ?: null;
        $outputHash = hash('sha256', json_encode(array_column($pages, 'webp_path')));

        $up = [
            'converted_path' => $visibility . '/' . $folder,
            'converted_format' => 'webp_pages',
            'original_size' => $origSize,
            'converted_size' => $convSize,
            'status' => 'completed',
            'error_message' => null,
            'completed_at' => $now,
            'updated_at' => $now,
        ];
        if (Schema::hasColumn('media_conversions', 'source_hash')) {
            $up['source_hash'] = $sourceHash;
            $up['output_hash'] = $outputHash;
            $up['compression_profile'] = self::profileFor('pdf', 'webp_pages');
            $up['worker_token'] = null;
        }
        DB::table('media_conversions')->where('id', $item->id)->update($up);

        return [
            'id' => $item->id,
            'media_type' => 'pdf',
            'original_path' => $item->original_path,
            'page_count' => count($pages),
            'original_size' => $origSize,
            'converted_size' => $convSize,
            'status' => 'completed',
        ];
    }

    /**
     * Retry failed conversions (or mark permanently missing source files as skipped).
     */
    public static function retryFailed(): int
    {
        $failed = DB::table('media_conversions')->where('status', 'failed')->get();
        $requeued = 0;

        foreach ($failed as $f) {
            $abs = self::resolveSafe($f->original_path);
            if (! $abs || ! is_file($abs)) {
                DB::table('media_conversions')->where('id', $f->id)->update([
                    'status' => 'skipped',
                    'error_message' => 'Source file not found on disk: ' . $f->original_path,
                    'updated_at' => now(),
                ]);
                continue;
            }
            DB::table('media_conversions')->where('id', $f->id)->update([
                'status' => 'pending',
                'error_message' => null,
                'updated_at' => now(),
            ]);
            $requeued++;
        }

        return $requeued;
    }

    /**
     * List conversions with filtering and pagination.
     */
    public static function list(array $f, array $page): array
    {
        $qb = DB::table('media_conversions')->orderByDesc('id');
        if (! empty($f['status'])) {
            $qb->where('status', $f['status']);
        }
        if (! empty($f['media_type'])) {
            $qb->where('media_type', $f['media_type']);
        }
        if (! empty($f['q'])) {
            $q = trim((string) $f['q']);
            $qb->where('original_path', 'like', "%{$q}%");
        }

        return \App\Mz\Support\Page::paginate($qb, $page);
    }

    private static function resolveSafe(string $rel): ?string
    {
        try {
            return Storage::resolveInside($rel);
        } catch (\Throwable) {
            return null;
        }
    }
}
