<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\RasterImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProfileAvatarController extends Controller
{
    public function show(Request $request)
    {
        $path = $request->user()->avatar_path;
        abort_unless($this->ownsPath($request->user(), $path) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, 'avatar.jpg', [
            'Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(Request $request, RasterImage $raster)
    {
        abort_unless(Schema::hasColumn('users', 'avatar_path'), 503, 'Cập nhật ảnh chưa được cấu hình.');
        $request->validate(['avatar' => 'required|file|max:3072']);
        $image = $raster->upload($request->file('avatar'), 'avatar');
        $width = imagesx($image);
        $height = imagesy($image);
        $side = min($width, $height);
        $thumbnail = imagecreatetruecolor(384, 384);
        imagefill($thumbnail, 0, 0, imagecolorallocate($thumbnail, 250, 250, 250));
        imagecopyresampled($thumbnail, $image, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), 384, 384, $side, $side);
        ob_start();
        imagejpeg($thumbnail, null, 86);
        $data = ob_get_clean();
        $path = 'avatars/'.$request->user()->id.'/'.Str::uuid().'.jpg';
        if (! Storage::disk('local')->put($path, $data)) {
            throw ValidationException::withMessages(['avatar' => 'Không thể lưu ảnh. Vui lòng thử lại.']);
        }
        try {
            $this->replace($request->user(), $path);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return to_route('profile.index', ['edit' => 1])->with('success', 'Đã cập nhật ảnh đại diện.');
    }

    public function destroy(Request $request)
    {
        abort_unless(Schema::hasColumn('users', 'avatar_path'), 503, 'Cập nhật ảnh chưa được cấu hình.');
        $this->replace($request->user(), null);

        return to_route('profile.index')->with('success', 'Đã dùng lại ảnh đại diện mặc định.');
    }

    private function ownsPath(User $user, ?string $path): bool
    {
        return $path !== null && preg_match('~^avatars/'.(int) $user->id.'/[a-f0-9-]{36}\.jpg$~D', $path) === 1;
    }

    private function replace(User $user, ?string $path): void
    {
        DB::transaction(function () use ($user, $path) {
            $account = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $old = $account->avatar_path;
            $account->forceFill(['avatar_path' => $path])->save();
            if ($this->ownsPath($user, $old)) {
                DB::afterCommit(function () use ($old) {
                    try {
                        if (! User::where('avatar_path', $old)->exists()) {
                            Storage::disk('local')->delete($old);
                        }
                    } catch (Throwable $exception) {
                        report($exception);
                    }
                });
            }
        }, 3);
        $user->setAttribute('avatar_path', $path);
    }
}
