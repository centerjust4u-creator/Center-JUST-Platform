<?php

namespace App\Http\Controllers;

use App\Models\Instructor;
use App\Models\Lecture;
use App\Models\Material;
use App\Models\Payment;
use App\Models\PaymentProof;
use App\Models\VideoAgreement;
use App\Models\VideoAsset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/** The only way out for private files. Every request is checked again, so an address given to someone else opens nothing. */
class LearningFileController extends Controller
{
    /**
     * The most video sent in one answer. The player asks for the next part by itself. Short answers keep the
     * server free for other students, because one long answer would occupy it for the whole lecture.
     */
    private const VIDEO_PART = 4 * 1024 * 1024;

    public function video(Request $request, Lecture $lecture): Response
    {
        Gate::authorize('view', $lecture);
        abort_unless((bool) $lecture->video?->isReady(), 404);
        // Opened by itself, outside our player, the video would show no name and could be saved from the browser's menu.
        abort_if(in_array($request->headers->get('Sec-Fetch-Dest'), ['document', 'iframe'], true), 403);
        abort_if(Gate::denies('manageContent', $lecture->course) && VideoAgreement::isMissingFor($request->user()->student), 403);

        if (preg_match('/^bytes=(\d+)-(\d*)$/', (string) $request->headers->get('Range'), $range)) {
            $last = $range[1] + self::VIDEO_PART - 1;
            $request->headers->set('Range', 'bytes='.$range[1].'-'.($range[2] === '' ? $last : min($last, (int) $range[2])));
        }

        return $this->file($lecture->video->path, VideoAsset::TYPES[pathinfo($lecture->video->path, PATHINFO_EXTENSION)]);
    }

    public function view(Material $material): Response
    {
        Gate::authorize('view', $material);
        abort_unless($material->canBeViewed(), 404);

        $response = $this->file($material->path, Material::TYPES[$material->type()])
            ->setContentDisposition('inline', $material->file_name, 'file.'.$material->type());
        // The browser's own PDF reader does not work under the strict rules of our pages. PDF and pictures only, so nothing can run.
        $response->headers->set('Content-Security-Policy', "frame-ancestors 'none'");

        return $response;
    }

    public function download(Material $material): Response
    {
        Gate::authorize('download', $material);

        return $this->file($material->path, Material::TYPES[$material->type()])
            ->setContentDisposition('attachment', $material->file_name, 'file.'.$material->type());
    }

    /** A payment receipt, for the student who sent it and for financial staff. */
    public function receipt(Payment $payment): Response
    {
        Gate::authorize('view', $payment);
        $proof = $payment->proof ?? abort(404);

        $response = $this->file($proof->path, PaymentProof::TYPES[$proof->type()])
            ->setContentDisposition('inline', $proof->file_name, 'receipt.'.$proof->type());
        $response->headers->set('Content-Security-Policy', "frame-ancestors 'none'");

        return $response;
    }

    public function photo(Instructor $instructor): Response
    {
        abort_unless($instructor->photo_path && ($instructor->is_published || Gate::allows('view', $instructor)), 404);

        return $this->file($instructor->photo_path, Storage::disk('uploads')->mimeType($instructor->photo_path))
            ->setCache(['private' => true, 'max_age' => 86400]);
    }

    private function file(string $path, string $type): BinaryFileResponse
    {
        abort_unless(Storage::disk('uploads')->exists($path), 404);

        return response()->file(Storage::disk('uploads')->path($path), ['Content-Type' => $type, 'Cache-Control' => 'private, no-store'])->setPrivate();
    }
}
