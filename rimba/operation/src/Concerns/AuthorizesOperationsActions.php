<?php

namespace Rimba\Operation\Concerns;

use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

trait AuthorizesOperationsActions
{
    protected static function makePolicyAction(string $name, string $ability, string $label, string $icon, string $color = 'primary'): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->visible(fn (Model $record): bool => Gate::allows($ability, $record))
            ->requiresConfirmation();
    }
}
