<?php

namespace App\Services;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class IdentityPhoto
{
    public function save(Model $model, ?UploadedFile $photo, bool $remove, string $column, string $directory, Closure $save): void
    {
        $path = $photo?->store($directory, 'local');
        abort_if($photo && ! $path, 500, 'Foto gagal disimpan. Silakan coba kembali.');
        $oldPath = null;
        try {
            DB::transaction(function () use ($model, $path, $remove, $column, $save, &$oldPath) {
                $save();
                $oldPath = $model->$column;
                if ($path || $remove) {
                    $model->$column = $path ?: null;
                    $model->save();
                }
            }, 3);
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
        // Preserve legacy assets and files still referenced by another record.
        if ($oldPath && $oldPath !== $model->$column && str_starts_with($oldPath, $directory.'/') && ! $model->newQuery()->where($column, $oldPath)->exists()) {
            Storage::disk('local')->delete($oldPath);
        }
    }
}
