<?php

namespace App\Http\Controllers\Superuser\Gudang;

use App\Entities\Gudang\Receiving;
use App\Entities\Gudang\ReceivingDetail;
use App\Entities\Gudang\ReceivingQtyRevision;
use App\Http\Controllers\Controller;
use App\Services\Receiving\ReceivingQtyRevisionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ReceivingQtyRevisionController extends Controller
{
    protected $service;

    public function __construct(ReceivingQtyRevisionService $service)
    {
        $this->service = $service;
    }

    public function simulate(Request $request, $receivingId, $detailId)
    {
        if (!$this->allowed($request)) {
            return $this->jsonError('Anda tidak punya akses untuk revisi receiving.', 403);
        }

        $validator = Validator::make($request->all(), [
            'new_quantity_ri' => 'required|numeric|min:0.01',
        ]);
        if ($validator->fails()) {
            return $this->jsonError($validator->errors()->first(), 422);
        }

        $result = $this->service->simulate($receivingId, $detailId, $request->new_quantity_ri);
        if (!$result['ok']) {
            return $this->jsonError($result['message'], 422);
        }

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data' => $result['data'],
        ], 200);
    }

    public function apply(Request $request, $receivingId, $detailId)
    {
        if (!$this->allowed($request)) {
            return $this->jsonError('Anda tidak punya akses untuk revisi receiving.', 403);
        }

        $validator = Validator::make($request->all(), [
            'new_quantity_ri' => 'required|numeric|min:0.01',
            'reason' => 'required|string|min:5|max:1000',
        ]);
        if ($validator->fails()) {
            return $this->jsonError($validator->errors()->first(), 422);
        }

        $result = $this->service->apply(
            $receivingId,
            $detailId,
            $request->new_quantity_ri,
            $request->reason,
            Auth::id()
        );

        if (!$result['ok']) {
            return $this->jsonError($result['message'], 422);
        }

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data' => $result['data'],
            'notification' => [
                'alert' => 'notify',
                'type' => 'success',
                'content' => $result['message'],
            ],
        ], 200);
    }

    public function history($receivingId, $detailId)
    {
        if (!$this->allowed(request())) {
            return $this->jsonError('Anda tidak punya akses untuk melihat riwayat revisi.', 403);
        }

        $receiving = Receiving::whereNull('deleted_at')->find($receivingId);
        $detail = ReceivingDetail::whereNull('deleted_at')
            ->where('receiving_id', $receivingId)
            ->find($detailId);
        if (!$receiving || !$detail) {
            return $this->jsonError('Receiving atau detail tidak ditemukan.', 404);
        }

        $rows = ReceivingQtyRevision::where('receiving_id', $receivingId)
            ->where('receiving_detail_id', $detailId)
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($r) {
                return [
                    'id' => $r->id,
                    'old_quantity_ri' => (float) $r->old_quantity_ri,
                    'new_quantity_ri' => (float) $r->new_quantity_ri,
                    'delta' => (float) $r->delta,
                    'old_stock' => $r->old_stock === null ? null : (float) $r->old_stock,
                    'new_stock' => $r->new_stock === null ? null : (float) $r->new_stock,
                    'reason' => $r->reason,
                    'qc_mode' => $r->qc_mode,
                    'requested_by' => $r->requested_by,
                    'approved_by' => $r->approved_by,
                    'approved_at' => $r->approved_at ? $r->approved_at->format('d/m/Y H:i') : null,
                ];
            });

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data' => $rows,
        ], 200);
    }

    private function allowed(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }
        if ((int) $user->is_superuser === 1) {
            return true;
        }

        $division = (string) ($user->division ?? '');
        return in_array($division, ['Admin', 'Developer', 'Management'], true);
    }

    private function jsonError($message, $code = 400)
    {
        return response()->json([
            'status' => ['code' => $code, 'message' => $message],
            'notification' => [
                'alert' => 'block',
                'type' => 'alert-danger',
                'content' => $message,
            ],
        ], $code);
    }
}
