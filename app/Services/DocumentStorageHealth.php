<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Throwable;

final class DocumentStorageHealth
{
    private const DOCUMENT_TABLES = ['bast_evidence', 'asset_disposal_evidence'];

    /** Logical payload size, excluding database indexes/pages and backup overhead. */
    public static function inspect(bool $verify = false): array
    {
        $result = [];
        foreach (self::DOCUMENT_TABLES as $table) {
            $stats = DB::table($table)->selectRaw(
                'COUNT(*) AS total, COALESCE(SUM(size), 0) AS original_bytes, COALESCE(SUM(LENGTH(content)), 0) AS stored_bytes'
            )->first();
            $invalid = 0;
            if ($verify) {
                // Only one payload at a time; do not expose bytes or confidential metadata.
                foreach (DB::table($table)->select('id', 'size', 'sha256', 'content')->lazyById(1) as $row) {
                    $bytes = base64_decode($row->content, true);
                    if ($bytes === false || strlen($bytes) !== (int) $row->size ||
                        !hash_equals($row->sha256, hash('sha256', $bytes))) {
                        $invalid++;
                    }
                }
            }
            $result[] = [
                'table' => $table, 'count' => (int) $stats->total,
                'original_bytes' => (int) $stats->original_bytes,
                'stored_bytes' => (int) $stats->stored_bytes, 'invalid' => $verify ? $invalid : null,
            ];
        }

        $stats = DB::table('bast_deletion_archives')->selectRaw(
            'COUNT(*) AS total, COALESCE(SUM(LENGTH(payload) + LENGTH(document_refs)), 0) AS stored_bytes'
        )->first();
        $invalid = 0;
        if ($verify) {
            foreach (DB::table('bast_deletion_archives')
                ->select('id', 'payload', 'document_refs', 'document_count')->lazyById(1) as $row) {
                try {
                    $payload = json_decode(Crypt::decryptString($row->payload), true, 512, JSON_THROW_ON_ERROR);
                    $refs = json_decode($row->document_refs, true, 512, JSON_THROW_ON_ERROR);
                    $entries = $payload['assets'] ?? null;
                    if (!in_array($payload['schema'] ?? null, [1, 2], true) || !is_array($entries)
                        || !$entries || !is_array($refs) || count($refs) !== (int) $row->document_count) {
                        $invalid++;
                        continue;
                    }
                    $count = 0;
                    foreach ($entries as $entry) {
                        if (!is_array($entry['basts'] ?? null) || !is_array($entry['histories'] ?? null)
                            || !is_string($entry['after'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $entry['after'])) {
                            throw new \UnexpectedValueException('Format arsip tidak valid.');
                        }
                        $count += count($entry['basts']);
                    }
                    if ($count !== (int) $row->document_count) {
                        $invalid++;
                    }
                } catch (Throwable) {
                    $invalid++;
                }
            }
        }
        $result[] = [
            'table' => 'bast_deletion_archives', 'count' => (int) $stats->total,
            'original_bytes' => null, 'stored_bytes' => (int) $stats->stored_bytes,
            'invalid' => $verify ? $invalid : null,
        ];

        return $result;
    }
}
