<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use Studeo\Cms\Actions\CreatePageAction;
use Studeo\Cms\Cms;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\CreatePageInput;
use Studeo\Cms\Data\TimelineBlockData;
use Studeo\Cms\Enums\TimelineEmphasis;
use Studeo\Cms\Services\CmsContentBridge;
use Studeo\Cms\Services\Widgets\TimelineBlockDefinition;
use Studeo\Cms\Tests\Support\AllowAllCmsAuthorizer;
use Studeo\Cms\Tests\Support\AllowAllContentAuthorizer;
use Studeo\Content\Actions\PromoteDraftAction;
use Studeo\Content\Actions\StartDraftAction;
use Studeo\Content\Actions\UpdateBlockAction;
use Studeo\Content\Contracts\ContentAuthorizer;
use Studeo\Content\Data\PromoteDraftInput;
use Studeo\Content\Data\StartDraftInput;
use Studeo\Content\Data\UpdateBlockInput;
use Studeo\Content\DocumentBlueprint;
use Studeo\Content\Enums\DocumentState;
use Studeo\Content\Models\Block;
use Studeo\Content\Services\BlockTypeRegistry;
use Studeo\Content\Services\BlueprintRegistry;

beforeEach(function (): void {
    app()->bind(CmsAuthorizer::class, AllowAllCmsAuthorizer::class);
    app()->bind(ContentAuthorizer::class, AllowAllContentAuthorizer::class);
});

it('auto-registers the timeline block definition into studeo/content BlockTypeRegistry', function (): void {
    $registry = app(BlockTypeRegistry::class);

    expect($registry->has('timeline'))->toBeTrue()
        ->and($registry->get('timeline'))->toBeInstanceOf(TimelineBlockDefinition::class);
});

it('validates timeline payloads and rejects bars exceeding 100 percent width or empty columns', function (): void {
    $definition = app(TimelineBlockDefinition::class);

    expect(fn () => $definition->validatePayload([
        'columns' => ['M1-4'],
        'rows' => [
            ['label' => 'Permitting', 'start_pct' => 70, 'length_pct' => 35],
        ],
    ]))->toThrow(ValidationException::class);

    expect(fn () => $definition->validatePayload([
        'columns' => ['M1-4'],
        'rows' => [
            ['label' => 'Permitting', 'start_pct' => 10, 'length_pct' => 0],
        ],
    ]))->toThrow(ValidationException::class);

    expect(fn () => $definition->validatePayload([
        'columns' => [],
    ]))->toThrow(ValidationException::class);

    expect(fn () => $definition->validatePayload([
        'columns' => ['M1-4'],
        'rows' => [
            ['label' => 'Permitting', 'start_pct' => 10, 'length_pct' => 20, 'emphasis' => 'urgent'],
        ],
    ]))->toThrow(ValidationException::class);
});

it('round-trips timeline widget blocks through blueprint sync, draft cloning, editing, and promotion', function (): void {
    $blueprint = DocumentBlueprint::make('fluxnrg.landing')
        ->section('approach', function ($section): void {
            $section->article('schedule_wrap', function ($article): void {
                $article->block('timeline', 'schedule', [
                    'title' => 'Indicative development schedule',
                    'subtitle' => '12-16 months to EPC readiness.',
                    'first_column_label' => 'Workstream',
                    'columns' => ['Month 1-4', '5-8', '9-12', '13-16'],
                    'rows' => [
                        ['label' => 'Site & diligence', 'start_pct' => 0, 'length_pct' => 36, 'emphasis' => 'normal'],
                        ['label' => 'Permitting', 'start_pct' => 14, 'length_pct' => 74, 'emphasis' => 'critical'],
                    ],
                ]);
            });
        });

    app(BlueprintRegistry::class)->register($blueprint);

    $page = app(CreatePageAction::class)(CreatePageInput::fromValidated([
        'title' => 'FluxNRG',
        'slug' => 'home',
        'is_home' => true,
        'status' => 'published',
        'blueprint_key' => 'fluxnrg.landing',
    ]), 'actor-1');

    $bridge = app(CmsContentBridge::class);
    $bridge->ensurePageDocument($page, 'actor-1', DocumentState::Published);

    $publishedView = $bridge->publishedPageView($page);
    $publishedBlock = $publishedView?->block('approach.schedule_wrap.schedule');
    expect($publishedBlock)->not->toBeNull();

    $publishedPayload = $publishedBlock !== null && is_array($publishedBlock->payload) ? $publishedBlock->payload : [];
    $publishedTimeline = TimelineBlockData::fromArray($publishedPayload);
    expect($publishedTimeline->title)->toBe('Indicative development schedule')
        ->and($publishedTimeline->columns)->toBe(['Month 1-4', '5-8', '9-12', '13-16'])
        ->and($publishedTimeline->rows)->toHaveCount(2)
        ->and($publishedTimeline->rows[1]->emphasis)->toBe(TimelineEmphasis::Critical);

    $draft = app(StartDraftAction::class)(StartDraftInput::fromValidated([
        'documentable_type' => Cms::pageMorphAlias(),
        'documentable_id' => (string) $page->id,
    ]), 'actor-1');

    $draftBlock = Block::query()
        ->whereHas('article.section', static fn ($q) => $q->where('document_id', $draft->id))
        ->where('key', 'schedule')
        ->firstOrFail();

    app(UpdateBlockAction::class)($draftBlock, UpdateBlockInput::fromValidated([
        'payload' => [
            'title' => 'Updated development schedule',
            'subtitle' => 'Accelerated timeline',
            'first_column_label' => 'Phase',
            'columns' => ['Q1', 'Q2', 'Q3', 'Q4'],
            'rows' => [
                ['label' => 'EPC readiness', 'start_pct' => 70, 'length_pct' => 30, 'emphasis' => 'critical'],
            ],
        ],
    ]), 'actor-1');

    $stillPublishedBlock = $bridge->publishedPageView($page)?->block('approach.schedule_wrap.schedule');
    $stillPublishedPayload = $stillPublishedBlock !== null && is_array($stillPublishedBlock->payload) ? $stillPublishedBlock->payload : [];
    $stillPublished = TimelineBlockData::fromArray($stillPublishedPayload);
    expect($stillPublished->rows)->toHaveCount(2);

    app(PromoteDraftAction::class)(PromoteDraftInput::fromValidated([
        'documentable_type' => Cms::pageMorphAlias(),
        'documentable_id' => (string) $page->id,
    ]), 'actor-1');

    $promotedBlock = $bridge->publishedPageView($page)?->block('approach.schedule_wrap.schedule');
    $promotedPayload = $promotedBlock !== null && is_array($promotedBlock->payload) ? $promotedBlock->payload : [];
    $promoted = TimelineBlockData::fromArray($promotedPayload);
    expect($promoted->title)->toBe('Updated development schedule')
        ->and($promoted->columns)->toBe(['Q1', 'Q2', 'Q3', 'Q4'])
        ->and($promoted->rows)->toHaveCount(1)
        ->and($promoted->rows[0]->label)->toBe('EPC readiness')
        ->and($promoted->rows[0]->startPct)->toBe(70.0)
        ->and($promoted->rows[0]->lengthPct)->toBe(30.0);
});
