<?php

declare(strict_types=1);

namespace Capell\Address\Support;

use Capell\Address\Models\Address;
use Capell\Admin\Support\SiteScope;
use Capell\Core\Contracts\Permissions\UserAccess;
use Capell\Core\Models\Site;
use Capell\Core\Support\TableName;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class AddressSiteScope
{
    /**
     * @template TModel of Address
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function applyForCurrentActor(Builder $query): Builder
    {
        $actor = auth()->user();

        if (! $actor instanceof Authenticatable || SiteScope::isGlobalActor($actor)) {
            return $query;
        }

        $assignedSiteIds = resolve(UserAccess::class)->assignedSiteIds($actor);

        if ($assignedSiteIds->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(fn (Builder $addressQuery): Builder => $addressQuery
            ->whereHas('sites', fn (Builder $siteQuery): Builder => $siteQuery->whereIn(TableName::resolve('sites') . '.id', $assignedSiteIds))
            ->orWhere(fn (Builder $ownQuery): Builder => $ownQuery
                ->whereNull('site_id')
                ->where('created_by', $actor->getAuthIdentifier())));
    }

    public static function actorCanUseAddress(Authenticatable $actor, Address $address): bool
    {
        if (SiteScope::isGlobalActor($actor)) {
            return true;
        }

        $assignedSiteIds = resolve(UserAccess::class)->assignedSiteIds($actor);

        if ($assignedSiteIds->isEmpty()) {
            return false;
        }

        // Until a site uses it, a new address belongs to the person who made it.
        if ($address->site_id === null && $address->created_by !== null && $address->created_by === $actor->getAuthIdentifier()) {
            return true;
        }

        if ($address->relationLoaded('sites')) {
            $sites = $address->getRelation('sites');

            return $sites instanceof Collection
                && $sites->contains(fn (Site $site): bool => $assignedSiteIds->contains((int) $site->getKey()));
        }

        return $address->sites()
            ->whereIn(TableName::resolve('sites') . '.id', $assignedSiteIds)
            ->exists();
    }
}
