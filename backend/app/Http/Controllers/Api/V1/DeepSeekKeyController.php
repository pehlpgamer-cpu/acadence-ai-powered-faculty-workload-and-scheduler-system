<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Permissions\V1\Abilities;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class DeepSeekKeyController
{
    private const array METADATA = ['id', 'label', 'updated_at'];

    public function collection(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->owned($request)->orderBy('label')->orderBy('id')->get(self::METADATA)])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): JsonResponse
    {
        $this->owned($request);
        $input = $this->attributes($request, creating: true);
        $id = (string) Str::uuid();
        DB::table('deepseek_keys')->insert([
            ...$input, 'id' => $id, 'user_id' => $request->user()->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return response()->json(['data' => $this->owned($request)->where('id', $id)->first(self::METADATA)], 201);
    }

    public function update(Request $request, string $key): JsonResponse
    {
        $owned = $this->owned($request)->where('id', $key);
        abort_unless($owned->exists(), 404);
        $input = $this->attributes($request, creating: false);
        abort_unless($owned->update([...$input, 'updated_at' => now()]), 404);

        return response()->json(['data' => $owned->first(self::METADATA)]);
    }

    public function destroy(Request $request, string $key): JsonResponse
    {
        abort_unless($this->owned($request)->where('id', $key)->delete(), 404);

        return response()->json(null, 204);
    }

    private function owned(Request $request): Builder
    {
        Gate::authorize(Abilities::SCHEDULE_GENERATION_RUN);

        return DB::table('deepseek_keys')->where('user_id', $request->user()->id);
    }

    private function attributes(Request $request, bool $creating): array
    {
        $input = $request->validate([
            'label' => ['required', 'string', 'max:80'],
            'api_key' => [...($creating ? [] : ['sometimes']), 'required', 'string', 'max:512', 'regex:/^[!-~]+$/D'],
        ]);
        $attributes = ['label' => $input['label']];
        if (isset($input['api_key'])) {
            if (blank(config('app.key'))) {
                throw ValidationException::withMessages(['api_key' => 'Set a Laravel APP_KEY before saving a DeepSeek key.']);
            }
            $attributes['encrypted_key'] = Crypt::encryptString($input['api_key']);
        }

        return $attributes;
    }
}
