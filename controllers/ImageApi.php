<?php namespace PixelVault\Publishing\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use PixelVault\Publishing\Classes\MemberAuth;
use PixelVault\Publishing\Classes\UploadToken;
use PixelVault\Publishing\Models\Image;
use PixelVault\Publishing\Models\ImageFile;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ImageApi
{
    public function unmatched(Request $request): JsonResponse
    {
        $allowed = [];
        foreach (Route::getRoutes() as $route) {
            if ($route->getName() !== 'pixelvault.api.unmatched' &&
                str_starts_with($route->getName() ?? '', 'pixelvault.api.') &&
                $route->matches($request, false)) {
                $allowed = array_merge($allowed, $route->methods());
            }
        }

        if ($allowed) {
            return response()->json(['message' => 'Method not allowed.'], 405)
                ->header('Allow', implode(', ', array_unique($allowed)));
        }

        return response()->json(['message' => 'API route not found.'], 404);
    }

    public function latest(Request $request): JsonResponse
    {
        return $this->gallery($request, $this->published()->orderByDesc('published_at'));
    }

    public function byMember(Request $request, string $member): JsonResponse
    {
        return $this->gallery($request, $this->published()->where('member_id', $member)->orderByDesc('published_at'));
    }

    public function mine(Request $request): JsonResponse
    {
        return $this->gallery($request, $this->memberImages());
    }

    public function show(string $image): JsonResponse
    {
        return response()->json(['data' => $this->present($this->published()->findOrFail($image))]);
    }

    public function file(string $image): Response
    {
        return $this->imageResponse($this->published()->findOrFail($image));
    }

    public function showMine(string $image): JsonResponse
    {
        $record = $this->memberImages()->findOrFail($image);

        return response()->json(['data' => $this->present($record)]);
    }

    public function myFile(string $image): Response
    {
        return $this->imageResponse($this->memberImages()->findOrFail($image));
    }

    private function imageResponse(Image $image): Response
    {
        $attachment = $image->image_file;
        abort_unless($attachment && is_file($attachment->getLocalPath()), 404, 'Image file not found.');

        $response = $attachment->output();
        $response->headers->set('Content-Type', $attachment->content_type);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    public function me(Request $request): JsonResponse
    {
        $member = MemberAuth::user();

        return response()->json(['data' => [
            'id' => $member->id,
            'name' => $member->name,
            'email' => $member->email,
            'bio' => $member->bio,
            'csrf_token' => $request->session()->token(),
        ]]);
    }

    public function uploadToken(Request $request, UploadToken $tokens): JsonResponse
    {
        return response()->json(['data' => [
            'token' => $tokens->issue($request),
            'expires_in' => UploadToken::LIFETIME_SECONDS,
        ]]);
    }

    public function store(Request $request, UploadToken $tokens): JsonResponse
    {
        if (!$tokens->permits($request)) {
            return response()->json(['message' => 'A valid upload token is required.'], 403);
        }

        $data = $request->validate($this->rules() + ['image' => ['required', 'file', 'max:2048']]);
        unset($data['image']);

        $image = new Image($data + ['status' => 'published']);
        $image->member_id = MemberAuth::id();
        $attachment = new ImageFile;
        $attachment->is_public = false;

        try {
            $attachment->fromPost($request->file('image'));
            DB::transaction(function () use ($image, $attachment) {
                $image->image_file = $attachment;
                $image->save();
            });
        } catch (Throwable $error) {
            if ($attachment->disk_name) {
                $attachment->getDisk()->delete($attachment->getDiskPath());
            }
            throw $error;
        }

        $image->refresh();

        return response()->json(['data' => $this->present($image)], 201)
            ->header('Location', route('pixelvault.api.images.show', $image->id, false));
    }

    public function update(Request $request, string $image): JsonResponse
    {
        $updated = DB::transaction(function () use ($request, $image) {
            $record = $this->owned($image);
            $record->fill($request->validate($this->rules($request->isMethod('PATCH')) + ['image' => ['prohibited']]));
            $record->save();

            return $record;
        });

        return response()->json(['data' => $this->present($updated)]);
    }

    public function destroy(string $image): Response
    {
        DB::transaction(fn () => $this->owned($image)->delete());

        return response()->noContent();
    }

    private function owned(string $id): Image
    {
        return $this->memberImages()->lockForUpdate()->findOrFail($id);
    }

    private function memberImages(): Builder
    {
        return Image::where('member_id', MemberAuth::id());
    }

    private function published(): Builder
    {
        return Image::where('status', 'published')->whereNotNull('published_at');
    }

    private function gallery(Request $request, Builder $query): JsonResponse
    {
        $request->validate(['page' => 'sometimes|integer|min:1|max:100000']);
        $page = $query->with('member')->orderByDesc('id')->simplePaginate(24);

        return response()->json([
            'data' => array_map($this->present(...), $page->items()),
            'meta' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'has_more' => $page->hasMorePages()],
        ]);
    }

    private function present(Image $image): array
    {
        return [
            'id' => $image->id,
            'title' => $image->title,
            'description' => $image->description,
            'filter' => $image->filter,
            'status' => $image->status,
            'author' => $image->member ? ['id' => $image->member->id, 'name' => $image->member->name] : null,
            'published_at' => $image->published_at?->toIso8601String(),
            'created_at' => $image->created_at?->toIso8601String(),
            'updated_at' => $image->updated_at?->toIso8601String(),
            'file_url' => $image->status === 'published'
                ? route('pixelvault.api.images.file', $image->id, false)
                : null,
        ];
    }

    private function rules(bool $partial = false): array
    {
        return [
            'title' => [$partial ? 'sometimes' : 'required', 'required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:3000'],
            'filter' => [$partial ? 'sometimes' : 'required', 'required', Rule::in(array_keys(Image::FILTERS))],
            'status' => ['sometimes', 'required', Rule::in(array_keys(Image::STATUSES))],
            'member_id' => ['prohibited'],
            'owner_id' => ['prohibited'],
        ];
    }
}

