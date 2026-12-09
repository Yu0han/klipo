<?php

namespace App\Http\Controllers;

use App\Exceptions\DownloadFailed;
use App\Http\Requests\MediaRequest;
use App\Services\MediaDownloader;
use App\Services\Platform;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class MediaController extends Controller
{
    public function __construct(private MediaDownloader $downloader) {}

    public function info(MediaRequest $request): JsonResponse
    {
        try {
            $info = $this->downloader->info($request->string('url'));
        } catch (DownloadFailed $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            ...$info,
            'platform_label' => Platform::label($info['platform']),
        ]);
    }

    public function download(MediaRequest $request): Response
    {
        $format = $request->input('format', 'mp4');

        try {
            $path = $this->downloader->download($request->string('url'), $format);
        } catch (DownloadFailed $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $name = Str::of(pathinfo($path, PATHINFO_FILENAME))->limit(80, '')->slug('_')->whenEmpty(fn () => Str::of('klipo'));

        return response()
            ->download($path, "{$name}.{$format}", ['Content-Type' => $format === 'mp3' ? 'audio/mpeg' : 'video/mp4'])
            ->deleteFileAfterSend();
    }
}
