<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Document;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Support\Catalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tenancy agreements, certificates, receipts, letters. Stored privately and
 * only ever sent to someone signed in.
 */
class DocumentController extends Controller
{
    /** Shown in the browser; anything else downloads. */
    private const INLINE = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'category' => ['nullable', Rule::in(array_keys(Catalog::DOCUMENT_CATEGORIES))],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $documents = Document::query()->with(['documentable', 'uploader:id,name'])
            ->when($filters['category'] ?? null, fn ($q, $c) => $q->where('category', $c))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('title', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhere('original_name', 'like', '%'.addcslashes($term, '%_\\').'%')))
            ->latest()->paginate(40)->withQueryString()
            ->through(fn (Document $d) => $d->toListItem() + [
                'categoryLabel' => Catalog::label(Catalog::DOCUMENT_CATEGORIES, $d->category),
                'about' => $this->describe($d->documentable),
                'uploadedBy' => $d->uploader?->name,
            ]);

        return Inertia::render('admin/Documents/Index', [
            'documents' => $documents,
            'filters' => ['category' => $filters['category'] ?? null, 'q' => $filters['q'] ?? ''],
            'categories' => collect(Catalog::DOCUMENT_CATEGORIES)->map(fn ($label, $value) => compact('value', 'label'))->values(),
            'homes' => Lookups::homes(),
            'tenancies' => Lookups::tenancies(includeEnded: true),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:20480', 'mimes:pdf,jpg,jpeg,png,webp,gif,heic,doc,docx,xls,xlsx,odt,ods,csv,txt'],
            'title' => ['nullable', 'string', 'max:200'],
            'category' => ['required', Rule::in(array_keys(Catalog::DOCUMENT_CATEGORIES))],
            'owner_type' => ['nullable', 'in:property,tenancy,tenant,issue,expense,compliance_item'],
            'owner_id' => ['nullable', 'required_with:owner_type', 'integer'],
        ], [
            'file.mimes' => 'Please choose a PDF, a photo, or a Word or Excel file.',
            'file.max' => 'The file must be under 20 MB.',
        ]);

        $owner = $this->owner($data['owner_type'] ?? null, $data['owner_id'] ?? null);
        $file = $request->file('file');

        $document = Document::query()->create([
            'documentable_type' => $owner?->getMorphClass(),
            'documentable_id' => $owner?->getKey(),
            'title' => $data['title'] ?: Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 190, ''),
            'category' => $data['category'],
            'path' => $file->store('documents/'.now()->format('Y/m'), 'local'),
            'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'mime' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);

        Activity::log('document_added', '"'.$document->title.'" uploaded', $owner);
        $this->toast('"'.$document->title.'" saved.');

        return back();
    }

    public function show(Document $document): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($document->path), 404);

        $inline = in_array($document->mime, self::INLINE, true);
        $headers = [
            'Content-Type' => $inline ? $document->mime : 'application/octet-stream',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ];
        if (str_starts_with($document->mime, 'image/')) {
            $headers['Content-Security-Policy'] = "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'";
        }

        return $disk->response($document->path, $document->original_name, $headers, $inline ? 'inline' : 'attachment');
    }

    public function destroy(Document $document): RedirectResponse
    {
        Storage::disk('local')->delete($document->path);
        $title = $document->title;
        $document->delete();
        $this->toast('"'.$title.'" deleted.');

        return back();
    }

    private function owner(?string $type, ?int $id): ?Model
    {
        if (! $type || ! $id) {
            return null;
        }

        $class = Relation::getMorphedModel($type);
        abort_unless($class, 422);

        return $class::query()->findOrFail($id);
    }

    private function describe(?Model $owner): ?string
    {
        return match (true) {
            $owner instanceof Property => $owner->name,
            $owner instanceof Tenancy => $owner->tenant?->fullName().' ('.$owner->placeName().')',
            $owner instanceof Tenant => $owner->fullName(),
            $owner === null => null,
            default => method_exists($owner, 'getAttribute') ? ($owner->getAttribute('reference') ?? $owner->getAttribute('description') ?? $owner->getAttribute('title') ?? class_basename($owner)) : null,
        };
    }
}
