<?php

namespace App\Http\Controllers;

use App\Enums\VideoStatus;
use App\Models\Lecture;
use App\Models\VideoAsset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Receives a long video in small pieces, so that a lost connection costs one piece and not the whole upload.
 * public/js/video-upload.js sends them.
 */
class VideoUploadController extends Controller
{
    /** Hosting often refuses requests above 8 MB. */
    public const PIECE_BYTES = 5 * 1024 * 1024;

    public function start(Request $request, Lecture $lecture): JsonResponse
    {
        Gate::authorize('update', $lecture);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'size' => ['required', 'integer', 'min:1', 'max:'.VideoAsset::MAX_BYTES],
            'duration' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ]);
        $extension = Str::lower(pathinfo($data['name'], PATHINFO_EXTENSION));
        abort_unless(isset(VideoAsset::TYPES[$extension]), 422);

        $free = disk_free_space(Storage::disk('uploads')->path(''));
        abort_if($free !== false && $free < $data['size'], 507);

        // The same person choosing the same file again goes on where the upload stopped.
        $video = VideoAsset::firstOrCreate([
            'uploaded_by' => $request->user()->getKey(), 'status' => VideoStatus::Uploading,
            'title' => $data['name'], 'size_bytes' => $data['size'],
        ], ['path' => 'videos/'.Str::uuid().'.'.$extension, 'duration_seconds' => $data['duration'] ?? null]);
        if ($video->wasRecentlyCreated) {
            Storage::disk('uploads')->put($video->path, '');
        }

        return response()->json(['id' => $video->getKey(), 'received' => $this->received($video), 'piece' => self::PIECE_BYTES]);
    }

    /** The body is the piece itself. The answer says how much we have, which is where the next piece starts. */
    public function piece(Request $request, VideoAsset $video): JsonResponse
    {
        abort_unless($video->uploaded_by === $request->user()->getKey(), 403);
        $piece = $request->getContent();
        abort_if($piece === '' || strlen($piece) > self::PIECE_BYTES, 413);

        return DB::transaction(function () use ($request, $video, $piece) {
            // Locked, so that a repeated piece cannot be written twice.
            $video = VideoAsset::whereKey($video->getKey())->lockForUpdate()->firstOrFail();
            $received = $this->received($video);
            if ($video->isReady() || $request->integer('from', -1) !== $received || $received + strlen($piece) > $video->size_bytes) {
                return response()->json(['received' => $received, 'ready' => $video->isReady()], $video->isReady() ? 200 : 409);
            }

            $written = file_put_contents(Storage::disk('uploads')->path($video->path), $piece, FILE_APPEND | LOCK_EX);
            abort_if($written !== strlen($piece), 507);
            $received = $this->received($video);

            if ($received === $video->size_bytes) {
                // The name can lie, so the content decides.
                if (! in_array(Storage::disk('uploads')->mimeType($video->path), VideoAsset::TYPES, true)) {
                    $video->delete();

                    return response()->json(['wrong_type' => true], 422);
                }
                $video->update(['status' => VideoStatus::Ready]);
            } else {
                $video->touch();
            }

            return response()->json(['received' => $received, 'ready' => $video->isReady()]);
        });
    }

    private function received(VideoAsset $video): int
    {
        $path = Storage::disk('uploads')->path($video->path);
        clearstatcache(true, $path);

        return (int) @filesize($path);
    }
}
