<?php

namespace App\Services;

use App\Models\Quotation;
use App\Models\QuotationGuest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QuotationGuestService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Quotation $quotation, array $data, ?UploadedFile $document): QuotationGuest
    {
        $documentPath = $this->storeDocument($document, $quotation);

        try {
            return DB::transaction(function () use ($quotation, $data, $documentPath): QuotationGuest {
                return $quotation->guests()->create($this->guestData($data, $documentPath));
            });
        } catch (\Throwable $exception) {
            $this->deleteDocument($documentPath);

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(QuotationGuest $guest, array $data, ?UploadedFile $document): QuotationGuest
    {
        $previousPath = (string) ($guest->id_document_path ?? '');
        $newPath = $document !== null
            ? $this->storeDocument($document, $guest->quotation)
            : null;

        try {
            DB::transaction(function () use ($guest, $data, $newPath): void {
                $guest->update($this->guestData($data, $newPath));
            });
        } catch (\Throwable $exception) {
            if ($newPath !== null) {
                $this->deleteDocument($newPath);
            }

            throw $exception;
        }

        if ($newPath !== null && $previousPath !== '' && $previousPath !== $newPath) {
            $this->deleteDocument($previousPath);
        }

        return $guest->refresh();
    }

    public function delete(QuotationGuest $guest): void
    {
        $documentPath = (string) ($guest->id_document_path ?? '');

        DB::transaction(function () use ($guest): void {
            $guest->delete();
        });

        if ($documentPath !== '') {
            $this->deleteDocument($documentPath);
        }
    }

    public function documentResponse(QuotationGuest $guest): BinaryFileResponse
    {
        $path = (string) ($guest->id_document_path ?? '');
        $disk = Storage::disk('local');

        if ($path === '' || ! $disk->exists($path)) {
            abort(404, 'Identity document not found.');
        }

        $mimeType = $disk->mimeType($path) ?: 'application/octet-stream';

        $response = response()->file($disk->path($path), [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);

        $response->setPrivate();
        $response->setMaxAge(0);
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function guestData(array $data, ?string $documentPath = null): array
    {
        $payload = Arr::only($data, [
            'guest_name',
            'mandarin_name',
            'gender',
            'guest_type',
            'contact',
            'id_type',
            'id_number',
        ]);

        $payload['mandarin_name'] = $payload['mandarin_name'] ?? null;
        $payload['contact'] = $payload['contact'] ?? null;

        if ($documentPath !== null) {
            $payload['id_document_path'] = $documentPath;
        }

        return $payload;
    }

    private function storeDocument(?UploadedFile $file, Quotation $quotation): string
    {
        if (! $file) {
            throw new \InvalidArgumentException('The identity document is required.');
        }

        $directory = 'quotation-guests/' . (int) $quotation->id;
        $extension = strtolower((string) $file->extension());
        $filename = Str::uuid()->toString() . ($extension !== '' ? '.' . $extension : '');

        $path = $file->storeAs($directory, $filename, 'local');

        if (! is_string($path) || $path === '') {
            throw new \RuntimeException('The identity document could not be stored.');
        }

        return $path;
    }

    private function deleteDocument(?string $path): void
    {
        $path = trim((string) $path);
        if ($path === '') {
            return;
        }

        Storage::disk('local')->delete($path);
    }
}
