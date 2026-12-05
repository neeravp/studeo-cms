<?php

declare(strict_types=1);

namespace Studeo\Cms\Services;

use Studeo\Cms\Cms;
use Studeo\Cms\Models\CmsFragment;
use Studeo\Cms\Models\CmsPage;
use Studeo\Content\Actions\CreateDocumentAction;
use Studeo\Content\Actions\DeleteDocumentAction;
use Studeo\Content\Actions\SyncDocumentBlueprintAction;
use Studeo\Content\Data\BlueprintSyncResultData;
use Studeo\Content\Data\CreateDocumentInput;
use Studeo\Content\Data\SyncDocumentBlueprintInput;
use Studeo\Content\DocumentView;
use Studeo\Content\Enums\DocumentState;
use Studeo\Content\Models\Document;
use Studeo\Content\Queries\GetDraftDocumentViewQuery;
use Studeo\Content\Queries\GetPublishedDocumentViewQuery;
use Studeo\Content\Services\BlueprintRegistry;

final class CmsContentBridge
{
    public function __construct(
        private readonly CreateDocumentAction $createDocument,
        private readonly SyncDocumentBlueprintAction $syncBlueprint,
        private readonly DeleteDocumentAction $deleteDocument,
        private readonly GetPublishedDocumentViewQuery $publishedView,
        private readonly GetDraftDocumentViewQuery $draftView,
        private readonly BlueprintRegistry $blueprints,
    ) {}

    public function publishedPageView(CmsPage $page, bool $includeHidden = false): ?DocumentView
    {
        return ($this->publishedView)(Cms::pageMorphAlias(), (string) $page->id, $includeHidden);
    }

    public function draftPageView(CmsPage $page, string $actorId, bool $includeHidden = true): ?DocumentView
    {
        return ($this->draftView)(Cms::pageMorphAlias(), (string) $page->id, $actorId, $includeHidden);
    }

    public function publishedFragmentView(CmsFragment $fragment, bool $includeHidden = false): ?DocumentView
    {
        return ($this->publishedView)(Cms::fragmentMorphAlias(), (string) $fragment->id, $includeHidden);
    }

    public function draftFragmentView(CmsFragment $fragment, string $actorId, bool $includeHidden = true): ?DocumentView
    {
        return ($this->draftView)(Cms::fragmentMorphAlias(), (string) $fragment->id, $actorId, $includeHidden);
    }

    public function ensurePageDocument(
        CmsPage $page,
        string $actorId,
        DocumentState $state = DocumentState::Published,
        bool $syncBlueprint = true,
    ): Document {
        return $this->ensureDocumentForTarget(
            Cms::pageMorphAlias(),
            (string) $page->id,
            $page->blueprint_key,
            $actorId,
            $state,
            $syncBlueprint,
        );
    }

    public function ensureFragmentDocument(
        CmsFragment $fragment,
        string $actorId,
        DocumentState $state = DocumentState::Published,
        bool $syncBlueprint = true,
    ): Document {
        return $this->ensureDocumentForTarget(
            Cms::fragmentMorphAlias(),
            (string) $fragment->id,
            $fragment->blueprint_key,
            $actorId,
            $state,
            $syncBlueprint,
        );
    }

    public function syncBlueprint(Document $document, string $actorId, ?string $blueprintKey = null): BlueprintSyncResultData
    {
        $input = SyncDocumentBlueprintInput::fromValidated([
            'blueprint_key' => $blueprintKey ?? $document->blueprint_key,
        ]);

        return ($this->syncBlueprint)($document, $input, $actorId);
    }

    public function deletePageDocuments(CmsPage $page, string $actorId): void
    {
        $this->deleteDocumentsForTarget(Cms::pageMorphAlias(), (string) $page->id, $actorId);
    }

    public function deleteFragmentDocuments(CmsFragment $fragment, string $actorId): void
    {
        $this->deleteDocumentsForTarget(Cms::fragmentMorphAlias(), (string) $fragment->id, $actorId);
    }

    private function ensureDocumentForTarget(
        string $documentableType,
        string $documentableId,
        ?string $blueprintKey,
        string $actorId,
        DocumentState $state,
        bool $syncBlueprint,
    ): Document {
        $existing = Document::query()
            ->forDocumentable($documentableType, $documentableId)
            ->where('state', $state->value)
            ->first();

        $document = $existing ?? $this->createTargetDocument($documentableType, $documentableId, $blueprintKey, $actorId, $state);

        if ($this->shouldSyncBlueprint($syncBlueprint, $blueprintKey)) {
            /** @var non-empty-string $blueprintKey */
            $this->syncBlueprint($document, $actorId, $blueprintKey);
        }

        return $document;
    }

    private function createTargetDocument(
        string $documentableType,
        string $documentableId,
        ?string $blueprintKey,
        string $actorId,
        DocumentState $state,
    ): Document {
        $input = CreateDocumentInput::fromValidated([
            'documentable_type' => $documentableType,
            'documentable_id' => $documentableId,
            'state' => $state->value,
            'blueprint_key' => $blueprintKey,
        ]);

        return ($this->createDocument)($input, $actorId);
    }

    private function deleteDocumentsForTarget(string $documentableType, string $documentableId, string $actorId): void
    {
        $documents = Document::query()
            ->forDocumentable($documentableType, $documentableId)
            ->get();

        foreach ($documents as $document) {
            ($this->deleteDocument)($document, $actorId);
        }
    }

    private function shouldSyncBlueprint(bool $syncBlueprint, ?string $blueprintKey): bool
    {
        return $syncBlueprint
            && $blueprintKey !== null
            && $blueprintKey !== ''
            && $this->blueprints->has($blueprintKey);
    }
}
