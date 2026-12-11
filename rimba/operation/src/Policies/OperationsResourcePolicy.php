<?php

namespace Rimba\Operation\Policies;

use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Rimba\Operation\Enums\ActionVerb;
use Rimba\Operation\Enums\Isa95Resource;
use Rimba\Operation\Models\PersonQualification;

class OperationsResourcePolicy
{
    public function __construct(private ?Isa95Resource $defaultResource = null) {}

    public function resolveResource(Model|string $modelOrClass): Isa95Resource
    {
        $class = is_object($modelOrClass) ? $modelOrClass::class : $modelOrClass;

        $anchors = config('operations-core.anchors', []);
        $code = array_search($class, $anchors, true);

        if ($code === false) {
            $additional = config('operations-core.additional_policy_models', []);
            $code = $additional[$class] ?? false;
        }

        if ($code === false) {
            throw new InvalidArgumentException("No ISA-95 resource mapped for model [{$class}].");
        }

        return Isa95Resource::from($code);
    }

    public function authorizeAction(
        Authorizable&Authenticatable $user,
        ActionVerb $verb,
        Isa95Resource $resource,
        ?Model $anchor = null
    ): bool {
        $permission = "{$verb->value}.{$resource->value}";

        if (! method_exists($user, 'can') || ! $user->can($permission)) {
            return false;
        }

        // Execution or operation against a specific target requires an active qualification
        if (in_array($verb, [ActionVerb::Execute, ActionVerb::Operate], true)) {
            if ($anchor === null) {
                return false;
            }

            return PersonQualification::query()
                ->whereHas('person', fn ($query) => $query->where('user_id', $user->getAuthIdentifier()))
                ->where(function ($query) {
                    $query->whereNull('valid_until')
                        ->orWhere('valid_until', '>=', today());
                })
                ->where('qualifiable_type', $anchor->getMorphClass())
                ->where('qualifiable_id', $anchor->getKey())
                ->exists();
        }

        return true;
    }

    public function viewAny(Authorizable&Authenticatable $user): bool
    {
        return $this->defaultResource !== null
            && $this->authorizeAction($user, ActionVerb::View, $this->defaultResource);
    }

    public function view(Authorizable&Authenticatable $user, Model $model): bool
    {
        return $this->authorizeAction($user, ActionVerb::View, $this->resolveResource($model), $model);
    }

    public function create(Authorizable&Authenticatable $user): bool
    {
        return $this->defaultResource !== null
            && $this->authorizeAction($user, ActionVerb::Author, $this->defaultResource);
    }

    public function update(Authorizable&Authenticatable $user, Model $model): bool
    {
        return $this->authorizeAction($user, ActionVerb::Author, $this->resolveResource($model), $model);
    }

    public function delete(Authorizable&Authenticatable $user, Model $model): bool
    {
        return $this->authorizeAction($user, ActionVerb::Administer, $this->resolveResource($model), $model);
    }

    public function execute(Authorizable&Authenticatable $user, Model $model): bool
    {
        return $this->authorizeAction($user, ActionVerb::Execute, $this->resolveResource($model), $model);
    }

    public function operate(Authorizable&Authenticatable $user, Model $model): bool
    {
        return $this->authorizeAction($user, ActionVerb::Operate, $this->resolveResource($model), $model);
    }

    public function verify(Authorizable&Authenticatable $user, Model $model): bool
    {
        return $this->authorizeAction($user, ActionVerb::Verify, $this->resolveResource($model), $model);
    }

    public function approve(Authorizable&Authenticatable $user, Model $model): bool
    {
        return $this->authorizeAction($user, ActionVerb::Approve, $this->resolveResource($model), $model);
    }
}
