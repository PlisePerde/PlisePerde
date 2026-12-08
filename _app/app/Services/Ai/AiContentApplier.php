<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Enums\AiContentType;
use App\Exceptions\Ai\AiContentException;
use App\Models\AiGeneration;
use App\Models\Category;
use App\Models\Media;
use App\Models\Product;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Content\PageEditor;
use App\Services\Content\PostEditor;
use App\Services\Legal\LegalVersionService;
use App\Services\Media\BulkMediaText;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * The "Apply" step (ICR-59..ICR-61): writes the edited text to its target once, always as a draft (CEV-22): a product or
 * category text waits beside the live description; a blog post, a page and a legal version are never published here; a product or category text that conflicts with the catalog is refused (ICR-64).
 */
final readonly class AiContentApplier
{
    public function __construct(
        private ContentConflictChecker $conflicts,
        private ContentWritingCheck $writing,
        private AiFactsLoader $facts,
        private TextToBlocks $blocks,
        private PostEditor $posts,
        private PageEditor $pages,
        private LegalVersionService $legal,
        private BulkMediaText $mediaText,
        private AuditLogger $audit,
    ) {}

    /**
     * Findings for the text as it stands now; the screen uses the same call to switch "Apply" off.
     *
     * @return array{conflicts: list<array{kind: string, found: string}>, notes: list<array{kind: string, found: string}>}
     */
    public function review(AiGeneration $generation, string $text): array
    {
        $type = $generation->content_type;
        $compared = ! in_array($type, [AiContentType::LegalDraft, AiContentType::AltText], true);
        $facts = $compared ? $this->facts->load($type, $generation->target_id, $generation->locale) : null;
        $review = $this->conflicts->review($type, $text, $facts);
        $cut = array_values(array_filter($generation->warnings ?? [], static fn (array $note): bool => $note['kind'] === AiContentGenerator::TRUNCATED));
        $review['notes'] = [...$cut, ...$review['notes'], ...$this->writing->notes($text, $generation->locale, $facts)];

        return $review;
    }

    /**
     * @return string where the text went, e.g. `post:01J…`
     *
     * @throws AiContentException
     * @throws AuthorizationException
     */
    public function apply(AiGeneration $generation, string $text, User $actor): string
    {
        $text = trim($text);

        if ($text === '') {
            throw AiContentException::emptyAnswer();
        }

        $appliedTo = DB::transaction(function () use ($generation, $text, $actor): string {
            $fresh = AiGeneration::query()->whereKey($generation->id)->lockForUpdate()->firstOrFail();

            if ($fresh->status === AiGeneration::STATUS_APPLIED) {
                throw AiContentException::alreadyApplied();
            }

            if ($this->review($fresh, $text)['conflicts'] !== []) {
                throw AiContentException::conflict();
            }

            $appliedTo = $this->write($fresh, $text, $actor);
            $fresh->update(['output' => $text, 'status' => AiGeneration::STATUS_APPLIED, 'applied_at' => now(), 'applied_to' => $appliedTo]);

            return $appliedTo;
        });

        $generation->refresh();
        $this->audit->record('content', 'ai_applied', 'AI text applied', ['type' => $generation->content_type->value, 'to' => $appliedTo], $generation, $actor);

        return $appliedTo;
    }

    private function write(AiGeneration $generation, string $text, User $actor): string
    {
        return match ($generation->content_type) {
            AiContentType::ProductDescription => $this->product($generation, $text, $actor),
            AiContentType::CategoryText => $this->category($generation, $text, $actor),
            AiContentType::BlogDraft => $this->blogDraft($generation, $text, $actor),
            AiContentType::Faq, AiContentType::Guide => $this->pageDraft($generation, $text, $actor),
            AiContentType::LegalDraft => $this->legalDraft($generation, $text, $actor),
            AiContentType::AltText => $this->altText($generation, $text, $actor),
        };
    }

    private function product(AiGeneration $generation, string $text, User $actor): string
    {
        $this->authorize($actor, 'Update:Product');
        $product = Product::query()->with('translations')->find($generation->target_id) ?? throw AiContentException::targetMissing();
        $translation = $product->translation($generation->locale) ?? throw AiContentException::translationMissing();
        // Kept beside the live text until an editor approves it in the product form (CEV-22).
        $translation->update(['description_draft' => $text, 'ai_drafted_at' => now()]);

        return 'product:'.$product->public_id;
    }

    private function category(AiGeneration $generation, string $text, User $actor): string
    {
        $this->authorize($actor, 'Update:Category');
        $category = Category::query()->with('translations')->find($generation->target_id) ?? throw AiContentException::targetMissing();
        $translation = $category->translation($generation->locale) ?? throw AiContentException::translationMissing();
        $translation->update(['description_draft' => $text, 'ai_drafted_at' => now()]);

        return 'category:'.$category->public_id;
    }

    private function blogDraft(AiGeneration $generation, string $text, User $actor): string
    {
        $this->authorize($actor, 'Create:Post');
        $post = $this->posts->save(null, ['status' => 'draft', 'translations' => [$generation->locale => [
            'title' => (string) $generation->topic, 'is_ready' => false, 'blocks' => $this->blocks->convert($text, $generation->content_type),
        ]]], $actor);
        DB::table('post_translations')->where('post_id', $post->id)->where('locale', $generation->locale)->update(['ai_drafted_at' => now()]);

        return 'post:'.$post->public_id;
    }

    private function pageDraft(AiGeneration $generation, string $text, User $actor): string
    {
        $this->authorize($actor, 'Create:Page');
        $page = $this->pages->save(null, ['kind' => $generation->content_type === AiContentType::Faq ? 'faq' : 'standard', 'status' => 'draft', 'translations' => [$generation->locale => [
            'title' => (string) $generation->topic, 'is_ready' => false, 'blocks' => $this->blocks->convert($text, $generation->content_type),
        ]]], $actor);
        DB::table('page_translations')->where('page_id', $page->id)->where('locale', $generation->locale)->update(['ai_drafted_at' => now()]);

        return 'page:'.$page->public_id;
    }

    private function legalDraft(AiGeneration $generation, string $text, User $actor): string
    {
        $this->authorize($actor, 'Update:LegalDocument');
        // Only to prove the target document and language exist before a draft version is written; the facts themselves are not used here.
        $this->facts->load($generation->content_type, $generation->target_id, $generation->locale);
        $documentId = (int) $generation->target_id;
        $this->legal->createAiDraft($documentId, $generation->locale, $text, $actor->id);

        // The document's own key and the language name the draft; the internal version id never leaves the database (DBC-20).
        return 'legal_draft:'.DB::table('legal_documents')->where('id', $documentId)->value('code_key').':'.$generation->locale;
    }

    private function altText(AiGeneration $generation, string $text, User $actor): string
    {
        $this->authorize($actor, 'Update:Media');
        $media = Media::query()->find($generation->target_id) ?? throw AiContentException::targetMissing();
        $this->mediaText->apply([$media], [$generation->locale => $text], []);

        return 'media:'.$media->uuid;
    }

    /**
     * @throws AuthorizationException
     */
    private function authorize(User $actor, string $permission): void
    {
        if (! $actor->can($permission)) {
            throw new AuthorizationException;
        }
    }
}
