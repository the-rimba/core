<?php

use App\Filament\Admin\AdminPanelProvider;
use App\Filament\Lobby\LobbyPanelProvider;
use App\Filament\Staff\StaffPanelProvider;
use App\Filament\Team\TeamPanelProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    LobbyPanelProvider::class,
    StaffPanelProvider::class,
    TeamPanelProvider::class,
];
