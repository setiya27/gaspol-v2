<?php

namespace App\Http\Controllers;

use App\Models\DocumentVersion;
use App\Services\DocumentStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function __construct(
        private readonly DocumentStorageService $documentStorageService,
    ) {}

    public function download(Request $request, DocumentVersion $documentVersion): StreamedResponse
    {
        Gate::authorize('download', $documentVersion);

        return $this->documentStorageService->download($documentVersion, $request->user());
    }
}
