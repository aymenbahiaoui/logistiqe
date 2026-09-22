<?php

namespace App\Http\Controllers;

use App\Enums\DataImportStatus;
use App\Jobs\ProcessDataImport;
use App\Models\DataImport;
use App\Services\Import\DataImportPipeline;
use App\Services\Import\ImportFieldDefinitions;
use App\Services\Plans\QuotaTracker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Drives the import wizard (upload -> mapping -> validation report ->
 * confirm -> progress). All business logic lives in
 * App\Services\Import\DataImportPipeline / RowValidator / ImportWriter and
 * the App\Jobs\ProcessDataImport queued job; this controller only
 * validates input, calls a service, and renders the next Inertia step.
 */
class DataImportController extends Controller
{
    public function __construct(
        private readonly DataImportPipeline $pipeline,
        private readonly QuotaTracker $quotaTracker,
    ) {}

    public function create(): Response
    {
        return Inertia::render('Imports/Create', [
            'types' => ImportFieldDefinitions::types(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Prompt 16 — monthly quantitative limit; existing imports/data are
        // never affected, only whether a NEW import can start this month.
        $quota = $this->quotaTracker->importsCeMois($request->user()->company_id);
        if ($quota->limiteAtteinte()) {
            return redirect()->route('imports.create')->with('error', $quota->message());
        }

        $validated = $request->validate([
            'fichier' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:20480'],
            'type' => ['required', 'string', Rule::in(array_column(ImportFieldDefinitions::types(), 'value'))],
        ]);

        $dataImport = $this->pipeline->storeUpload(
            $validated['fichier'],
            $validated['type'],
            $request->user()->company_id,
            $request->user()->id,
        );

        return redirect()->route('imports.mapping', $dataImport);
    }

    public function mapping(DataImport $dataImport): Response
    {
        return Inertia::render('Imports/Mapping', [
            'dataImport' => $this->present($dataImport),
            ...$this->pipeline->mappingScreenData($dataImport),
        ]);
    }

    public function saveMapping(Request $request, DataImport $dataImport): RedirectResponse
    {
        $validFieldNames = array_column(ImportFieldDefinitions::fields($dataImport->type), 'field');

        $validated = $request->validate([
            'mapping' => ['required', 'array'],
            'mapping.*' => ['nullable', 'string', Rule::in($validFieldNames)],
        ]);

        $this->pipeline->confirmMapping($dataImport, $validated['mapping']);

        return redirect()->route('imports.review', $dataImport);
    }

    public function review(DataImport $dataImport): Response
    {
        return Inertia::render('Imports/Review', [
            'dataImport' => $this->present($dataImport),
        ]);
    }

    public function confirm(DataImport $dataImport): RedirectResponse
    {
        $dataImport->update(['statut' => DataImportStatus::EnCours]);

        ProcessDataImport::dispatch($dataImport->id);

        return redirect()->route('imports.show', $dataImport);
    }

    public function show(DataImport $dataImport): Response
    {
        return Inertia::render('Imports/Progress', [
            'dataImport' => $this->present($dataImport),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(DataImport $dataImport): array
    {
        return [
            'id' => $dataImport->id,
            'type' => $dataImport->type,
            'fichier' => basename($dataImport->fichier),
            'statut' => $dataImport->statut->value,
            'lignes_ok' => $dataImport->lignes_ok,
            'lignes_ko' => $dataImport->lignes_ko,
            'rapport' => $dataImport->rapport,
        ];
    }
}
