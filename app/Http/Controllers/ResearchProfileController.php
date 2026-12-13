<?php

namespace App\Http\Controllers;

use App\Http\Requests\Publication\UpsertResearchProfileRequest;
use App\Models\Participant;
use App\Services\PublicationService;
use Illuminate\Http\RedirectResponse;

class ResearchProfileController extends Controller
{
    public function __construct(
        private readonly PublicationService $publicationService,
    ) {}

    public function upsert(UpsertResearchProfileRequest $request, Participant $participant): RedirectResponse
    {
        $this->publicationService->upsertResearchProfile(
            participant: $participant,
            data: $request->validated(),
            actor: $request->user(),
        );

        return back()->with('success', 'Profil riset dan rencana karya ilmiah berhasil disimpan.');
    }
}
