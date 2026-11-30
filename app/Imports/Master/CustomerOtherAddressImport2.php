<?php

namespace App\Imports\Master;

use App\Entities\Master\CustomerOtherAddress;
use App\Jobs\SyncCustomerToTrial;
use App\Jobs\SyncMemberToCrm;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithStartRow;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use DB;

class CustomerOtherAddressImport2 implements ToCollection, WithHeadingRow, WithStartRow, SkipsOnFailure, SkipsOnError
{
    use SkipsFailures, SkipsErrors;

    public $error;
    public $success;

    /**
     * Kolom Excel => kolom tabel master_customer_other_addresses.
     * Heading diformat Excel (Str::slug): 'sm/am' => 'smam',
     * 'account_representative_2' => 'account_representative_2'.
     */
    private $fieldMap = [
        'sm'                             => ['smam', 'sm_am'],
        'ams'                            => ['asm'],
        'pic'                            => ['pic'],
        'officer'                        => ['officer'],
        'account_representative'         => ['account_representative', 'ar1'],
        'account_representative_optional_1' => ['account_representative_2', 'ar2'],
        'account_representative_optional_2' => ['account_representative_3', 'ar3'],
    ];

    /**
     * Inisial yang dipakai file management => username superusers.
     * Kantor => nia, Erick => eric, Kumala => mala, Ridwan => smjakarta001.
     * Hanya dipakai bila username hasil pemetaan memang ada di superusers.
     */
    private $initialMap = [
        'kantor'        => 'nia',
        'erick'         => 'eric',
        'kumala'        => 'mala',
        'ridwan'        => 'smjakarta001',
        'putri munika'  => 'putri',
    ];

    /**
     * Nilai yang berarti "kosongkan" (bukan nama orang).
     */
    private $blankValues = ['-', '--', 'n/a', 'na', 'null', 'none'];

