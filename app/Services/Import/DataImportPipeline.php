<?php

namespace App\Services\Import;

use App\Enums\DataImportStatus;
use App\Models\DataImport;
use App\Models\ImportColumnMapping;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Orchestrates the upload -> mapping -> validation-report steps of the
 * import wizard (everything before the queued ProcessDataImport job takes
 * over), so DataImportController stays a thin validate/call-service/render
 * layer per CLAUDE.md.
 */
class DataImportPipeline
{
    public function __construct(
        private readonly SpreadsheetReader $reader,
        private readonly ColumnMatcher $matcher,
        private readonly RowValidator $validator,
    ) {}

    public function storeUpload(UploadedFile $file, string $type, int $companyId, int $userId): DataImport
    {
        $path = Storage::disk('local')->putFile('imports', $file);

        return DataImport::create([
            'company_id' => $companyId,
            'user_id' => $userId,
            'fichier' => $path,
            'type' => $type,
            'mapping_colonnes' => [],
            'statut' => DataImportStatus::EnAttente,
        ]);
    }

    /**
     * @return array{headers: array<int, mixed>, previewRows: array<int, array<int, mixed>>, targetFields: array<int, array{field: string, label: string, required: bool}>, suggestedMapping: array<int, string|null>}
     */
    public function mappingScreenData(DataImport $dataImport): array
    {
        $absolutePath = Storage::disk('local')->path($dataImport->fichier);
        $peek = $this->reader->headerAndPreview($absolutePath, 10);
        $fields = ImportFieldDefinitions::fields($dataImport->type);

        if (! empty($dataImport->mapping_colonnes)) {
            // The user already confirmed a mapping for this import (e.g.
            // navigated back from the review screen) — show that instead of
            // recomputing fresh suggestions.
            $suggested = array_fill(0, count($peek['headers']), null);
            foreach ($dataImport->mapping_colonnes as $field => $colIndex) {
                if (array_key_exists($colIndex, $suggested)) {
                    $suggested[$colIndex] = $field;
                }
            }
        } else {
            $remembered = ImportColumnMapping::query()
                ->where('company_id', $dataImport->company_id)
                ->where('type', $dataImport->type)
                ->value('mapping') ?? [];

            $suggested = $this->matcher->suggest($peek['headers'], $fields, $remembered);
        }

        return [
            'headers' => $peek['headers'],
            'previewRows' => $peek['rows'],
            'targetFields' => array_map(
                fn (array $f) => ['field' => $f['field'], 'label' => $f['label'], 'required' => $f['required']],
                $fields
            ),
            'suggestedMapping' => $suggested,
        ];
    }

    /**
     * @param  array<int|string, string|null>  $headerToField  header index => field name (or null/empty to ignore)
     * @return array<string, mixed> the validation report (also persisted onto the DataImport row)
     */
    public function confirmMapping(DataImport $dataImport, array $headerToField): array
    {
        $fields = ImportFieldDefinitions::fields($dataImport->type);
        $requiredFields = array_column(array_filter($fields, fn (array $f) => $f['required']), 'field');

        $fieldToColumn = [];
        foreach ($headerToField as $columnIndex => $field) {
            if ($field !== null && $field !== '') {
                $fieldToColumn[$field] = (int) $columnIndex;
            }
        }

        $missing = array_diff($requiredFields, array_keys($fieldToColumn));
        if ($missing !== []) {
            $labels = array_map(
                fn (array $f) => $f['label'],
                array_filter($fields, fn (array $f) => in_array($f['field'], $missing, true))
            );

            throw ValidationException::withMessages([
                'mapping' => 'Champs obligatoires non associés : '.implode(', ', $labels),
            ]);
        }

        $absolutePath = Storage::disk('local')->path($dataImport->fichier);
        $headers = $this->reader->headerAndPreview($absolutePath, 1)['headers'];

        $remembered = [];
        foreach ($fieldToColumn as $field => $colIndex) {
            if (isset($headers[$colIndex]) && trim((string) $headers[$colIndex]) !== '') {
                $remembered[ColumnMatcher::normalize((string) $headers[$colIndex])] = $field;
            }
        }

        ImportColumnMapping::updateOrCreate(
            ['company_id' => $dataImport->company_id, 'type' => $dataImport->type],
            ['mapping' => $remembered]
        );

        $lookups = $this->validator->buildLookups($dataImport->company_id);
        $report = $this->validator->run(
            $dataImport->type,
            $fieldToColumn,
            $this->reader->rows($absolutePath),
            $lookups
        );

        $dataImport->mapping_colonnes = $fieldToColumn;
        $dataImport->rapport = $report;
        $dataImport->save();

        return $report;
    }
}
