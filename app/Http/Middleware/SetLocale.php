<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Bahasa tampilan diambil dari cookie "bahasa" (diatur lewat tombol ID/EN). */
class SetLocale {
    public const BAHASA = ['id', 'en'];

    public function handle(Request $request, Closure $next) {
        $bahasa = $request->cookie('bahasa');
        app()->setLocale(in_array($bahasa, self::BAHASA, true) ? $bahasa : 'id');
        return $next($request);
    }
}
