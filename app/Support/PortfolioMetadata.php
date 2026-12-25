<?php

namespace App\Support;

use App\Models\Project;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final readonly class PortfolioMetadata
{
    private const array PROFILES = [
        'instagram' => 'https://www.instagram.com/nils.truyts/',
        'facebook' => 'https://www.facebook.com/nils.tr',
        'linkedin' => 'https://www.linkedin.com/in/nils-truyts-8981b2252/',
    ];

    private string $home;

    public function __construct(private Setting $settings)
    {
        $this->home = route('home').'/';
    }

    /**
     * @param  LengthAwarePaginator<int, Project>  $projects
     * @param  Collection<int, Service>  $services
     */
    public function portfolio(LengthAwarePaginator $projects, Collection $services, ?string $category): array
    {
        $number = $projects->currentPage();
        $title = $this->settings->brand;
        $description = 'Bekijk de foto’s en video’s van Nils Truyts en ontdek zijn werk als cameraman en monteur.';
        if ($category !== null || $number > 1) {
            $title = ($category ?? 'Portfolio').' | Nils Truyts'.($number > 1 ? ' · Pagina '.$number : '');
            $description = $projects->isEmpty()
                ? 'Er zijn nog geen projecten in deze categorie. Bekijk het andere werk van Nils Truyts.'
                : 'Projecten van Nils Truyts. '.$projects->getCollection()->pluck('title')->join(', ', ' en ').'.';
        }

        $page = $this->page($title, $description, $number === 1 ? $this->home : route('home', ['page' => $number]));
        if ($category !== null) {
            // A filtered view is for browsing. Its project list differs from the canonical page.
            unset($page['schema']);

            return $page;
        }

        $page['schema']['@graph'][] = [
            '@type' => $number === 1 ? 'ProfilePage' : 'CollectionPage',
            '@id' => $page['canonical'].'#pagina',
            'url' => $page['canonical'],
            'name' => $title,
            'inLanguage' => 'nl-BE',
            'isPartOf' => ['@id' => $this->home.'#website'],
            'mainEntity' => ['@id' => $number === 1 ? $this->home.'#over' : $page['canonical'].'#portfolio'],
        ];
        if ($projects->isNotEmpty()) {
            $page['schema']['@graph'][] = [
                '@type' => 'ItemList',
                '@id' => $page['canonical'].'#portfolio',
                'name' => 'Portfolio van Nils Truyts',
                'itemListElement' => $projects->getCollection()->values()->map(fn (Project $item, int $index) => [
                    '@type' => 'ListItem',
                    'position' => $projects->firstItem() + $index,
                    'name' => $item->title,
                    'url' => route('projects.show', $item->slug),
                ])->all(),
            ];
        }
        foreach ($services as $service) {
            $page['schema']['@graph'][] = [
                '@type' => 'Service',
                'name' => $service->title,
                'description' => $service->description,
                'url' => $this->home.'#dienst-'.$service->id,
                'provider' => ['@id' => $this->home.'#over'],
            ];
        }

        return $page;
    }

    public function project(Project $project): array
    {
        $url = route('projects.show', $project->slug);
        $context = $project->status === 'In ontwikkeling'
            ? $project->category.' in ontwikkeling'
            : $project->role;
        $title = $project->title.' | '.$context.' | Nils Truyts';
        $page = $this->page($title, $project->description, $url);
        $cover = $project->coverImage();
        if ($cover) {
            $page['shareImage'] = url($cover);
            $page['shareAlt'] = $project->image
                ? self::imageDescription($project)
                : (collect($project->gallery)->first()['alt'] ?? 'Foto van '.$project->title);
        }
        $page['schema']['@graph'][] = array_filter([
            '@type' => 'CreativeWork',
            '@id' => $url.'#project',
            'url' => $url,
            'name' => $project->title,
            'description' => $project->description,
            'genre' => $project->category,
            'creativeWorkStatus' => $project->status,
            'creditText' => 'Nils Truyts · '.$project->role,
            'contributor' => ['@id' => $this->home.'#over'],
            'image' => $cover ? $page['shareImage'] : null,
        ]);
        $page['schema']['@graph'][] = [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Portfolio', 'item' => $this->home],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $project->title, 'item' => $url],
            ],
        ];

        return $page;
    }

    public function privacy(): array
    {
        $page = $this->page('Privacy | '.$this->settings->brand,
            'Lees hoe Nils Truyts je contactaanvraag bewaart, welke cookies en externe video’s de site gebruikt en hoe je je gegevens kunt laten verwijderen.',
            route('privacy'));
        $page['schema']['@graph'][] = [
            '@type' => 'WebPage',
            'name' => $page['title'],
            'url' => $page['canonical'],
            'inLanguage' => 'nl-BE',
            'isPartOf' => ['@id' => $this->home.'#website'],
        ];

        return $page;
    }

    private function page(string $title, string $description, string $canonical): array
    {
        $person = [
            '@type' => 'Person',
            '@id' => $this->home.'#over',
            'name' => 'Nils Truyts',
            'url' => $this->home,
            'sameAs' => array_values(self::PROFILES),
        ];
        if ($canonical === $this->home) {
            $person['description'] = $this->settings->about;
            $person['email'] = $this->settings->email;
            if ($this->settings->phone) {
                $person['telephone'] = $this->settings->phone;
            }
            if ($this->settings->portrait) {
                $person['image'] = url($this->settings->portrait);
            }
        }

        return [
            'settings' => $this->settings,
            'profiles' => self::PROFILES,
            'title' => $title,
            'preview' => Str::limit(Str::squish($description), 159, '…', preserveWords: true),
            'canonical' => $canonical,
            'shareImage' => url('/images/nils-truyts-portfolio.png'),
            'shareAlt' => 'Nils Truyts Foto/Videografie',
            'schema' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'WebSite',
                        '@id' => $this->home.'#website',
                        'url' => $this->home,
                        'name' => $this->settings->brand,
                        'alternateName' => 'Nils Truyts',
                        'inLanguage' => 'nl-BE',
                        'publisher' => ['@id' => $person['@id']],
                    ],
                    $person,
                ],
            ],
        ];
    }

    private static function imageDescription(Project $project): string
    {
        return match ($project->image) {
            '/images/sport.webp' => 'Sfeerbeeld bij de wedstrijdregistratie van Eendracht Aalst',
            '/images/docu.webp' => 'Sfeerbeeld bij het documentaireconcept over Rode Kruis Ninove',
            '/images/film.webp' => 'Sfeerbeeld bij de filmopleiding van Nils Truyts',
            default => 'Projectbeeld van '.$project->title,
        };
    }
}
