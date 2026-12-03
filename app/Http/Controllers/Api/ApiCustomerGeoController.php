<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Titik koordinat customer (per member/outlet) untuk Visit Light.
 * GET /api/customers/geo/list?pic=erick,erick2
 * Response {success, total, with_geo, customers:[{id,nama,address,city,pic,officer,lat,lng,has_geo}]}
 *
 * Scope: customer milik pic (c.pic) atau officer (a.officer) yang diminta.
 * Tanpa parameter pic respons berisi semua (dipakai admin penjualan).
 */
class ApiCustomerGeoController extends Controller
{
    public function list(Request $request)
    {
        $keys = $this->scopeKeys($request->query('pic'));

        $query = DB::table('master_customer_other_addresses as a')
            ->leftJoin('master_customers as c', 'c.id', '=', 'a.customer_id')
            ->whereNull('a.deleted_at')
            ->select(
                'a.id',
                'a.name as nama',
                'a.address as address',
                'a.text_kota as city',
                'a.phone as phone',
                'c.pic as pic',
                'a.officer as officer',
                'a.gps_latitude as lat',
                'a.gps_longitude as lng'
            );

        if ($keys !== []) {
            $query->where(function ($w) use ($keys) {
                $w->whereIn(DB::raw('LOWER(TRIM(c.pic))'), $keys)
                  ->orWhereIn(DB::raw('LOWER(TRIM(a.officer))'), $keys);
            });
        }

        $rows = $query->orderBy('a.name')->limit(3000)->get();

        $withGeo = 0;
        $customers = $rows->map(function ($row) use (&$withGeo) {
            $lat = $this->coordinate($row->lat, -90, 90);
            $lng = $this->coordinate($row->lng, -180, 180);
            $has = $lat !== null && $lng !== null;

            if ($has) {
                $withGeo++;
            }

            return [
                'id' => (string) $row->id,
                'nama' => (string) $row->nama,
                'address' => (string) $row->address,
                'city' => (string) $row->city,
                'phone' => (string) $row->phone,
                'pic' => (string) $row->pic,
                'officer' => (string) $row->officer,
                'lat' => $has ? $lat : null,
                'lng' => $has ? $lng : null,
                'has_geo' => $has,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'total' => $customers->count(),
            'with_geo' => $withGeo,
            'customers' => $customers,
        ]);
    }

    private function coordinate($value, float $min, float $max): ?float
    {
        $value = trim((string) $value);

        if ($value === '' || $value === '-' || !is_numeric($value)) {
            return null;
        }

        $number = (float) $value;

        if ($number < $min || $number > $max || ($number == 0.0)) {
            return null;
        }

        return $number;
    }

    private function scopeKeys($raw): array
    {
        if (is_string($raw)) {
            $raw = explode(',', $raw);
        }

        if (!is_array($raw)) {
            return [];
        }

        $keys = [];
        foreach ($raw as $value) {
            $value = strtolower(trim((string) $value));
            if ($value !== '' && !in_array($value, $keys, true)) {
                $keys[] = $value;
            }
        }

        return $keys;
    }
}
