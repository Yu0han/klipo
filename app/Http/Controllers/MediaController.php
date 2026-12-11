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
            return $this->failed($e);
        }

        return response()->json([
            ...$info,
            'platform_label' => Platform::label($info['platform']),
        ]);
    }

    private function failed(DownloadFailed $e): JsonResponse
    {
        return response()->json(array_filter([
            'message' => $e->getMessage(),
            'detail' => config('app.debug') ? $e->detail : null,
        ]), 422);
    }

    public function download(MediaRequest $request): Response
    {
        $format = $request->input('format', 'mp4');

        try {
            $resolution = $format === 'mp4' && $request->filled('resolution') ? $request->integer('resolution') : null;
            $path = $this->downloader->download($request->string('url'), $format, $resolution);
        } catch (DownloadFailed $e) {
            return $this->failed($e);
        }

        $name = Str::of(pathinfo($path, PATHINFO_FILENAME))->limit(80, '')->slug('_')->whenEmpty(fn () => Str::of('klipo'));

        return response()
            ->download($path, "{$name}.{$format}", ['Content-Type' => $format === 'mp3' ? 'audio/mpeg' : 'video/mp4'])
            ->deleteFileAfterSend();
    }
}
