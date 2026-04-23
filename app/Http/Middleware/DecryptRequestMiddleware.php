<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class DecryptRequestMiddleware
{

    // public function handle(Request $request, Closure $next)
    // {
    //     try {
    //         if (in_array($request->method(), ['POST', 'PUT', 'PATCH'])) {

    //             $encrypted = $request->input('data');

    //             if (!empty($encrypted)) {

    //                 $decrypted = Crypt::decrypt($encrypted);
    //                 $decoded = json_decode($decrypted, true);

    //                 if (is_array($decoded)) {

    //                     $request->replace($decoded);
    //                 }
    //             }
    //         }
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Invalid or corrupted encrypted request data.',
    //             'error' => $e->getMessage(),
    //         ], 400);
    //     }

    //     return $next($request);
    // }

    public function handle(Request $request, Closure $next)
    {
        try {
            \Log::info('🔹 DecryptRequestMiddleware triggered for: ' . $request->path());

            // ✅ Only check write operations
            if (in_array($request->method(), ['POST', 'PUT', 'PATCH'])) {

                $skipRoutes = [
                    'decrypt',
                    'encrypt',        // if used anywhere else
                    'encryptdata',
                    'googlePlaceSuggestions',
                    'googlePlaceSuggestions2',
                    'appVersionCheck',
                ];
                if (
                    in_array($request->route()?->getName(), $skipRoutes) ||
                    in_array($request->path(), ['api/decrypt', 'api/encryptdata', 'api/appVersionCheck'])
                ) {
                    return $next($request);
                }

                $encrypted = $request->input('data');
                $allFiles = $request->allFiles();

                // collect non-file, non-encrypted inputs
                $nonFileInputs = collect($request->except(['data']))
                    ->reject(function ($v, $key) use ($allFiles) {

                        // Ignore if this key is a file input
                        if (array_key_exists($key, $allFiles)) {
                            return true;
                        }

                        // Ignore Laravel hidden fields
                        if (in_array($key, ['_token', '_method'])) {
                            return true;
                        }

                        // Ignore null/empty values
                        return is_null($v) || $v === '';
                    });

                /**
                 * ✅ CASE 1: File-only upload (no data, no text)
                 */
                if (count($allFiles) > 0 && empty($encrypted) && $nonFileInputs->isEmpty()) {
                    \Log::info('🟢 File-only upload allowed');
                    return $next($request);
                }

                /**
                 * ✅ CASE 2: Proper encrypted payload (with or without files)
                 */
                if (!empty($encrypted)) {
                    $decrypted = Crypt::decrypt($encrypted);
                    $decoded = json_decode($decrypted, true);

                    if (!is_array($decoded)) {
                        return response()->json([
                            'status' => false,
                            'code' => 400,
                            'message' => 'Invalid decrypted payload format.',
                        ], 400);
                    }

                    // Replace input with decrypted JSON + keep files intact
                    $request->replace(array_merge($decoded, $request->only(array_keys($allFiles))));
                    \Log::info('🟢 Decryption successful');
                    return $next($request);
                }

                /**
                 * ❌ CASE 3: Plaintext fields (without encryption) — Block it
                 */
                if (empty($encrypted) && $nonFileInputs->isNotEmpty()) {
                    \Log::warning('🔴 Plaintext data found without encryption');
                    return response()->json([
                        'status' => false,
                        'code' => 400,
                        'message' => 'Encrypted payload required for this request.',
                    ], 400);
                }

                /**
                 * ✅ CASE 4: Empty POST (no data, no files, no text)
                 *    → Allow this as per your new condition
                 */
                if (empty($encrypted) && $nonFileInputs->isEmpty() && count($allFiles) === 0) {
                    \Log::info('🟢 Empty POST allowed');
                    return $next($request);
                }
            }
        } catch (\Exception $e) {
            \Log::error('🔴 Decrypt middleware failed: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Invalid or corrupted encrypted request data.',
                'error' => $e->getMessage(),
            ], 400);
        }

        return $next($request);
    }
}
