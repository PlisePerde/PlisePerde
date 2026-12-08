<?php

declare(strict_types=1);

namespace App\Filament\Resources\Materials\Pages;

use App\Filament\Resources\Materials\MaterialResource;
use App\Models\Material;
use App\Services\Inventory\MaterialIntake;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

final class CreateMaterial extends CreateRecord
{
    #[\Override]
    protected static string $resource = MaterialResource::class;

    /**
     * Every material gets its single stock row in the same transaction, empty until a movement fills it (SIP-01).
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(MaterialIntake::class)->create(function () use ($data): Material {
            $record = parent::handleRecordCreation($data);
            assert($record instanceof Material);

            return $record;
        });
    }
}
