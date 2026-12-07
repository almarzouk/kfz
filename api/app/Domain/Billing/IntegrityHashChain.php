<?php

namespace App\Domain\Billing;

use App\Domain\Billing\Exceptions\BillingDocumentException;
use App\Models\BillingDocument;
use App\Models\Company;
use Illuminate\Support\Collection;

final class IntegrityHashChain
{
    public function __construct(private readonly BillingSnapshotBuilder $snapshotBuilder) {}

    public function previousHash(Company $company): string
    {
        $hash = BillingDocument::query()
            ->where('company_id', $company->id)
            ->whereNotNull('integrity_hash')
            ->orderByDesc('finalized_at')
            ->orderByDesc('created_at')
            ->value('integrity_hash');

        return is_string($hash) ? $hash : '';
    }

    public function compute(BillingDocument $document, string $previousHash): string
    {
        $payload = json_encode(
            $this->snapshotBuilder->canonicalPayload($document),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );

        return hash('sha256', $previousHash.$payload);
    }

    /**
     * @return array{valid: bool, checked: int, broken_at: string|null}
     */
    public function verifyCompany(Company $company): array
    {
        /** @var Collection<int, BillingDocument> $documents */
        $documents = BillingDocument::query()
            ->where('company_id', $company->id)
            ->whereNotNull('integrity_hash')
            ->orderBy('finalized_at')
            ->orderBy('created_at')
            ->with('items')
            ->get();

        $previousHash = '';
        $checked = 0;

        foreach ($documents as $document) {
            $expected = $this->compute($document, $previousHash);

            if (! hash_equals($expected, (string) $document->integrity_hash)) {
                return [
                    'valid' => false,
                    'checked' => $checked,
                    'broken_at' => (string) $document->number,
                ];
            }

            $previousHash = (string) $document->integrity_hash;
            $checked++;
        }

        return [
            'valid' => true,
            'checked' => $checked,
            'broken_at' => null,
        ];
    }

    public function verifyCompanyOrFail(Company $company): int
    {
        $result = $this->verifyCompany($company);

        if (! $result['valid']) {
            throw BillingDocumentException::integrityChainBroken((string) $result['broken_at']);
        }

        return $result['checked'];
    }
}
