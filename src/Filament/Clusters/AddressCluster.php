<?php

declare(strict_types=1);

namespace Capell\Address\Filament\Clusters;

use BackedEnum;
use Capell\Admin\Enums\NavigationGroupEnum;
use Filament\Clusters\Cluster;
use Filament\Support\Icons\Heroicon;
use Override;

/**
 * Groups the package's screens behind one sidebar item; its screens appear as
 * the cluster's sub-navigation.
 */
final class AddressCluster extends Cluster
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?string $slug = 'address';

    // Core silences the inherited flag on every contributed page; a cluster is the sidebar entry, so it keeps its own.
    protected static bool $shouldRegisterNavigation = true;

    /**
     * A cluster has no screen of its own: let in only someone who can open one of its screens, so others get a 403
     * rather than an empty page.
     */
    #[Override]
    public static function canAccess(): bool
    {
        return self::canAccessClusteredComponents();
    }

    #[Override]
    public static function getNavigationLabel(): string
    {
        return (string) __('capell-address::cluster.label');
    }

    #[Override]
    public static function getClusterBreadcrumb(): string
    {
        return (string) __('capell-address::cluster.label');
    }

    #[Override]
    public static function getNavigationGroup(): NavigationGroupEnum
    {
        return NavigationGroupEnum::Settings;
    }

    /** @return array{section: string, about: string} how Capell's Settings screen lists this screen */
    public static function settingsScreen(): array
    {
        return ['section' => 'content', 'about' => (string) __('capell-address::cluster.settings_screen_about')];
    }
}
