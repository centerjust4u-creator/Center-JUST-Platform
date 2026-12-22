<?php

namespace App\Filament\Resources\VideoAssets\Pages;

use App\Filament\Resources\VideoAssets\VideoAssetResource;
use Filament\Resources\Pages\ListRecords;

class ListVideoAssets extends ListRecords
{
    protected static string $resource = VideoAssetResource::class;
}
