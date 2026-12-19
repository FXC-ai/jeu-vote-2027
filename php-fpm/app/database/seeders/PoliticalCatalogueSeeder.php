<?php

namespace Database\Seeders;

use App\Models\Candidate;
use App\Models\GeneralTheme;
use App\Models\Party;
use App\Models\Proposal;
use App\Models\ProposalRating;
use App\Models\QuestionnaireSample;
use App\Models\Theme;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;


class PoliticalCatalogueSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $partiesCandidates = ['Bleu' => 'Baleine', 'Rouge' => 'Lenine', 'Verts' => 'Hulo'];
        $candidates = [];
        foreach ($partiesCandidates as $party => $candidate) {
            $currentParty = Party::factory()->create(['name' => $party]);
            $currentCandidate = Candidate::factory()->create(
                [
                    'party_id' => $currentParty,
                    'first_name' => $candidate,
                ]
            );
            $candidates[] = $currentCandidate;
            // Proposal::factory(10)->create("candidate_id" =>)

        }

        $user = User::factory()->create(
            [
                'name' => 'fcoindre',
                'login' => 'fcoindre',
                'password' => 'password',
                'remember_token' => null,
            ]
        );

        $user2 = User::factory()->create(
            [
                'name' => 'hpotter',
                'login' => 'hpotter',
                'password' => 'password',
                'remember_token' => null,
            ]
        );

        $catalogue = [
            'Finances publiques' => [
                'Économies & hausses de dépenses',
                'Dette & déficit',
                'Fiscalité',
                'Secteur bancaire & finance',
            ],
            'Intérieur & Justice' => [
                'Immigration',
                'Justice & pénitentiaire',
                'Lutte contre le narcotrafic',
                'Sécurité intérieure',
                'Outre-mer',
            ],
            'Social & Solidarité' => [
                'Allocations & prestations sociales',
                'Santé',
                'Culture',
                'Logement',
                'Transports',
            ],
            'Travail & Retraites' => [
                'Emploi & travail',
                'Système de retraite',
                'Industrie & relocalisation',
                'Entreprises',
            ],
            'Environnement' => ['Énergie', 'Écologie', 'Agriculture'],
            'Europe & international' => ['Affaires étrangères & diplomatie', 'Union Européenne'],
            'Gouvernance & République' => [
                'Démocratie, élections & pouvoir législatif',
                'Égalité, laïcité & droits individuels',
                'Numérique & IA',
                'Recherche & science',
            ],
            'Réformes de l’État' => ['Administrations & opérateurs', 'Fonction publique'],
            'Éducation & Jeunesse' => ['Services de la petite enfance', 'Éducation nationale', 'Enseignement supérieur'],
            'Défense' => ['Défense & armées'],
        ];

        $sampleMembers = array_fill(0, 10, []);
        $generalThemeSortOrder = 0;

        foreach ($catalogue as $generalThemeName => $themes) {
            $generalThemeSortOrder++;
            $generalTheme = GeneralTheme::query()->updateOrCreate(
                ['slug' => Str::slug($generalThemeName)],
                ['name' => $generalThemeName, 'sort_order' => $generalThemeSortOrder, 'is_active' => true],
            );

            foreach ($themes as $themeOrder => $themeName) {
                $currentTheme = Theme::query()->updateOrCreate(
                    ['slug' => Str::slug($themeName)],
                    [
                        'general_theme_id' => $generalTheme->id,
                        'name' => $themeName,
                        'sort_order' => $themeOrder + 1,
                        'is_active' => true,
                    ],
                );

                foreach ($candidates as $candidateIndex => $candidate) {
                    $proposals = Proposal::factory(10)->create(
                        [
                            'candidate_id' => $candidate,
                            'theme_id' => $currentTheme,
                        ]
                    );

                    foreach ($proposals as $index => $proposal) {
                        if (
                            ($themeOrder === $index % count($themes) && $candidateIndex === ($generalThemeSortOrder + $index) % count($candidates))
                            // || ($generalTheme->slug == "finances-publiques")

                        ) {
                            $sampleMembers[$index][] = $proposal->id;
                        }
                    }
                }
            }
        }

        foreach ($sampleMembers as $index => $members) {
            $sample = QuestionnaireSample::factory()->create(['name' => 'Échantillon ' . ($index + 1)]);
            $sample->proposals()->attach($members);
            foreach ($members as $idProposal) {
                ProposalRating::factory()->create(
                    [
                        'proposal_id' => $idProposal,
                        'user_id' => $user->id,
                        'score' => Arr::random([-3, -2, -1, 0, 1, 2, 3]),
                        'locked_at' => "2026-12-18 22:29:25"

                    ]
                );
                ProposalRating::factory()->create(
                    [
                        'proposal_id' => $idProposal,
                        'user_id' => $user2->id,
                        'score' => Arr::random([-3, -2, -1, 0, 1, 2, 3]),
                        'locked_at' => "2026-12-18 22:29:25"

                    ]
                );
            }
        }

        $themesOfFirstGreatTheme = GeneralTheme::query()->first()->themes;
        foreach ($themesOfFirstGreatTheme as $theme) {
            foreach ($theme->proposals as $proposal) {
                if (ProposalRating::get()->where('user_id', $user->id)->where('proposal_id', $proposal->id)->count() === 0) {
                    Log::channel("mylog")->debug("PoliticalCatalogueSeeder", [ProposalRating::get()->where('user_id', $user->id)->where('proposal_id', $proposal->id)]);
                    ProposalRating::factory()->create(
                        [
                            'proposal_id' => $proposal->id,
                            'user_id' => $user->id,
                            'score' => Arr::random([-2, -1, 0, 1, 2, 3]),
                            'locked_at' => "2026-12-18 22:29:25"
                        ]
                    );
                    ProposalRating::factory()->create(
                        [
                            'proposal_id' => $proposal->id,
                            'user_id' => $user2->id,
                            'score' => Arr::random([-3, -2, -1, 0, 1, 2]),
                            'locked_at' => "2026-12-18 22:29:25"
                        ]
                    );
                }
            }
        }
    }
}
