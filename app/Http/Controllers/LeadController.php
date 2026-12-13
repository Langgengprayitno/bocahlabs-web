<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLeadRequest;
use App\Models\Lead;
use App\Models\MarketingCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    /**
     * Menyimpan data konsultasi pengunjung (termasuk kode marketing) ke tabel leads.
     */
    public function store(StoreLeadRequest $request): JsonResponse
    {
        if ($request->filled('website')) {
            return response()->json([
                'saved' => false,
                'ignored' => true,
            ], 200);
        }

        $validated = $request->validated();

        $promoCode = $validated['promo_code'] ?? null;
        $marketingCode = $promoCode !== null
            ? MarketingCode::active()->where('code', $promoCode)->first()
            : null;

        $addonIds = array_values(array_unique(array_map('intval', $validated['addon_ids'] ?? [])));

        $lead = Lead::create([
            'brand_name' => $validated['brand_name'] ?? null,
            'package_id' => $validated['package_id'] ?? null,
            'marketing_code_id' => $marketingCode?->id,
            'promo_code' => $promoCode,
            'addon_ids' => $addonIds,
            'lang' => $validated['lang'],
            'message' => $validated['message'],
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'status' => 'baru',
        ]);

        return response()->json([
            'saved' => true,
            'id' => $lead->id,
        ], 201);
    }

    /**
     * Memverifikasi satu kode promo aktif tanpa mengekspos daftar seluruh kode.
     */
    public function verifyPromo(Request $request): JsonResponse
    {
        $rawCode = strtoupper(trim((string) $request->input('code', '')));

        if ($rawCode === '' || strlen($rawCode) > 50 || ! preg_match('/^[A-Z0-9_-]+$/', $rawCode)) {
            return response()->json(['valid' => false], 200);
        }

        $marketingCode = MarketingCode::active()
            ->where('code', $rawCode)
            ->first(['code', 'discount_label']);

        if (! $marketingCode) {
            return response()->json(['valid' => false], 200);
        }

        return response()->json([
            'valid' => true,
            'code' => $marketingCode->code,
            'discount_label' => $marketingCode->discount_label,
        ], 200);
    }
}