    public function collection(Collection $rows)
    {
        $collect_error = [];
        $collect_success = [];
        $sync_payloads = [];
        $trial_customer_ids = [];

        $usernames = $this->superuserUsernames();
        $memberIndex = null;

        DB::beginTransaction();

        try {
            foreach ($rows as $index => $row) {
                $rowNumber = $index + 2;
                $id = trim((string) ($row['id'] ?? ''));

                // Template mengikuti file management (tanpa kolom id):
                // cocokkan lewat CUSTOMER + KOTA.
                if ($id === '') {
                    if ($memberIndex === null) {
                        $memberIndex = $this->buildMemberIndex();
                    }

                    $member = $this->findMemberByNameKota(
                        $row['customer'] ?? '',
                        $row['kota'] ?? '',
                        $memberIndex
                    );

                    if ($member === null) {
                        $collect_error[] = "Baris {$rowNumber}: member '"
                            . trim((string) ($row['customer'] ?? '')) . ' | '
                            . trim((string) ($row['kota'] ?? ''))
                            . "' tidak ditemukan atau lebih dari satu.";
                        continue;
                    }
                } else {
                    $member = CustomerOtherAddress::find($id);

                    if (!$member) {
                        $collect_error[] = "Member dengan ID {$id} tidak ditemukan.";
                        continue;
                    }
                }

                // Hanya customer aktif yang diproses.
                $customer = DB::table('master_customers')
                    ->where('id', $member->customer_id)
                    ->where('status', 1)
                    ->first();

                if (!$customer) {
                    $collect_error[] = "Baris {$rowNumber}: customer {$member->customer_id} tidak aktif (status != 1), dilewati.";
                    continue;
                }

                // Hanya kolom editable yang diisi. Kosong = tidak diubah.
                // Tanda '-' berarti dikosongkan (NULL).
                $data = [];
                $invalid = [];

                foreach ($this->fieldMap as $column => $keys) {
                    $value = $this->cellValue($row, $keys);

                    if ($value === '') {
                        continue;
                    }

                    if ($this->isBlankValue($value)) {
                        $data[$column] = null;
                        continue;
                    }

                    $value = $this->resolveUsername($value, $usernames);

                    if (!$this->isValidUsername($value, $usernames)) {
                        $invalid[] = "{$column}='{$value}'";
                        continue;
                    }

                    $data[$column] = $value;
                }

                if (!empty($invalid)) {
                    $collect_error[] = "Baris {$rowNumber} ({$member->name}): username tidak terdaftar di superusers: " . implode(', ', $invalid) . '.';
                    continue;
                }

                $isDefault = $this->parseDefault($row['is_default_member'] ?? null);
                if ($isDefault === false) {
                    $collect_error[] = "Baris {$rowNumber}: is_default_member harus 1 atau 0.";
                    continue;
                }
                // Nilai default yang sama dengan data lama tidak perlu ditulis.
                if ($isDefault !== null && (int) $member->member_default !== $isDefault) {
                    $data['member_default'] = $isDefault;
                }

                // Baris tanpa isian dan bukan default = tidak diubah.
                // is_default_member = 1 tetap diproses agar parent tersinkron.
                if (empty($data) && $isDefault !== 1) {
                    continue;
                }

                if (!empty($data)) {
                    $data['updated_at'] = now();
                    DB::table('master_customer_other_addresses')
                        ->where('id', $member->id)
                        ->update($data);
                }

                // Default member: samakan sm/asm/pic di master_customers.
                // Pakai nilai dari Excel; kalau kosong pakai nilai member saat ini
                // agar parent tetap ikut ter-update ketika is_default_member = 1.
                if ($isDefault === 1) {
                    $customerData = [];

                    // sm/asm: pakai isian Excel, kalau kosong pakai nilai member
                    // yang sudah tersimpan (member sudah di-update di atas).
                    $effective = [
                        'sm'  => array_key_exists('sm', $data) ? $data['sm'] : $member->sm,
                        'ams' => array_key_exists('ams', $data) ? $data['ams'] : $member->ams,
                    ];

                    if (!empty($effective['sm'])) {
                        $customerData['sm'] = $effective['sm'];
                    }
                    if (!empty($effective['ams'])) {
                        $customerData['asm'] = $effective['ams'];
                    }

                    // pic: hanya ditulis bila Excel memang mengisi pic.
                    // Jangan pakai pic lama member, karena bisa menimpa pic
                    // store yang sudah benar dengan nilai kosong/lama.
                    if (array_key_exists('pic', $data) && !empty($data['pic'])) {
                        $customerData['pic'] = $data['pic'];
                    }

                    if (!empty($customerData)) {
                        $customerData['updated_at'] = now();
                        DB::table('master_customers')
                            ->where('id', $member->customer_id)
                            ->update($customerData);
                    }

                    $trial_customer_ids[$member->customer_id] = true;
                }

                $payload = [
                    'member_id'   => (string) $member->id,
                    'customer_id' => (int) $member->customer_id,
                ];
                foreach (array_keys($this->fieldMap) as $column) {
                    if (array_key_exists($column, $data)) {
                        $payload[$column] = $data[$column];
                    }
                }
                if ($isDefault !== null) {
                    $payload['is_default_member'] = $isDefault;
                }
                $sync_payloads[] = $payload;

                $collect_success[] = $member->id . ' - ' . $member->name;
            }

            if (empty($collect_success)) {
                $collect_success[] = 'Tidak ada data yang diubah.';
            }

            if (empty($collect_error)) {
                $collect_error[] = 'No failed import.';
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating collection: ' . $e->getMessage());
            $this->error = [$e->getMessage()];
            return;
        }

        // Push ke CRM setelah data lokal tersimpan (best-effort, lewat queue).
        // Dijalankan di background agar import tidak menunggu HTTP call ke CRM
        // dan tidak kena max_execution_time.
        foreach ($sync_payloads as $payload) {
            try {
                SyncMemberToCrm::dispatch($payload);
            } catch (\Throwable $e) {
                Log::warning('Gagal dispatch SyncMemberToCrm', [
                    'member_id' => $payload['member_id'] ?? null,
                    'error'     => $e->getMessage(),
                ]);
            }
        }

        // Sinkronkan store + member ke trial master (lssoft88.xyz).
        // Job memakai koneksi queue 'database'; bila tabel jobs belum ada
        // atau dispatch gagal, import tetap dianggap sukses.
        foreach (array_keys($trial_customer_ids) as $customerId) {
            try {
                SyncCustomerToTrial::dispatch($customerId);
            } catch (\Throwable $e) {
                Log::warning('Gagal dispatch SyncCustomerToTrial', [
                    'customer_id' => $customerId,
                    'error'       => $e->getMessage(),
                ]);
            }
        }

        $this->error = $collect_error;
        $this->success = $collect_success;
    }

    /**
     * Index member customer aktif berdasarkan CUSTOMER + KOTA (uppercase).
     */
    private function buildMemberIndex()
    {
        $index = [];

        $members = DB::table('master_customer_other_addresses as m')
            ->join('master_customers as c', 'c.id', '=', 'm.customer_id')
            ->where('c.status', 1)
            ->select('m.id', 'm.name', 'm.text_kota')
            ->get();

        foreach ($members as $member) {
            $key = $this->nameKotaKey($member->name, $member->text_kota);
            $index[$key][] = $member->id;
        }

        return $index;
    }

    /**
     * Cari member dari CUSTOMER + KOTA. Null jika tidak ada atau ambigu.
     */
    private function findMemberByNameKota($customer, $kota, array $memberIndex)
    {
        $key = $this->nameKotaKey($customer, $kota);

        if (!isset($memberIndex[$key]) || count($memberIndex[$key]) !== 1) {
            return null;
        }

        return CustomerOtherAddress::find($memberIndex[$key][0]);
    }

    private function nameKotaKey($name, $kota)
    {
        return strtoupper(trim((string) $name)) . '|' . strtoupper(trim((string) $kota));
    }

    /**
     * Ambil nilai pertama yang tidak kosong dari daftar kemungkinan heading.
     */
    private function cellValue($row, array $keys)
    {
        foreach ($keys as $key) {
            $value = $row[$key] ?? null;
            if ($value !== null && trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }

        return '';
    }

    /**
     * Daftar username superusers (lowercase) untuk validasi isian Excel.
     */
    private function superuserUsernames()
    {
        $usernames = [];

        foreach (DB::table('superusers')->pluck('username') as $username) {
            $usernames[strtolower(trim((string) $username))] = true;
        }

        return $usernames;
    }

    /**
     * Ubah inisial (Kantor/Erick/Kumala) menjadi username superusers.
     * Nilai lain dikembalikan apa adanya.
     */
    private function resolveUsername($value, array $usernames)
    {
        $key = strtolower(trim($value));

        if (isset($this->initialMap[$key])) {
            $mapped = $this->initialMap[$key];

            if (isset($usernames[$mapped])) {
                return $mapped;
            }
        }

        return trim($value);
    }

    private function isValidUsername($value, array $usernames)
    {
        return isset($usernames[strtolower($value)]);
    }

    /**
     * True bila nilai bermakna "kosongkan" (mis. '-').
     */
    private function isBlankValue($value)
    {
        return in_array(strtolower(trim($value)), $this->blankValues, true);
    }

    /**
     * @return int|null|false null = kolom kosong (tidak diubah), false = nilai tidak valid
     */
    private function parseDefault($value)
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $value = strtolower(trim((string) $value));

        if (in_array($value, ['1', 'yes', 'y', 'true'], true)) {
            return 1;
        }

        if (in_array($value, ['0', 'no', 'n', 'false'], true)) {
            return 0;
        }

        return false;
    }

    public function startRow(): int
    {
        return 2;
    }
}
